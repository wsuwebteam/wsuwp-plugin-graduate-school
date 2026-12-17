<?php
/**
 * Sanitization for factsheet post meta (locations, deadlines, requirements, contacts, GPA).
 *
 * Used as sanitize_callback in registered meta and by save flow.
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_Sanitizer {

	/** Reject invalid audience values; never silently turn a restriction into direct admission. */
	public static function block_invalid_certificate_admission( $check, $post_id, $key, $value ) {
		if ( 'gsdp_certificate_admission' === $key && ! WSUWP_Factsheet_Format::is_certificate_admission( $value ) ) {
			return false;
		}
		return $check;
	}

	/**
	 * Sanitizes a GPA value.
	 *
	 * @since 0.4.0
	 *
	 * @param string $gpa The unsanitized GPA.
	 * @return string The sanitized GPA.
	 */
	/**
	 * Keep 0, 1, and 2. Other values remain uncoerced so validation can reject them.
	 *
	 * @param mixed $value Posted value.
	 * @return mixed
	 */
	public static function sanitize_accepting_applications( $value ) {
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( 0 === $value || '0' === $value ) {
			return 0;
		}
		if ( 1 === $value || '1' === $value ) {
			return 1;
		}
		if ( 2 === $value || '2' === $value ) {
			return 2;
		}
		return $value;
	}

	public static function sanitize_gpa( $gpa ) {
		$dot_count = substr_count( $gpa, '.' );

		if ( 0 === $dot_count ) {
			$gpa = absint( $gpa ) . '.0';
		} elseif ( 1 === $dot_count ) {
			$parts = explode( '.', $gpa );
			$gpa   = absint( $parts[0] ) . '.' . absint( $parts[1] );
		} else {
			$gpa = '0.0';
		}

		return $gpa;
	}

	/**
	 * Sanitizes a set of locations stored in a string.
	 *
	 * @since 0.10.0
	 *
	 * @param array $locations Raw locations array.
	 * @return array Sanitized locations.
	 */
	public static function sanitize_locations( $locations ) {
		if ( ! is_array( $locations ) || 0 === count( $locations ) ) {
			$locations = array();
		}

		$location_names = array( 'Pullman', 'Spokane', 'Tri-Cities', 'Vancouver', 'Everett', 'Global Campus (online)' );
		$clean_locations = array();

		foreach ( $location_names as $location_name ) {
			if ( ! isset( $locations[ $location_name ] ) || ! in_array( $locations[ $location_name ], array( 'No', 'Yes', 'By Exception' ), true ) ) {
				$clean_locations[ $location_name ] = 'No';
			} else {
				$clean_locations[ $location_name ] = $locations[ $location_name ];
			}
		}

		return $clean_locations;
	}

	/**
	 * Sanitizes a set of deadlines.
	 *
	 * @since 0.4.0
	 *
	 * @param array $deadlines Raw deadlines array.
	 * @return array Sanitized deadlines.
	 */
	public static function sanitize_deadlines( $deadlines ) {
		if ( ! is_array( $deadlines ) || 0 === count( $deadlines ) ) {
			return array();
		}

		$clean_deadlines = array();

		foreach ( $deadlines as $deadline ) {
			$clean_deadline = self::build_deadline_row( $deadline );
			if ( null === $clean_deadline ) {
				continue;
			}
			$clean_deadlines[] = $clean_deadline;
		}

		return $clean_deadlines;
	}

	/**
	 * Sanitizes a set of program deadlines.
	 *
	 * @since 0.4.0
	 *
	 * @param array $deadlines_prog Raw program deadlines array.
	 * @return array Sanitized program deadlines.
	 */
	public static function sanitize_deadlines_prog( $deadlines_prog ) {
		if ( ! is_array( $deadlines_prog ) || 0 === count( $deadlines_prog ) ) {
			return array();
		}

		$clean_deadlines_prog = array();

		foreach ( $deadlines_prog as $deadline_prog ) {
			$clean_deadline_prog = self::build_deadline_row( $deadline_prog );
			if ( null === $clean_deadline_prog ) {
				continue;
			}
			$clean_deadlines_prog[] = $clean_deadline_prog;
		}

		return $clean_deadlines_prog;
	}

	/**
	 * Turn one posted deadline row into the stored shape, or null when the term has no date.
	 *
	 * @param array $row Posted or stored row.
	 * @return array|null
	 */
	public static function build_deadline_row( $row ) {
		if ( ! is_array( $row ) ) {
			return null;
		}

		$semester = '';
		if ( isset( $row['semester'] ) && in_array( $row['semester'], array( 'Fall', 'Spring', 'Summer' ), true ) ) {
			$semester = $row['semester'];
		}
		if ( '' === $semester ) {
			return null;
		}

		$international = isset( $row['international'] ) ? sanitize_text_field( $row['international'] ) : '';
		$deadline      = '';
		$uses_controls = isset( $row['month'] ) || isset( $row['mode'] ) || isset( $row['legacy'] );

		if ( $uses_controls ) {
			$mode  = isset( $row['mode'] ) ? sanitize_text_field( $row['mode'] ) : 'date';
			$month = isset( $row['month'] ) ? sanitize_text_field( $row['month'] ) : '';
			$day   = isset( $row['day'] ) ? absint( $row['day'] ) : 0;

			if ( 'rolling' === $mode ) {
				$deadline = 'Rolling';
			} elseif ( 'none' === $mode ) {
				$deadline = '';
			} elseif ( '' !== $month && $day > 0 ) {
				$parsed = WSUWP_Factsheet_Format::parse_deadline( $month . ' ' . $day, $semester );
				if ( 'date' === $parsed['kind'] ) {
					$deadline = $parsed['display'];
				}
			} elseif ( isset( $row['legacy'] ) && '' !== $row['legacy'] ) {
				$deadline = sanitize_text_field( $row['legacy'] );
			}
		} elseif ( isset( $row['deadline'] ) && '' !== $row['deadline'] ) {
			$deadline = sanitize_text_field( $row['deadline'] );
		} elseif ( isset( $row['deadline_prog'] ) && '' !== $row['deadline_prog'] ) {
			$deadline = sanitize_text_field( $row['deadline_prog'] );
		}

		if ( '' === $deadline && '' === trim( (string) $international ) ) {
			return null;
		}

		return array(
			'semester'      => $semester,
			'deadline'      => $deadline,
			'international' => $international,
		);
	}

	/**
	 * Keep only the shared allowed tags. Used when a text block is saved.
	 *
	 * @param string $value Posted HTML.
	 * @return string
	 */
	public static function sanitize_text_block( $value ) {
		return WSUWP_Factsheet_Format::clean_html( (string) $value, false );
	}

	/**
	 * Refuse new accepting-applications values other than 0, 1, or 2. Legacy 3 is read separately.
	 *
	 * @param null|bool $check      Short-circuit value.
	 * @param int       $object_id  Post ID.
	 * @param string    $meta_key   Meta key.
	 * @param mixed     $meta_value New value.
	 * @return null|bool
	 */
	public static function block_invalid_accepting( $check, $object_id, $meta_key, $meta_value ) {
		unset( $object_id );
		if ( 'gsdp_accepting_applications' !== $meta_key ) {
			return $check;
		}
		if ( WSUWP_Factsheet_Format::is_accepting_value( $meta_value ) ) {
			return $check;
		}
		return false;
	}

	/**
	 * Sanitizes a set of contacts.
	 *
	 * @since 0.4.0
	 *
	 * @param array $contacts Raw contacts array.
	 * @return array Sanitized contacts.
	 */
	public static function sanitize_contacts( $contacts ) {
		if ( ! is_array( $contacts ) || 0 === count( $contacts ) ) {
			return array();
		}

		$clean_contacts = array();

		foreach ( $contacts as $contact ) {
			$clean_contact = array();

			if ( isset( $contact['name'] ) ) {
				$clean_contact['name'] = sanitize_text_field( $contact['name'] );
			} else {
				$clean_contact['name'] = '';
			}

			if ( isset( $contact['email'] ) ) {
				$clean_contact['email'] = sanitize_text_field( $contact['email'] );
			} else {
				$clean_contact['email'] = '';
			}

			$clean_contacts[] = $clean_contact;
		}

		return $clean_contacts;
	}

	/**
	 * Sanitizes GRE requirements.
	 *
	 * @since 0.4.0
	 *
	 * @param array $requirements_gre Raw GRE requirements array.
	 * @return array Sanitized GRE requirements.
	 */
	public static function sanitize_requirements_gre( $requirements_gre ) {
		if ( ! is_array( $requirements_gre ) || 0 === count( $requirements_gre ) ) {
			return array();
		}

		$clean_requirements = array();

		foreach ( $requirements_gre as $requirement ) {
			$clean_requirement = array();

			if ( isset( $requirement['test'] ) ) {
				$clean_requirement['test'] = sanitize_text_field( $requirement['test'] );
			} else {
				$clean_requirement['test'] = '';
			}

			if ( isset( $requirement['required'] ) && in_array( $requirement['required'], array( 'None', 'Optional', 'Yes', 'No' ), true ) ) {
				$clean_requirement['required'] = $requirement['required'];
			} else {
				$clean_requirement['required'] = 'None';
			}

			$clean_requirements[] = $clean_requirement;
		}

		return $clean_requirements;
	}

	/**
	 * Sanitizes language test requirements.
	 *
	 * @since 0.4.0
	 *
	 * @param array $requirements Raw requirements array.
	 * @return array Sanitized requirements.
	 */
	public static function sanitize_requirements( $requirements ) {
		if ( ! is_array( $requirements ) || 0 === count( $requirements ) ) {
			return array();
		}

		$clean_requirements = array();

		foreach ( $requirements as $requirement ) {
			$clean_requirement = array();

			if ( isset( $requirement['score'] ) ) {
				$clean_requirement['score'] = sanitize_text_field( $requirement['score'] );
			} else {
				$clean_requirement['score'] = '';
			}

			if ( isset( $requirement['test'] ) ) {
				$clean_requirement['test'] = sanitize_text_field( $requirement['test'] );
			} else {
				$clean_requirement['test'] = '';
			}

			if ( isset( $requirement['description'] ) ) {
				$clean_requirement['description'] = sanitize_text_field( $requirement['description'] );
			} else {
				$clean_requirement['description'] = '';
			}

			$clean_requirements[] = $clean_requirement;
		}

		return $clean_requirements;
	}
}
