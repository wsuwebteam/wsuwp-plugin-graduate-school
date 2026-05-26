<?php

namespace WSUWP\Plugin\Graduate;

/**
 * Custom search results endpoint at /gs-search/.
 *
 * Registers a rewrite rule that maps /gs-search/ (and paginated
 * /gs-search/page/N/) to a plugin-provided template, so [gs_search_form]
 * is decoupled from WordPress's native /?s= search page and the theme's
 * search.php. The template renders the form and runs its own WP_Query
 * against $_GET['s'], $_GET['category_name'], and $_GET['tag'].
 *
 * @since 1.2.8
 */
class Search_Results {

	const ENDPOINT      = 'gs-search';
	const QUERY_VAR     = 'gs_search';
	const FLUSH_VERSION = '1';
	const FLUSH_OPTION  = 'gs_search_rewrite_version';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_var' ) );
		add_filter( 'template_include', array( __CLASS__, 'load_template' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'force_no_main_query_on_endpoint' ) );
	}

	public static function register_rewrite() {
		add_rewrite_rule(
			'^' . self::ENDPOINT . '/?$',
			'index.php?' . self::QUERY_VAR . '=1',
			'top'
		);

		add_rewrite_rule(
			'^' . self::ENDPOINT . '/page/([0-9]+)/?$',
			'index.php?' . self::QUERY_VAR . '=1&paged=$matches[1]',
			'top'
		);

		// Flush once whenever FLUSH_VERSION changes (idempotent on subsequent loads).
		if ( get_option( self::FLUSH_OPTION ) !== self::FLUSH_VERSION ) {
			flush_rewrite_rules( false );
			update_option( self::FLUSH_OPTION, self::FLUSH_VERSION );
		}
	}

	public static function register_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	public static function is_search_endpoint() {
		return (bool) get_query_var( self::QUERY_VAR );
	}

	/**
	 * Suppress the main query on our endpoint; the template runs its own.
	 *
	 * @param \WP_Query $query Query instance.
	 */
	public static function force_no_main_query_on_endpoint( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! self::is_search_endpoint() ) {
			return;
		}

		// Empty the main query so the template can render its own WP_Query
		// without any of the theme's search.php / archive behavior.
		$query->set( 'post__in', array( 0 ) );
		$query->set( 'posts_per_page', 1 );
	}

	public static function load_template( $template ) {
		if ( ! self::is_search_endpoint() ) {
			return $template;
		}

		global $wp_query;

		// Avoid 404 and force a 200 OK.
		$wp_query->is_home = false;
		$wp_query->is_404  = false;
		status_header( 200 );

		$custom = Plugin::get( 'dir' ) . 'templates/search-results.php';

		if ( file_exists( $custom ) ) {
			return $custom;
		}

		return $template;
	}

	public static function maybe_enqueue_assets() {
		if ( ! self::is_search_endpoint() ) {
			return;
		}

		\wp_enqueue_style(
			'gs-search-form',
			Plugin::get( 'url' ) . 'css/search-form.css',
			array(),
			Plugin::get( 'version' )
		);
	}

	/**
	 * URL of the search results endpoint.
	 *
	 * @return string
	 */
	public static function get_url() {
		return \home_url( '/' . self::ENDPOINT . '/' );
	}

	/**
	 * Run the search query from $_GET parameters.
	 *
	 * Mirrors the strict taxonomy behavior the [gs_search_form] previously
	 * applied via pre_get_posts on the native search page.
	 *
	 * @return \WP_Query
	 */
	public static function run_query() {
		$s        = isset( $_GET['s'] ) ? \sanitize_text_field( \wp_unslash( $_GET['s'] ) ) : '';
		$cat_slug = isset( $_GET['category_name'] ) ? \sanitize_title( \wp_unslash( $_GET['category_name'] ) ) : '';
		$tag_slug = isset( $_GET['tag'] ) ? \sanitize_title( \wp_unslash( $_GET['tag'] ) ) : '';
		$paged    = max( 1, (int) \get_query_var( 'paged' ) );

		$args = array(
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'paged'          => $paged,
			'no_found_rows'  => false,
		);

		if ( '' !== $s ) {
			$args['s'] = $s;
		}

		$tax_query = array();

		if ( '' !== $cat_slug ) {
			$tax_query[] = array(
				'taxonomy'         => 'category',
				'field'            => 'slug',
				'terms'            => array( $cat_slug ),
				'include_children' => false,
			);
		}

		if ( '' !== $tag_slug ) {
			$tax_query[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => array( $tag_slug ),
			);
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$args['tax_query'] = $tax_query;
		}

		return new \WP_Query( $args );
	}
}

Search_Results::init();
