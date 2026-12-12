<?php
/**
 * Factsheet REST API for staff tools: deadlines, CAS codes, and admission settings.
 *
 *     GET  /wp-json/gsdp/v1/deadlines           Every factsheet's deadlines, campuses, and CAS codes.
 *     GET  /wp-json/gsdp/v1/deadlines/<id>      One factsheet.
 *     POST /wp-json/gsdp/v1/deadlines/<id>      Change permitted deadline, CAS, and admission fields.
 *
 * POST body (JSON):
 *     expected_modified  Required. The factsheet's modified_gmt from your last read. A different value means
 *                        someone changed the factsheet since; nothing is written and the reply is 409.
 *     deadline_terms     Optional. array( terms => ..., none => bool ), dates as MM-DD (see WSUWP_Factsheet_Deadlines).
 *     cas_codes          Optional. List of codes such as P8045_0005.
 *     not_in_cas         Optional. True when the program has no CAS application.
 *     accepting          Optional. yes, no, or accelerated; separate from certificate audience.
 *     certificate_admission Optional. direct or current-students; administrator-only.
 *     source             Optional. cas-import (default) or api.
 *     dry_run            Optional. True checks and previews without writing.
 *
 * These routes change deadlines, CAS codes, and permitted admission settings. For administrator content,
 * classification, and listing edits use /gsdp/v1/factsheets. Sign in with an Application Password for an account that can
 * edit others' posts (Editor or Administrator; filter gsdp_deadlines_api_capability). Contributors, authors,
 * and team members are refused. On the edit screen the CAS codes field stays administrator-only.
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_REST {

	const NAMESPACE_V1 = 'gsdp/v1';

	/**
	 * @var string
	 */
	private $post_type;

	/**
	 * @param string $post_type Factsheet post type.
	 */
	public function __construct( $post_type ) {
		$this->post_type = $post_type;
	}

	/**
	 * Register routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/deadlines',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_items' ),
				'permission_callback' => array( $this, 'can_list' ),
			)
		);
		register_rest_route(
			self::NAMESPACE_V1,
			'/deadlines/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'can_edit_item' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'can_edit_item' ),
					'args'                => array(
						'expected_modified' => array(
							'type'     => 'string',
							'required' => true,
						),
						'dry_run'           => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
			)
		);
	}

	/**
	 * Staff who can edit others' factsheets, and are not restricted team members.
	 *
	 * @return bool|WP_Error
	 */
	public function can_list() {
		/**
		 * Capability for the deadlines API. Editors have it on WSU sites; contributors, authors, and
		 * subscriber team members do not.
		 */
		$capability = apply_filters( 'gsdp_deadlines_api_capability', 'edit_others_posts' );
		if ( current_user_can( $capability ) ) {
			return true;
		}
		return new WP_Error( 'gsdp_forbidden', 'This account cannot read factsheet deadlines.', array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Same as can_list, plus edit rights on this factsheet.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function can_edit_item( $request ) {
		$allowed = $this->can_list();
		if ( true !== $allowed ) {
			return $allowed;
		}
		$post = get_post( (int) $request['id'] );
		if ( ! $post || $this->post_type !== $post->post_type ) {
			return new WP_Error( 'gsdp_not_found', 'No factsheet has that ID.', array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'gsdp_forbidden', 'This account cannot edit this factsheet.', array( 'status' => rest_authorization_required_code() ) );
		}
		return true;
	}

	/**
	 * GET /deadlines
	 *
	 * @return WP_REST_Response
	 */
	public function list_items() {
		$ids = get_posts(
			array(
				'post_type'      => $this->post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$items = array();
		foreach ( $ids as $id ) {
			$items[] = $this->item( get_post( $id ) );
		}
		return rest_ensure_response( $items );
	}

	/**
	 * GET /deadlines/<id>
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_item( $request ) {
		return rest_ensure_response( $this->item( get_post( (int) $request['id'] ) ) );
	}

	/**
	 * POST /deadlines/<id>
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( $request ) {
		$post = get_post( (int) $request['id'] );
		if ( (string) $request['expected_modified'] !== (string) $post->post_modified_gmt ) {
			return new WP_Error(
				'gsdp_changed',
				'This factsheet changed since it was read. Read it again before writing.',
				array(
					'status'       => 409,
					'modified_gmt' => $post->post_modified_gmt,
				)
			);
		}
		$params    = $request->get_json_params();
		$params    = is_array( $params ) ? $params : $request->get_params();
		$dry_run   = ! empty( $request['dry_run'] );
		$source    = isset( $params['source'] ) && 'api' === $params['source'] ? 'api' : 'cas-import';
		$errors    = array();
		$new_terms  = null;
		$new_codes  = null;
		$new_accept = null;
		$new_audience = null;
		if ( array_key_exists( 'certificate_admission', $params ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return new WP_Error( 'gsdp_forbidden', 'Only a Graduate School administrator can change certificate admission.', array( 'status' => 403 ) );
			}
			if ( ! WSUWP_Factsheet_Data::is_certificate( $post->ID ) || ! WSUWP_Factsheet_Format::is_certificate_admission( $params['certificate_admission'] ) ) {
				$errors[] = 'certificate_admission must be direct or current-students, on a graduate certificate factsheet.';
			} else {
				$new_audience = $params['certificate_admission'];
			}
		}

		if ( array_key_exists( 'accepting', $params ) ) {
			$accept_values = WSUWP_Factsheet_Format::accepting_values();
			if ( is_string( $params['accepting'] ) && isset( $accept_values[ $params['accepting'] ] ) ) {
				$new_accept = $params['accepting'];
			} else {
				$errors[] = 'accepting must be one of: ' . implode( ', ', array_keys( $accept_values ) ) . '.';
			}
		}

		if ( array_key_exists( 'deadline_terms', $params ) ) {
			$result = WSUWP_Factsheet_Deadlines::normalize( $params['deadline_terms'], WSUWP_Factsheet_Deadlines_WP::campuses( $post->ID ) );
			foreach ( $result['errors'] as $error ) {
				$errors[] = $error['text'];
			}
			$new_terms = $result['value'];
		}
		if ( array_key_exists( 'cas_codes', $params ) || array_key_exists( 'not_in_cas', $params ) ) {
			$current   = WSUWP_Factsheet_Deadlines_WP::get_codes( $post->ID );
			$bad       = array();
			$codes     = array_key_exists( 'cas_codes', $params ) ? WSUWP_Factsheet_Deadlines::clean_codes( $params['cas_codes'], $bad ) : $current['codes'];
			$none      = array_key_exists( 'not_in_cas', $params ) ? ! empty( $params['not_in_cas'] ) : $current['not_in_cas'];
			if ( ! empty( $bad ) ) {
				$errors[] = 'These are not CAS program codes: ' . implode( ', ', $bad ) . '. A code looks like P8045_0005.';
			}
			$new_codes = array(
				'codes'      => $none ? array() : $codes,
				'not_in_cas' => $none,
			);
		}
		if ( null === $new_terms && null === $new_codes && null === $new_accept && null === $new_audience && empty( $errors ) ) {
			$errors[] = 'Send deadline_terms, cas_codes, not_in_cas, accepting, or certificate_admission.';
		}
		if ( ! empty( $errors ) ) {
			return new WP_Error(
				'gsdp_invalid',
				'Nothing was changed.',
				array(
					'status' => 422,
					'errors' => $errors,
				)
			);
		}

		$item = $this->item( $post );
		if ( $dry_run ) {
			if ( null !== $new_terms ) {
				$item['deadlines']['structure'] = $new_terms;
				$item['public_preview']         = WSUWP_Factsheet_Deadlines::for_display( $new_terms, array(), array(), $item['campuses'], $item['accepting'] );
			}
			if ( null !== $new_codes ) {
				$item['cas'] = $new_codes;
			}
			if ( null !== $new_accept ) {
				$item['accepting']      = $new_accept;
				if ( 'no' === $new_accept || 'current-students' === $new_accept ) {
					$item['public_preview'] = array();
				} elseif ( null !== $new_terms ) {
					$item['public_preview'] = WSUWP_Factsheet_Deadlines::for_display( $new_terms, array(), array(), $item['campuses'], $new_accept );
				}
			}
			$item['dry_run'] = true;
			if ( null !== $new_audience ) {
				$item['certificate_admission'] = $new_audience;
			}
			$item['public_accepting_state'] = WSUWP_Factsheet_Format::public_accepting_state( $item['accepting'], $item['certificate_admission'] );
			$item['public_preview'] = WSUWP_Factsheet_Deadlines::for_display( $item['deadlines']['structure'], $item['legacy']['priority'], $item['legacy']['program'], $item['campuses'], $item['public_accepting_state'] );
			return rest_ensure_response( $item );
		}

		$changed = false;
		WSUWP_Factsheet_Data::preserve_legacy_certificate_admission( $post->ID );
		if ( null !== $new_audience && $new_audience !== get_post_meta( $post->ID, 'gsdp_certificate_admission', true ) ) {
			update_post_meta( $post->ID, 'gsdp_certificate_admission', $new_audience );
			$changed = true;
		}
		if ( null !== $new_terms ) {
			$changed = WSUWP_Factsheet_Deadlines_WP::save( $post->ID, $new_terms, $source ) || $changed;
		}
		if ( null !== $new_codes && $new_codes !== WSUWP_Factsheet_Deadlines_WP::get_codes( $post->ID ) ) {
			update_post_meta( $post->ID, WSUWP_Factsheet_Deadlines_WP::META_CODES, $new_codes );
			$changed = true;
		}
		if ( null !== $new_accept && $new_accept !== $this->item( $post )['accepting'] ) {
			$accept_values = WSUWP_Factsheet_Format::accepting_values();
			update_post_meta( $post->ID, 'gsdp_accepting_applications', $accept_values[ $new_accept ] );
			$changed = true;
		}
		if ( $changed ) {
			$this->touch( $post->ID );
		}
		$item            = $this->item( get_post( $post->ID ) );
		$item['changed'] = $changed;
		return rest_ensure_response( $item );
	}

	/**
	 * Bump the modified time so the next writer's expected_modified check sees this change.
	 *
	 * @param int $post_id Factsheet ID.
	 */
	private function touch( $post_id ) {
		global $wpdb;
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => current_time( 'mysql' ),
				'post_modified_gmt' => current_time( 'mysql', true ),
			),
			array( 'ID' => $post_id )
		);
		clean_post_cache( $post_id );
	}

	/**
	 * One factsheet for the API.
	 *
	 * @param WP_Post $post Factsheet.
	 * @return array
	 */
	private function item( $post ) {
		$structure  = WSUWP_Factsheet_Deadlines_WP::get( $post->ID );
		list( $priority, $program ) = WSUWP_Factsheet_Deadlines_WP::legacy_rows( $post->ID );
		$campuses   = WSUWP_Factsheet_Deadlines_WP::campuses( $post->ID );
		$raw_accept = get_post_meta( $post->ID, 'gsdp_accepting_applications', true );
		$accepting  = WSUWP_Factsheet_Format::accepting_state( $raw_accept, ! metadata_exists( 'post', $post->ID, 'gsdp_accepting_applications' ) );
		$audience = WSUWP_Factsheet_Data::get_certificate_admission( $post->ID );
		if ( 'current-students' === $accepting || 'invalid' === $accepting ) {
			$accepting = 'yes';
		}
		$public_state = WSUWP_Factsheet_Format::public_accepting_state( $accepting, $audience );
		return array(
			'id'             => $post->ID,
			'title'          => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'link'           => get_permalink( $post ),
			'status'         => $post->post_status,
			'modified_gmt'   => $post->post_modified_gmt,
			'campuses'       => $campuses,
			'accepting'      => $accepting,
			'certificate_admission' => $audience,
			'public_accepting_state' => $public_state,
			'cas'            => WSUWP_Factsheet_Deadlines_WP::get_codes( $post->ID ),
			'deadlines'      => array(
				'state'     => WSUWP_Factsheet_Deadlines::review_state( $structure, $priority, $program ),
				'structure' => $structure,
			),
			'legacy'         => array(
				'priority' => array_values( $priority ),
				'program'  => array_values( $program ),
			),
			'public_preview' => WSUWP_Factsheet_Deadlines::for_display( $structure, $priority, $program, $campuses, $public_state ),
		);
	}
}
