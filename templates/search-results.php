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
						esc_html__( 'Search results for: %s', 'wsuwp-plugin-graduate-school' ),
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

				<ul class="gs-search-results-list">
					<?php
					while ( $gs_query->have_posts() ) :
						$gs_query->the_post();
						?>
						<li class="gs-search-result">
							<a class="gs-search-result-link" href="<?php the_permalink(); ?>">
								<span class="gs-search-result-title"><?php the_title(); ?></span>
							</a>
							<?php $gs_excerpt = get_the_excerpt(); ?>
							<?php if ( $gs_excerpt ) : ?>
								<p class="gs-search-result-excerpt">
									<?php echo esc_html( wp_trim_words( $gs_excerpt, 30 ) ); ?>
								</p>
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
