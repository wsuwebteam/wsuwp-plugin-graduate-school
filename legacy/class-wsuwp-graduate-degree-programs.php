<?php

class WSUWP_Graduate_Degree_Programs {
	/**
	 * @var WSUWP_Factsheet_Redirects
	 */
	private $factsheet_redirects;
	/**
	 * @var WSUWP_Factsheet_Archive
	 */
	private $factsheet_archive;
	/**
	 * @since 0.4.0
	 *
	 * @var WSUWP_Graduate_Degree_Programs
	 */
	private static $instance;

	/**
	 * @var WSUWP_Factsheet_Admin_Assets
	 */
	private $factsheet_admin_assets;

	/**
	 * The slug used to register the factsheet post type.
	 *
	 * @since 0.4.0
	 *
	 * @var string
	 */
	public $post_type_slug = 'gs-factsheet';

	/**
	 * The slug used in pretty URLs.
	 *
	 * @since 0.10.0
	 *
	 * @var string
	 */
	public $archive_slug = 'degrees';

	/**
	 * A list of post meta keys associated with factsheets.
	 *
	 * @since 0.4.0
	 *
	 * @var array
	 */
	public $post_meta_keys = array(
		'gsdp_degree_shortname' => array(
			'description' => 'Factsheet display name',
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'restricted' => true,
			'pre_html' => '<div class="factsheet-group">',
			'location' => 'primary',
		),
		// 'gsdp_degree_id' => array(
		// 	'description' => 'Factsheet degree ID',
		// 	'type' => 'int',
		// 	'sanitize_callback' => 'absint',
		// 	'meta_field_callback' => array( __CLASS__, 'display_int_meta_field' ),
		// 	'restricted' => true,
		// 	'location' => 'primary',
		// ),
		'gsdp_certificate_admission' => array(
			'description' => 'Certificate admission',
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_certificate_admission_meta_field' ),
			'restricted' => true,
			'location' => 'primary',
		),
		'gsdp_accepting_applications' => array(
			'description' => 'Accepting applications',
			'type' => 'integer',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_accepting_applications',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_accepting_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_include_in_programs' => array(
			'description' => 'Include in programs list',
			'type' => 'bool',
			'sanitize_callback' => 'absint',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_bool_meta_field' ),
			'restricted' => true,
			'location' => 'primary',
		),
		'gsdp_grad_students_total' => array(
			'description' => 'Graduate students',
			'type' => 'int',
			'sanitize_callback' => 'absint',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_int_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_grad_faculty_total' => array(
			'description' => 'Graduate faculty',
			'type' => 'int',
			'sanitize_callback' => 'absint',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_int_meta_field' ),
			'location' => 'primary',
		),

		'gsdp_grad_core_faculty_total' => array(
			'description' => 'Core faculty',
			'type' => 'int',
			'sanitize_callback' => 'absint',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_int_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_grad_students_aided' => array(
			'description' => 'Students receiving assistantships',
			'type' => 'int',
			'sanitize_callback' => 'absint',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_int_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_program_handbook_url' => array(
			'description' => 'Handbook URL',
			'type' => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_student_learning_outcome_url' => array(
			'description' => 'Learning outcomes URL',
			'type' => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'location' => 'primary',
		),
		'gsdp_application_url' => array(
			'description' => 'Application URL',
			'type' => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'restricted' => true,
			'location' => 'primary',
		),
		'gsdp_degree_url' => array(
			'description' => 'Program website (degree home page)',
			'type' => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_locations' => array(
			'description' => 'Campuses',
			'type' => 'locations',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_locations',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_locations_meta_field' ),
			'restricted' => true,
			'pre_html' => '<div class="factsheet-group">',
			
			'location' => 'primary',
		),
		'gsdp_global_URL' => array(
			'description' => 'Global Campus page URL',
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_string_meta_field' ),
			'restricted' => true,
			'location' => 'primary',
			'post_html' => '</div>',
		),
		'gsdp_deadlines' => array(
			'description' => 'Deadlines',
			'type' => 'deadlines',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_deadlines',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_deadlines_prog_meta_field' ),
			'pre_html' => '<div class="factsheet-group">',
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_deadlines_prog' => array(
			'description' => 'Program Deadlines',
			'type' => 'deadlines_prog',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_deadlines_prog',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_deadlines_prog_meta_field' ),
			'pre_html' => '<div class="factsheet-group">',
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_deadline_terms' => array(
			'description' => 'Deadlines',
			'type' => 'array',
			'sanitize_callback' => 'WSUWP_Factsheet_Deadlines_WP::sanitize_stored',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_deadline_terms_meta_field' ),
			'show_in_rest' => false,
			'location' => 'primary',
		),
		'gsdp_cas_codes' => array(
			'description' => 'CAS program codes',
			'type' => 'array',
			'sanitize_callback' => 'WSUWP_Factsheet_Deadlines_WP::sanitize_codes_stored',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_cas_codes_meta_field' ),
			'restricted' => true,
			'show_in_rest' => false,
			'location' => 'primary',
		),
		'gsdp_requirements' => array(
			'description' => 'English proficiency scores',
			'type' => 'requirements',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_requirements',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_requirements_meta_field' ),
			'pre_html' => '<div class="factsheet-group">',
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_requirements_gre' => array(
			'description' => 'Other admission tests',
			'type' => 'requirements-gre',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_requirements_gre',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_requirements_gre_meta_field' ),
			'pre_html' => '<div class="factsheet-group">',
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_contacts' => array(
			'description' => 'Contacts',
			'type' => 'gscontacts',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_contacts',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_contacts_meta_field' ),
			'pre_html' => '<div class="factsheet-group">',
			'post_html' => '</div>',
			'location' => 'primary',
		),
		'gsdp_degree_description' => array(
			'description' => 'Description of the graduate degree',
			'type' => 'textarea',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_text_block',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_textarea_meta_field' ),
			'location' => 'secondary',
		),
		'gsdp_admission_requirements' => array(
			'description' => 'Admission requirements',
			'type' => 'textarea',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_text_block',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_textarea_meta_field' ),
			'location' => 'secondary',
		),
		'gsdp_student_opportunities' => array(
			'description' => 'Student opportunities',
			'type' => 'textarea',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_text_block',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_textarea_meta_field' ),
			'location' => 'secondary',
		),
		'gsdp_career_opportunities' => array(
			'description' => 'Career opportunities',
			'type' => 'textarea',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_text_block',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_textarea_meta_field' ),
			'location' => 'secondary',
		),
		'gsdp_career_placements' => array(
			'description' => 'Career placements',
			'type' => 'textarea',
			'sanitize_callback' => 'WSUWP_Factsheet_Sanitizer::sanitize_text_block',
			'meta_field_callback' => array( 'WSUWP_Factsheet_Fields_Display', 'display_textarea_meta_field' ),
			'location' => 'secondary',
		),

	);

	/**
	 * Maintain and return the one instance. Initiate hooks when
	 * called the first time.
	 *
	 * @since 0.4.0
	 *
	 * @return \WSUWP_Graduate_Degree_Programs
	 */
	public static function get_instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new WSUWP_Graduate_Degree_Programs();
			self::$instance->setup_hooks();
		}
		return self::$instance;
	}

	/**
	 * Setup hooks to include.
	 *
	 * @since 0.4.0
	 */
	public function setup_hooks() {
		require_once dirname( __FILE__ ) . '/class-graduate-degree-program-name-taxonomy.php';
		require_once dirname( __FILE__ ) . '/class-graduate-degree-degree-type-taxonomy.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-redirects.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-archive.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-format.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-data.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-access.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-admin-assets.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-sanitizer.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-fields-display.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-deadlines.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-deadlines-wp.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-rest.php';
		require_once dirname( __FILE__ ) . '/class-factsheet-content-rest.php';
		$this->factsheet_redirects = new WSUWP_Factsheet_Redirects( $this->post_type_slug, $this->archive_slug );
		$this->factsheet_archive = new WSUWP_Factsheet_Archive( $this->post_type_slug );
		$this->factsheet_admin_assets = new WSUWP_Factsheet_Admin_Assets( $this->post_type_slug );


		add_filter( 'admin_body_class', array( $this, 'add_factsheet_admin_body_classes' ) );
		add_action( 'admin_enqueue_scripts', array( $this->factsheet_admin_assets, 'admin_enqueue_scripts' ) );

		add_action( 'init', array( $this, 'register_post_type' ), 15 );
		add_action( 'init', 'WSUWP_Graduate_Degree_Program_Name_Taxonomy', 15 );
		add_action( 'init', 'WSUWP_Graduate_Degree_Degree_Type_Taxonomy', 15 );

		add_filter( 'query_vars', array( $this->factsheet_archive, 'add_gradfair_query_var' ) );
		add_action( 'init', array( $this->factsheet_archive, 'register_mirror_menu' ) );

		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'edit_form_after_title', array( $this, 'display_locked_title' ) );
		add_action( 'add_meta_boxes', array( $this, 'remove_meta_boxes' ), 99 );
		add_action( "save_post_{$this->post_type_slug}", array( $this, 'save_factsheet' ), 10, 2 );
		add_filter( 'update_post_metadata', array( 'WSUWP_Factsheet_Sanitizer', 'block_invalid_accepting' ), 10, 4 );
		add_filter( 'add_post_metadata', array( 'WSUWP_Factsheet_Sanitizer', 'block_invalid_accepting' ), 10, 4 );
		add_filter( 'update_post_metadata', array( 'WSUWP_Factsheet_Sanitizer', 'block_invalid_certificate_admission' ), 10, 4 );
		add_filter( 'add_post_metadata', array( 'WSUWP_Factsheet_Sanitizer', 'block_invalid_certificate_admission' ), 10, 4 );
		add_filter( "auth_post_meta_gsdp_certificate_admission_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "manage_{$this->post_type_slug}_posts_columns", array( $this, 'certificate_columns' ) );
		add_action( "manage_{$this->post_type_slug}_posts_custom_column", array( $this, 'certificate_column' ), 10, 2 );

		// Updated to use new filter format (since WP 4.9.8): auth_post_meta_{meta_key}_for_{post_type}
		// add_filter( "auth_post_meta_gsdp_degree_id_for_{$this->post_type_slug}", array( $this, 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "auth_post_meta_gsdp_degree_shortname_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "auth_post_meta_gsdp_include_in_programs_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "auth_post_meta_gsdp_application_url_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "auth_post_meta_gsdp_locations_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		add_filter( "auth_post_meta_gsdp_cas_codes_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_restricted_field' ), 100, 4 );
		$rest = new WSUWP_Factsheet_REST( $this->post_type_slug );
		add_action( 'rest_api_init', array( $rest, 'register_routes' ) );
		$content_rest = new WSUWP_Factsheet_Content_REST( $this->post_type_slug );
		add_action( 'rest_api_init', array( $content_rest, 'register_routes' ) );
		add_filter( "manage_{$this->post_type_slug}_posts_columns", array( 'WSUWP_Factsheet_Deadlines_WP', 'add_column' ) );
		add_action( "manage_{$this->post_type_slug}_posts_custom_column", array( 'WSUWP_Factsheet_Deadlines_WP', 'render_column' ), 10, 2 );
		add_filter( "auth_post_meta_gsdp_global_URL_for_{$this->post_type_slug}", array( 'WSUWP_Factsheet_Access', 'can_edit_global_campus_url' ), 100, 4 );
		add_filter( 'wp_insert_post_data', array( $this, 'manage_factsheet_title_update' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'show_factsheet_save_notices' ) );
		add_filter( 'redirect_post_location', array( $this, 'drop_success_message_on_errors' ), 10, 2 );
		add_action( 'admin_footer', array( $this, 'clear_factsheet_save_notices' ) );

		add_action( 'pre_get_posts', array( $this->factsheet_archive, 'adjust_factsheet_archive_query' ) );
		add_action( 'template_redirect', array( $this->factsheet_redirects, 'redirect_old_factsheet_urls' ) );
		add_action( 'template_redirect', array( $this->factsheet_redirects, 'redirect_private_factsheets' ) );

		add_filter( 'spine_get_title', array( $this->factsheet_archive, 'filter_factsheet_archive_title' ), 10, 3 );
		add_filter( 'post_row_actions', array( $this, 'remove_quick_edit_for_contributors_on_factsheets' ), 10, 2 );
	}

	/**
	 * Remove "Quick Edit" from row actions on the Factsheets list for Contributors.
	 *
	 * @param string[] $actions Row action links.
	 * @param \WP_Post $post    Post object.
	 * @return string[]
	 */
	public function remove_quick_edit_for_contributors_on_factsheets( $actions, $post ) {
		if ( $this->post_type_slug !== $post->post_type ) {
			return $actions;
		}
		if ( ! WSUWP_Factsheet_Access::user_is_restricted_contributor( get_current_user_id(), $post->ID ) ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		return $actions;
	}

	/**
	 * Add body classes on factsheet edit screen for conditional admin CSS.
	 *
	 * @param string|array $classes Existing body classes (string in older WP, array in WP 5.9+).
	 * @return string|array
	 */
	public function add_factsheet_admin_body_classes( $classes ) {
		$is_string = is_string( $classes );
		if ( $is_string ) {
			$classes = array_filter( array_map( 'trim', explode( ' ', $classes ) ) );
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return $is_string ? implode( ' ', $classes ) : $classes;
		}

		if ( 'gs-factsheet' !== $screen->id || ! in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return $is_string ? implode( ' ', $classes ) : $classes;
		}

		$user_id = get_current_user_id();
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( WSUWP_Factsheet_Access::user_is_restricted_contributor( $user_id, $post_id ) ) {
			$classes[] = 'gsdp-locked-editor';
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$classes[] = 'gsdp-eam-disabled';
		}

		return $is_string ? implode( ' ', $classes ) : $classes;
	}

	/**
	 * Register the degree program factsheet post type.
	 *
	 * @since 0.4.0
	 */
	public function register_post_type() {
		$labels = array(
			'name' => 'Factsheets',
			'singular_name' => 'Factsheet',
			'all_items' => 'All Factsheets',
			'add_new_item' => 'Add Factsheet',
			'edit_item' => 'Edit Factsheet',
			'new_item' => 'New Factsheet',
			'view_item' => 'View Factsheet',
			'search_items' => 'Search Factsheets',
			'not_found' => 'No factsheets found',
			'not_found_in_trash' => 'No factsheets found in trash',
		);

		$args = array(
			'labels' => $labels,
			'description' => 'Graduate degree program factsheets',
			'public' => true,
			'hierarchical' => false,
			'menu_icon' => 'dashicons-groups',
			'supports' => array(
				'title',
				'revisions',
			),
			'map_meta_cap' => true,
			'capabilities' => array(
				'create_posts' => 'manage_options',
			),
			'has_archive' => false,
			'rewrite' => array(
				'slug' => 'degrees',
				//'with_front' => false,
			),
		);
		register_post_type( $this->post_type_slug, $args );
	}


	/**
	 * Register the meta keys used to store degree factsheet data.
	 *
	 * @since 0.4.0
	 */
	public function certificate_columns( $columns ) {
		$columns['gsdp_certificate_admission'] = 'Certificate admission';
		return $columns;
	}

	public function certificate_column( $column, $post_id ) {
		if ( 'gsdp_certificate_admission' !== $column ) {
			return;
		}
		$audience = WSUWP_Factsheet_Data::get_certificate_admission( $post_id );
		if ( '' !== $audience ) {
			echo esc_html( WSUWP_Factsheet_Format::certificate_admission_label( $audience ) );
			if ( ! metadata_exists( 'post', $post_id, 'gsdp_certificate_admission' ) && 'direct' === $audience ) {
				echo '<br><span class="description">Default; confirm admission route</span>';
			}
		} else {
			echo '&mdash;';
		}
	}

	public function register_meta() {
		foreach ( $this->post_meta_keys as $key => $args ) {
			// We have several data types that are stored as strings.
			if ( 'float' === $args['type'] || 'deadlines' === $args['type'] || 'requirements' === $args['type'] ) {
				$args['type'] = 'string';
			}

			$args['show_in_rest'] = isset( $args['show_in_rest'] ) ? $args['show_in_rest'] : true;
			$args['single'] = true;
			register_meta( 'post', $key, $args );
		}
	}

	/**
	 * Show the title as text for a locked editor. The input stays in the form
	 * but is not shown, and the save restores the stored title and address.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function display_locked_title( $post ) {
		if ( $this->post_type_slug !== $post->post_type ) {
			return;
		}
		if ( ! WSUWP_Factsheet_Access::user_is_restricted_contributor( get_current_user_id(), $post->ID ) ) {
			return;
		}
		echo '<h2 class="gsdp-locked-title">' . esc_html( $post->post_title ) . '</h2>';
		echo '<p class="gsdp-locked-permalink">' . esc_html( get_permalink( $post ) ) . '</p>';
	}

	/**
	 * Add the meta boxes used to capture information about a degree factsheet.
	 *
	 * @since 0.4.0
	 *
	 * @param string $post_type
	 */
	public function add_meta_boxes( $post_type ) {
		if ( $this->post_type_slug !== $post_type ) {
			return;
		}

		add_meta_box( 'factsheet-primary', 'Factsheet Data', array( $this, 'display_factsheet_primary_meta_box' ), null, 'normal', 'high' );
		add_meta_box( 'factsheet-secondary', 'Factsheet Text Blocks', array( $this, 'display_factsheet_secondary_meta_box' ), null, 'normal', 'default' );
	}

	/**
	 * Removes unnecessary meta boxes from the factsheet screen.
	 *
	 * Note: Program Names and Degree Types taxonomy boxes are NOT removed here.
	 * They are greyed out (disabled) via CSS/JS in Factsheet_Admin_Assets::admin_enqueue_scripts() for
	 * restricted contributors.
	 *
	 * @since 0.7.0
	 * @since 1.4.0 Taxonomy boxes now greyed out instead of removed.
	 *
	 * @param string $post_type
	 */
	public function remove_meta_boxes( $post_type ) {
		if ( $this->post_type_slug !== $post_type ) {
			return;
		}

		remove_meta_box( 'wpseo_meta', $this->post_type_slug, 'normal' );
		remove_meta_box( 'eam_access_manager', $this->post_type_slug, 'side' );

		if ( WSUWP_Factsheet_Access::user_is_restricted_contributor( get_current_user_id() ) ) {
			remove_meta_box( 'gs-program-namediv', $this->post_type_slug, 'side' );
			remove_meta_box( 'tagsdiv-gs-degree-type', $this->post_type_slug, 'side' );
			remove_meta_box( 'gsdp-team-members', $this->post_type_slug, 'side' );
			add_meta_box(
				'gsdp-set-by-graduate-school',
				'Set by the Graduate School',
				array( $this, 'display_locked_summary' ),
				$this->post_type_slug,
				'side',
				'high'
			);
		}
	}

	/**
	 * Read-only names and classification for a locked editor.
	 *
	 * @param WP_Post $post Current factsheet.
	 */
	public function display_locked_summary( $post ) {
		$shortname = get_post_meta( $post->ID, 'gsdp_degree_shortname', true );
		$application = trim( (string) get_post_meta( $post->ID, 'gsdp_application_url', true ) );
		$included = get_post_meta( $post->ID, 'gsdp_include_in_programs', true );
		$locations = get_post_meta( $post->ID, 'gsdp_locations', true );
		if ( ! is_array( $locations ) ) {
			$locations = array();
		}
		$programs = get_the_terms( $post->ID, 'gs-program-name' );
		$types    = get_the_terms( $post->ID, 'gs-degree-type' );
		$program_names = array();
		$type_names    = array();
		if ( is_array( $programs ) ) {
			foreach ( $programs as $term ) {
				$program_names[] = $term->name;
			}
		}
		if ( is_array( $types ) ) {
			foreach ( $types as $term ) {
				$type_names[] = $term->name;
			}
		}
		$campus_lines = array();
		foreach ( $locations as $name => $status ) {
			if ( 'Yes' === $status ) {
				$campus_lines[] = $name;
			} elseif ( 'By Exception' === $status ) {
				$campus_lines[] = $name . ' (by exception)';
			}
		}
		$contact = apply_filters( 'gsdp_locked_fields_contact', 'To change these, email gradschool@wsu.edu.' );
		echo '<p class="gsdp-locked-intro">You can edit the program details in Factsheet Data. The Graduate School manages the items below.</p>';
		echo '<dl class="gsdp-locked-summary" data-gsdp-certificate-admission="' . esc_attr( WSUWP_Factsheet_Data::get_certificate_admission( $post->ID ) ) . '">';
		echo '<dt>Display name</dt><dd>' . esc_html( $shortname ? $shortname : 'Not set' ) . '</dd>';
		echo '<dt>Program Name</dt><dd>' . esc_html( $program_names ? implode( ', ', $program_names ) : 'Not set' ) . '</dd>';
		echo '<dt>Degree Type</dt><dd>' . esc_html( $type_names ? implode( ', ', $type_names ) : 'Not set' ) . '</dd>';
		$certificate_admission = WSUWP_Factsheet_Data::get_certificate_admission( $post->ID );
		if ( '' !== $certificate_admission ) {
			echo '<dt>Certificate admission</dt><dd>' . esc_html( WSUWP_Factsheet_Format::certificate_admission_label( $certificate_admission ) ) . '</dd>';
		}
		echo '<dt>Campuses</dt><dd>' . esc_html( $campus_lines ? implode( ', ', $campus_lines ) : 'None listed' ) . '</dd>';
		$facts = WSUWP_Factsheet_Data::get_factsheet_data( $post->ID );
		$state = $facts['public_accepting_state'];
		$has_contacts = false;
		foreach ( (array) $facts['gscontacts'] as $program_contact ) {
			$name = isset( $program_contact['name'] ) ? trim( (string) $program_contact['name'] ) : '';
			$email = isset( $program_contact['email'] ) ? trim( (string) $program_contact['email'] ) : '';
			if ( ! WSUWP_Factsheet_Format::is_empty( $name ) || ! WSUWP_Factsheet_Format::is_empty( $email ) ) {
				$has_contacts = true;
				break;
			}
		}
		if ( 'no' === $state ) {
			echo '<dt>Application guidance</dt><dd>Applications closed for this admission cycle.';
			echo $has_contacts ? ' A program contact action is shown.</dd>' : ' No program contact is configured.</dd>';
		} elseif ( 'accelerated' === $state ) {
			echo '<dt>4+1 next step</dt><dd><a href="' . esc_url( WSUWP_Factsheet_Format::accelerated_link_url() ) . '">4+1 application information</a></dd>';
		} elseif ( 'current-students' === $state ) {
			$instructions = WSUWP_Factsheet_Format::add_certificate_link_url( $application );
			echo '<dt>Adding this certificate</dt><dd>';
			if ( '' !== $instructions ) {
				echo '<a href="' . esc_url( $instructions ) . '">How to add this certificate</a>';
			} elseif ( $has_contacts ) {
				echo 'Contact the program about adding this certificate';
			} else {
				echo 'No add-certificate instructions or program contact is configured.';
			}
			echo '</dd>';
		} else {
			echo '<dt>Apply Now destination</dt><dd><a href="' . esc_url( home_url( '/apply/' ) ) . '">Common application page</a> (when applications are open)</dd>';
		}
		echo '<dt>Programs list</dt><dd>' . esc_html( ( '1' === (string) $included || 1 === $included ) ? 'Listed' : 'Not listed' ) . '</dd>';
		echo '</dl>';
		echo '<p class="description">' . esc_html( $contact ) . '</p>';
	}

	/**
	 * Captures the main set of data about a degree factsheet.
	 *
	 * @since 0.4.0
	 *
	 * @param WP_Post $post The current post object.
	 */
	public function display_factsheet_primary_meta_box( $post ) {
		$data = get_registered_metadata( 'post', $post->ID );

		wp_nonce_field( 'save-gsdp-primary', '_gsdp_primary_nonce' );

		$locked = WSUWP_Factsheet_Access::user_is_restricted_contributor( get_current_user_id(), $post->ID );
		$admin_only = array( 'gsdp_degree_shortname', 'gsdp_include_in_programs', 'gsdp_application_url', 'gsdp_locations', 'gsdp_cas_codes', 'gsdp_certificate_admission' );
		$saved_locations = get_post_meta( $post->ID, 'gsdp_locations', true );
		$global_on = is_array( $saved_locations ) && isset( $saved_locations['Global Campus (online)'] ) && 'Yes' === $saved_locations['Global Campus (online)'];

		foreach ( $this->post_meta_keys as $key => $meta ) {
			if ( ! isset( $data[ $key ] ) || ! isset( $data[ $key ][0] ) ) {
				$data[ $key ] = array( false );
			}
		}

		// Named groups, in the order an editor works. Each group is rendered only when it has fields.
		$groups = array(
			array(
				'legend' => 'Basics',
				'keys'   => array( 'gsdp_degree_shortname', 'gsdp_certificate_admission', 'gsdp_accepting_applications', 'gsdp_include_in_programs' ),
			),
			array(
				'legend' => 'Links',
				'keys'   => array( 'gsdp_degree_url', 'gsdp_program_handbook_url', 'gsdp_student_learning_outcome_url', 'gsdp_application_url' ),
			),
			array(
				'legend' => 'Numbers',
				'keys'   => array( 'gsdp_grad_students_total', 'gsdp_grad_faculty_total', 'gsdp_grad_core_faculty_total', 'gsdp_grad_students_aided' ),
				'help'   => 'A count of 0 is hidden on the public page.',
				'class'  => 'gsdp-group--grid',
			),
			array(
				'legend' => $locked ? 'Global Campus' : 'Campuses',
				'keys'   => array( 'gsdp_locations', 'gsdp_global_URL' ),
			),
			array(
				'legend' => 'Deadlines',
				'keys'   => array( 'gsdp_deadline_terms' ),
			),
			array(
				'legend' => 'Liaison CAS',
				'keys'   => array( 'gsdp_cas_codes' ),
			),
			array(
				'legend' => 'Testing requirements',
				'keys'   => array( 'gsdp_requirements', 'gsdp_requirements_gre' ),
			),
			array(
				'legend' => 'Contacts',
				'keys'   => array( 'gsdp_contacts' ),
			),
		);

		echo '<div class="factsheet-primary-inputs">';
		echo '<div id="gsdp-summary-slot"></div>';

		foreach ( $groups as $group ) {
			$keys = array();
			foreach ( $group['keys'] as $key ) {
				if ( 'gsdp_certificate_admission' === $key && ! WSUWP_Factsheet_Data::is_certificate( $post->ID ) ) {
					continue;
				}
				if ( ! isset( $this->post_meta_keys[ $key ] ) ) {
					continue;
				}
				if ( $locked && in_array( $key, $admin_only, true ) ) {
					continue;
				}
				if ( $locked && 'gsdp_global_URL' === $key && ! $global_on ) {
					continue;
				}
				$keys[] = $key;
			}
			if ( empty( $keys ) ) {
				continue;
			}
			$class = 'gsdp-group' . ( isset( $group['class'] ) ? ' ' . $group['class'] : '' );
			echo '<fieldset class="' . esc_attr( $class ) . '">';
			echo '<legend class="gsdp-group-legend">' . esc_html( $group['legend'] ) . '</legend>';
			echo '<div class="gsdp-group-fields">';
			foreach ( $keys as $key ) {
				WSUWP_Factsheet_Fields_Display::output_meta_box_html( $this->post_meta_keys[ $key ], $data, $key );
			}
			echo '</div>';
			if ( isset( $group['help'] ) ) {
				echo '<p class="description gsdp-group-help">' . esc_html( $group['help'] ) . '</p>';
			}
			echo '</fieldset>';
		}

		echo '</div>'; // End factsheet-primary-inputs.
	}

	/**
	 * Converts an old faculty relationship structure to one that uses a generated
	 * unique ID to track uniqueness.
	 *
	 * @since 1.2.0
	 *
	 * @param array   $faculty_relationships
	 * @param WP_Term $faculty_member
	 * @param string  $unique_id
	 *
	 * @return array
	 */
	private function convert_old_faculty_relationship_structure( $faculty_relationships, $faculty_member, $unique_id ) {
		$old_hash = md5( $faculty_member->name );

		if ( isset( $faculty_relationships[ $old_hash ] ) ) {
			$faculty_relationships[ $unique_id ] = $faculty_relationships[ $old_hash ];
		} elseif ( isset( $faculty_relationships[ $faculty_member->term_id ] ) ) {
			$faculty_relationships[ $unique_id ] = $faculty_relationships[ $faculty_member->term_id ];
		} else {
			$faculty_relationships[ $unique_id ] = array();
		}

		return $faculty_relationships[ $unique_id ];
	}


	/**
	 * Captures the secondary set of data about a degree factsheet.
	 *
	 * @since 0.7.0
	 *
	 * @param WP_Post $post The current post object.
	 */
	public function display_factsheet_secondary_meta_box( $post ) {
		$data = get_registered_metadata( 'post', $post->ID );

		echo '<div class="factsheet-primary-inputs">';

		foreach ( $this->post_meta_keys as $key => $meta ) {
			if ( ! isset( $data[ $key ] ) || ! isset( $data[ $key ][0] ) ) {
				$data[ $key ] = array( false );
			}

			if ( 'secondary' !== $meta['location'] ) {
				continue;
			}

			WSUWP_Factsheet_Fields_Display::output_meta_box_html( $meta, $data, $key );
		}

		echo '</div>'; // End factsheet-primary-inputs.
	}


	/**
	 * Prevents restricted contributors from editing a factsheet's title.
	 *
	 * Restricted contributors include:
	 * - Users assigned as factsheet team members
	 * - Users with WordPress contributor or author roles
	 *
	 * @since 1.1.0
	 * @since 1.4.0 Updated to use user_is_restricted_contributor() for role-based access.
	 *
	 * @param array $data
	 * @param array $postarr
	 *
	 * @return array
	 */
	public function manage_factsheet_title_update( $data, $postarr ) {
		if ( ! isset( $data['post_type'] ) || $this->post_type_slug !== $data['post_type'] ) {
			return $data;
		}
		$user = wp_get_current_user();

		if ( isset( $postarr['ID'] ) && WSUWP_Factsheet_Access::user_is_restricted_contributor( $user->ID, $postarr['ID'] ) ) {
			$existing_title = get_post_field( 'post_title', absint( $postarr['ID'] ) );
			$existing_name  = get_post_field( 'post_name', absint( $postarr['ID'] ) );
			if ( ! empty( $existing_title ) && $data['post_title'] !== $existing_title ) {
				$data['post_title'] = $existing_title;
			}
			if ( ! empty( $existing_name ) && $data['post_name'] !== $existing_name ) {
				$data['post_name'] = $existing_name;
			}
		}

		return $data;
	}

	/**
	 * Save additional data associated with a factsheet.
	 *
	 * @since 0.4.0
	 *
	 * @param int     $post_id
	 * @param WP_Post $post
	 */
	public function save_factsheet( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'auto-draft' === $post->post_status ) {
			return;
		}

		// Do not overwrite existing information during an import.
		if ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) {
			return;
		}

		if ( ! isset( $_POST['_gsdp_primary_nonce'] ) || ! wp_verify_nonce( $_POST['_gsdp_primary_nonce'], 'save-gsdp-primary' ) ) {
			return;
		}

		WSUWP_Factsheet_Data::preserve_legacy_certificate_admission( $post_id );
		$keys = get_registered_meta_keys( 'post' );
		$errors = array();
		$warnings = array();
		$rejected = array();
		$url_keys = array(
			'gsdp_application_url' => 'Application URL',
			'gsdp_program_handbook_url' => 'Handbook URL',
			'gsdp_student_learning_outcome_url' => 'Learning outcomes URL',
			'gsdp_degree_url' => 'Program website',
			'gsdp_global_URL' => 'Global Campus page URL',
		);
		$count_keys = array(
			'gsdp_grad_students_total' => 'Graduate students',
			'gsdp_grad_faculty_total' => 'Graduate faculty',
			'gsdp_grad_core_faculty_total' => 'Core faculty',
			'gsdp_grad_students_aided' => 'Students receiving assistantships',
		);

		foreach ( $this->post_meta_keys as $key => $meta ) {
			if ( ! isset( $_POST[ $key ] ) || ! isset( $keys[ $key ] ) || ! isset( $keys[ $key ]['sanitize_callback'] ) ) {
				continue;
			}
			if ( ! current_user_can( 'edit_post_meta', $post_id, $key ) ) {
				continue;
			}
			if ( in_array( $key, array( 'gsdp_deadline_terms', 'gsdp_cas_codes', 'gsdp_deadlines', 'gsdp_deadlines_prog' ), true ) ) {
				continue; // Deadlines and CAS codes are saved below; the old deadline fields are no longer edited here.
			}

			$value = wp_unslash( $_POST[ $key ] );
			if ( 'gsdp_certificate_admission' === $key ) {
				if ( ! WSUWP_Factsheet_Data::is_certificate( $post_id ) ) {
					continue;
				}
				if ( ! WSUWP_Factsheet_Format::is_certificate_admission( $value ) ) {
					$errors[] = array( 'target' => 'gsdp_certificate_admission', 'text' => 'Certificate admission was not changed. Choose Students may apply for admission to this certificate or Current WSU graduate students only.' );
					$rejected[ $key ] = is_string( $value ) ? $value : '';
					continue;
				}
			}

			if ( isset( $url_keys[ $key ] ) ) {
				if ( ! WSUWP_Factsheet_Format::is_valid_url( $value ) ) {
					$errors[] = array(
						'text'   => $url_keys[ $key ] . ' was not changed. Enter a full address that starts with https:// (or http://).',
						'target' => $key,
					);
					$rejected[ $key ] = is_string( $value ) ? $value : '';
					continue;
				}
			}

			if ( isset( $count_keys[ $key ] ) ) {
				if ( ! WSUWP_Factsheet_Format::is_valid_count( $value ) ) {
					$errors[] = array(
						'text'   => $count_keys[ $key ] . ' was not changed. Enter a whole number, 0 or greater.',
						'target' => $key,
					);
					$rejected[ $key ] = is_scalar( $value ) ? (string) $value : '';
					continue;
				}
			}

			if ( 'gsdp_accepting_applications' === $key && ! WSUWP_Factsheet_Format::is_accepting_value( $value ) ) {
				$errors[] = array(
					'text'   => 'Accepting applications was not changed. Choose Yes, No, or 4+1.',
					'target' => 'gsdp_accepting_applications-1',
				);
				$rejected[ $key ] = is_scalar( $value ) ? (string) $value : '';
				continue;
			}

			if ( 'gsdp_contacts' === $key && is_array( $value ) ) {
				$bad_rows = array();
				$position = 0;
				foreach ( $value as $row_key => $contact ) {
					$position++;
					$email = ( is_array( $contact ) && isset( $contact['email'] ) ) ? $contact['email'] : '';
					if ( ! WSUWP_Factsheet_Format::is_valid_email( $email ) ) {
						$bad_rows[] = $position;
					}
				}
				if ( ! empty( $bad_rows ) ) {
					$which = 1 === count( $bad_rows ) ? 'contact ' . $bad_rows[0] : 'contacts ' . implode( ' and ', $bad_rows );
					$errors[] = array(
						'text'   => 'No contact changes were saved. Check the email address for ' . $which . ' (for example, name@wsu.edu).',
						'target' => 'gsdp-contact-' . ( $bad_rows[0] - 1 ) . '-email',
					);
					$rejected[ $key ] = array_values( $value );
					continue;
				}
			}

			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}

		// Deadlines are checked against the campuses saved above.
		if ( isset( $_POST['gsdp_deadline_terms'] ) && is_array( $_POST['gsdp_deadline_terms'] ) && current_user_can( 'edit_post_meta', $post_id, 'gsdp_deadline_terms' ) ) {
			WSUWP_Factsheet_Deadlines_WP::save_from_edit_screen( $post_id, wp_unslash( $_POST['gsdp_deadline_terms'] ), null, $errors, $rejected ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized field by field.
		}
		if ( isset( $_POST['gsdp_cas_codes'] ) && is_array( $_POST['gsdp_cas_codes'] ) && current_user_can( 'edit_post_meta', $post_id, 'gsdp_cas_codes' ) ) {
			WSUWP_Factsheet_Deadlines_WP::save_codes_from_edit_screen( $post_id, wp_unslash( $_POST['gsdp_cas_codes'] ), $errors, $rejected ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked against the code pattern.
		}

		if ( ! empty( $errors ) || ! empty( $warnings ) ) {
			set_transient(
				'gsdp_save_' . get_current_user_id() . '_' . $post_id,
				array(
					'errors'   => $errors,
					'warnings' => $warnings,
					'rejected' => $rejected,
				),
				MINUTE_IN_SECONDS * 5
			);
		}

		/**
		 * Added the following to force update the last modified date since that doesn't happen
		 * when you are updating post meta.
		 */
		remove_action( "save_post_{$this->post_type_slug}", array( $this, 'save_factsheet' ), 10, 2 );

		global $wpdb;

		$wpdb->update(
			$wpdb->posts,
			array( 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ),
			array( 'ID' => $post_id )
		);
		clean_post_cache( $post_id );

		// end last modified update.
	}

	/**
	 * After a save with errors, drop WordPress's "Post updated" message so the page tells one story.
	 *
	 * @param string $location Redirect URL.
	 * @param int    $post_id  Post ID.
	 * @return string
	 */
	public function drop_success_message_on_errors( $location, $post_id ) {
		if ( $this->post_type_slug !== get_post_type( $post_id ) ) {
			return $location;
		}
		$notice = get_transient( 'gsdp_save_' . get_current_user_id() . '_' . $post_id );
		if ( is_array( $notice ) && ! empty( $notice['errors'] ) ) {
			$location = remove_query_arg( 'message', $location );
		}
		return $location;
	}

	/**
	 * Show save errors and warnings once after the redirect.
	 */
	public function show_factsheet_save_notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $this->post_type_slug !== $screen->post_type ) {
			return;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = get_transient( 'gsdp_save_' . get_current_user_id() . '_' . $post_id );
		if ( ! is_array( $notice ) ) {
			return;
		}
		if ( ! empty( $notice['errors'] ) ) {
			echo '<div class="notice notice-error gsdp-save-errors" id="gsdp-server-summary" tabindex="-1" role="alert">';
			echo '<p><strong>Some changes were saved, but the items below were not changed.</strong> Fix them and select Update again.</p><ul>';
			foreach ( $notice['errors'] as $error ) {
				$text   = is_array( $error ) && isset( $error['text'] ) ? $error['text'] : (string) $error;
				$target = is_array( $error ) && ! empty( $error['target'] ) ? $error['target'] : '';
				if ( '' !== $target ) {
					echo '<li><a href="#' . esc_attr( $target ) . '">' . esc_html( $text ) . '</a></li>';
				} else {
					echo '<li>' . esc_html( $text ) . '</li>';
				}
			}
			echo '</ul></div>';
		}
		if ( ! empty( $notice['warnings'] ) ) {
			echo '<div class="notice notice-warning"><ul>';
			foreach ( $notice['warnings'] as $warning ) {
				echo '<li>' . esc_html( $warning ) . '</li>';
			}
			echo '</ul></div>';
		}
	}

	/**
	 * Drop the save notice after the edit screen has rendered.
	 */
	public function clear_factsheet_save_notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || $this->post_type_slug !== $screen->post_type ) {
			return;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		delete_transient( 'gsdp_save_' . get_current_user_id() . '_' . $post_id );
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
		return WSUWP_Factsheet_Data::get_factsheet_data( $post_id );
	}

	/**
	 * Redirects a factsheet ID to its corresponding URL.
	 *
	 * @since 0.10.0
	 *
	 * @param int $degree_id
	 */
	public function redirect_factsheet_id( $degree_id ) {
		$this->factsheet_redirects->redirect_factsheet_id( $degree_id );
	}
}
