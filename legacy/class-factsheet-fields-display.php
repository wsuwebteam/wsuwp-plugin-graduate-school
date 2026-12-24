<?php
/**
 * Renders factsheet meta box field HTML (primary and secondary).
 *
 * Used by the factsheet edit screen; receives meta config and calls
 * display_*_meta_field per field. Groups (fieldsets) are rendered by
 * WSUWP_Graduate_Degree_Programs::display_factsheet_primary_meta_box().
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_Fields_Display {

	/**
	 * Help text shown under specific fields.
	 *
	 * @var array
	 */
	private static $help = array(
		'gsdp_degree_shortname'             => 'The short name shown under the program heading on the degrees list.',
		'gsdp_degree_url'                   => 'Include the full address, starting with https://. Leave blank if there is no page yet.',
		'gsdp_program_handbook_url'         => 'Include the full address, starting with https://. Leave blank if there is no page yet.',
		'gsdp_student_learning_outcome_url' => 'Include the full address, starting with https://. Leave blank if there is no page yet.',
		'gsdp_application_url'              => 'For current-student-only certificates, enter the instructions for adding the certificate, or leave blank to show a contact link. Standard Apply Now buttons use this site\'s /apply/ page. Previously saved addresses are preserved.',
		'gsdp_global_URL'                   => 'Shown only when Global Campus is Yes. Include the full address, starting with https://.',
	);

	/**
	 * Outputs one field. Grouping is handled by the caller.
	 *
	 * @param array  $meta Field config.
	 * @param array  $data Registered meta.
	 * @param string $key  Meta key.
	 */
	public static function output_meta_box_html( $meta, $data, $key ) {
		echo '<div class="factsheet-primary-input factsheet-' . esc_attr( $meta['type'] ) . '" data-gsdp-field="' . esc_attr( $key ) . '">';
		if ( isset( $meta['meta_field_callback'] ) && is_callable( $meta['meta_field_callback'] ) ) {
			call_user_func( $meta['meta_field_callback'], $meta, $key, $data );
		}
		echo '</div>';
	}

	/**
	 * Rejected values from the last save, keyed by meta key.
	 *
	 * @return array
	 */
	public static function rejected_values() {
		$post_id = get_the_ID();
		$notice  = get_transient( 'gsdp_save_' . get_current_user_id() . '_' . $post_id );
		if ( is_array( $notice ) && isset( $notice['rejected'] ) && is_array( $notice['rejected'] ) ) {
			return $notice['rejected'];
		}
		return array();
	}

	/**
	 * Build an aria-describedby attribute from help and error IDs.
	 *
	 * @param array $ids IDs, empty ones ignored.
	 * @return string
	 */
	private static function described_by( $ids ) {
		$ids = array_filter( $ids );
		if ( empty( $ids ) ) {
			return '';
		}
		return ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"';
	}

	/**
	 * Single-line text and URL fields.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_string_meta_field( $meta, $key, $data ) {
		$value    = $data[ $key ][0];
		$rejected = self::rejected_values();
		$invalid  = false;
		if ( isset( $rejected[ $key ] ) && is_string( $rejected[ $key ] ) ) {
			$value   = $rejected[ $key ];
			$invalid = true;
		}
		$is_url  = ( false !== stripos( $key, 'url' ) );
		$help    = isset( self::$help[ $key ] ) ? self::$help[ $key ] : '';
		$help_id = '' !== $help ? $key . '-help' : '';
		$err_id  = $invalid ? $key . '-error' : '';
		echo '<label class="gsdp-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $meta['description'] ) . '</label>';
		echo '<input type="text" class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '"'
			. ( $is_url ? ' data-gsdp-check="url" inputmode="url" spellcheck="false" autocomplete="url"' : '' )
			. ( $invalid ? ' aria-invalid="true"' : '' )
			. self::described_by( array( $help_id, $err_id ) ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $invalid ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $err_id ) . '">Not saved. Enter a full address that starts with https:// (or http://). The previous address is still stored.</p>';
		}
		if ( '' !== $help ) {
			echo '<p class="description" id="' . esc_attr( $help_id ) . '">' . esc_html( $help ) . '</p>';
		}
	}

	/**
	 * Whole-number fields.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_int_meta_field( $meta, $key, $data ) {
		$value    = $data[ $key ][0];
		$rejected = self::rejected_values();
		$invalid  = false;
		if ( isset( $rejected[ $key ] ) ) {
			$value   = $rejected[ $key ];
			$invalid = true;
		}
		$err_id = $invalid ? $key . '-error' : '';
		echo '<label class="gsdp-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $meta['description'] ) . '</label>';
		echo '<input type="text" inputmode="numeric" class="small-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '" data-gsdp-check="count"'
			. ( $invalid ? ' aria-invalid="true"' : '' )
			. self::described_by( array( $err_id ) ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $invalid ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $err_id ) . '">Not saved. Enter a whole number, 0 or greater.</p>';
		}
	}

	/**
	 * Yes/No select (Include in programs list).
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_bool_meta_field( $meta, $key, $data ) {
		echo '<label class="gsdp-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $meta['description'] ) . '</label>';
		echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" aria-describedby="' . esc_attr( $key ) . '-help">';
		echo '<option value="0" ' . selected( 0, absint( $data[ $key ][0] ), false ) . '>No</option>';
		echo '<option value="1" ' . selected( 1, absint( $data[ $key ][0] ), false ) . '>Yes</option>';
		echo '</select>';
		echo '<p class="description" id="' . esc_attr( $key ) . '-help">Yes lists this factsheet on the degrees page.</p>';
	}

	/**
	 * Rich-text block (TinyMCE) with paste cleanup.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_textarea_meta_field( $meta, $key, $data ) {
		$content = $data[ $key ][0];
		if ( ! is_string( $content ) ) {
			$content = '';
		}
		echo '<label class="gsdp-field-label gsdp-textarea-label" for="' . esc_attr( $key ) . '">' . esc_html( $meta['description'] ) . '</label>';
		$editor_css = '';
		if ( class_exists( 'WSUWP\\Plugin\\Graduate\\Plugin' ) ) {
			$editor_css = \WSUWP\Plugin\Graduate\Plugin::get( 'url' ) . '/css/factsheet-editor-content.css?ver=' . rawurlencode( WSUWPPLUGINGRADUATEVERSION );
		}
		$tags = 'p,br,strong/b,em/i,ul,ol,li,h3,a[href|target],table,caption,thead,tbody,tfoot,tr,th[scope|colspan|rowspan],td[colspan|rowspan]';
		wp_editor(
			$content,
			$key,
			array(
				'textarea_rows' => 12,
				'media_buttons' => false,
				'teeny'         => false,
				'quicktags'     => current_user_can( 'manage_options' ),
				'tinymce'       => array(
					'toolbar1'                      => 'formatselect,bold,italic,bullist,numlist,link,unlink,pastetext,undo,redo',
					'toolbar2'                      => '',
					'block_formats'                 => 'Paragraph=p;Subheading=h3',
					'plugins'                       => 'paste,lists,link,wordpress,wplink,wpautoresize,tabfocus',
					'paste_word_valid_elements'     => 'p,br,strong,em,b,i,ul,ol,li,h1,h2,h3,h4,h5,h6,a[href|target],table,caption,thead,tbody,tfoot,tr,th,td',
					'paste_retain_style_properties' => 'none',
					'paste_convert_word_fake_lists' => true,
					'paste_data_images'             => false,
					'valid_elements'                => $tags,
					'valid_styles'                  => array(),
					'content_css'                   => $editor_css,
				),
			)
		);
		echo '<p class="description">You can paste from Word. Formatting is cleaned up when you save. Use Subheading for a title inside this section.</p>';
	}

	/**
	 * Application status is separate from the administrator-owned certificate audience.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_accepting_meta_field( $meta, $key, $data ) {
		unset( $meta );
		$raw     = $data[ $key ][0];
		$missing = ( false === $raw || null === $raw || '' === $raw );
		$state   = WSUWP_Factsheet_Format::accepting_state( $raw, $missing );
		if ( 'invalid' === $state ) {
			$state = 'yes';
		}
		$values   = WSUWP_Factsheet_Format::accepting_values();
		$selected = isset( $values[ $state ] ) ? (string) $values[ $state ] : '1';
		$rejected = self::rejected_values();
		$invalid  = isset( $rejected[ $key ] );
		$audience = WSUWP_Factsheet_Data::get_certificate_admission( get_the_ID() );
		$choices  = array(
			'1' => array(
				'label' => 'Yes',
				'text'  => WSUWP_Factsheet_Format::accepting_public_text( WSUWP_Factsheet_Format::public_accepting_state( 'yes', $audience ) ),
			),
			'0' => array(
				'label' => 'No',
				'text'  => WSUWP_Factsheet_Format::accepting_public_text( 'no' ),
			),
			'2' => array(
				'label' => '4+1',
				'text'  => WSUWP_Factsheet_Format::accepting_public_text( 'accelerated' ),
			),
		);
		echo '<fieldset class="gsdp-accepting"' . ( $invalid ? ' aria-describedby="' . esc_attr( $key ) . '-error"' : '' ) . '>';
		echo '<legend class="gsdp-field-label">Accepting applications</legend>';
		echo '<div class="gsdp-choice-cards">';
		foreach ( $choices as $value => $choice ) {
			$id = $key . '-' . $value;
			echo '<label class="gsdp-choice" for="' . esc_attr( $id ) . '">';
			echo '<input type="radio" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $value ) . '" ' . checked( $selected, (string) $value, false ) . ' data-gsdp-student="' . esc_attr( $choice['text'] ) . '" />';
			echo '<span class="gsdp-choice-text"><strong>' . esc_html( $choice['label'] ) . '</strong><span>' . esc_html( $choice['text'] ) . '</span></span>';
			echo '</label>';
		}
		echo '</div>';
		$current = WSUWP_Factsheet_Format::accepting_public_text( WSUWP_Factsheet_Format::public_accepting_state( WSUWP_Factsheet_Format::accepting_state( $selected ), $audience ) );
		echo '<p class="description">Choose No when applications are closed for the current admission cycle, for example after the CAS deadline. If a program has paused admission, the Graduate School turns off Include in programs list instead.</p>';
		echo '<p class="gsdp-preview" id="gsdp-students-will-see" aria-live="polite"><span class="gsdp-preview-label">Students will see:</span> <span id="gsdp-students-will-see-text">' . esc_html( $current ) . '</span></p>';
		if ( $invalid ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $key ) . '-error">Not saved. Choose Yes, No, or 4+1.</p>';
		}
		echo '</fieldset>';
	}

	public static function display_certificate_admission_meta_field( $meta, $key, $data ) {
		unset( $meta, $data );
		$selected = WSUWP_Factsheet_Data::get_certificate_admission( get_the_ID() );
		$rejected = self::rejected_values();
		$invalid = isset( $rejected[ $key ] );
		echo '<fieldset tabindex="-1" id="' . esc_attr( $key ) . '"' . ( $invalid ? ' aria-invalid="true" aria-describedby="gsdp-certificate-admission-help ' . esc_attr( $key ) . '-error"' : ' aria-describedby="gsdp-certificate-admission-help"' ) . '>';
		echo '<legend class="gsdp-field-label">Certificate admission</legend>';
		// An empty stored value is treated as "direct" but was never chosen. Say so, so it gets reviewed.
		if ( ! $invalid && WSUWP_Factsheet_Data::is_certificate( get_the_ID() ) && '' === (string) get_post_meta( get_the_ID(), 'gsdp_certificate_admission', true ) && 'direct' === $selected ) {
			echo '<p class="gsdp-certificate-admission-unset notice notice-warning inline"><strong>Not chosen yet.</strong> Until an option is saved, this certificate is treated as "' . esc_html( WSUWP_Factsheet_Format::certificate_admission_label( 'direct' ) ) . '". Choose the correct option and select Update.</p>';
		}
		echo '<div class="gsdp-choice-cards">';
		foreach ( array( 'direct' => 'When applications are open, students use the standard Apply Now button and application page.', 'current-students' => 'Students must already be enrolled in a WSU graduate program to add this certificate.' ) as $value => $help ) {
			$id = $key . '-' . $value;
			echo '<label class="gsdp-choice" for="' . esc_attr( $id ) . '"><input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" ' . checked( $selected, $value, false ) . ' /><span class="gsdp-choice-text"><strong>' . esc_html( WSUWP_Factsheet_Format::certificate_admission_label( $value ) ) . '</strong><span>' . esc_html( $help ) . '</span></span></label>';
		}
		echo '</div><p class="description" id="gsdp-certificate-admission-help">Set by the Graduate School. This controls the eligibility message and degree-finder filters. Use Accepting applications separately to open or close admission. For current-student certificates, use Application URL for instructions on adding the certificate; leave it blank to show a contact link.</p>';
		if ( $invalid ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $key ) . '-error">Certificate admission was not changed. Choose one of the two options.</p>';
		}
		echo '</fieldset>';
	}

	/**
	 * The old deadline fields (gsdp_deadlines, gsdp_deadlines_prog) are no longer edited on screen.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_deadlines_prog_meta_field( $meta, $key, $data ) {
		unset( $meta, $key, $data );
	}

	/**
	 * Deadlines, one card per term, mirroring CAS (Default Deadline and Display Deadline).
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_deadline_terms_meta_field( $meta, $key, $data ) {
		unset( $meta, $data );
		$post_id   = get_the_ID();
		$structure = WSUWP_Factsheet_Deadlines_WP::get( $post_id );
		$campuses  = WSUWP_Factsheet_Deadlines_WP::campuses( $post_id );
		$rejected  = self::rejected_values();
		$errors    = array();
		if ( isset( $rejected[ $key ] ) && is_array( $rejected[ $key ] ) ) {
			$form = $rejected[ $key ];
			foreach ( WSUWP_Factsheet_Deadlines::normalize( $form, $campuses )['errors'] as $error ) {
				if ( ! isset( $errors[ $error['target'] ] ) ) {
					$errors[ $error['target'] ] = $error['text'];
				}
			}
		} else {
			$form = self::deadline_form_values( $structure );
		}
		$none = ! empty( $form['none'] ) && '0' !== $form['none'];

		echo '<input type="hidden" name="' . esc_attr( $key ) . '[present]" value="1" />';
		echo '<p class="description gsdp-dl-intro">Enter the same dates as the program\'s Liaison CAS applications. Leave a term blank if the program doesn\'t admit students then. Dates repeat every year, so there is no year.</p>';

		if ( ! $structure ) {
			list( $priority_rows, $program_rows ) = WSUWP_Factsheet_Deadlines_WP::legacy_rows( $post_id );
			$old = WSUWP_Factsheet_Deadlines::legacy_groups( $priority_rows, $program_rows );
			if ( ! empty( $old ) ) {
				echo '<div class="gsdp-dl-old" role="note">';
				echo '<p class="gsdp-dl-old-title"><strong>The public page shows the older deadlines below</strong> until you enter deadlines here and select Update.</p><ul>';
				foreach ( $old as $group ) {
					$lines = array();
					foreach ( $group['blocks'][0]['parts'] as $part ) {
						$lines[] = ( '' !== $part['label'] ? $part['label'] . ': ' : '' ) . $part['value'];
					}
					echo '<li><strong>' . esc_html( $group['label'] ) . '</strong> ' . esc_html( implode( '; ', $lines ) ) . '</li>';
				}
				echo '</ul></div>';
			}
		} elseif ( ! empty( $structure['confirmed'] ) ) {
			$who = ( isset( $structure['source'] ) && 'cas-import' === $structure['source'] ) ? ' from CAS' : '';
			echo '<p class="gsdp-dl-confirmed">Deadlines last changed' . esc_html( $who ) . ' on ' . esc_html( mysql2date( 'F j, Y', $structure['confirmed'] ) ) . '.</p>';
		}

		echo '<div class="gsdp-dl-terms"' . ( $none ? ' hidden' : '' ) . '>';
		foreach ( WSUWP_Factsheet_Deadlines::TERMS as $term ) {
			$values = isset( $form['terms'][ $term ] ) && is_array( $form['terms'][ $term ] ) ? $form['terms'][ $term ] : array();
			self::render_deadline_term( $key, $term, $values, $campuses, $errors );
		}
		echo '</div>';

		echo '<p class="gsdp-dl-none"><label for="gsdp-dl-none"><input type="checkbox" id="gsdp-dl-none" name="' . esc_attr( $key ) . '[none]" value="1" ' . checked( $none, true, false ) . ' /> Show no deadlines on the public page (for example, a 4+1 pathway that admits through the department)</label></p>';
	}

	/**
	 * Stored structure to editor values (month names and day numbers).
	 *
	 * @param array|null $structure Stored structure.
	 * @return array
	 */
	private static function deadline_form_values( $structure ) {
		$form = array(
			'none'  => $structure && ! empty( $structure['none'] ),
			'terms' => array(),
		);
		if ( ! $structure ) {
			return $form;
		}
		foreach ( $structure['terms'] as $term => $dates ) {
			$values   = self::form_dates( $dates );
			$campuses = array();
			if ( isset( $dates['campuses'] ) && is_array( $dates['campuses'] ) ) {
				foreach ( $dates['campuses'] as $campus => $difference ) {
					$row = array(
						'campus' => $campus,
						'mode'   => $difference['mode'],
					);
					if ( 'dates' === $difference['mode'] ) {
						$row += self::form_dates( $difference );
					}
					$campuses[] = $row;
				}
			}
			$values['campuses']     = $campuses;
			$form['terms'][ $term ] = $values;
		}
		return $form;
	}

	/**
	 * One set of stored dates as editor values.
	 *
	 * @param array $dates Dates with MM-DD values.
	 * @return array
	 */
	private static function form_dates( $dates ) {
		$months = WSUWP_Factsheet_Format::months();
		$out    = array( 'show' => isset( $dates['show'] ) ? $dates['show'] : 'program' );
		foreach ( array( 'program', 'priority', 'international' ) as $name ) {
			list( $month, $day ) = WSUWP_Factsheet_Deadlines::md_parts( isset( $dates[ $name ] ) ? $dates[ $name ] : '' );
			$out[ $name . '_month' ] = $month ? $months[ $month ] : '';
			$out[ $name . '_day' ]   = $day ? (string) $day : '';
		}
		return $out;
	}

	/**
	 * One term card.
	 *
	 * @param string $key      Meta key.
	 * @param string $term     Term.
	 * @param array  $values   Editor values.
	 * @param array  $campuses Factsheet campuses.
	 * @param array  $errors   Errors keyed by element ID.
	 */
	private static function render_deadline_term( $key, $term, $values, $campuses, $errors ) {
		$slug   = 'gsdp-dl-' . strtolower( $term );
		$prefix = $key . '[terms][' . $term . ']';
		$show   = isset( $values['show'] ) && in_array( $values['show'], WSUWP_Factsheet_Deadlines::SHOW, true ) ? $values['show'] : 'program';

		echo '<div class="gsdp-dl-term" data-gsdp-term="' . esc_attr( $term ) . '">';
		echo '<h4 class="gsdp-dl-term-name">' . esc_html( $term ) . '</h4>';

		echo '<div class="gsdp-dl-field">';
		echo '<span class="gsdp-dl-label" aria-hidden="true">Program deadline</span>';
		self::render_md( $prefix, $slug . '-program', $term . ' program deadline', $values, 'program', $errors );
		echo '<p class="description">The CAS Default Deadline, when applications close. It may stay blank for a priority deadline alone or for rolling admission with no closing date. To show nothing for ' . esc_html( $term ) . ', leave every date blank and choose "The program deadline only".</p>';
		echo '</div>';

		echo '<fieldset class="gsdp-dl-show">';
		echo '<legend class="gsdp-dl-label">Students see <span class="screen-reader-text">(' . esc_html( $term ) . ')</span></legend>';
		$choices = array(
			'program'  => 'The program deadline only',
			'priority' => 'A priority deadline (and the program deadline, if one is entered)',
			'rolling'  => 'Rolling admission (and "Applications close" with the program deadline, if one is entered)',
		);
		foreach ( $choices as $choice => $label ) {
			$id = $slug . '-show-' . $choice;
			echo '<div class="gsdp-dl-choice">';
			echo '<label for="' . esc_attr( $id ) . '"><input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( $prefix ) . '[show]" value="' . esc_attr( $choice ) . '" ' . checked( $show, $choice, false ) . ' /> ' . esc_html( $label ) . '</label>';
			if ( 'priority' === $choice ) {
				echo '<div class="gsdp-dl-priority"' . ( 'priority' === $show ? '' : ' hidden' ) . '>';
				echo '<span class="gsdp-dl-sublabel" aria-hidden="true">Priority deadline</span>';
				self::render_md( $prefix, $slug . '-priority', $term . ' priority deadline', $values, 'priority', $errors );
				echo '<p class="description">The CAS Display Deadline. When there is also a program deadline, the priority deadline comes first.</p>';
				echo '</div>';
			}
			echo '</div>';
		}
		echo '</fieldset>';

		echo '<div class="gsdp-dl-field gsdp-dl-international">';
		echo '<span class="gsdp-dl-label" aria-hidden="true">International applicant deadline (optional)</span>';
		self::render_md( $prefix, $slug . '-international', $term . ' international applicant deadline', $values, 'international', $errors );
		echo '<p class="description">Only when international applicants have an earlier or different deadline. It shows below the other ' . esc_html( $term ) . ' dates on every campus.</p>';
		echo '</div>';

		$rows = isset( $values['campuses'] ) && is_array( $values['campuses'] ) ? array_values( $values['campuses'] ) : array();
		if ( count( $campuses ) > 1 || ! empty( $rows ) ) {
			$choices_for_rows = $campuses;
			foreach ( $rows as $row ) {
				if ( ! empty( $row['campus'] ) && ! in_array( $row['campus'], $choices_for_rows, true ) ) {
					$choices_for_rows[] = $row['campus']; // Keep a campus that is no longer listed visible so it can be removed.
				}
			}
			echo '<div class="gsdp-dl-campuses" data-gsdp-campus-rows="' . esc_attr( $slug ) . '">';
			echo '<p class="gsdp-dl-label">Campus differences</p>';
			echo '<p class="description">Only when a campus has its own CAS dates, or doesn\'t admit students in ' . esc_html( $term ) . '.</p>';
			echo '<div class="gsdp-dl-campus-list">';
			foreach ( $rows as $index => $row ) {
				echo self::campus_row_markup( $prefix, $slug, $term, $index, $row, $choices_for_rows, $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
			echo '<script type="text/template" class="gsdp-dl-campus-template">' . self::campus_row_markup( $prefix, $slug, $term, '{{index}}', array(), $choices_for_rows, array() ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<p><button type="button" class="button gsdp-dl-add-campus">Add a campus difference<span class="screen-reader-text"> for ' . esc_html( $term ) . '</span></button></p>';
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * One campus difference row.
	 *
	 * @param string     $prefix   Term field prefix.
	 * @param string     $slug     Term ID prefix.
	 * @param string     $term     Term.
	 * @param int|string $index    Row index, or {{index}} in the template.
	 * @param array      $row      Values.
	 * @param array      $campuses Campus choices.
	 * @param array      $errors   Errors keyed by element ID.
	 * @return string
	 */
	private static function campus_row_markup( $prefix, $slug, $term, $index, $row, $campuses, $errors ) {
		$id      = $slug . '-c' . $index;
		$name    = $prefix . '[campuses][' . $index . ']';
		$campus  = isset( $row['campus'] ) ? (string) $row['campus'] : '';
		$mode    = isset( $row['mode'] ) && 'dates' === $row['mode'] ? 'dates' : 'closed';
		$show    = isset( $row['show'] ) && in_array( $row['show'], WSUWP_Factsheet_Deadlines::SHOW, true ) ? $row['show'] : 'program';
		$where   = $term . ( '' !== $campus ? ' at ' . $campus : ' campus difference' );
		$err     = isset( $errors[ $id . '-campus' ] ) ? $errors[ $id . '-campus' ] : '';
		ob_start();
		echo '<div class="gsdp-dl-campus-row">';
		echo '<div class="gsdp-dl-campus-pick">';
		echo '<label for="' . esc_attr( $id . '-campus' ) . '">Campus</label>';
		echo '<select id="' . esc_attr( $id . '-campus' ) . '" name="' . esc_attr( $name ) . '[campus]"' . ( '' !== $err ? ' aria-invalid="true" aria-describedby="' . esc_attr( $id . '-campus-error' ) . '"' : '' ) . '>';
		echo '<option value="">Choose a campus</option>';
		foreach ( $campuses as $choice ) {
			echo '<option value="' . esc_attr( $choice ) . '" ' . selected( $campus, $choice, false ) . '>' . esc_html( $choice ) . '</option>';
		}
		echo '</select>';
		if ( '' !== $err ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $id . '-campus-error' ) . '">Not saved. ' . esc_html( $err ) . '</p>';
		}
		echo '</div>';
		echo '<fieldset class="gsdp-dl-campus-mode"><legend class="screen-reader-text">What is different for ' . esc_html( $where ) . '</legend>';
		foreach ( array(
			'closed' => 'Doesn\'t admit students this term',
			'dates'  => 'Has different deadlines',
		) as $choice => $label ) {
			$choice_id = $id . '-mode-' . $choice;
			echo '<label for="' . esc_attr( $choice_id ) . '"><input type="radio" id="' . esc_attr( $choice_id ) . '" name="' . esc_attr( $name ) . '[mode]" value="' . esc_attr( $choice ) . '" ' . checked( $mode, $choice, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
		echo '</fieldset>';
		echo '<div class="gsdp-dl-campus-dates"' . ( 'dates' === $mode ? '' : ' hidden' ) . '>';
		echo '<div><span class="gsdp-dl-sublabel" aria-hidden="true">Program deadline</span>';
		self::render_md( $name, $id . '-program', $where . ' program deadline', $row, 'program', $errors );
		echo '</div>';
		echo '<div><label class="gsdp-dl-sublabel" for="' . esc_attr( $id . '-show' ) . '">Students see</label>';
		echo '<select id="' . esc_attr( $id . '-show' ) . '" class="gsdp-dl-campus-show" name="' . esc_attr( $name ) . '[show]">';
		foreach ( array(
			'program'  => 'Program deadline only',
			'priority' => 'Priority deadline',
			'rolling'  => 'Rolling admission',
		) as $choice => $label ) {
			echo '<option value="' . esc_attr( $choice ) . '" ' . selected( $show, $choice, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></div>';
		echo '<div class="gsdp-dl-priority"' . ( 'priority' === $show ? '' : ' hidden' ) . '><span class="gsdp-dl-sublabel" aria-hidden="true">Priority deadline</span>';
		self::render_md( $name, $id . '-priority', $where . ' priority deadline', $row, 'priority', $errors );
		echo '</div>';
		echo '</div>';
		echo '<p class="gsdp-dl-campus-remove"><button type="button" class="button-link gsdp-dl-remove-campus">Remove<span class="screen-reader-text"> ' . esc_html( $where ) . '</span></button></p>';
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Month and day selects for one date.
	 *
	 * @param string $prefix Field name prefix.
	 * @param string $id     ID prefix (…-program or …-priority).
	 * @param string $which  Accessible name, for example "Fall program deadline".
	 * @param array  $values Editor values.
	 * @param string $name   program or priority.
	 * @param array  $errors Errors keyed by element ID.
	 */
	private static function render_md( $prefix, $id, $which, $values, $name, $errors ) {
		$months   = WSUWP_Factsheet_Format::months();
		$month    = isset( $values[ $name . '_month' ] ) ? (string) $values[ $name . '_month' ] : '';
		$day      = isset( $values[ $name . '_day' ] ) ? absint( $values[ $name . '_day' ] ) : 0;
		$month_id = $id . '-month';
		$day_id   = $id . '-day';
		$error    = isset( $errors[ $month_id ] ) ? $errors[ $month_id ] : '';
		$err_id   = $month_id . '-error';
		$invalid  = '' !== $error ? ' aria-invalid="true" aria-describedby="' . esc_attr( $err_id ) . '"' : '';
		echo '<div class="gsdp-date">';
		echo '<label for="' . esc_attr( $month_id ) . '" class="screen-reader-text">' . esc_html( $which . ' month' ) . '</label>';
		echo '<select id="' . esc_attr( $month_id ) . '" class="gsdp-deadline-month" name="' . esc_attr( $prefix . '[' . $name . '_month]' ) . '"' . $invalid . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<option value="">Month</option>';
		$days = 31;
		foreach ( $months as $number => $label ) {
			if ( $label === $month ) {
				$days = WSUWP_Factsheet_Format::days_in_month( $number );
			}
			echo '<option value="' . esc_attr( $label ) . '" ' . selected( $month, $label, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<label for="' . esc_attr( $day_id ) . '" class="screen-reader-text">' . esc_html( $which . ' day' ) . '</label>';
		echo '<select id="' . esc_attr( $day_id ) . '" class="gsdp-deadline-day" name="' . esc_attr( $prefix . '[' . $name . '_day]' ) . '"' . $invalid . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<option value="">Day</option>';
		for ( $d = 1; $d <= $days; $d++ ) {
			echo '<option value="' . esc_attr( $d ) . '" ' . selected( $day, $d, false ) . '>' . esc_html( $d ) . '</option>';
		}
		echo '</select>';
		echo '</div>';
		if ( '' !== $error ) {
			echo '<p class="gsdp-field-error" id="' . esc_attr( $err_id ) . '">Not saved. ' . esc_html( $error ) . '</p>';
		}
	}

	/**
	 * CAS program codes (administrators).
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_cas_codes_meta_field( $meta, $key, $data ) {
		unset( $meta, $data );
		$stored   = WSUWP_Factsheet_Deadlines_WP::get_codes( get_the_ID() );
		$codes    = implode( ', ', $stored['codes'] );
		$none     = $stored['not_in_cas'];
		$rejected = self::rejected_values();
		$invalid  = false;
		if ( isset( $rejected[ $key ] ) && is_array( $rejected[ $key ] ) ) {
			$codes   = isset( $rejected[ $key ]['codes'] ) ? (string) $rejected[ $key ]['codes'] : '';
			$none    = ! empty( $rejected[ $key ]['not_in_cas'] );
			$invalid = true;
		}
		echo '<label class="gsdp-field-label" for="gsdp-cas-codes">CAS program codes</label>';
		echo '<input type="text" class="large-text code" id="gsdp-cas-codes" name="' . esc_attr( $key ) . '[codes]" value="' . esc_attr( $codes ) . '" spellcheck="false" autocomplete="off" aria-describedby="gsdp-cas-codes-help' . ( $invalid ? ' gsdp-cas-codes-error' : '' ) . '"' . ( $invalid ? ' aria-invalid="true"' : '' ) . ( $none ? ' disabled="disabled"' : '' ) . ' />';
		if ( $invalid ) {
			echo '<p class="gsdp-field-error" id="gsdp-cas-codes-error">Not saved. A code looks like P8045_0005: campus letter, plan number, underscore, subplan.</p>';
		}
		echo '<p class="description" id="gsdp-cas-codes-help">The program codes used by CAS and myWSU, for example P8045_0005 (Ph.D. Chemistry, Pullman). Separate several with commas. Used to bring deadlines in from CAS.</p>';
		echo '<p><label for="gsdp-cas-none"><input type="checkbox" id="gsdp-cas-none" name="' . esc_attr( $key ) . '[not_in_cas]" value="1" ' . checked( $none, true, false ) . ' /> This program has no CAS application</label></p>';
	}

	/**
	 * Shared markup for a repeating-rows table.
	 *
	 * @param array  $args {
	 *     @type string $kind     Row kind: contact, score, test.
	 *     @type string $key      Meta key.
	 *     @type string $caption  Visible caption.
	 *     @type string $add      Add button text.
	 *     @type string $remove   Accessible "Remove …" noun.
	 *     @type array  $columns  Column header labels keyed by field.
	 *     @type array  $rows     Row values.
	 *     @type array  $invalid  Row indexes with an invalid email (contacts only).
	 *     @type string $help     Help text under the table.
	 * }
	 */
	private static function render_rows_table( $args ) {
		$kind    = $args['kind'];
		$key     = $args['key'];
		$columns = $args['columns'];
		$rows    = $args['rows'];
		if ( empty( $rows ) ) {
			$rows = array( array() );
		}
		echo '<div class="gsdp-rows" data-gsdp-rows="' . esc_attr( $kind ) . '" data-gsdp-key="' . esc_attr( $key ) . '" data-gsdp-noun="' . esc_attr( $args['remove'] ) . '">';
		echo '<div class="gsdp-table-wrap"><table class="gsdp-table gsdp-rows-table">';
		echo '<caption class="gsdp-caption">' . esc_html( $args['caption'] ) . '</caption><thead><tr>';
		foreach ( $columns as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '<th scope="col"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody>';
		$index = 0;
		foreach ( $rows as $row ) {
			echo self::row_markup( $args, $index, is_array( $row ) ? $row : array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$index++;
		}
		echo '</tbody></table></div>';
		// Template for new rows. {{index}} and {{number}} are filled in by factsheet-editor.js.
		echo '<script type="text/template" class="gsdp-row-template">' . self::row_markup( $args, '{{index}}', array() ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="gsdp-rows-actions"><button type="button" class="button gsdp-add-row">' . esc_html( $args['add'] ) . '</button></p>';
		if ( ! empty( $args['help'] ) ) {
			echo '<p class="description">' . esc_html( $args['help'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * One repeating row.
	 *
	 * @param array      $args  Table args.
	 * @param int|string $index Row index, or {{index}} in the template.
	 * @param array      $row   Values.
	 * @return string
	 */
	private static function row_markup( $args, $index, $row ) {
		$kind      = $args['kind'];
		$key       = $args['key'];
		$template  = ! is_int( $index );
		$number    = $template ? '{{number}}' : (string) ( $index + 1 );
		$invalid   = isset( $args['invalid'] ) ? $args['invalid'] : array();
		$html      = '<tr class="gsdp-row">';
		foreach ( $args['columns'] as $field => $label ) {
			$id    = 'gsdp-' . $kind . '-' . $index . '-' . $field;
			$name  = $key . '[' . $index . '][' . $field . ']';
			$value = isset( $row[ $field ] ) ? (string) $row[ $field ] : '';
			$html .= '<td data-label="' . esc_attr( $label ) . '">';
			$html .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ', ' . esc_html( $args['remove'] ) . ' ' . esc_html( $number ) . '</label>';
			if ( 'required' === $field ) {
				$html .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( array(
					'None'     => 'Not selected',
					'Optional' => 'Optional',
					'Yes'      => 'Required',
					'No'       => 'Not required',
				) as $option => $option_label ) {
					$html .= '<option value="' . esc_attr( $option ) . '" ' . selected( '' === $value ? 'None' : $value, $option, false ) . '>' . esc_html( $option_label ) . '</option>';
				}
				$html .= '</select>';
			} else {
				$is_email  = ( 'email' === $field );
				$bad       = ( $is_email && ! $template && in_array( $index, $invalid, true ) );
				$err_id    = $bad ? $id . '-error' : '';
				$html     .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="' . ( 'score' === $field ? 'small-text' : 'regular-text' ) . '"'
					. ( $is_email ? ' data-gsdp-check="email" inputmode="email" spellcheck="false" autocomplete="off"' : '' )
					. ( $bad ? ' aria-invalid="true" aria-describedby="' . esc_attr( $err_id ) . '"' : '' ) . ' />';
				if ( $bad ) {
					$html .= '<p class="gsdp-field-error" id="' . esc_attr( $err_id ) . '">Not saved. Enter an email address such as name@wsu.edu.</p>';
				}
			}
			$html .= '</td>';
		}
		$html .= '<td class="gsdp-row-actions"><button type="button" class="button-link gsdp-remove-row">Remove<span class="screen-reader-text"> ' . esc_html( $args['remove'] ) . ' ' . esc_html( $number ) . '</span></button></td>';
		$html .= '</tr>';
		return $html;
	}

	/**
	 * Program contacts.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_contacts_meta_field( $meta, $key, $data ) {
		unset( $meta );
		$rows     = maybe_unserialize( $data[ $key ][0] );
		$rejected = self::rejected_values();
		$invalid  = array();
		if ( isset( $rejected[ $key ] ) && is_array( $rejected[ $key ] ) ) {
			$rows = array_values( $rejected[ $key ] );
			foreach ( $rows as $index => $row ) {
				$email = is_array( $row ) && isset( $row['email'] ) ? $row['email'] : '';
				if ( ! WSUWP_Factsheet_Format::is_valid_email( $email ) ) {
					$invalid[] = $index;
				}
			}
		}
		self::render_rows_table(
			array(
				'kind'    => 'contact',
				'key'     => $key,
				'caption' => 'Program contacts',
				'add'     => 'Add contact',
				'remove'  => 'contact',
				'columns' => array(
					'name'  => 'Name',
					'email' => 'Email',
				),
				'rows'    => is_array( $rows ) ? array_values( $rows ) : array(),
				'invalid' => $invalid,
				'help'    => 'The people who answer prospective students\' questions.',
			)
		);
	}

	/**
	 * Other admission tests (GRE, GMAT, and so on).
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_requirements_gre_meta_field( $meta, $key, $data ) {
		unset( $meta );
		$rows = maybe_unserialize( $data[ $key ][0] );
		self::render_rows_table(
			array(
				'kind'    => 'test',
				'key'     => $key,
				'caption' => 'Other admission tests',
				'add'     => 'Add admission test',
				'remove'  => 'admission test',
				'columns' => array(
					'test'     => 'Test (GRE, GMAT, and so on)',
					'required' => 'Required?',
				),
				'rows'    => is_array( $rows ) ? array_values( $rows ) : array(),
				'help'    => 'Rows left as "Not selected" are not shown on the public page.',
			)
		);
	}

	/**
	 * Program-specific English proficiency scores.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_requirements_meta_field( $meta, $key, $data ) {
		unset( $meta );
		$rows = maybe_unserialize( $data[ $key ][0] );
		self::render_rows_table(
			array(
				'kind'    => 'score',
				'key'     => $key,
				'caption' => 'English proficiency scores (only if this program requires more than the Graduate School minimums)',
				'add'     => 'Add English test score',
				'remove'  => 'English test score',
				'columns' => array(
					'score'       => 'Minimum score',
					'test'        => 'Test',
					'description' => 'Notes',
				),
				'rows'    => is_array( $rows ) ? array_values( $rows ) : array(),
				'help'    => 'Example: Minimum score 93, Test TOEFL iBT. Leave the row empty if the Graduate School minimums apply.',
			)
		);
	}

	/**
	 * Campus availability.
	 *
	 * @param array  $meta Field config.
	 * @param string $key  Meta key.
	 * @param array  $data Registered meta.
	 */
	public static function display_locations_meta_field( $meta, $key, $data ) {
		unset( $meta );
		$field_data = maybe_unserialize( $data[ $key ][0] );
		if ( empty( $field_data ) || ! is_array( $field_data ) ) {
			$field_data = array();
		}
		$field_data = wp_parse_args(
			$field_data,
			array(
				'Pullman'                => 'No',
				'Spokane'                => 'No',
				'Tri-Cities'             => 'No',
				'Vancouver'              => 'No',
				'Everett'                => 'No',
				'Global Campus (online)' => 'No',
			)
		);
		echo '<div class="gsdp-campus-grid">';
		foreach ( $field_data as $location => $location_status ) {
			$id = 'location-' . sanitize_key( $location );
			echo '<div class="gsdp-campus">';
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $location ) . '</label>';
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '[' . esc_attr( $location ) . ']"' . ( 'Global Campus (online)' === $location ? ' data-gsdp-global="1"' : '' ) . '>';
			foreach ( array( 'No', 'Yes', 'By Exception' ) as $option ) {
				echo '<option value="' . esc_attr( $option ) . '" ' . selected( $option, $location_status, false ) . '>' . esc_html( $option ) . '</option>';
			}
			echo '</select>';
			echo '</div>';
		}
		echo '</div>';
		echo '<p class="description">By Exception campuses are not listed on the public page.</p>';
	}
}
