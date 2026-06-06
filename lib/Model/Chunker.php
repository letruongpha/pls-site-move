<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class Chunker {

	const TRANSIENT_TTL = 3600; // 1 hour

	public static function receive( $upload_id, $chunk_index, $chunk_total, array $file ) {
		if ( $file['error'] !== UPLOAD_ERR_OK ) {
			return [ 'success' => false, 'error' => 'Upload error code: ' . $file['error'] ];
		}

		$upload_id  = preg_replace( '/[^a-zA-Z0-9_-]/', '', $upload_id );
		$chunk_dir  = pls_site_move_storage_path( 'chunks_' . $upload_id );
		wp_mkdir_p( $chunk_dir );

		$chunk_file = $chunk_dir . '/chunk_' . str_pad( $chunk_index, 6, '0', STR_PAD_LEFT );

		// BUG FIX: check return value — if move fails the chunk is missing and the
		// assembled file will be empty/corrupt, producing ZipArchive error 19.
		if ( ! move_uploaded_file( $file['tmp_name'], $chunk_file ) ) {
			return [
				'success' => false,
				'error'   => sprintf(
					'Failed to save chunk %d — check directory permissions on: %s',
					$chunk_index,
					dirname( $chunk_file )
				),
			];
		}

		// Only mark as received AFTER the file is confirmed on disk
		$state = get_transient( PLS_SITE_MOVE_TRANSIENT_UPLOAD . $upload_id ) ?: [ 'received' => [] ];
		$state['received'][] = $chunk_index;
		$state['total']      = $chunk_total;
		$state['name']       = sanitize_file_name( $file['name'] );
		set_transient( PLS_SITE_MOVE_TRANSIENT_UPLOAD . $upload_id, $state, self::TRANSIENT_TTL );

		$is_complete = count( array_unique( $state['received'] ) ) >= $chunk_total;

		if ( $is_complete ) {
			$assembled = self::assemble( $upload_id, $chunk_dir, $state );
			if ( ! $assembled ) {
				return [ 'success' => false, 'error' => 'Failed to assemble chunks into archive.' ];
			}
			return [ 'success' => true, 'complete' => true, 'file_path' => $assembled, 'upload_id' => $upload_id ];
		}

		return [
			'success'   => true,
			'complete'  => false,
			'upload_id' => $upload_id,
			'received'  => count( array_unique( $state['received'] ) ),
			'total'     => $chunk_total,
		];
	}

	private static function assemble( $upload_id, $chunk_dir, array $state ) {
		$dest = pls_site_move_storage_path( $upload_id . '_' . $state['name'] );
		$out  = fopen( $dest, 'wb' );

		if ( ! $out ) {
			return null;
		}

		for ( $i = 0; $i < $state['total']; $i++ ) {
			$chunk = $chunk_dir . '/chunk_' . str_pad( $i, 6, '0', STR_PAD_LEFT );

			// BUG FIX: validate each chunk exists before opening.
			// If move_uploaded_file() had failed for any chunk, fopen() returns false
			// and stream_copy_to_stream() silently skips it → assembled file is corrupted.
			if ( ! file_exists( $chunk ) ) {
				fclose( $out );
				@unlink( $dest );
				return null;
			}

			$in = fopen( $chunk, 'rb' );
			if ( ! $in ) {
				fclose( $out );
				@unlink( $dest );
				return null;
			}

			stream_copy_to_stream( $in, $out );
			fclose( $in );
		}

		fclose( $out );

		// Cleanup chunk directory
		array_map( 'unlink', glob( $chunk_dir . '/*' ) );
		rmdir( $chunk_dir );
		delete_transient( PLS_SITE_MOVE_TRANSIENT_UPLOAD . $upload_id );

		// Persist assembled path so ImportUpload can locate it later
		set_transient( 'pls_site_move_file_' . $upload_id, $dest, HOUR_IN_SECONDS );

		return $dest;
	}

	public static function get_state( $upload_id ) {
		return get_transient( PLS_SITE_MOVE_TRANSIENT_UPLOAD . $upload_id ) ?: null;
	}
}
