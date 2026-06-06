<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class SseController {

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_route' ] );
		// Priority 5 — runs before core's rest_cookie_check_errors (priority 100).
		// After a DB import the session nonce is stale; validate our filesystem token instead.
		add_filter( 'rest_authentication_errors', [ $this, 'check_sse_token' ], 5 );
	}

	public function register_route() {
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/status', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'stream' ],
			'permission_callback' => [ $this, 'can_stream' ],
		] );
	}

	/**
	 * Validates a filesystem-based SSE token passed after a DB import invalidates the session.
	 * When valid, finds an admin and sets them as the current user so can_stream() passes.
	 */
	public function check_sse_token( $result ) {
		// Only act on our SSE endpoint
		$uri = $_SERVER['REQUEST_URI'] ?? '';
		if ( strpos( $uri, '/pls-site-move/v1/status' ) === false ) {
			return $result;
		}

		$token = sanitize_text_field( $_GET['_pls_site_move_token'] ?? '' );

		if ( pls_site_move_validate_sse_token( $token ) ) {
			// Token is valid — establish a user context so capability checks pass
			$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] );
			if ( $admins ) {
				wp_set_current_user( $admins[0] );
			}
			// Return TRUE (not null) to short-circuit rest_cookie_check_errors at priority 100.
			// That function checks `if (!empty($result)) return $result` at the top,
			// so returning true prevents it from resetting the current user back to 0.
			return true;
		}

		return $result;
	}

	public function can_stream( $request ) {
		if ( current_user_can( 'manage_options' )
			|| current_user_can( PLS_SITE_MOVE_CAP_EXPORT )
			|| current_user_can( PLS_SITE_MOVE_CAP_IMPORT )
		) {
			return true;
		}

		// Safety net: accept a valid filesystem token even if wp_set_current_user
		// was somehow undone by a later filter.
		$token = sanitize_text_field( $_GET['_pls_site_move_token'] ?? '' );
		if ( pls_site_move_validate_sse_token( $token ) ) {
			return true;
		}

		return false;
	}

	public function stream( $request ) {
		// Polling fallback: when the browser cannot keep an SSE stream open
		// (proxy buffering, retries exhausted), the client polls this same
		// endpoint with ?format=json. Return the pending events as a normal
		// JSON REST response and bail BEFORE entering the streaming loop.
		if ( isset( $_GET['format'] ) && $_GET['format'] === 'json' ) {
			$last_id = isset( $_GET['lastEventId'] ) ? (int) $_GET['lastEventId'] : 0;
			$events  = array_values( array_filter( Status::get_all(), function ( $e ) use ( $last_id ) {
				return $e['id'] > $last_id;
			} ) );
			return rest_ensure_response( $events );
		}

		// Release PHP session lock immediately — WooCommerce and other plugins call session_start()
		// on every request. Without this, the concurrent POST /export/run (or /import/run) is
		// blocked waiting for the same session lock, so the pipeline never pushes events.
		if ( session_id() ) {
			session_write_close();
		}

		// Flush all output buffers — must happen before any echo
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		// SSE headers sent directly; WP REST response will never be sent (we exit below)
		header( 'Content-Type: text/event-stream; charset=UTF-8' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'X-Accel-Buffering: no' );
		header( 'Connection: keep-alive' );

		@set_time_limit( 0 );

		$last_id  = isset( $_GET['lastEventId'] ) ? (int) $_GET['lastEventId'] : 0;
		$timeout  = 30;
		$start    = time();
		$event_id = $last_id;

		while ( time() - $start < $timeout ) {
			// Stop if client closed the connection
			if ( connection_aborted() ) {
				exit();
			}

			$status = Status::get_all();

			if ( ! empty( $status ) ) {
				foreach ( $status as $event ) {
					if ( $event['id'] <= $last_id ) {
						continue;
					}
					$event_id = $event['id'];
					$this->send_event( $event['type'], $event['data'], $event_id );
					$last_id = $event_id;

					if ( $event['type'] === 'done' || $event['type'] === 'error' ) {
						Status::clear();
						pls_site_move_delete_sse_token();
						echo "event: close\ndata: {}\n\n";
						flush();
						exit(); // must exit — do NOT return to WP REST dispatcher
					}
				}
			}

			echo ": keep-alive\n\n";
			flush();

			sleep( 1 );
		}

		// Loop timed out — exit to prevent WP REST Server from sending its own headers
		exit();
	}

	private function send_event( $type, $data, $id ) {
		echo "id: {$id}\n";
		echo "event: {$type}\n";
		echo 'data: ' . wp_json_encode( $data ) . "\n\n";
		flush();
	}
}
