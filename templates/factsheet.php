<?php
/**
 * Public factsheet.
 *
 * @var array $factsheet_data
 */

$campuses = array();
foreach ( $factsheet_data['locations'] as $location_name => $location_status ) {
	if ( 'Yes' !== $location_status ) {
		continue;
	}
	$campuses[] = $location_name;
}

$groups = WSUWP_Factsheet_Deadlines::for_display(
	isset( $factsheet_data['deadline_terms'] ) ? $factsheet_data['deadline_terms'] : null,
	$factsheet_data['deadlines'],
	$factsheet_data['deadlines_prog'],
	array_values( array_intersect( WSUWP_Factsheet_Deadlines::CAMPUSES, $campuses ) ),
	$factsheet_data['public_accepting_state']
);

$program_links = array();
$degree_url = isset( $factsheet_data['degree_url'] ) ? trim( (string) $factsheet_data['degree_url'] ) : '';
if ( ! WSUWP_Factsheet_Format::is_empty( $degree_url, 'website' ) ) {
	$program_links[] = array(
		'label' => 'Program website',
		'url'   => $degree_url,
	);
}
$handbook_url = isset( $factsheet_data['handbook_url'] ) ? trim( (string) $factsheet_data['handbook_url'] ) : '';
if ( ! WSUWP_Factsheet_Format::is_empty( $handbook_url ) ) {
	$program_links[] = array(
		'label' => 'Program handbook',
		'url'   => $handbook_url,
	);
}
$outcomes_url = isset( $factsheet_data['student_learning_outcome_url'] ) ? trim( (string) $factsheet_data['student_learning_outcome_url'] ) : '';
if ( ! WSUWP_Factsheet_Format::is_empty( $outcomes_url ) ) {
	$program_links[] = array(
		'label' => 'Learning outcomes',
		'url'   => $outcomes_url,
	);
}

$numbers = array();
$number_fields = array(
	'students'     => 'Graduate students',
	'totalfac'     => 'Graduate faculty',
	'totalcorefac' => 'Core faculty',
	'aided'        => 'Students receiving assistantships',
);
foreach ( $number_fields as $number_key => $number_label ) {
	if ( ! isset( $factsheet_data[ $number_key ] ) || WSUWP_Factsheet_Format::is_empty( $factsheet_data[ $number_key ], 'count' ) ) {
		continue;
	}
	$numbers[] = array(
		'label' => $number_label,
		'value' => $factsheet_data[ $number_key ],
	);
}

$score_lines = array();
if ( is_array( $factsheet_data['requirements'] ) ) {
	foreach ( $factsheet_data['requirements'] as $requirement ) {
		$score = isset( $requirement['score'] ) ? trim( (string) $requirement['score'] ) : '';
		$test  = isset( $requirement['test'] ) ? trim( (string) $requirement['test'] ) : '';
		$note  = isset( $requirement['description'] ) ? trim( (string) $requirement['description'] ) : '';
		// A test name alone (for example "GRE" with no score) says nothing: show a row only when it has a score or a note.
		if ( WSUWP_Factsheet_Format::is_empty( $score ) && WSUWP_Factsheet_Format::is_empty( $note ) ) {
			continue;
		}
		$score_lines[] = array(
			'test'  => $test,
			'score' => $score,
			'note'  => $note,
		);
	}
}

$extra_lines = array();
if ( is_array( $factsheet_data['requirements_gre'] ) ) {
	foreach ( $factsheet_data['requirements_gre'] as $requirement ) {
		$test     = isset( $requirement['test'] ) ? trim( (string) $requirement['test'] ) : '';
		$required = isset( $requirement['required'] ) ? trim( (string) $requirement['required'] ) : '';
		if ( WSUWP_Factsheet_Format::is_empty( $test ) || WSUWP_Factsheet_Format::is_empty( $required, 'term' ) ) {
			continue;
		}
		$extra_lines[] = array(
			'test'     => $test,
			'required' => 'No' === $required ? 'Not required' : ( 'Yes' === $required ? 'Required' : $required ),
		);
	}
}

$contacts = array();
if ( isset( $factsheet_data['gscontacts'] ) && is_array( $factsheet_data['gscontacts'] ) ) {
	foreach ( $factsheet_data['gscontacts'] as $contact ) {
		$name  = isset( $contact['name'] ) ? trim( (string) $contact['name'] ) : '';
		$email = isset( $contact['email'] ) ? trim( (string) $contact['email'] ) : '';
		if ( WSUWP_Factsheet_Format::is_empty( $name ) && WSUWP_Factsheet_Format::is_empty( $email ) ) {
			continue;
		}
		$contacts[] = array(
			'name'  => $name,
			'email' => $email,
		);
	}
}

$text_sections = array(
	'description'            => 'Degree description',
	'admission_requirements' => 'Admission requirements',
	'student_opportunities'  => 'Student opportunities',
	'career_opportunities'   => 'Career opportunities',
	'career_placements'      => 'Career placements',
);
$sections = array();
foreach ( $text_sections as $section_key => $section_heading ) {
	if ( ! isset( $factsheet_data[ $section_key ] ) || WSUWP_Factsheet_Format::is_empty( $factsheet_data[ $section_key ] ) ) {
		continue;
	}
	$section_html = WSUWP_Factsheet_Format::clean_html( apply_filters( 'the_content', $factsheet_data[ $section_key ] ), true );
	if ( '' === trim( wp_strip_all_tags( $section_html ) ) ) {
		continue;
	}
	$sections[] = array(
		'key'     => $section_key,
		'heading' => $section_heading,
		'html'    => $section_html,
	);
}

$has_contacts = ! empty( $contacts );
$state        = $factsheet_data['public_accepting_state'];

// The degree description sits beside By the numbers; the other text sections follow the help cards.
$description   = null;
$long_sections = array();
foreach ( $sections as $section ) {
	if ( 'description' === $section['key'] && null === $description ) {
		$description = $section;
	} else {
		$long_sections[] = $section;
	}
}

/**
 * One deadline block: optional campus heading, optional policy tag or text, then label/date pairs.
 *
 * @param array $block Block from WSUWP_Factsheet_Deadlines.
 */
$render_deadline_block = function ( $block ) {
	$policy = array();
	$texts  = array();
	$dated  = array();
	foreach ( $block['parts'] as $part ) {
		if ( ! empty( $part['policy'] ) ) {
			$policy[] = $part['value'];
		} elseif ( '' === $part['label'] ) {
			$texts[] = $part['value'];
		} else {
			$dated[] = $part;
		}
	}
	// Real dates ("January 10") never wrap. Older free-text values ("December 15 - priority review…") may.
	$date_pattern = '/^(January|February|March|April|May|June|July|August|September|October|November|December) [0-9]{1,2}$/';
	$has_text     = false;
	foreach ( $dated as $part ) {
		if ( ! preg_match( $date_pattern, $part['value'] ) ) {
			$has_text = true;
		}
	}
	$classes = 'factsheet-block';
	if ( $has_text ) {
		$classes .= ' factsheet-block--text';
	} elseif ( 1 === count( $dated ) && empty( $policy ) ) {
		$classes .= ' factsheet-block--single';
	}
	echo '<div class="' . esc_attr( $classes ) . '">';
	if ( '' !== $block['campuses'] ) {
		echo '<h4 class="factsheet-block-campus">' . esc_html( $block['campuses'] ) . '</h4>';
	}
	foreach ( $policy as $value ) {
		echo '<div class="factsheet-deadline-policy">' . esc_html( $value ) . '</div>';
	}
	foreach ( $texts as $value ) {
		echo '<div class="factsheet-deadline-text">' . esc_html( $value ) . '</div>';
	}
	if ( $dated ) {
		echo '<dl class="factsheet-date-list">';
		foreach ( $dated as $part ) {
			$text = ! preg_match( $date_pattern, $part['value'] );
			echo '<div><dt>' . esc_html( $part['label'] ) . '</dt><dd' . ( $text ? ' class="factsheet-date-text"' : '' ) . '>' . esc_html( $part['value'] ) . '</dd></div>';
		}
		echo '</dl>';
	}
	echo '</div>';
};
?>
<div class="factsheet">
	<div class="factsheet-status-area">
		<?php if ( 'no' === $state ) : ?>
			<div class="factsheet-status factsheet-status--closed">
				<div class="factsheet-status-text"><?php echo esc_html( WSUWP_Factsheet_Format::accepting_public_text( 'no' ) ); ?></div>
				<?php if ( $has_contacts ) : ?>
					<p class="factsheet-status-action"><a href="#factsheet-contacts">Contact the program about future admission</a></p>
				<?php endif; ?>
			</div>
		<?php elseif ( 'current-students' === $state ) : ?>
			<?php $add_certificate_url = WSUWP_Factsheet_Format::add_certificate_link_url( isset( $factsheet_data['application_url'] ) ? $factsheet_data['application_url'] : '' ); ?>
			<div class="factsheet-status factsheet-status--current">
				<div class="factsheet-status-text"><?php echo esc_html( WSUWP_Factsheet_Format::accepting_public_text( 'current-students' ) ); ?></div>
				<p class="factsheet-status-detail">Students enrolled in a WSU graduate program can add this certificate.</p>
				<?php if ( '' !== $add_certificate_url ) : ?>
					<p class="factsheet-status-action"><a href="<?php echo esc_url( $add_certificate_url ); ?>">How to add this certificate</a></p>
				<?php elseif ( $has_contacts ) : ?>
					<p class="factsheet-status-action"><a href="#factsheet-contacts">Contact the program about adding this certificate</a></p>
				<?php endif; ?>
			</div>
		<?php elseif ( 'accelerated' === $state ) : ?>
			<div class="factsheet-status factsheet-status--accelerated">
				<div class="factsheet-status-text"><?php echo esc_html( WSUWP_Factsheet_Format::accepting_public_text( 'accelerated' ) ); ?></div>
				<p class="factsheet-status-action"><a href="<?php echo esc_url( WSUWP_Factsheet_Format::accelerated_link_url() ); ?>">How to apply through the 4+1 pathway</a></p>
			</div>
		<?php else : ?>
			<div class="factsheet-actions">
				<a class="wsu-button factsheet-apply-button" href="<?php echo esc_url( home_url( '/apply/' ) ); ?>">Apply Now</a>
				<?php if ( $has_contacts ) : ?>
					<a class="factsheet-contact-link" href="#factsheet-contacts">Contact the program</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $campuses ) ) : ?>
		<section class="factsheet-campuses" aria-labelledby="factsheet-campuses-heading">
			<h2 id="factsheet-campuses-heading" class="factsheet-campuses-heading"><?php echo count( $campuses ) > 1 ? 'Campuses' : 'Campus'; ?></h2>
			<ul class="factsheet-campus-list">
				<?php foreach ( $campuses as $campus_name ) : ?>
					<li>
						<?php if ( 'Global Campus (online)' === $campus_name && ! WSUWP_Factsheet_Format::is_empty( $factsheet_data['global_URL'] ) ) : ?>
							<a href="<?php echo esc_url( $factsheet_data['global_URL'] ); ?>" target="_blank" rel="noopener">Global Campus (online)<?php echo WSUWP_Factsheet_Format::external_marker(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php else : ?>
							<?php echo esc_html( $campus_name ); ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $groups ) ) : ?>
		<section class="factsheet-deadlines" aria-labelledby="factsheet-deadlines-heading">
			<h2 id="factsheet-deadlines-heading">Deadlines</h2>
			<?php foreach ( $groups as $group_index => $group ) : ?>
				<?php if ( isset( $group['summary'] ) && 'rolling' === $group['summary'] ) : ?>
					<div class="factsheet-rolling">
						<div class="factsheet-deadline-policy"><?php echo esc_html( $group['label'] ); ?></div>
						<h3 class="factsheet-rolling-title"><?php echo esc_html( $group['heading'] ); ?></h3>
						<dl class="factsheet-rolling-list">
							<?php foreach ( $group['rows'] as $row ) : ?>
								<div><dt><?php echo esc_html( $row['term'] ); ?></dt><dd><?php echo esc_html( $row['value'] ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</div>
				<?php else : ?>
					<section class="factsheet-term" aria-labelledby="<?php echo esc_attr( 'factsheet-term-' . $group_index ); ?>">
						<h3 id="<?php echo esc_attr( 'factsheet-term-' . $group_index ); ?>" class="factsheet-term-name"><?php echo esc_html( $group['label'] ); ?></h3>
						<div class="factsheet-blocks">
							<?php foreach ( $group['blocks'] as $block ) : ?>
								<?php $render_deadline_block( $block ); ?>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php if ( $description || ! empty( $numbers ) ) : ?>
		<div class="factsheet-overview<?php echo ( $description && ! empty( $numbers ) ) ? ' factsheet-overview--pair' : ''; ?>">
			<?php if ( $description ) : ?>
				<section class="factsheet-section factsheet-description" aria-labelledby="factsheet-description-heading">
					<h2 id="factsheet-description-heading"><?php echo esc_html( $description['heading'] ); ?></h2>
					<div class="factsheet-prose">
						<?php echo $description['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cleaned by WSUWP_Factsheet_Format::clean_html(). ?>
					</div>
				</section>
			<?php endif; ?>
			<?php if ( ! empty( $numbers ) ) : ?>
				<section class="factsheet-card factsheet-numbers-card" aria-labelledby="factsheet-numbers-heading">
					<h2 id="factsheet-numbers-heading">By the numbers</h2>
					<dl class="factsheet-numbers">
						<?php foreach ( $numbers as $number ) : ?>
							<div class="factsheet-number-item">
								<dt><?php echo esc_html( $number['label'] ); ?></dt>
								<dd class="factsheet-number"><?php echo esc_html( $number['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</section>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="factsheet-support">
		<?php if ( $has_contacts ) : ?>
			<section class="factsheet-card factsheet-contacts" id="factsheet-contacts" aria-labelledby="factsheet-contacts-heading" tabindex="-1">
				<h2 id="factsheet-contacts-heading">Contacts</h2>
				<ul class="factsheet-plain-list factsheet-contact-list">
					<?php foreach ( $contacts as $contact ) : ?>
						<li>
							<?php if ( ! WSUWP_Factsheet_Format::is_empty( $contact['name'] ) ) : ?>
								<span class="factsheet-contact-name"><?php echo esc_html( $contact['name'] ); ?></span>
							<?php endif; ?>
							<?php if ( ! WSUWP_Factsheet_Format::is_empty( $contact['email'] ) ) : ?>
								<a class="factsheet-contact-email" href="<?php echo esc_url( 'mailto:' . $contact['email'] ); ?>"><?php echo esc_html( $contact['email'] ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $program_links ) ) : ?>
			<section class="factsheet-card factsheet-links" aria-labelledby="factsheet-links-heading">
				<h2 id="factsheet-links-heading">Program links</h2>
				<ul class="factsheet-plain-list factsheet-link-list">
					<?php foreach ( $program_links as $program_link ) : ?>
						<li><a href="<?php echo esc_url( $program_link['url'] ); ?>"><?php echo esc_html( $program_link['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<section class="factsheet-card factsheet-testing" aria-labelledby="factsheet-testing-heading">
			<h2 id="factsheet-testing-heading">Testing requirements</h2>
			<?php if ( ! empty( $extra_lines ) ) : ?>
				<h3>English proficiency</h3>
			<?php endif; ?>
			<p>International applicants must meet the Graduate School's <a href="https://gradschool.wsu.edu/international-requirements/">English proficiency minimums</a>.</p>
			<?php if ( ! empty( $score_lines ) ) : ?>
				<ul class="factsheet-test-list">
					<?php foreach ( $score_lines as $score_line ) : ?>
						<li>
							<?php if ( '' !== $score_line['test'] ) : ?>
								<span class="factsheet-test-name"><?php echo esc_html( $score_line['test'] ); ?><?php echo '' !== $score_line['score'] ? ':' : ''; ?></span>
							<?php endif; ?>
							<?php if ( '' !== $score_line['score'] ) : ?>
								<span class="factsheet-test-value"><?php echo esc_html( $score_line['score'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $score_line['note'] ) : ?>
								<span class="factsheet-test-note"><?php echo esc_html( $score_line['note'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $extra_lines ) ) : ?>
				<h3>Other admission tests</h3>
				<ul class="factsheet-test-list">
					<?php foreach ( $extra_lines as $extra_line ) : ?>
						<li><span class="factsheet-test-name"><?php echo esc_html( $extra_line['test'] ); ?>:</span> <span class="factsheet-test-value"><?php echo esc_html( $extra_line['required'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>

	<?php foreach ( $long_sections as $section ) : ?>
		<section class="factsheet-section factsheet-<?php echo esc_attr( str_replace( '_', '-', $section['key'] ) ); ?>">
			<h2><?php echo esc_html( $section['heading'] ); ?></h2>
			<div class="factsheet-prose">
				<?php echo $section['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cleaned by WSUWP_Factsheet_Format::clean_html(). ?>
			</div>
		</section>
	<?php endforeach; ?>
</div>
