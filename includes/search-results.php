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
	 * Builds a WP_Query that combines a free-text keyword with strict
	 * category and tag taxonomy filters (AND'd together) and respects
	 * the paged query var so /gs-search/page/N/ works.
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

	/**
	 * Split a raw search keyword string into individual, trimmed parts.
	 *
	 * @param string $keyword Raw keyword(s) from $_GET['s'].
	 * @return string[]
	 */
	public static function get_keyword_parts( $keyword ) {
		$keyword = (string) $keyword;
		if ( '' === trim( $keyword ) ) {
			return array();
		}

		$parts = preg_split( '/\s+/', trim( $keyword ) );
		$parts = array_filter( array_map( 'trim', (array) $parts ) );

		return array_values( $parts );
	}

	/**
	 * Build a case-insensitive regex pattern that matches any of the parts.
	 *
	 * @param string[] $keyword_parts Output of get_keyword_parts().
	 * @return string  Regex pattern with one capture group, or '' if none.
	 */
	public static function build_highlight_pattern( $keyword_parts ) {
		if ( empty( $keyword_parts ) ) {
			return '';
		}

		$quoted = array_map(
			static function ( $part ) {
				return preg_quote( $part, '/' );
			},
			$keyword_parts
		);

		return '/(' . implode( '|', $quoted ) . ')/i';
	}

	/**
	 * Wrap keyword matches inside already-escaped text with <strong>.
	 *
	 * @param string $escaped_text Text that has already been esc_html()'d.
	 * @param string $pattern      Regex pattern from build_highlight_pattern().
	 * @return string
	 */
	public static function highlight( $escaped_text, $pattern ) {
		if ( '' === $pattern || '' === $escaped_text ) {
			return $escaped_text;
		}

		$result = preg_replace( $pattern, '<strong>$1</strong>', $escaped_text );

		return ( null === $result ) ? $escaped_text : $result;
	}

	/**
	 * Build an excerpt centered on the first occurrence of any keyword part
	 * inside the post content, so the snippet shows the matched context
	 * rather than always the first N words of the post.
	 *
	 * Falls back to the post's standard excerpt when there is no keyword
	 * or when no match is found in the content.
	 *
	 * @param int      $post_id       Post ID.
	 * @param string[] $keyword_parts Output of get_keyword_parts().
	 * @param int      $word_count    Approximate number of words to return.
	 * @return string Plain text (not HTML-escaped, not highlighted).
	 */
	public static function get_contextual_excerpt( $post_id, $keyword_parts, $word_count = 30 ) {
		$content = (string) \get_post_field( 'post_content', $post_id );
		$content = \wp_strip_all_tags( \strip_shortcodes( $content ) );
		$content = trim( (string) preg_replace( '/\s+/', ' ', $content ) );

		$fallback = (string) \wp_strip_all_tags( (string) \get_the_excerpt( $post_id ) );
		$fallback = trim( (string) preg_replace( '/\s+/', ' ', $fallback ) );
		if ( '' === $fallback ) {
			$fallback = $content;
		}

		if ( empty( $keyword_parts ) || '' === $content ) {
			return \wp_trim_words( $fallback, $word_count );
		}

		$first_match = false;
		foreach ( $keyword_parts as $part ) {
			if ( '' === $part ) {
				continue;
			}
			$pos = stripos( $content, $part );
			if ( false !== $pos && ( false === $first_match || $pos < $first_match ) ) {
				$first_match = $pos;
			}
		}

		if ( false === $first_match ) {
			return \wp_trim_words( $fallback, $word_count );
		}

		$words_before = (int) floor( $word_count / 2 );
		$words_after  = $word_count - $words_before;

		$before_text = (string) substr( $content, 0, (int) $first_match );
		$after_text  = (string) substr( $content, (int) $first_match );

		$before_arr = ( '' !== $before_text )
			? preg_split( '/\s+/', $before_text, -1, PREG_SPLIT_NO_EMPTY )
			: array();
		$after_arr  = preg_split( '/\s+/', $after_text, -1, PREG_SPLIT_NO_EMPTY );

		$before_arr = is_array( $before_arr ) ? $before_arr : array();
		$after_arr  = is_array( $after_arr ) ? $after_arr : array();

		$before_slice = array_slice( $before_arr, -$words_before );
		$after_slice  = array_slice( $after_arr, 0, $words_after );

		$combined = trim( implode( ' ', $before_slice ) . ' ' . implode( ' ', $after_slice ) );

		$prefix = ( $first_match > 0 && count( $before_arr ) > count( $before_slice ) ) ? '… ' : '';
		$suffix = ( count( $after_arr ) > count( $after_slice ) ) ? ' …' : '';

		return $prefix . $combined . $suffix;
	}
}

Search_Results::init();
