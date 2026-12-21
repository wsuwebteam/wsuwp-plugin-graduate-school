<?php
/**
 * WordPress side of CAS-style deadlines and CAS program codes:
 * reading, saving from the edit screen, the factsheet list column, and stored-value sanitizing.
 *
 * Rules live in WSUWP_Factsheet_Deadlines (no WordPress calls, tested directly).
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_Deadlines_WP {

	const META_TERMS = 'gsdp_deadline_terms';

	const META_CODES = 'gsdp_cas_codes';

	/**
	 * The factsheet's campuses marked Yes, in standard order.
	 *
	 * @param int        $post_id   Factsheet ID.
	 * @param array|null $locations Locations to use instead of the stored ones.
	 * @return array
	 */
	public static function campuses( $post_id, $locations = null ) {
		if ( null === $locations ) {
			$locations = get_post_meta( $post_id, 'gsdp_locations', true );
		}
		$out = array();
		if ( is_array( $locations ) ) {
			foreach ( WSUWP_Factsheet_Deadlines::CAMPUSES as $campus ) {
				if ( isset( $locations[ $campus ] ) && 'Yes' === $locations[ $campus ] ) {
					$out[] = $campus;
				}
			}
		}
		return $out;
	}

	/**
	 * Stored deadline structure, or null when the factsheet still uses the old fields.
	 *
	 * @param int $post_id Factsheet ID.
	 * @return array|null
	 */
	public static function get( $post_id ) {
		$value = get_post_meta( $post_id, self::META_TERMS, true );
		return WSUWP_Factsheet_Deadlines::is_structure( $value ) ? $value : null;
	}

	/**
	 * Stored CAS codes.
	 *
	 * @param int $post_id Factsheet ID.
	 * @return array array( 'codes' => list, 'not_in_cas' => bool )
	 */
	public static function get_codes( $post_id ) {
		return self::sanitize_codes_stored( get_post_meta( $post_id, self::META_CODES, true ) );
	}

	/**
	 * Old deadline rows.
	 *
	 * @param int $post_id Factsheet ID.
	 * @return array array( priority rows, program rows )
	 */
	public static function legacy_rows( $post_id ) {
		$priority = get_post_meta( $post_id, 'gsdp_deadlines', true );
		$program  = get_post_meta( $post_id, 'gsdp_deadlines_prog', true );
		return array( is_array( $priority ) ? $priority : array(), is_array( $program ) ? $program : array() );
	}

	/**
	 * Sanitize callback for gsdp_deadline_terms (runs on every update_post_meta).
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	public static function sanitize_stored( $value ) {
		if ( ! is_array( $value ) ) {
			return array(
				'terms' => array(),
				'none'  => false,
			);
		}
		$result = WSUWP_Factsheet_Deadlines::normalize( $value, null );
		$clean  = $result['value'];
		if ( isset( $value['confirmed'] ) && preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', (string) $value['confirmed'] ) ) {
			$clean['confirmed'] = (string) $value['confirmed'];
		}
		if ( isset( $value['source'] ) && in_array( $value['source'], array( 'editor', 'cas-import', 'api' ), true ) ) {
			$clean['source'] = $value['source'];
		}
		if ( isset( $value['by'] ) ) {
			$clean['by'] = sanitize_user( (string) $value['by'], true );
		}
		return $clean;
	}

	/**
	 * Sanitize callback for gsdp_cas_codes.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	public static function sanitize_codes_stored( $value ) {
		$codes = array();
		$none  = false;
		if ( is_array( $value ) ) {
			$codes = WSUWP_Factsheet_Deadlines::clean_codes( isset( $value['codes'] ) ? $value['codes'] : array() );
			$none  = ! empty( $value['not_in_cas'] );
		}
		return array(
			'codes'      => $none ? array() : $codes,
			'not_in_cas' => $none,
		);
	}

	/**
	 * Save a normalized structure. The confirmed date changes only when the deadlines change.
	 *
	 * @param int    $post_id Factsheet ID.
	 * @param array  $value   Normalized structure (terms, none).
	 * @param string $source  editor, cas-import, or api.
	 * @return bool True when something changed.
	 */
	public static function save( $post_id, $value, $source ) {
		$existing = self::get( $post_id );
		$new      = array(
			'terms' => $value['terms'],
			'none'  => ! empty( $value['none'] ),
		);
		if ( $existing && $existing['terms'] === $new['terms'] && ! empty( $existing['none'] ) === $new['none'] ) {
			return false;
		}
		$user               = wp_get_current_user();
		$new['confirmed']   = current_time( 'Y-m-d' );
		$new['source']      = $source;
		$new['by']          = $user && $user->exists() ? $user->user_login : '';
		update_post_meta( $post_id, self::META_TERMS, $new );
		return true;
	}

	/**
	 * Save deadlines posted from the edit screen.
	 *
	 * @param int   $post_id   Factsheet ID.
	 * @param array $posted    $_POST['gsdp_deadline_terms'], unslashed.
	 * @param array $locations Locations as saved in this request (or null for stored).
	 * @param array $errors    Collected errors.
	 * @param array $rejected  Values to show again after an error.
	 */
	public static function save_from_edit_screen( $post_id, $posted, $locations, &$errors, &$rejected ) {
		$result = WSUWP_Factsheet_Deadlines::normalize( $posted, self::campuses( $post_id, $locations ) );
		if ( ! empty( $result['errors'] ) ) {
			foreach ( $result['errors'] as $error ) {
				$errors[] = array(
					'text'   => 'Deadlines were not changed. ' . $error['text'],
					'target' => $error['target'],
				);
			}
			$rejected[ self::META_TERMS ] = $posted;
			return;
		}
		$value = $result['value'];
		// A factsheet that still shows its old deadlines keeps them until someone enters new ones.
		if ( ! self::get( $post_id ) && empty( $value['terms'] ) && empty( $value['none'] ) ) {
			return;
		}
		self::save( $post_id, $value, 'editor' );
	}

	/**
	 * Save CAS codes posted from the edit screen.
	 *
	 * @param int   $post_id  Factsheet ID.
	 * @param array $posted   $_POST['gsdp_cas_codes'], unslashed.
	 * @param array $errors   Collected errors.
	 * @param array $rejected Values to show again after an error.
	 */
	public static function save_codes_from_edit_screen( $post_id, $posted, &$errors, &$rejected ) {
		$none = ! empty( $posted['not_in_cas'] );
		$bad  = array();
		$codes = WSUWP_Factsheet_Deadlines::clean_codes( isset( $posted['codes'] ) ? $posted['codes'] : '', $bad );
		if ( ! $none && ! empty( $bad ) ) {
			$errors[] = array(
				'text'   => 'CAS program codes were not changed. Check ' . implode( ', ', $bad ) . '. A code looks like P8045_0005.',
				'target' => 'gsdp-cas-codes',
			);
			$rejected[ self::META_CODES ] = $posted;
			return;
		}
		update_post_meta(
			$post_id,
			self::META_CODES,
			array(
				'codes'      => $none ? array() : $codes,
				'not_in_cas' => $none,
			)
		);
	}

	/**
	 * Add the Deadlines column to the factsheet list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['gsdp_deadlines'] = 'Deadlines';
			}
		}
		if ( ! isset( $out['gsdp_deadlines'] ) ) {
			$out['gsdp_deadlines'] = 'Deadlines';
		}
		return $out;
	}

	/**
	 * Deadlines column content: review state and CAS codes.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Factsheet ID.
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'gsdp_deadlines' !== $column ) {
			return;
		}
		$structure = self::get( $post_id );
		list( $priority, $program ) = self::legacy_rows( $post_id );
		$state = WSUWP_Factsheet_Deadlines::review_state( $structure, $priority, $program );
		if ( 'confirmed' === $state ) {
			$when = isset( $structure['confirmed'] ) ? mysql2date( 'M j, Y', $structure['confirmed'] ) : '';
			$text = ! empty( $structure['none'] ) ? 'None shown' : 'Updated';
			echo '<span class="gsdp-dl-state gsdp-dl-state--ok">' . esc_html( $text . ( $when ? ' ' . $when : '' ) ) . '</span>';
			if ( isset( $structure['source'] ) && 'cas-import' === $structure['source'] ) {
				echo ' <span class="gsdp-dl-source">from CAS</span>';
			}
		} elseif ( 'needs-review' === $state ) {
			echo '<span class="gsdp-dl-state gsdp-dl-state--review">Needs review</span>';
		} else {
			echo '<span class="gsdp-dl-state">None</span>';
		}
		$codes = self::get_codes( $post_id );
		if ( $codes['not_in_cas'] ) {
			echo '<br><span class="gsdp-dl-codes">Not in CAS</span>';
		} elseif ( ! empty( $codes['codes'] ) ) {
			echo '<br><span class="gsdp-dl-codes">' . esc_html( implode( ', ', $codes['codes'] ) ) . '</span>';
		}
	}
}
