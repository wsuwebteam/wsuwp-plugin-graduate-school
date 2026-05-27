<?php

namespace WSUWP\Plugin\Graduate;

/**
 * Provides a [gs_search_form] shortcode that renders a search form with
 * WordPress category and tag filters.
 *
 * On submit the form posts to the plugin's custom /gs-search/ endpoint
 * (see Search_Results), which loads its own template and runs its own
 * WP_Query. The form intentionally bypasses WordPress's native /?s=
 * search page and the active theme's search.php.
 *
 * @since 1.2.5
 */
class Search_Form {

	public static function init() {
		add_shortcode( 'gs_search_form', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );
	}

	public static function maybe_enqueue_assets() {
		global $post;

		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'gs_search_form' ) ) {
			self::enqueue_styles();
		}
	}

	private static function enqueue_styles() {
		if ( wp_style_is( 'gs-search-form', 'enqueued' ) ) {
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
	 * Shortcode callback.
	 *
	 * Attributes:
	 *   site_category_slug – lock search to a WP category (e.g. gsvp, gscd)
	 *   tag_slug           – lock search to a WP tag
	 *   show_tags          – optional, set "true"/"1" to show tag dropdown (hidden by default)
	 *   hide_filters       – optional, set "true"/"1" to hide BOTH the category and tag
	 *                        dropdowns. Currently-active category/tag from the URL are
	 *                        preserved as hidden inputs so re-submitting keeps the
	 *                        same filter scope. Useful on the search results page.
	 *
	 * When a slug is set the corresponding dropdown is replaced with a
	 * hidden input so the search is always scoped to that term.
	 *
	 * Usage:
	 *   [gs_search_form]
	 *   [gs_search_form site_category_slug="gsvp"]
	 *   [gs_search_form show_tags="true"]
	 *   [gs_search_form hide_filters="true"]
	 *   [gs_search_form site_category_slug="gscd" tag_slug="fellowships"]
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts( array(
			'site_category_slug' => '',
			'tag_slug'           => '',
			'show_tags'          => 'false',
			'hide_filters'       => 'false',
		), $atts, 'gs_search_form' );

		self::enqueue_styles();

		$locked_cat   = ! empty( $atts['site_category_slug'] );
		$locked_tag   = ! empty( $atts['tag_slug'] );
		$show_tags    = filter_var( $atts['show_tags'], FILTER_VALIDATE_BOOLEAN );
		$hide_filters = filter_var( $atts['hide_filters'], FILTER_VALIDATE_BOOLEAN );

		$current_s   = isset( $_GET['s'] ) ? \sanitize_text_field( \wp_unslash( $_GET['s'] ) ) : '';
		$current_cat = isset( $_GET['category_name'] ) ? \sanitize_title( \wp_unslash( $_GET['category_name'] ) ) : '';
		$current_tag = isset( $_GET['tag'] ) ? \sanitize_title( \wp_unslash( $_GET['tag'] ) ) : '';

		$action_url = class_exists( __NAMESPACE__ . '\\Search_Results' )
			? Search_Results::get_url()
			: \trailingslashit( \get_home_url() );

		$categories = \get_terms( array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
		) );

		$tags = array();
		if ( $show_tags && ! $locked_tag ) {
			$maybe_tags = \get_terms( array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => true,
			) );
			if ( ! is_wp_error( $maybe_tags ) && ! empty( $maybe_tags ) ) {
				$tags = $maybe_tags;
			}
		}

		ob_start();
		?>
		<div class="gs-search-form-wrap">
			<form class="gs-search-form" method="get" action="<?php echo esc_url( $action_url ); ?>">
				<div class="gs-search-form-fields">
					<div class="gs-search-form-row gs-search-form-row--primary">
						<div class="gs-search-field gs-search-field--keyword">
							<label class="screen-reader-text" for="gs-s"><?php esc_html_e( 'Search for:', 'wsuwp-plugin-graduate-school' ); ?></label>
							<input type="text"
								   id="gs-s"
								   name="s"
								   value="<?php echo esc_attr( $current_s ); ?>"
								   placeholder="<?php esc_attr_e( 'Search', 'wsuwp-plugin-graduate-school' ); ?>" />
						</div>
						<div class="gs-search-form-actions">
							<input type="submit" id="gs-searchsubmit" class="gs-search-submit" value="<?php esc_attr_e( 'Search', 'wsuwp-plugin-graduate-school' ); ?>" />
						</div>
					</div>

					<?php if ( ! $hide_filters && ! $locked_cat && ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
						<div class="gs-search-field gs-search-field--taxonomy">
							<label for="gs-category"><?php esc_html_e( 'Category', 'wsuwp-plugin-graduate-school' ); ?></label>
							<select id="gs-category" name="category_name">
								<option value=""><?php esc_html_e( 'All Categories', 'wsuwp-plugin-graduate-school' ); ?></option>
								<?php foreach ( $categories as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current_cat, $term->slug ); ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>

					<?php if ( ! $hide_filters && $show_tags && ! $locked_tag && ! empty( $tags ) ) : ?>
						<div class="gs-search-field gs-search-field--taxonomy">
							<label for="gs-tag"><?php esc_html_e( 'Tag', 'wsuwp-plugin-graduate-school' ); ?></label>
							<select id="gs-tag" name="tag">
								<option value=""><?php esc_html_e( 'All Tags', 'wsuwp-plugin-graduate-school' ); ?></option>
								<?php foreach ( $tags as $term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current_tag, $term->slug ); ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
				</div>

				<?php
				if ( $locked_cat ) {
					$cat_term = \get_term_by( 'slug', $atts['site_category_slug'], 'category' );
					if ( $cat_term ) {
						printf(
							'<input type="hidden" name="category_name" value="%s" />',
							esc_attr( $atts['site_category_slug'] )
						);
					}
				} elseif ( $hide_filters && '' !== $current_cat ) {
					printf(
						'<input type="hidden" name="category_name" value="%s" />',
						esc_attr( $current_cat )
					);
				}

				if ( $locked_tag ) {
					$tag_term = \get_term_by( 'slug', $atts['tag_slug'], 'post_tag' );
					if ( $tag_term ) {
						printf(
							'<input type="hidden" name="tag" value="%s" />',
							esc_attr( $atts['tag_slug'] )
						);
					}
				} elseif ( $hide_filters && '' !== $current_tag ) {
					printf(
						'<input type="hidden" name="tag" value="%s" />',
						esc_attr( $current_tag )
					);
				}
				?>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}
}

Search_Form::init();
