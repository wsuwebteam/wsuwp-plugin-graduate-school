<?php
/**
 * Deadlines that mirror Liaison CAS, one set per term, with campus differences.
 *
 * Stored in gsdp_deadline_terms:
 *
 *     array(
 *         'terms'     => array(
 *             'Fall' => array(
 *                 'program'  => '04-15',      // CAS Default Deadline (MM-DD). Required when show is program;
 *                                             // optional for priority (priority date alone) and rolling (no closing date).
 *                 'show'     => 'priority',   // program | priority | rolling (CAS "Display Deadline as").
 *                 'priority' => '01-10',      // Only when show is priority.
 *                 'international' => '12-15', // Optional separate deadline for international applicants (term level).
 *                 'campuses' => array(        // Only campuses that differ.
 *                     'Tri-Cities' => array( 'mode' => 'closed' ),
 *                     'Vancouver'  => array( 'mode' => 'dates', 'program' => '04-15', 'show' => 'program' ),
 *                 ),
 *             ),
 *         ),
 *         'none'      => false,           // True: the program shows no deadlines (for example, an internal 4+1).
 *         'confirmed' => '2026-11-20',    // Set by the WordPress layer when the deadlines change.
 *         'source'    => 'editor',        // editor or cas-import.
 *         'by'        => 'username',
 *     )
 *
 * A term that is not in 'terms' is not shown. No years are stored: factsheets describe the usual yearly pattern.
 *
 * This file does not call WordPress. Tests load it directly.
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_Deadlines {

	const TERMS = array( 'Fall', 'Spring', 'Summer' );

	const SHOW = array( 'program', 'priority', 'rolling' );

	const CAMPUSES = array( 'Pullman', 'Spokane', 'Tri-Cities', 'Vancouver', 'Everett', 'Global Campus (online)' );

	/**
	 * CAS program code: campus letter, academic plan number, subplan. For example P8045_0005.
	 */
	const CODE_PATTERN = '/^[PSTVED][0-9]{4}_[0-9]{4}$/';

	/**
	 * Month and day as MM-DD, or '' when both are blank, or null when partial or impossible.
	 *
	 * @param mixed $month Month name or number.
	 * @param mixed $day   Day number.
	 * @return string|null
	 */
	public static function md( $month, $day ) {
		$month = is_string( $month ) ? trim( $month ) : $month;
		$day   = is_string( $day ) ? trim( $day ) : $day;
		$blank_month = ( null === $month || '' === $month || 0 === $month || '0' === $month );
		$blank_day   = ( null === $day || '' === $day || 0 === $day || '0' === $day );
		if ( $blank_month && $blank_day ) {
			return '';
		}
		if ( $blank_month || $blank_day ) {
			return null;
		}
		$number = 0;
		if ( is_numeric( $month ) ) {
			$number = (int) $month;
		} else {
			foreach ( WSUWP_Factsheet_Format::months() as $index => $label ) {
				if ( strtolower( $label ) === strtolower( (string) $month ) ) {
					$number = $index;
				}
			}
		}
		if ( ! is_numeric( $day ) ) {
			return null;
		}
		$day = (int) $day;
		if ( $number < 1 || $number > 12 || $day < 1 || $day > WSUWP_Factsheet_Format::days_in_month( $number ) ) {
			return null;
		}
		return sprintf( '%02d-%02d', $number, $day );
	}

	/**
	 * Validate an MM-DD string. Returns it, '' for blank, or null when invalid.
	 *
	 * @param mixed $value Value.
	 * @return string|null
	 */
	public static function clean_md( $value ) {
		if ( null === $value || '' === $value ) {
			return '';
		}
		if ( ! is_string( $value ) || ! preg_match( '/^([0-9]{2})-([0-9]{2})$/', $value, $parts ) ) {
			return null;
		}
		return self::md( (int) $parts[1], (int) $parts[2] );
	}

	/**
	 * "04-15" to "April 15".
	 *
	 * @param string $md MM-DD.
	 * @return string
	 */
	public static function md_display( $md ) {
		if ( ! is_string( $md ) || ! preg_match( '/^([0-9]{2})-([0-9]{2})$/', $md, $parts ) ) {
			return '';
		}
		$months = WSUWP_Factsheet_Format::months();
		$month  = (int) $parts[1];
		return isset( $months[ $month ] ) ? $months[ $month ] . ' ' . (int) $parts[2] : '';
	}

	/**
	 * Month number and day from MM-DD, for filling the editor selects.
	 *
	 * @param string $md MM-DD.
	 * @return array array( month, day ), zeros when blank.
	 */
	public static function md_parts( $md ) {
		if ( is_string( $md ) && preg_match( '/^([0-9]{2})-([0-9]{2})$/', $md, $parts ) ) {
			return array( (int) $parts[1], (int) $parts[2] );
		}
		return array( 0, 0 );
	}

	/**
	 * Whether stored meta is the new structure.
	 *
	 * @param mixed $value Stored gsdp_deadline_terms.
	 * @return bool
	 */
	public static function is_structure( $value ) {
		return is_array( $value ) && isset( $value['terms'] ) && is_array( $value['terms'] );
	}

	/**
	 * Read one date from input: either an MM-DD key or month/day keys.
	 *
	 * @param array  $input Input.
	 * @param string $name  program or priority.
	 * @return string|null
	 */
	private static function read_date( $input, $name ) {
		if ( array_key_exists( $name, $input ) ) {
			return self::clean_md( $input[ $name ] );
		}
		$month = isset( $input[ $name . '_month' ] ) ? $input[ $name . '_month' ] : '';
		$day   = isset( $input[ $name . '_day' ] ) ? $input[ $name . '_day' ] : '';
		return self::md( $month, $day );
	}

	/**
	 * Validate one set of dates (a term or a campus difference).
	 *
	 * @param array  $input   Input.
	 * @param string $where   Words for messages, for example "Fall" or "Fall at Tri-Cities".
	 * @param string $id      Editor ID prefix for links from the error summary.
	 * @param array  $errors  Collected errors.
	 * @param bool   $require Dates required (campus differences): a blank set is an error, not an omitted term.
	 * @return array|null Clean dates, or null when blank or invalid.
	 */
	private static function read_dates( $input, $where, $id, &$errors, $require ) {
		$program       = self::read_date( $input, 'program' );
		$show          = isset( $input['show'] ) && in_array( $input['show'], self::SHOW, true ) ? $input['show'] : 'program';
		$priority      = 'priority' === $show ? self::read_date( $input, 'priority' ) : '';
		$international = self::read_date( $input, 'international' );

		if ( null === $program ) {
			$errors[] = array(
				'text'   => 'Choose both a month and a real day for the ' . $where . ' program deadline.',
				'target' => $id . '-program-month',
			);
			return null;
		}
		if ( null === $priority ) {
			$errors[] = array(
				'text'   => 'Choose both a month and a real day for the ' . $where . ' priority deadline.',
				'target' => $id . '-priority-month',
			);
			return null;
		}
		if ( null === $international ) {
			$errors[] = array(
				'text'   => 'Choose both a month and a real day for the ' . $where . ' international applicant deadline.',
				'target' => $id . '-international-month',
			);
			return null;
		}
		$has_extra = '' !== $international;

		if ( 'priority' === $show && '' === $priority ) {
			if ( '' === $program && ! $require && ! $has_extra ) {
				return null; // Blank term.
			}
			$errors[] = array(
				'text'   => 'Choose the ' . $where . ' priority deadline, or choose another option under "Students see".',
				'target' => $id . '-priority-month',
			);
			return null;
		}
		if ( 'program' === $show && '' === $program ) {
			if ( $require || $has_extra ) {
				$errors[] = array(
					'text'   => 'Choose the ' . $where . ' program deadline (the CAS Default Deadline)' . ( $require ? '.' : ', or clear the ' . $where . ' dates.' ),
					'target' => $id . '-program-month',
				);
			}
			return null;
		}
		// Rolling admission needs no date: the program deadline, when given, is when applications close.
		// A priority deadline may stand alone: the program deadline is then optional.
		$clean = array(
			'program' => $program,
			'show'    => $show,
		);
		if ( 'priority' === $show ) {
			if ( $priority === $program ) {
				$clean['show'] = 'program';
			} else {
				$clean['priority'] = $priority;
			}
		}
		if ( $has_extra ) {
			$clean['international'] = $international;
		}
		return $clean;
	}

	/**
	 * Normalize editor or API input into the stored structure.
	 *
	 * @param mixed      $input    Input with 'terms' (and optionally 'none').
	 * @param array|null $campuses The factsheet's campuses (Yes). Null skips the campus checks (used when re-saving stored values).
	 * @return array array( 'value' => structure, 'errors' => list of array( text, target ) )
	 */
	public static function normalize( $input, $campuses = null ) {
		$errors = array();
		$value  = array(
			'terms' => array(),
			'none'  => false,
		);
		if ( ! is_array( $input ) ) {
			return array(
				'value'  => $value,
				'errors' => $errors,
			);
		}
		if ( ! empty( $input['none'] ) && '0' !== $input['none'] ) {
			$value['none'] = true;
			return array(
				'value'  => $value,
				'errors' => $errors,
			);
		}
		$terms = isset( $input['terms'] ) && is_array( $input['terms'] ) ? $input['terms'] : array();
		foreach ( self::TERMS as $term ) {
			if ( ! isset( $terms[ $term ] ) || ! is_array( $terms[ $term ] ) ) {
				continue;
			}
			$row   = $terms[ $term ];
			$slug  = 'gsdp-dl-' . strtolower( $term );
			$before = count( $errors );
			$dates  = self::read_dates( $row, $term, $slug, $errors, false );
			$rows   = isset( $row['campuses'] ) && is_array( $row['campuses'] ) ? $row['campuses'] : array();
			if ( null === $dates ) {
				if ( count( $errors ) === $before && self::campus_rows_have_content( $rows ) ) {
					$errors[] = array(
						'text'   => 'Choose the ' . $term . ' deadlines before adding campus differences, or remove them.',
						'target' => $slug . '-program-month',
					);
				}
				continue;
			}
			$differences = self::read_campuses( $rows, $term, $slug, $dates, $campuses, $errors );
			if ( $differences ) {
				$dates['campuses'] = $differences;
			}
			$value['terms'][ $term ] = $dates;
		}
		return array(
			'value'  => $value,
			'errors' => $errors,
		);
	}

	/**
	 * Whether posted campus rows hold anything.
	 *
	 * @param array $rows Rows.
	 * @return bool
	 */
	private static function campus_rows_have_content( $rows ) {
		foreach ( $rows as $key => $row ) {
			$campus = is_string( $key ) && ! is_numeric( $key ) ? $key : ( is_array( $row ) && isset( $row['campus'] ) ? $row['campus'] : '' );
			if ( '' !== trim( (string) $campus ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Campus differences for a term. Accepts editor rows (list with 'campus') or API maps (keyed by campus).
	 *
	 * @param array      $rows     Rows.
	 * @param string     $term     Term.
	 * @param string     $slug     ID prefix.
	 * @param array      $base     The term's dates.
	 * @param array|null $campuses Factsheet campuses, or null to skip the check.
	 * @param array      $errors   Collected errors.
	 * @return array
	 */
	private static function read_campuses( $rows, $term, $slug, $base, $campuses, &$errors ) {
		$out = array();
		foreach ( $rows as $key => $row ) {
			if ( ! is_array( $row ) ) {
				$row = array();
			}
			$campus = is_string( $key ) && ! is_numeric( $key ) ? $key : ( isset( $row['campus'] ) ? trim( (string) $row['campus'] ) : '' );
			$id     = $slug . '-c' . ( is_numeric( $key ) ? (int) $key : self::slug( $campus ) );
			if ( '' === $campus ) {
				continue;
			}
			if ( ! in_array( $campus, self::CAMPUSES, true ) ) {
				$errors[] = array(
					'text'   => '"' . $campus . '" is not a WSU campus name.',
					'target' => $id . '-campus',
				);
				continue;
			}
			if ( is_array( $campuses ) && ! in_array( $campus, $campuses, true ) ) {
				$errors[] = array(
					'text'   => $campus . ' is not one of this program\'s campuses. Remove that ' . $term . ' campus difference.',
					'target' => $id . '-campus',
				);
				continue;
			}
			if ( isset( $out[ $campus ] ) ) {
				$errors[] = array(
					'text'   => $campus . ' is listed twice for ' . $term . '. Keep one.',
					'target' => $id . '-campus',
				);
				continue;
			}
			$mode = isset( $row['mode'] ) && 'closed' === $row['mode'] ? 'closed' : 'dates';
			if ( 'closed' === $mode ) {
				$out[ $campus ] = array( 'mode' => 'closed' );
				continue;
			}
			$dates = self::read_dates( $row, $term . ' at ' . $campus, $id, $errors, true );
			if ( null === $dates ) {
				continue;
			}
			if ( self::same_dates( $dates, $base ) ) {
				continue; // No real difference.
			}
			$out[ $campus ] = array( 'mode' => 'dates' ) + $dates;
		}
		if ( is_array( $campuses ) && count( $campuses ) > 0 ) {
			$closed = 0;
			foreach ( $campuses as $campus ) {
				if ( isset( $out[ $campus ] ) && 'closed' === $out[ $campus ]['mode'] ) {
					$closed++;
				}
			}
			if ( $closed === count( $campuses ) ) {
				$errors[] = array(
					'text'   => 'Every campus is marked as not admitting students in ' . $term . '. Clear the ' . $term . ' program deadline instead.',
					'target' => $slug . '-program-month',
				);
			}
		}
		return $out;
	}

	/**
	 * Same program, display, and priority.
	 *
	 * @param array $a Dates.
	 * @param array $b Dates.
	 * @return bool
	 */
	private static function same_dates( $a, $b ) {
		return $a['program'] === $b['program']
			&& $a['show'] === $b['show']
			&& ( isset( $a['priority'] ) ? $a['priority'] : '' ) === ( isset( $b['priority'] ) ? $b['priority'] : '' );
	}

	/**
	 * Public lines for one set of dates.
	 *
	 * @param array $dates Dates.
	 * @return array List of array( label, value ).
	 */
	public static function parts( $dates, $international = null ) {
		$program       = isset( $dates['program'] ) ? self::md_display( $dates['program'] ) : '';
		$international = null === $international ? ( isset( $dates['international'] ) ? $dates['international'] : '' ) : $international;
		$parts         = array();
		if ( 'rolling' === $dates['show'] ) {
			$parts[] = array(
				'label'  => '',
				'value'  => 'Rolling admission',
				'policy' => true,   // A policy, not a date: styled like text, not like a date.
			);
			if ( '' !== $program ) {
				$parts[] = array(
					'label' => 'Applications close',
					'value' => $program,
					'colon' => false,   // "Applications close September 1" reads as a sentence.
				);
			}
		} else {
			if ( 'priority' === $dates['show'] && ! empty( $dates['priority'] ) ) {
				$parts[] = array(
					'label' => 'Priority deadline',
					'value' => self::md_display( $dates['priority'] ),
				);
			}
			if ( '' !== $program ) {
				$parts[] = array(
					'label' => 'Program deadline',
					'value' => $program,
				);
			}
		}
		if ( is_string( $international ) && '' !== $international ) {
			$parts[] = array(
				'label' => 'International applicant deadline',
				'value' => self::md_display( $international ),
			);
		}
		return $parts;
	}

	/**
	 * Whether a stored term shows anything: a program deadline, a priority deadline, or rolling admission.
	 *
	 * @param array $dates Stored term.
	 * @return bool
	 */
	public static function term_has_dates( $dates ) {
		if ( ! is_array( $dates ) || ! isset( $dates['show'] ) ) {
			return false;
		}
		return ! empty( $dates['program'] ) || 'rolling' === $dates['show'] || ( 'priority' === $dates['show'] && ! empty( $dates['priority'] ) );
	}

	/**
	 * Short campus name for public text.
	 *
	 * @param string $campus Campus.
	 * @return string
	 */
	public static function campus_label( $campus ) {
		return 'Global Campus (online)' === $campus ? 'Global Campus' : $campus;
	}

	/**
	 * Group terms for the public page.
	 *
	 * @param array $structure Stored structure.
	 * @param array $campuses  The factsheet's campuses (Yes), in display order.
	 * @return array List of array( terms, label, blocks => list of array( campuses, parts ) ).
	 */
	public static function public_groups( $structure, $campuses ) {
		if ( ! self::is_structure( $structure ) || ! empty( $structure['none'] ) ) {
			return array();
		}
		$campuses = array_values( array_filter( (array) $campuses, 'is_string' ) );
		$items    = array();
		foreach ( self::TERMS as $term ) {
			if ( empty( $structure['terms'][ $term ] ) || ! self::term_has_dates( $structure['terms'][ $term ] ) ) {
				continue;
			}
			$base        = $structure['terms'][ $term ];
			$differences = isset( $base['campuses'] ) && is_array( $base['campuses'] ) ? $base['campuses'] : array();
			$only        = '';
			$blocks      = array();

			if ( count( $campuses ) < 2 ) {
				$blocks[] = array(
					'campuses' => '',
					'parts'    => self::parts( $base ),
				);
			} else {
				$variants = array();
				foreach ( $campuses as $campus ) {
					$difference = isset( $differences[ $campus ] ) ? $differences[ $campus ] : null;
					if ( $difference && 'closed' === $difference['mode'] ) {
						continue;
					}
					$dates = ( $difference && 'dates' === $difference['mode'] ) ? $difference : $base;
					$parts = self::parts( $dates, isset( $base['international'] ) ? $base['international'] : '' );
					$key   = self::key( $parts );
					if ( ! isset( $variants[ $key ] ) ) {
						$variants[ $key ] = array(
							'campuses' => array(),
							'parts'    => $parts,
						);
					}
					$variants[ $key ]['campuses'][] = self::campus_label( $campus );
				}
				if ( empty( $variants ) ) {
					continue;
				}
				$admitting = 0;
				foreach ( $variants as $variant ) {
					$admitting += count( $variant['campuses'] );
				}
				if ( 1 === count( $variants ) ) {
					$variant = reset( $variants );
					if ( $admitting < count( $campuses ) ) {
						$only = 1 === $admitting ? $variant['campuses'][0] . ' only' : self::join_words( $variant['campuses'] ) . ' only';
					}
					$blocks[] = array(
						'campuses' => '',
						'parts'    => $variant['parts'],
					);
				} else {
					foreach ( $variants as $variant ) {
						$blocks[] = array(
							'campuses' => self::join_words( $variant['campuses'] ),
							'parts'    => $variant['parts'],
						);
					}
				}
			}
			$items[] = array(
				'term'   => $term,
				'only'   => $only,
				'blocks' => $blocks,
				'key'    => self::key( array( $only, $blocks ) ),
			);
		}

		$groups = array();
		foreach ( $items as $item ) {
			$merged = false;
			foreach ( $groups as $index => $group ) {
				if ( $group['key'] === $item['key'] ) {
					$groups[ $index ]['terms'][] = $item['term'];
					$merged                      = true;
					break;
				}
			}
			if ( ! $merged ) {
				$groups[] = array(
					'terms'  => array( $item['term'] ),
					'only'   => $item['only'],
					'blocks' => $item['blocks'],
					'key'    => $item['key'],
				);
			}
		}
		$public = array();
		foreach ( $groups as $group ) {
			$public[] = array(
				'terms'  => $group['terms'],
				'label'  => WSUWP_Factsheet_Format::join_terms( $group['terms'] ) . ( '' !== $group['only'] ? ' (' . $group['only'] . ')' : '' ),
				'blocks' => $group['blocks'],
			);
		}
		return self::rolling_summary( $public );
	}

	/**
	 * When every term is rolling and no campus differs, say "Rolling admission" once and list the closing dates:
	 *
	 *     Rolling admission
	 *     Applications close:
	 *       Fall     September 1
	 *       Spring   January 15
	 *
	 * Returns one group with 'summary' => 'rolling' and 'rows', or the groups unchanged.
	 *
	 * @param array $groups Public groups.
	 * @return array
	 */
	private static function rolling_summary( $groups ) {
		if ( count( $groups ) < 2 ) {
			return $groups; // One term already reads cleanly.
		}
		$rows  = array();
		$terms = array();
		foreach ( $groups as $group ) {
			if ( 1 !== count( $group['blocks'] ) || '' !== $group['blocks'][0]['campuses'] ) {
				return $groups;
			}
			$parts = $group['blocks'][0]['parts'];
			// Only a real closing date may be summarized under "Applications close" (not, for example, an international date).
			if ( 2 !== count( $parts ) || empty( $parts[0]['policy'] ) || 'Applications close' !== $parts[1]['label'] ) {
				return $groups;
			}
			$rows[] = array(
				'term'  => $group['label'],
				'value' => $parts[1]['value'],
			);
			$terms  = array_merge( $terms, $group['terms'] );
		}
		return array(
			array(
				'summary' => 'rolling',
				'terms'   => $terms,
				'label'   => 'Rolling admission',
				'heading' => 'Applications close',
				'rows'    => $rows,
				'blocks'  => array(),
			),
		);
	}

	/**
	 * Old deadlines (gsdp_deadlines and gsdp_deadlines_prog) in the same shape as public_groups().
	 *
	 * @param array $priority_rows    gsdp_deadlines.
	 * @param array $application_rows gsdp_deadlines_prog.
	 * @return array
	 */
	public static function legacy_groups( $priority_rows, $application_rows ) {
		$out = array();
		foreach ( WSUWP_Factsheet_Format::group_deadlines( $priority_rows, $application_rows ) as $group ) {
			// Same words as the new deadlines. Stored values are not changed.
			foreach ( $group['parts'] as $index => $part ) {
				if ( 'Application deadline' === $part['label'] ) {
					$group['parts'][ $index ]['label'] = 'Program deadline';
				}
				if ( '' === $part['label'] && 'Rolling admission' === $part['value'] ) {
					$group['parts'][ $index ]['policy'] = true;
				}
			}
			$out[] = array(
				'terms'     => $group['terms'],
				'label'     => $group['label'],
				'same_line' => ! empty( $group['same_line'] ),
				'blocks'    => array(
					array(
						'campuses' => '',
						'parts'    => $group['parts'],
					),
				),
			);
		}
		return $out;
	}

	/**
	 * The deadlines a visitor sees.
	 *
	 * @param mixed  $structure        gsdp_deadline_terms.
	 * @param array  $priority_rows    gsdp_deadlines.
	 * @param array  $application_rows gsdp_deadlines_prog.
	 * @param array  $campuses         Campuses (Yes).
	 * @param string $accepting_state  yes, no, accelerated, or current-students.
	 * @return array
	 */
	public static function for_display( $structure, $priority_rows, $application_rows, $campuses, $accepting_state ) {
		if ( 'no' === $accepting_state || 'current-students' === $accepting_state ) {
			return array();
		}
		if ( self::is_structure( $structure ) ) {
			return self::public_groups( $structure, $campuses );
		}
		return self::legacy_groups( $priority_rows, $application_rows );
	}

	/**
	 * Review state for staff: confirmed, needs-review (old values only), or none.
	 *
	 * @param mixed $structure        gsdp_deadline_terms.
	 * @param array $priority_rows    gsdp_deadlines.
	 * @param array $application_rows gsdp_deadlines_prog.
	 * @return string
	 */
	public static function review_state( $structure, $priority_rows, $application_rows ) {
		if ( self::is_structure( $structure ) ) {
			return 'confirmed';
		}
		return empty( self::legacy_groups( $priority_rows, $application_rows ) ) ? 'none' : 'needs-review';
	}

	/**
	 * Clean a list of CAS program codes. Accepts a comma or space separated string or a list.
	 *
	 * @param mixed $input Codes.
	 * @param array $bad   Filled with codes that do not match the pattern.
	 * @return array Unique, upper-case, sorted codes.
	 */
	public static function clean_codes( $input, &$bad = array() ) {
		$bad   = array();
		$items = is_array( $input ) ? $input : preg_split( '/[\s,;]+/', (string) $input );
		$codes = array();
		foreach ( $items as $item ) {
			$code = strtoupper( trim( (string) $item ) );
			if ( '' === $code ) {
				continue;
			}
			if ( ! preg_match( self::CODE_PATTERN, $code ) ) {
				$bad[] = $code;
				continue;
			}
			$codes[ $code ] = true;
		}
		$codes = array_keys( $codes );
		sort( $codes );
		return $codes;
	}

	/**
	 * Join words: "A", "A and B", "A, B, and C".
	 *
	 * @param array $words Words.
	 * @return string
	 */
	public static function join_words( $words ) {
		return WSUWP_Factsheet_Format::join_terms( array_values( $words ) );
	}

	/**
	 * Stable string key for comparing arrays.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function key( $value ) {
		return (string) json_encode( $value );
	}

	/**
	 * Lower-case letters and digits with hyphens, for element IDs.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function slug( $text ) {
		return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $text ) ), '-' );
	}
}

