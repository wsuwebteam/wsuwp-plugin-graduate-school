<?php

class WSUWP_Factsheet_Data {

	/** Use Degree Type classification, rather than a title/name guess. */
	public static function is_certificate( $post_id ) {
		$types = wp_get_object_terms( $post_id, 'gs-degree-type' );
		if ( is_wp_error( $types ) ) {
			return false;
		}
		$is_certificate = false;
		foreach ( $types as $type ) {
			$classification = get_term_meta( $type->term_id, 'gs_degree_type_classification', true );
			if ( 'administrator-credentials' === $classification || ( in_array( $classification, array( '', 'other' ), true ) && 'administrator-credentials' === $type->slug ) ) {
				return false; // A credential is distinct, even if an old certificate term is also assigned.
			}
			if ( 'graduate-certificate' === $classification || ( in_array( $classification, array( '', 'other' ), true ) && 'graduate-certificate' === $type->slug ) ) {
				$is_certificate = true;
			}
		}
		return $is_certificate;
	}

	public static function get_certificate_admission( $post_id ) {
		if ( ! self::is_certificate( $post_id ) ) {
			return '';
		}
		return WSUWP_Factsheet_Format::certificate_admission(
			get_post_meta( $post_id, 'gsdp_certificate_admission', true ),
			get_post_meta( $post_id, 'gsdp_accepting_applications', true )
		);
	}

	/** Preserve the 1.4.1 restriction before a normal save replaces legacy status 3. */
	public static function preserve_legacy_certificate_admission( $post_id ) {
		if ( ! metadata_exists( 'post', $post_id, 'gsdp_certificate_admission' ) && 'current-students' === self::get_certificate_admission( $post_id ) ) {
			update_post_meta( $post_id, 'gsdp_certificate_admission', 'current-students' );
		}
	}

/**
	 * Returns a usable subset of data for displaying a factsheet.
	 *
	 * @since 0.4.0
	 *
	 * @param int $post_id
	 *
	 * @return array
	 */
	public static function get_factsheet_data( $post_id ) {
		$factsheet_data = get_registered_metadata( 'post', $post_id );

		$data = array(
			'degree_id' => 0,
			'shortname' => '',
			'description' => '',
			'accepting_applications' => 'Yes',
			'accepting_state' => 'yes',
			'faculty' => array(),
			'students' => 0,
			'aided' => 0,
			'totalfac' => 0,
			'totalcorefac' => 0,
			'degree_url' => 'Not available',
			'student_learning_outcome_url' =>'', 
			'application_url' => 'https://gradschool.wsu.edu/apply/',
			'handbook_url' => '',
			'deadlines' => array(),
			'deadlines_prog' => array(),
			'requirements' => array(),
			'requirements_gre' => array(),
			'contacts' => array(),
			'locations' => array(
				'Pullman' => 'No',
				'Spokane' => 'No',
				'Tri-Cities' => 'No',
				'Vancouver' => 'No',
				'Everett' => 'No',
				'Global Campus (online)' => 'No',
			),
			'global_URL' => '',
			'admission_requirements',
			'student_opportunities',
			'career_opportunities',
			'career_placements',
			'student_learning_outcome',
			'public' => 'No',
		);

		if ( isset( $factsheet_data['gsdp_degree_description'][0] ) ) {
			$data['description'] = $factsheet_data['gsdp_degree_description'][0];
		}

		// if ( isset( $factsheet_data['gsdp_degree_id'][0] ) ) {
		// 	$data['degree_id'] = $factsheet_data['gsdp_degree_id'][0];
		// }

		if ( isset( $factsheet_data['gsdp_include_in_programs'][0] ) && 1 === absint( $factsheet_data['gsdp_include_in_programs'][0] ) ) {
			$data['public'] = 'Yes';
		}

		if ( isset( $factsheet_data['gsdp_degree_shortname'][0] ) ) {
			$data['shortname'] = $factsheet_data['gsdp_degree_shortname'][0];
		}

		$accepting_missing = ! isset( $factsheet_data['gsdp_accepting_applications'][0] );
		$accepting_raw     = $accepting_missing ? null : $factsheet_data['gsdp_accepting_applications'][0];
		$accepting_state   = WSUWP_Factsheet_Format::accepting_state( $accepting_raw, $accepting_missing );
		if ( 'invalid' === $accepting_state ) {
			$accepting_state = 'yes';
		}
		$data['accepting_state']        = $accepting_state;
		$data['certificate_admission'] = self::get_certificate_admission( $post_id );
		if ( 'current-students' === $accepting_state ) {
			$accepting_state = 'yes'; // Legacy 3 held an audience restriction, not a closure.
			$data['accepting_state'] = $accepting_state;
		}
		$data['public_accepting_state'] = WSUWP_Factsheet_Format::public_accepting_state( $accepting_state, $data['certificate_admission'] );
		$data['accepting_applications'] = WSUWP_Factsheet_Format::accepting_public_text( $accepting_state );

		if ( isset( $factsheet_data['gsdp_grad_students_total'][0] ) ) {
			$data['students'] = $factsheet_data['gsdp_grad_students_total'][0];
		}

		if ( isset( $factsheet_data['gsdp_grad_faculty_total'][0] ) ) {
			$data['totalfac'] = $factsheet_data['gsdp_grad_faculty_total'][0];
		}

		if ( isset( $factsheet_data['gsdp_grad_core_faculty_total'][0] ) ) {
			$data['totalcorefac'] = $factsheet_data['gsdp_grad_core_faculty_total'][0];
		}

		if ( isset( $factsheet_data['gsdp_grad_students_total'][0] ) ) {
			$data['students'] = $factsheet_data['gsdp_grad_students_total'][0];
		}

		if ( isset( $factsheet_data['gsdp_grad_students_aided'][0] ) ) {
			if ( 0 === absint( $data['students'] ) ) {
				$data['aided'] = '0.00';
			} else {
				$data['aided'] = $factsheet_data['gsdp_grad_students_aided'][0];
			}
		}

		if ( isset( $factsheet_data['gsdp_degree_url'][0] ) ) {
			$data['degree_url'] = $factsheet_data['gsdp_degree_url'][0];
		}

		if ( isset( $factsheet_data['gsdp_application_url'][0] ) ) {
			$application_url = trim( (string) $factsheet_data['gsdp_application_url'][0] );
			$data['application_url'] = $application_url;
		}
		

		if ( isset( $factsheet_data['gsdp_student_learning_outcome_url'][0] ) ) {
			$data['student_learning_outcome_url'] = $factsheet_data['gsdp_student_learning_outcome_url'][0];
		}


		if ( isset( $factsheet_data['gsdp_program_handbook_url'][0] ) ) {
			$data['handbook_url'] = $factsheet_data['gsdp_program_handbook_url'][0];
		}

		if ( isset( $factsheet_data['gsdp_deadlines'][0] ) ) {
			$data['deadlines'] = maybe_unserialize( $factsheet_data['gsdp_deadlines'][0] );

			if ( ! is_array( $data['deadlines'] ) ) {
				$data['deadlines'] = array();
			}
		}

		if ( isset( $factsheet_data['gsdp_deadlines_prog'][0] ) ) {
			$data['deadlines_prog'] = maybe_unserialize( $factsheet_data['gsdp_deadlines_prog'][0] );

			if ( ! is_array( $data['deadlines_prog'] ) ) {
				$data['deadlines_prog'] = array();
			}
		}

		$data['deadline_terms'] = WSUWP_Factsheet_Deadlines_WP::get( $post_id );

		if ( isset( $factsheet_data['gsdp_requirements_gre'][0] ) ) {
			$data['requirements_gre'] = maybe_unserialize( $factsheet_data['gsdp_requirements_gre'][0] );

			if ( ! is_array( $data['requirements_gre'] ) ) {
				$data['requirements_gre'] = array();
			}
		}

		if ( isset( $factsheet_data['gsdp_requirements'][0] ) ) {
			$data['requirements'] = maybe_unserialize( $factsheet_data['gsdp_requirements'][0] );

			if ( ! is_array( $data['requirements'] ) ) {
				$data['requirements'] = array();
			}
		}

		if ( isset( $factsheet_data['gsdp_contacts'][0] ) ) {
			$data['gscontacts'] = maybe_unserialize( $factsheet_data['gsdp_contacts'][0] );

			if ( ! is_array( $data['gscontacts'] ) ) {
				$data['gscontacts'] = array();
			}
		}

		if ( isset( $factsheet_data['gsdp_locations'][0] ) ) {
			$locations = maybe_unserialize( $factsheet_data['gsdp_locations'][0] );
			$data['locations'] = wp_parse_args( $locations, $data['locations'] );
		}

		if ( isset( $factsheet_data['gsdp_admission_requirements'][0] ) ) {
			$data['admission_requirements'] = $factsheet_data['gsdp_admission_requirements'][0];
		}

		if ( isset( $factsheet_data['gsdp_student_opportunities'][0] ) ) {
			$data['student_opportunities'] = $factsheet_data['gsdp_student_opportunities'][0];
		}

		if ( isset( $factsheet_data['gsdp_career_opportunities'][0] ) ) {
			$data['career_opportunities'] = $factsheet_data['gsdp_career_opportunities'][0];
		}

		if ( isset( $factsheet_data['gsdp_career_placements'][0] ) ) {
			$data['career_placements'] = $factsheet_data['gsdp_career_placements'][0];
		}

		if ( isset( $factsheet_data['gsdp_global_URL'][0] ) ) {
			$data['global_URL'] = $factsheet_data['gsdp_global_URL'][0];
		}

		return $data;
	}
}
