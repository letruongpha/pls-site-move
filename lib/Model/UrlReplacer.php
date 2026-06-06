<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class UrlReplacer {

	private $pairs = [];

	public function add_pair( $search, $replace ) {
		if ( $search && $search !== $replace ) {
			$this->pairs[] = [ 'search' => $search, 'replace' => $replace ];
		}
	}

	public function replace( $value ) {
		if ( empty( $this->pairs ) || ! is_string( $value ) ) {
			return $value;
		}

		if ( is_serialized( $value ) ) {
			return $this->replace_serialized( $value );
		}

		return $this->replace_plain( $value );
	}

	// ── Plain string ─────────────────────────────────────────────

	private function replace_plain( string $value ): string {
		foreach ( $this->pairs as $pair ) {
			$value = str_replace( $pair['search'], $pair['replace'], $value );
		}
		return $value;
	}

	// ── Serialized string ────────────────────────────────────────

	/**
	 * Replace search terms inside a PHP serialized string WITHOUT using unserialize().
	 *
	 * unserialize() raises a Fatal error when the data contains objects whose class
	 * definitions are not loaded at import time (ActionScheduler, WooCommerce, etc.).
	 *
	 * Instead we scan the raw bytes using the s:N:"VALUE"; token length prefix N to
	 * locate exact string boundaries — the same technique used by WP-CLI search-replace.
	 */
	private function replace_serialized( string $data ): string {
		foreach ( $this->pairs as $pair ) {
			if ( strpos( $data, $pair['search'] ) !== false ) {
				$data = $this->scan_and_replace( $data, $pair['search'], $pair['replace'] );
			}
		}
		return $data;
	}

	/**
	 * Single-pass scanner: copies the serialized string byte-by-byte, and whenever
	 * it finds a valid  s:N:"VALUE";  token it replaces the search term in VALUE
	 * and re-emits the token with the corrected length.
	 */
	private function scan_and_replace( string $data, string $search, string $replace ): string {
		$result = '';
		$len    = strlen( $data );
		$i      = 0;

		while ( $i < $len ) {
			// Detect the start of a serialized string token: s:
			if ( $data[ $i ] === 's' && isset( $data[ $i + 1 ] ) && $data[ $i + 1 ] === ':' ) {
				// Find the :" delimiter that separates the length from the value
				$quote_pos = strpos( $data, ':"', $i + 2 );

				if ( $quote_pos !== false ) {
					$n_str = substr( $data, $i + 2, $quote_pos - ( $i + 2 ) );

					if ( $n_str !== '' && ctype_digit( $n_str ) ) {
						$n         = (int) $n_str;
						$val_start = $quote_pos + 2;       // first char of VALUE
						$val_end   = $val_start + $n;      // first char after VALUE

						// Confirm the closing "; exists exactly at the expected position
						if (
							isset( $data[ $val_end ], $data[ $val_end + 1 ] ) &&
							$data[ $val_end ]     === '"' &&
							$data[ $val_end + 1 ] === ';'
						) {
							$val = substr( $data, $val_start, $n );

							// The value of a serialized string can itself be a serialized
							// payload (e.g. Elementor stores _elementor_data as a serialized
							// string nested inside post meta). Recurse into it so inner
							// s:N:"..."; length prefixes get recomputed too, instead of
							// blindly str_replace-ing and leaving a broken inner length.
							if ( is_serialized( $val ) ) {
								$new_val = $this->scan_and_replace( $val, $search, $replace );
							} else {
								$new_val = str_replace( $search, $replace, $val );
							}

							// Always recompute the byte length — serialize() counts bytes,
							// and both the recursion and the replacement can change it.
							$result .= 's:' . strlen( $new_val ) . ':"' . $new_val . '";';
							$i       = $val_end + 2;
							continue;
						}
					}
				}
			}

			$result .= $data[ $i ];
			$i++;
		}

		return $result;
	}

	// ── Utilities ────────────────────────────────────────────────

	public function count_occurrences() {
		global $wpdb;
		$total = 0;
		foreach ( $this->pairs as $pair ) {
			$tables = $wpdb->get_results( "SHOW TABLES LIKE '{$wpdb->prefix}%'", ARRAY_N );
			foreach ( $tables as $table ) {
				$tbl     = $table[0];
				$columns = $wpdb->get_results( "DESCRIBE `{$tbl}`", ARRAY_A );
				foreach ( $columns as $col ) {
					if ( in_array( $col['Type'], [ 'text', 'mediumtext', 'longtext', 'varchar(255)' ], true ) ) {
						$total += (int) $wpdb->get_var(
							$wpdb->prepare(
								"SELECT COUNT(*) FROM `{$tbl}` WHERE `{$col['Field']}` LIKE %s",
								'%' . $wpdb->esc_like( $pair['search'] ) . '%'
							)
						);
					}
				}
			}
		}
		return $total;
	}
}
