<?php
/**
 * Custom search results template, loaded by Search_Results at /gs-search/.
 *
 * Renders inside the WSU theme's full block-based chrome (global header,
 * site header, navigation, site footer) by buffering the theme's
 * template-header and template-footer block markup around our content
 * and processing the whole thing through do_blocks() at once. This
 * mirrors how wsuwp-theme-wds-3's block-templates/template-single-page.php
 * wraps content.
 *
 * @package WSUWP\Plugin\Graduate
 */

defined( 'ABSPATH' ) || exit;

$gs_query    = \WSUWP\Plugin\Graduate\Search_Results::run_query();
$gs_keyword  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$gs_category = isset( $_GET['category_name'] ) ? sanitize_title( wp_unslash( $_GET['category_name'] ) ) : '';
$gs_tag      = isset( $_GET['tag'] ) ? sanitize_title( wp_unslash( $_GET['tag'] ) ) : '';
$gs_paged    = max( 1, (int) get_query_var( 'paged' ) );

$gs_has_theme_wrappers = class_exists( '\\WSUWP\\Theme\\WDS\\Theme' )
	&& method_exists( '\\WSUWP\\Theme\\WDS\\Theme', 'get_wsu_block_template' );

get_header();

ob_start();

if ( $gs_has_theme_wrappers ) {
	\WSUWP\Theme\WDS\Theme::get_wsu_block_template(
		'block-templates/template-header',
		'page',
		array(),
		false
	);
}
?>

<div class="gs-search-page">
	<div class="gs-search-page__inner">

		<header class="gs-search-page__header">
			<h1 class="gs-search-page__title">
				<?php
				if ( '' !== $gs_keyword ) {
					printf(
						/* translators: %s: search keywords. */
						esc_html__( 'Search', 'wsuwp-plugin-graduate-school'),
						'<em>' . esc_html( $gs_keyword ) . '</em>'
					);
				} else {
					esc_html_e( 'Search', 'wsuwp-plugin-graduate-school' );
				}
				?>
			</h1>
		</header>

		<?php echo do_shortcode( '[gs_search_form hide_filters="true"]' ); ?>

		<section class="gs-search-results">
			<?php if ( $gs_query->have_posts() ) : ?>

				<p class="gs-search-results-count">
					<?php
					printf(
						/* translators: %d: total number of results. */
						esc_html( _n( '%d result found.', '%d results found.', (int) $gs_query->found_posts, 'wsuwp-plugin-graduate-school' ) ),
						(int) $gs_query->found_posts
					);
					?>
				</p>

				<?php
				// Build a regex pattern from the user's keyword(s) so we can
				// bold each match inside the excerpt and (optionally) the title.
				$gs_highlight_pattern = '';
				if ( '' !== $gs_keyword ) {
					$gs_keyword_parts = preg_split( '/\s+/', trim( $gs_keyword ) );
					$gs_keyword_parts = array_filter( array_map( 'trim', (array) $gs_keyword_parts ) );
					if ( ! empty( $gs_keyword_parts ) ) {
						$gs_keyword_parts = array_map(
							static function ( $part ) {
								return preg_quote( $part, '/' );
							},
							$gs_keyword_parts
						);
						$gs_highlight_pattern = '/(' . implode( '|', $gs_keyword_parts ) . ')/i';
					}
				}
				?>
				<ul class="gs-search-results-list">
					<?php
					while ( $gs_query->have_posts() ) :
						$gs_query->the_post();

						$gs_permalink   = get_permalink();
						$gs_title       = get_the_title();
						$gs_date        = get_the_date();
						$gs_raw_excerpt = wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 30 );
						$gs_thumb_html  = has_post_thumbnail() ? get_the_post_thumbnail( get_the_ID(), 'thumbnail', array( 'class' => 'gs-search-result__thumb-img' ) ) : '';

						$gs_excerpt_safe = esc_html( $gs_raw_excerpt );
						if ( '' !== $gs_highlight_pattern && '' !== $gs_excerpt_safe ) {
							$gs_excerpt_safe = preg_replace( $gs_highlight_pattern, '<strong>$1</strong>', $gs_excerpt_safe );
						}
						?>
						<li class="gs-search-result gs-search-result--google">
							<div class="gs-search-result__main">
								<a class="gs-search-result__title-link" href="<?php echo esc_url( $gs_permalink ); ?>">
									<h2 class="gs-search-result__title"><?php echo esc_html( $gs_title ); ?></h2>
								</a>
								<div class="gs-search-result__url"><?php echo esc_html( $gs_permalink ); ?></div>

								<?php if ( '' !== $gs_excerpt_safe ) : ?>
									<p class="gs-search-result__snippet">
										<?php if ( $gs_date ) : ?>
											<span class="gs-search-result__date"><?php echo esc_html( $gs_date ); ?></span>
											<span class="gs-search-result__sep"> &mdash; </span>
										<?php endif; ?>
										<?php echo wp_kses( $gs_excerpt_safe, array( 'strong' => array() ) ); ?>
									</p>
								<?php endif; ?>
							</div>

							<?php if ( '' !== $gs_thumb_html ) : ?>
								<a class="gs-search-result__thumb" href="<?php echo esc_url( $gs_permalink ); ?>" aria-hidden="true" tabindex="-1">
									<?php echo $gs_thumb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
							<?php endif; ?>
						</li>
					<?php endwhile; ?>
				</ul>

				<?php
				wp_reset_postdata();

				$gs_big        = 999999999;
				$gs_base_url   = \WSUWP\Plugin\Graduate\Search_Results::get_url() . 'page/' . $gs_big . '/';
				$gs_query_args = array();
				if ( '' !== $gs_keyword ) {
					$gs_query_args['s'] = $gs_keyword;
				}
				if ( '' !== $gs_category ) {
					$gs_query_args['category_name'] = $gs_category;
				}
				if ( '' !== $gs_tag ) {
					$gs_query_args['tag'] = $gs_tag;
				}
				if ( ! empty( $gs_query_args ) ) {
					$gs_base_url = add_query_arg( $gs_query_args, $gs_base_url );
				}

				$gs_pagination = paginate_links( array(
					'base'      => str_replace( $gs_big, '%#%', $gs_base_url ),
					'format'    => '',
					'current'   => $gs_paged,
					'total'     => (int) $gs_query->max_num_pages,
					'prev_text' => esc_html__( 'Previous', 'wsuwp-plugin-graduate-school' ),
					'next_text' => esc_html__( 'Next', 'wsuwp-plugin-graduate-school' ),
				) );

				if ( $gs_pagination ) :
					?>
					<nav class="gs-search-pagination" aria-label="<?php esc_attr_e( 'Search results pages', 'wsuwp-plugin-graduate-school' ); ?>">
						<?php echo wp_kses_post( $gs_pagination ); ?>
					</nav>
					<?php
				endif;
				?>

			<?php else : ?>

				<p class="gs-search-no-results">
					<?php esc_html_e( 'No results found. Try adjusting your search or filters.', 'wsuwp-plugin-graduate-school' ); ?>
				</p>

			<?php endif; ?>
		</section>
	</div>
</div>

<?php
if ( $gs_has_theme_wrappers ) {
	\WSUWP\Theme\WDS\Theme::get_wsu_block_template(
		'block-templates/template-footer',
		'page',
		array(),
		false
	);
}

$gs_page_markup = ob_get_clean();

// The theme's template-header / template-footer open and close block wrappers
// across two files (wrapper-site, wrapper-content, wrapper-main). They must be
// processed by do_blocks() as a single string for the opening/closing tags to
// pair up. Falls back to echoing raw HTML when the theme is unavailable.
if ( $gs_has_theme_wrappers ) {
	echo do_blocks( $gs_page_markup );
} else {
	echo $gs_page_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

get_footer();
