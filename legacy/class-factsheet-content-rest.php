<?php
/** Administrator-only, allowlisted factsheet cleanup API. Existing deadline routes stay unchanged. */
class WSUWP_Factsheet_Content_REST {

	private $post_type;
	const TAXONOMIES = array( 'degree_types' => 'gs-degree-type', 'program_names' => 'gs-program-name' );
	const META = array(
		'gsdp_degree_shortname' => 'string', 'gsdp_include_in_programs' => 'boolean',
		'gsdp_accepting_applications' => 'accepting', 'gsdp_certificate_admission' => 'audience',
		'gsdp_degree_description' => 'html', 'gsdp_admission_requirements' => 'html',
		'gsdp_student_opportunities' => 'html', 'gsdp_career_opportunities' => 'html', 'gsdp_career_placements' => 'html',
		'gsdp_degree_url' => 'url', 'gsdp_program_handbook_url' => 'url',
		'gsdp_student_learning_outcome_url' => 'url', 'gsdp_application_url' => 'url', 'gsdp_global_URL' => 'url',
		'gsdp_locations' => 'locations', 'gsdp_contacts' => 'contacts',
		'gsdp_requirements' => 'requirements', 'gsdp_requirements_gre' => 'gre',
		'gsdp_deadlines' => 'deadlines', 'gsdp_deadlines_prog' => 'deadlines',
		'gsdp_grad_students_total' => 'integer', 'gsdp_grad_faculty_total' => 'integer',
		'gsdp_grad_core_faculty_total' => 'integer', 'gsdp_grad_students_aided' => 'integer',
	);

	public function __construct( $post_type ) { $this->post_type = $post_type; }

	public function register_routes() {
		register_rest_route( 'gsdp/v1', '/factsheets', array(
			'methods' => 'GET', 'callback' => array( $this, 'list_items' ), 'permission_callback' => array( $this, 'can_admin' ),
			'args' => array( 'page' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
				'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 50 ) ),
		) );
		register_rest_route( 'gsdp/v1', '/factsheets/terms', array(
			'methods' => 'GET', 'callback' => array( $this, 'terms' ), 'permission_callback' => array( $this, 'can_admin' ),
		) );
		register_rest_route( 'gsdp/v1', '/factsheets/(?P<id>\d+)/history', array(
			'methods' => 'GET', 'callback' => array( $this, 'history' ), 'permission_callback' => array( $this, 'can_edit' ),
		) );
		register_rest_route( 'gsdp/v1', '/factsheets/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'get_item' ), 'permission_callback' => array( $this, 'can_edit' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'update_item' ), 'permission_callback' => array( $this, 'can_edit' ),
				'args' => array( 'expected_revision' => array( 'type' => 'string', 'required' => true, 'pattern' => '^[a-f0-9]{64}$' ),
					'dry_run' => array( 'type' => 'boolean', 'default' => true ), 'changes' => array( 'type' => 'object', 'required' => true ) ) ),
		) );
	}

	public function can_admin() {
		return current_user_can( 'manage_options' ) ? true : new WP_Error( 'gsdp_forbidden', 'Only site administrators can use the factsheet cleanup API.', array( 'status' => rest_authorization_required_code() ) );
	}

	public function can_edit( $request ) {
		$allowed = $this->can_admin();
		if ( true !== $allowed ) { return $allowed; }
		$post = get_post( (int) $request['id'] );
		if ( ! $post || $post->post_type !== $this->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return new WP_Error( 'gsdp_not_found', 'No editable factsheet has that ID.', array( 'status' => 404 ) );
		}
		return current_user_can( 'edit_post', $post->ID ) ? true : new WP_Error( 'gsdp_forbidden', 'This account cannot edit this factsheet.', array( 'status' => 403 ) );
	}

	private function response( $value ) {
		$response = rest_ensure_response( $value );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	public function list_items( $request ) {
		$query = new WP_Query( array( 'post_type' => $this->post_type, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'posts_per_page' => (int) $request['per_page'], 'paged' => (int) $request['page'], 'orderby' => 'ID', 'order' => 'ASC' ) );
		$items = array();
		foreach ( $query->posts as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) { $items[] = $this->snapshot( $post->ID ); }
		}
		$response = $this->response( $items );
		$response->header( 'X-WP-Total', (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );
		return $response;
	}

	public function terms() {
		$result = array( 'plugin_version' => WSUWPPLUGINGRADUATEVERSION, 'meta_fields' => self::META, 'taxonomies' => array() );
		foreach ( self::TAXONOMIES as $name => $taxonomy ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
			if ( is_wp_error( $terms ) ) { return $terms; }
			$result['taxonomies'][ $name ] = array();
			foreach ( $terms as $term ) {
				$result['taxonomies'][ $name ][] = array( 'id' => (int) $term->term_id, 'name' => $term->name, 'slug' => $term->slug,
					'classification' => 'degree_types' === $name ? get_term_meta( $term->term_id, 'gs_degree_type_classification', true ) : '' );
			}
		}
		return $this->response( $result );
	}

	public function get_item( $request ) { return $this->response( $this->snapshot( (int) $request['id'] ) ); }

	public function history( $request ) {
		$history = get_post_meta( (int) $request['id'], '_gsdp_api_history', true );
		return $this->response( is_array( $history ) ? $history : array() );
	}

	private function snapshot( $id ) {
		$post = get_post( $id );
		$state = array( 'id' => $id, 'title' => $post->post_title, 'status' => $post->post_status, 'slug' => $post->post_name,
			'modified_gmt' => $post->post_modified_gmt, 'meta' => array(), 'taxonomies' => array() );
		foreach ( self::META as $key => $type ) { $state['meta'][ $key ] = get_post_meta( $id, $key, true ); }
		// Existence distinguishes a missing value from an explicitly empty field for conflict checks/backups.
		$state['stored_meta'] = array();
		foreach ( get_post_meta( $id ) as $key => $values ) {
			if ( 0 === strpos( $key, 'gsdp_' ) ) { $state['stored_meta'][ $key ] = get_post_meta( $id, $key, false ); }
		}
		ksort( $state['stored_meta'] );
		foreach ( self::TAXONOMIES as $name => $taxonomy ) {
			$ids = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $ids ) ) { throw new RuntimeException( 'Could not read factsheet classifications.' ); }
			$ids = array_map( 'intval', $ids ); sort( $ids ); $state['taxonomies'][ $name ] = $ids;
		}
		$state['revision'] = hash( 'sha256', wp_json_encode( $state ) );
		return $state;
	}

	private function invalid( $message ) { return new WP_Error( 'gsdp_invalid', $message, array( 'status' => 422 ) ); }

	private function validate_meta( $key, $value ) {
		if ( ! isset( self::META[ $key ] ) ) { return $this->invalid( 'Unsupported meta field: ' . $key ); }
		$type = self::META[ $key ];
		if ( in_array( $type, array( 'string', 'html', 'url', 'audience' ), true ) && ! is_string( $value ) ) { return $this->invalid( $key . ' must be a string.' ); }
		if ( 'audience' === $type && ! WSUWP_Factsheet_Format::is_certificate_admission( $value ) ) { return $this->invalid( 'Invalid certificate audience.' ); }
		if ( 'boolean' === $type ) {
			if ( ! is_bool( $value ) ) { return $this->invalid( $key . ' must be a JSON boolean.' ); }
			$value = $value ? 1 : 0;
		}
		if ( 'accepting' === $type && ( ! is_int( $value ) || ! in_array( $value, array( 0, 1, 2 ), true ) ) ) { return $this->invalid( 'Accepting applications must be integer 0, 1, or 2.' ); }
		if ( 'integer' === $type && ( ! is_int( $value ) || $value < 0 ) ) { return $this->invalid( $key . ' must be a nonnegative integer.' ); }
		if ( 'url' === $type && '' !== $value && ( ! WSUWP_Factsheet_Format::is_valid_url( $value ) || ! in_array( strtolower( (string) parse_url( $value, PHP_URL_SCHEME ) ), array( 'https', 'http' ), true ) ) ) { return $this->invalid( $key . ' must be empty or an HTTP(S) URL.' ); }
		if ( 'locations' === $type ) {
			$names = array( 'Pullman', 'Spokane', 'Tri-Cities', 'Vancouver', 'Everett', 'Global Campus (online)' );
			if ( ! is_array( $value ) || count( $value ) !== count( $names ) || array_diff( array_keys( $value ), $names ) ) { return $this->invalid( 'Locations must specify all six current campus keys.' ); }
			foreach ( $value as $status ) { if ( ! in_array( $status, array( 'Yes', 'No', 'By Exception' ), true ) ) { return $this->invalid( 'Invalid campus status.' ); } }
		}
		$rows = array( 'contacts' => array( 'name', 'email' ), 'requirements' => array( 'test', 'score', 'description' ),
			'gre' => array( 'test', 'required' ), 'deadlines' => array( 'semester', 'deadline', 'international' ) );
		if ( isset( $rows[ $type ] ) ) {
			if ( ! is_array( $value ) || array_values( $value ) !== $value ) { return $this->invalid( $key . ' must be a list.' ); }
			foreach ( $value as $row ) {
				if ( ! is_array( $row ) || array_diff( array_keys( $row ), $rows[ $type ] ) || array_diff( $rows[ $type ], array_keys( $row ) ) ) { return $this->invalid( $key . ' has missing or unknown row fields.' ); }
				foreach ( $row as $cell ) { if ( ! is_string( $cell ) ) { return $this->invalid( 'Row values must be strings.' ); } }
				if ( 'contacts' === $type && '' !== $row['email'] && ! is_email( $row['email'] ) ) { return $this->invalid( 'Use one valid email address per contact row.' ); }
				if ( 'gre' === $type && ! in_array( $row['required'], array( 'None', 'Optional', 'Yes', 'No' ), true ) ) { return $this->invalid( 'Invalid GRE requirement choice.' ); }
				if ( 'deadlines' === $type && ! in_array( $row['semester'], array( 'Fall', 'Spring', 'Summer' ), true ) ) { return $this->invalid( 'Invalid deadline semester.' ); }
			}
		}
		return sanitize_meta( $key, $value, 'post', $this->post_type );
	}

	private function certificate_terms( $ids ) {
		$certificate = false;
		foreach ( $ids as $id ) {
			$term = get_term( $id, 'gs-degree-type' );
			$class = get_term_meta( $id, 'gs_degree_type_classification', true );
			if ( in_array( $class, array( '', 'other' ), true ) ) { $class = $term->slug; }
			if ( 'administrator-credentials' === $class ) { return false; }
			if ( 'graduate-certificate' === $class ) { $certificate = true; }
		}
		return $certificate;
	}

	private function plan( $before, $changes ) {
		if ( ! is_array( $changes ) || ! $changes || array_diff( array_keys( $changes ), array( 'title', 'status', 'meta', 'taxonomies' ) ) ) { return $this->invalid( 'Send only title, status, meta, or taxonomies in changes.' ); }
		$after = $before;
		if ( array_key_exists( 'title', $changes ) ) {
			if ( ! is_string( $changes['title'] ) || '' === trim( sanitize_text_field( $changes['title'] ) ) ) { return $this->invalid( 'Title must be a nonempty string.' ); }
			$after['title'] = sanitize_text_field( $changes['title'] );
		}
		if ( array_key_exists( 'status', $changes ) ) {
			if ( ! in_array( $changes['status'], array( 'publish', 'draft', 'private' ), true ) ) { return $this->invalid( 'Status must be publish, draft, or private. Deletion is not supported.' ); }
			if ( 'publish' === $changes['status'] && ! current_user_can( 'publish_posts' ) ) { return new WP_Error( 'gsdp_forbidden', 'This account cannot publish.', array( 'status' => 403 ) ); }
			$after['status'] = $changes['status'];
		}
		if ( '' === $before['slug'] && 'publish' === $after['status'] && 'publish' !== $before['status'] ) {
			$after['slug'] = wp_unique_post_slug( sanitize_title( $after['title'] ), $before['id'], 'publish', $this->post_type, 0 );
		}
		if ( array_key_exists( 'taxonomies', $changes ) ) {
			if ( ! is_array( $changes['taxonomies'] ) || array_diff( array_keys( $changes['taxonomies'] ), array_keys( self::TAXONOMIES ) ) ) { return $this->invalid( 'Unsupported taxonomy.' ); }
			foreach ( $changes['taxonomies'] as $name => $ids ) {
				if ( ! is_array( $ids ) || array_values( $ids ) !== $ids ) { return $this->invalid( 'Taxonomy values must be lists of existing term IDs.' ); }
				foreach ( $ids as $id ) {
					if ( ! is_int( $id ) || $id < 1 || ! get_term( $id, self::TAXONOMIES[ $name ] ) || is_wp_error( get_term( $id, self::TAXONOMIES[ $name ] ) ) ) { return $this->invalid( 'Invalid term ID for ' . $name ); }
				}
				$ids = array_values( array_unique( $ids ) ); sort( $ids ); $after['taxonomies'][ $name ] = $ids;
			}
		}
		if ( array_key_exists( 'meta', $changes ) ) {
			if ( ! is_array( $changes['meta'] ) ) { return $this->invalid( 'Meta must be a field object.' ); }
			foreach ( $changes['meta'] as $key => $value ) {
				$clean = $this->validate_meta( $key, $value );
				if ( is_wp_error( $clean ) ) { return $clean; }
				$after['meta'][ $key ] = is_array( $clean ) ? $clean : (string) $clean;
			}
			if ( isset( $changes['meta']['gsdp_certificate_admission'] ) && ! $this->certificate_terms( $after['taxonomies']['degree_types'] ) ) { return $this->invalid( 'Certificate audience requires Graduate Certificate classification after this change.' ); }
			if ( array_key_exists( 'gsdp_accepting_applications', $changes['meta'] ) && ! isset( $before['stored_meta']['gsdp_certificate_admission'] ) && 'current-students' === WSUWP_Factsheet_Data::get_certificate_admission( $before['id'] ) && ! isset( $changes['meta']['gsdp_certificate_admission'] ) ) {
				$after['meta']['gsdp_certificate_admission'] = 'current-students';
			}
		}
		return $after;
	}

	private function diff( $before, $after ) {
		$diff = array();
		foreach ( array( 'title', 'status', 'slug', 'meta', 'taxonomies' ) as $section ) {
			if ( in_array( $section, array( 'title', 'status', 'slug' ), true ) ) {
				if ( $before[ $section ] !== $after[ $section ] ) { $diff[ $section ] = array( 'before' => $before[ $section ], 'after' => $after[ $section ] ); }
			} else {
				foreach ( $after[ $section ] as $key => $value ) {
					if ( $before[ $section ][ $key ] !== $value ) { $diff[ $section ][ $key ] = array( 'before' => $before[ $section ][ $key ], 'after' => $value ); }
				}
			}
		}
		return $diff;
	}

	private function clear_cache( $id ) {
		clean_post_cache( $id ); wp_cache_delete( $id, 'post_meta' ); clean_object_term_cache( $id, $this->post_type );
		foreach ( self::TAXONOMIES as $taxonomy ) {
			$ids = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'ids' ) );
			if ( ! is_wp_error( $ids ) ) { clean_term_cache( $ids, $taxonomy ); }
		}
	}

	public function update_item( $request ) {
		$allowed = $this->can_edit( $request );
		if ( true !== $allowed ) { return $allowed; }
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || array_diff( array_keys( $params ), array( 'expected_revision', 'dry_run', 'changes' ) ) || ! isset( $params['expected_revision'], $params['changes'] ) ) { return $this->invalid( 'Send expected_revision, changes, and optional dry_run as JSON.' ); }
		$dry_run = isset( $params['dry_run'] ) ? $params['dry_run'] : true;
		if ( ! is_bool( $dry_run ) ) { return $this->invalid( 'dry_run must be a JSON boolean.' ); }
		$id = (int) $request['id'];
		$before = $this->snapshot( $id );
		if ( ! is_string( $params['expected_revision'] ) || ! hash_equals( $before['revision'], $params['expected_revision'] ) ) { return new WP_Error( 'gsdp_changed', 'Factsheet changed. Read it again before writing.', array( 'status' => 409 ) ); }
		$after = $this->plan( $before, $params['changes'] );
		if ( is_wp_error( $after ) ) { return $after; }
		$diff = $this->diff( $before, $after );
		if ( $dry_run || ! $diff ) {
			$after['revision'] = $dry_run && $diff ? null : $before['revision'];
			return $this->response( array( 'dry_run' => $dry_run, 'changed' => false, 'would_change' => (bool) $diff, 'before' => $before, 'after' => $after, 'changes' => $diff ) );
		}
		global $wpdb;
		// Rollback must cover every WordPress table this endpoint changes.
		$tables = array( $wpdb->posts, $wpdb->postmeta, $wpdb->term_relationships, $wpdb->term_taxonomy );
		$engines = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name IN (%s,%s,%s,%s)', $tables ), ARRAY_A );
		if ( count( $engines ) !== 4 || array_filter( $engines, function( $table ) { return 'InnoDB' !== $table['Engine']; } ) ) { return new WP_Error( 'gsdp_storage', 'Factsheet API writes require transactional WordPress tables.', array( 'status' => 503 ) ); }
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) { return new WP_Error( 'gsdp_storage', 'Could not begin factsheet update.', array( 'status' => 503 ) ); }
		try {
			$locked = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id ) );
			if ( (int) $locked !== $id ) { throw new RuntimeException( 'Could not lock factsheet.' ); }
			$this->clear_cache( $id );
			if ( ! hash_equals( $this->snapshot( $id )['revision'], $before['revision'] ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'gsdp_changed', 'Factsheet changed before the write. Read it again.', array( 'status' => 409 ) );
			}
			if ( isset( $diff['title'] ) || isset( $diff['status'] ) || isset( $diff['slug'] ) ) {
				$post = array( 'ID' => $id, 'post_title' => $after['title'], 'post_status' => $after['status'], 'post_name' => $after['slug'] );
				$result = wp_update_post( wp_slash( $post ), true );
				if ( is_wp_error( $result ) || ! $result ) { throw new RuntimeException( 'Post update failed.' ); }
			}
			foreach ( isset( $diff['taxonomies'] ) ? $diff['taxonomies'] : array() as $key => $change ) {
				if ( is_wp_error( wp_set_object_terms( $id, $change['after'], self::TAXONOMIES[ $key ], false ) ) ) { throw new RuntimeException( 'Classification update failed.' ); }
			}
			foreach ( isset( $diff['meta'] ) ? $diff['meta'] : array() as $key => $change ) {
				if ( false === update_post_meta( $id, $key, wp_slash( $change['after'] ) ) ) { throw new RuntimeException( 'Metadata update failed.' ); }
			}
			if ( false === $wpdb->update( $wpdb->posts, array( 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ), array( 'ID' => $id ) ) ) { throw new RuntimeException( 'Timestamp update failed.' ); }
			$this->clear_cache( $id );
			$saved = $this->snapshot( $id );
			if ( $this->diff( $saved, $after ) ) { throw new RuntimeException( 'Saved values differ from validated changes.' ); }
			$audit = get_post_meta( $id, '_gsdp_api_history', true );
			$audit = is_array( $audit ) ? $audit : array();
			$audit[] = array( 'at_gmt' => current_time( 'mysql', true ), 'user_id' => get_current_user_id(), 'before' => $before, 'changes' => $diff );
			if ( false === update_post_meta( $id, '_gsdp_api_history', wp_slash( array_slice( $audit, -5 ) ) ) ) { throw new RuntimeException( 'Could not record factsheet backup.' ); }
			if ( false === $wpdb->query( 'COMMIT' ) ) { throw new RuntimeException( 'Commit failed.' ); }
			return $this->response( array( 'dry_run' => false, 'changed' => true, 'would_change' => true, 'before' => $before, 'after' => $saved, 'changes' => $diff ) );
		} catch ( Throwable $error ) {
			$wpdb->query( 'ROLLBACK' ); $this->clear_cache( $id );
			return new WP_Error( 'gsdp_write_failed', 'Factsheet update failed; database changes were rolled back.', array( 'status' => 500 ) );
		}
	}
}
