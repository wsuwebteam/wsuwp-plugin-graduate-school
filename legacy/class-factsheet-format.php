<?php
/**
 * Pure factsheet rules: accepting applications, deadlines, emptiness, validation, and text cleanup.
 *
 * This file does not call WordPress. Tests load it directly.
 *
 * @package WSUWP_Graduate_School
 */

class WSUWP_Factsheet_Format {

	/**
	 * Month names, 1 through 12.
	 *
	 * @return array
	 */
	public static function months() {
		return array(
			1  => 'January',
			2  => 'February',
			3  => 'March',
			4  => 'April',
			5  => 'May',
			6  => 'June',
			7  => 'July',
			8  => 'August',
			9  => 'September',
			10 => 'October',
			11 => 'November',
			12 => 'December',
		);
	}

	/**
	 * Days allowed in a month. February stops at 28.
	 *
	 * @param int $month Month number.
	 * @return int
	 */
	public static function days_in_month( $month ) {
		$month = (int) $month;
		if ( 2 === $month ) {
			return 28;
		}
		if ( in_array( $month, array( 4, 6, 9, 11 ), true ) ) {
			return 30;
		}
		if ( $month >= 1 && $month <= 12 ) {
			return 31;
		}
		return 0;
	}

	/**
	 * Map a stored accepting-applications value.
	 *
	 * A missing value is Yes. Returns yes, no, accelerated, current-students, or invalid.
	 *
	 * @param mixed $value Stored meta, or null when the meta was never saved.
	 * @param bool  $missing True when the meta key is absent.
	 * @return string
	 */
	public static function accepting_state( $value, $missing = false ) {
		if ( $missing || null === $value || false === $value ) {
			return 'yes';
		}
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( '' === $value ) {
			return 'yes';
		}
		if ( 0 === $value || '0' === $value ) {
			return 'no';
		}
		if ( 1 === $value || '1' === $value ) {
			return 'yes';
		}
		if ( 2 === $value || '2' === $value ) {
			return 'accelerated';
		}
		if ( 3 === $value || '3' === $value ) {
			return 'current-students';
		}
		return 'invalid';
	}

	/**
	 * Student-facing sentence or button label for a state.
	 *
	 * @param string $state yes, no, accelerated, or current-students.
	 * @return string
	 */
	public static function accepting_public_text( $state ) {
		if ( 'current-students' === $state ) {
			return 'Open to current WSU graduate students only';
		}
		if ( 'no' === $state ) {
			return 'Applications closed for this admission cycle';
		}
		if ( 'accelerated' === $state ) {
			return 'Open only to current WSU undergraduates as part of an accelerated master\'s program';
		}
		return 'Apply Now';
	}

	/**
	 * Whether a value counts as empty for public display.
	 *
	 * @param mixed  $value Value to test.
	 * @param string $kind  text, count, term, or website.
	 * @return bool
	 */
	public static function is_empty( $value, $kind = 'text' ) {
		if ( null === $value || false === $value ) {
			return true;
		}
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( '' === $value ) {
			return true;
		}
		if ( 'count' === $kind ) {
			return 0 === (int) $value || '0' === $value;
		}
		if ( 'term' === $kind ) {
			return in_array( $value, array( 'None', 'NULL' ), true );
		}
		if ( 'website' === $kind ) {
			return 'Not available' === $value;
		}
		return false;
	}

	/**
	 * A full http or https address. Blank is allowed.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_valid_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return true;
		}
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return false;
		}
		$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
		return in_array( $scheme, array( 'http', 'https' ), true );
	}

	/**
	 * A contact email. Blank is allowed.
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	public static function is_valid_email( $email ) {
		$email = trim( (string) $email );
		if ( '' === $email ) {
			return true;
		}
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}

	/**
	 * A whole number of 0 or more. Blank is not a number.
	 *
	 * @param mixed $value Count.
	 * @return bool
	 */
	public static function is_valid_count( $value ) {
		if ( is_int( $value ) ) {
			return $value >= 0;
		}
		if ( ! is_string( $value ) && ! is_float( $value ) ) {
			return false;
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return true; // Blank means not provided; it is hidden on the public page.
		}
		if ( ! preg_match( '/^(0|[1-9][0-9]*)$/', $value ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Parse one stored deadline into a display value.
	 *
	 * @param string $raw  Stored deadline.
	 * @param string $term Fall, Spring, or Summer.
	 * @return array
	 */
	public static function parse_deadline( $raw, $term = '' ) {
		$result = array(
			'kind'    => 'empty',
			'display' => '',
			'month'   => 0,
			'day'     => 0,
			'legacy'  => '',
		);
		if ( null === $raw ) {
			return $result;
		}
		// Old values sometimes start with list punctuation, for example "- March 1" or ": January 10".
		$raw = trim( preg_replace( '/^[\s\-:~*]+/u', '', (string) $raw ) );
		if ( '' === $raw || 'None' === $raw || 'NULL' === $raw ) {
			return $result;
		}
		// Status notes typed into the deadline box are not deadlines. Accepting applications covers them.
		if ( preg_match( '/not\s+(currently\s+)?accepting|coming\s+soon|^n\/?a$/i', $raw ) && ! self::match_month_day( preg_replace( '/[^A-Za-z0-9\/ ]/', '', $raw ) ) ) {
			return $result;
		}
		if ( 'Rolling' === $raw ) {
			$result['kind']    = 'rolling';
			$result['display'] = 'Rolling admission';
			return $result;
		}
		if ( 'default' === strtolower( $raw ) ) {
			$term_key = strtolower( $term );
			if ( 'spring' === $term_key ) {
				$result['kind']    = 'date';
				$result['display'] = 'July 1';
				$result['month']   = 7;
				$result['day']     = 1;
			} else {
				$result['kind']    = 'date';
				$result['display'] = 'January 10';
				$result['month']   = 1;
				$result['day']     = 10;
			}
			return $result;
		}

		$dated = self::match_month_day( $raw );
		if ( $dated ) {
			$result['kind']    = 'date';
			$result['display'] = $dated['display'];
			$result['month']   = $dated['month'];
			$result['day']     = $dated['day'];
			return $result;
		}

		$result['kind']    = 'legacy';
		$result['display'] = $raw;
		$result['legacy']  = $raw;
		return $result;
	}

	/**
	 * Match "January 10", "Jan 10", or m/d/Y. Rejects impossible days.
	 *
	 * @param string $raw Raw date.
	 * @return array|null
	 */
	public static function match_month_day( $raw ) {
		$raw    = trim( $raw );
		// "January 10th" and "Dec 1st" read as dates.
		$raw    = preg_replace( '/^([A-Za-z]+\.?\s+\d{1,2})(st|nd|rd|th)$/i', '$1', $raw );
		$months = self::months();
		$month  = 0;
		$day    = 0;

		if ( preg_match( '/^(\d{1,2})\/(\d{1,2})\/(\d{2,4})$/', $raw, $parts ) ) {
			$month = (int) $parts[1];
			$day   = (int) $parts[2];
		} elseif ( preg_match( '/^([A-Za-z]+)\.?\s+(\d{1,2})$/', $raw, $parts ) ) {
			$name = strtolower( $parts[1] );
			foreach ( $months as $number => $label ) {
				if ( strtolower( $label ) === $name || strtolower( substr( $label, 0, 3 ) ) === $name ) {
					$month = $number;
					break;
				}
			}
			$day = (int) $parts[2];
		} else {
			return null;
		}

		if ( $month < 1 || $month > 12 ) {
			return null;
		}
		if ( $day < 1 || $day > self::days_in_month( $month ) ) {
			return null;
		}
		return array(
			'month'   => $month,
			'day'     => $day,
			'display' => $months[ $month ] . ' ' . $day,
		);
	}

	/**
	 * Read the date string from a stored row. Program rows may use deadline_prog.
	 *
	 * @param array $row Stored row.
	 * @return string
	 */
	public static function row_deadline_value( $row ) {
		if ( ! is_array( $row ) ) {
			return '';
		}
		if ( isset( $row['deadline'] ) && '' !== trim( (string) $row['deadline'] ) ) {
			return (string) $row['deadline'];
		}
		if ( isset( $row['deadline_prog'] ) ) {
			return (string) $row['deadline_prog'];
		}
		if ( isset( $row['deadline'] ) ) {
			return (string) $row['deadline'];
		}
		return '';
	}

	/**
	 * First dated row for a term, plus whether extra rows existed.
	 *
	 * @param array  $rows Stored rows.
	 * @param string $term Term name.
	 * @return array
	 */
	public static function first_term_row( $rows, $term ) {
		$matches = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$semester = isset( $row['semester'] ) ? $row['semester'] : '';
				if ( strtolower( $semester ) !== strtolower( $term ) ) {
					continue;
				}
				if ( in_array( $semester, array( 'None', 'NULL' ), true ) ) {
					continue;
				}
				$matches[] = $row;
			}
		}
		$chosen = null;
		foreach ( $matches as $row ) {
			$value = trim( self::row_deadline_value( $row ) );
			if ( '' !== $value && 'None' !== $value && 'NULL' !== $value ) {
				$chosen = $row;
				break;
			}
		}
		if ( null === $chosen && ! empty( $matches ) ) {
			$chosen = $matches[0];
		}
		return array(
			'row'       => $chosen,
			'duplicate' => count( $matches ) > 1,
		);
	}

	/**
	 * Group priority and application deadlines for the public page.
	 *
	 * @param array $priority_rows    gsdp_deadlines rows.
	 * @param array $application_rows gsdp_deadlines_prog rows.
	 * @return array
	 */
	public static function group_deadlines( $priority_rows, $application_rows ) {
		$terms  = array( 'Fall', 'Spring', 'Summer' );
		$parsed = array();
		foreach ( $terms as $term ) {
			$priority    = self::first_term_row( $priority_rows, $term );
			$application = self::first_term_row( $application_rows, $term );
			$priority_value    = $priority['row'] ? self::parse_deadline( self::row_deadline_value( $priority['row'] ), $term ) : self::parse_deadline( '', $term );
			$application_value = $application['row'] ? self::parse_deadline( self::row_deadline_value( $application['row'] ), $term ) : self::parse_deadline( '', $term );
			if ( 'empty' === $priority_value['kind'] && 'empty' === $application_value['kind'] ) {
				continue;
			}
			$lines = array();
			$parts = array();
			if ( 'empty' !== $priority_value['kind'] ) {
				$lines[] = 'Priority deadline: ' . $priority_value['display'];
				$parts[] = array(
					'label' => 'Priority deadline',
					'value' => $priority_value['display'],
				);
			}
			if ( 'rolling' === $application_value['kind'] ) {
				$lines[] = 'Rolling admission';
				$parts[] = array(
					'label' => '',
					'value' => 'Rolling admission',
				);
			} elseif ( 'empty' !== $application_value['kind'] ) {
				$lines[] = 'Application deadline: ' . $application_value['display'];
				$parts[] = array(
					'label' => 'Application deadline',
					'value' => $application_value['display'],
				);
			}
			$parsed[] = array(
				'term'  => $term,
				'lines' => $lines,
				'parts' => $parts,
				'key'   => implode( '|', $lines ),
			);
		}

		$groups = array();
		foreach ( $parsed as $item ) {
			$found = false;
			foreach ( $groups as $index => $group ) {
				if ( $group['key'] === $item['key'] ) {
					$groups[ $index ]['terms'][] = $item['term'];
					$found                       = true;
					break;
				}
			}
			if ( ! $found ) {
				$groups[] = array(
					'terms' => array( $item['term'] ),
					'lines' => $item['lines'],
					'parts' => $item['parts'],
					'key'   => $item['key'],
				);
			}
		}

		$public = array();
		foreach ( $groups as $group ) {
			$label = self::join_terms( $group['terms'] );
			$entry = array(
				'terms'       => $group['terms'],
				'label'       => $label,
				'lines'       => $group['lines'],
				'parts'       => $group['parts'],
				'single_line' => 1 === count( $group['lines'] ),
				'same_line'   => count( $group['terms'] ) > 1 && 1 === count( $group['lines'] ),
			);
			$public[] = $entry;
		}
		return $public;
	}

	/**
	 * Join term names: "Fall", "Fall and Spring", "Fall, Spring, and Summer".
	 *
	 * @param array $terms Term names.
	 * @return string
	 */
	public static function join_terms( $terms ) {
		$count = count( $terms );
		if ( 0 === $count ) {
			return '';
		}
		if ( 1 === $count ) {
			return $terms[0];
		}
		if ( 2 === $count ) {
			return $terms[0] . ' and ' . $terms[1];
		}
		$last = array_pop( $terms );
		return implode( ', ', $terms ) . ', and ' . $last;
	}

	/**
	 * Clean a text block to the allowed tags.
	 *
	 * @param string $html        Stored or pasted HTML.
	 * @param bool   $for_display When true, mark links that open a new tab.
	 * @return string
	 */
	public static function clean_html( $html, $for_display = false ) {
		$html = (string) $html;
		if ( '' === trim( $html ) ) {
			return '';
		}
		$html = str_replace( "\xc2\xa0", ' ', $html );
		$html = str_replace( '&nbsp;', ' ', $html );

		if ( ! class_exists( 'DOMDocument' ) ) {
			return self::clean_html_fallback( $html );
		}

		$previous = libxml_use_internal_errors( true );
		$document = new DOMDocument();
		$wrapped  = '<div id="gsdp-root">' . $html . '</div>';
		$document->loadHTML( '<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$root = $document->getElementById( 'gsdp-root' );
		if ( ! $root ) {
			return '';
		}
		self::clean_children( $root, $for_display );
		if ( $for_display ) {
			self::decorate( $root );
		}
		$clean = self::inner_html( $root );
		$clean = preg_replace( '/<p>\s*<\/p>/', '', $clean );
		$clean = trim( $clean );
		return $clean;
	}

	/**
	 * Walk a node and keep only allowed markup.
	 *
	 * @param DOMNode $node        Parent node.
	 * @param bool    $for_display Display-time link marker.
	 */
	private static function clean_children( $node, $for_display ) {
		$children = array();
		foreach ( $node->childNodes as $child ) {
			$children[] = $child;
		}
		foreach ( $children as $child ) {
			if ( XML_TEXT_NODE === $child->nodeType ) {
				continue;
			}
			if ( XML_ELEMENT_NODE !== $child->nodeType ) {
				$node->removeChild( $child );
				continue;
			}
			$tag = strtolower( $child->nodeName );
			if ( in_array( $tag, array( 'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'noscript' ), true ) ) {
				$node->removeChild( $child );
				continue;
			}
			if ( in_array( $tag, array( 'b' ), true ) ) {
				$child = self::rename_element( $child, 'strong' );
				$tag   = 'strong';
			} elseif ( in_array( $tag, array( 'i' ), true ) ) {
				$child = self::rename_element( $child, 'em' );
				$tag   = 'em';
			} elseif ( in_array( $tag, array( 'h1', 'h2', 'h4', 'h5', 'h6' ), true ) ) {
				$child = self::rename_element( $child, 'h3' );
				$tag   = 'h3';
			}

			if ( in_array( $tag, array( 'span', 'font', 'div', 'u', 'o:p' ), true ) ) {
				self::unwrap( $child );
				self::clean_children( $node, $for_display );
				return;
			}

			self::clean_children( $child, $for_display );

			if ( ! in_array( $tag, self::allowed_tags(), true ) ) {
				self::unwrap( $child );
				continue;
			}
			// Display-only additions happen in decorate(), after cleaning, so a re-walk
			// of this node can never strip or duplicate them.
			self::strip_attributes( $child, $tag, false );
		}
	}

	/**
	 * Display-only pass: mark new-tab links and make tables scrollable.
	 *
	 * @param DOMElement $root Cleaned root.
	 */
	private static function decorate( $root ) {
		$links = array();
		foreach ( $root->getElementsByTagName( 'a' ) as $link ) {
			$links[] = $link;
		}
		foreach ( $links as $link ) {
			self::strip_attributes( $link, 'a', true );
		}
		$tables = array();
		foreach ( $root->getElementsByTagName( 'table' ) as $table ) {
			$tables[] = $table;
		}
		foreach ( $tables as $table ) {
			if ( ! $table->parentNode ) {
				continue;
			}
			$wrap = $table->ownerDocument->createElement( 'div' );
			$wrap->setAttribute( 'class', 'factsheet-table-wrap' );
			$table->parentNode->replaceChild( $wrap, $table );
			$wrap->appendChild( $table );
		}
	}

	/**
	 * Tags kept in text blocks: paragraphs, subheadings, emphasis, lists, links, and simple tables.
	 *
	 * @return array
	 */
	public static function allowed_tags() {
		return array( 'p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h3', 'a', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td' );
	}

	/**
	 * Stored values for Accepting applications, keyed by state.
	 *
	 * @return array
	 */
	public static function accepting_values() {
		return array(
			'no'               => 0,
			'yes'              => 1,
			'accelerated'      => 2,
		);
	}

	/**
	 * Whether a posted or stored Accepting applications value is one of the allowed numbers.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_accepting_value( $value ) {
		return in_array( $value, array( 0, 1, 2, '0', '1', '2' ), true );
	}

	/** Certificate audience is independent of whether applications are open. */
	public static function certificate_admission( $value, $legacy_accepting = null ) {
		if ( in_array( $value, array( 'direct', 'current-students' ), true ) ) {
			return $value;
		}
		return in_array( $legacy_accepting, array( 3, '3' ), true ) ? 'current-students' : 'direct';
	}

	public static function is_certificate_admission( $value ) {
		return in_array( $value, array( 'direct', 'current-students' ), true );
	}

	public static function certificate_admission_label( $value ) {
		return 'current-students' === $value ? 'Current WSU graduate students only' : 'Students may apply for admission to this certificate';
	}

	/** Audience subfilters describe currently available routes, not closed certificates. */
	public static function certificate_classifications( $audience, $state ) {
		$classes = array( 'graduate-certificate' );
		if ( 'no' === $state ) {
			$classes[] = 'graduate-certificate-closed';
		} elseif ( in_array( $state, array( 'yes', 'current-students' ), true ) ) {
			$classes[] = 'current-students' === $audience ? 'graduate-certificate-current' : 'graduate-certificate-direct';
		}
		return $classes;
	}

	/** Apply the audience restriction without changing the saved open/closed state. */
	public static function public_accepting_state( $state, $certificate_admission ) {
		if ( 'no' === $state ) {
			return 'no';
		}
		if ( 'current-students' === $certificate_admission ) {
			return 'current-students';
		}
		return $state;
	}

	/**
	 * Where "How to add this certificate" goes for a current-students-only certificate.
	 *
	 * The factsheet's own Application URL comes first. Otherwise the site-wide address from the
	 * gsdp_add_certificate_url filter (empty by default, so the link is left out).
	 *
	 * @param string $application_url The factsheet's Application URL.
	 * @return string
	 */
	public static function add_certificate_link_url( $application_url ) {
		$url = is_string( $application_url ) ? trim( $application_url ) : '';
		if ( self::is_common_apply_url( $url ) ) {
			$url = ''; // The generic admissions destination is not an add-certificate instruction page.
		}
		if ( '' !== $url && self::is_valid_url( $url ) ) {
			return $url;
		}
		$fallback = '';
		if ( function_exists( 'apply_filters' ) ) {
			$fallback = apply_filters( 'gsdp_add_certificate_url', $fallback );
		}
		return is_string( $fallback ) && self::is_valid_url( $fallback ) && ! self::is_common_apply_url( $fallback ) ? trim( $fallback ) : '';
	}

	/** Ignore query/fragment/scheme differences when recognizing the shared application page. */
	public static function is_common_apply_url( $url ) {
		$parts = is_string( $url ) ? parse_url( trim( $url ) ) : false;
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		$host = strtolower( rtrim( $parts['host'], '.' ) );
		$path = self::normalized_apply_path( isset( $parts['path'] ) ? $parts['path'] : '' );
		$shared = array( 'https://gradschool.wsu.edu/apply/' );
		if ( function_exists( 'home_url' ) ) {
			$shared[] = home_url( '/apply/' );
		}
		foreach ( $shared as $address ) {
			$base = parse_url( $address );
			if ( $host === strtolower( rtrim( $base['host'], '.' ) ) && $path === self::normalized_apply_path( $base['path'] ) ) {
				return true;
			}
		}
		return false;
	}

	/** Normalize equivalent application paths without treating different hosts as aliases. */
	private static function normalized_apply_path( $path ) {
		$segments = array();
		foreach ( explode( '/', strtolower( rawurldecode( $path ) ) ) as $segment ) {
			if ( '' === $segment || '.' === $segment ) {
				continue;
			}
			if ( '..' === $segment ) {
				array_pop( $segments );
			} else {
				$segments[] = $segment;
			}
		}
		return '/' . implode( '/', $segments );
	}

	/**
	 * Destination for the 4+1 next step under the 4+1 panel.
	 *
	 * @return string
	 */
	public static function accelerated_link_url() {
		$url = 'https://gradschool.wsu.edu/apply-to-a-4-plus-1-masters-program/';
		if ( function_exists( 'apply_filters' ) ) {
			$url = apply_filters( 'gsdp_accelerated_link_url', $url );
		}
		return (string) $url;
	}

	/**
	 * Rename an element, keeping its children.
	 *
	 * @param DOMElement $element Element.
	 * @param string     $tag     New tag.
	 * @return DOMElement
	 */
	private static function rename_element( $element, $tag ) {
		$document = $element->ownerDocument;
		$replacement = $document->createElement( $tag );
		while ( $element->firstChild ) {
			$replacement->appendChild( $element->firstChild );
		}
		$element->parentNode->replaceChild( $replacement, $element );
		return $replacement;
	}

	/**
	 * Replace an element with its children.
	 *
	 * @param DOMElement $element Element.
	 */
	private static function unwrap( $element ) {
		$parent = $element->parentNode;
		while ( $element->firstChild ) {
			$parent->insertBefore( $element->firstChild, $element );
		}
		$parent->removeChild( $element );
	}

	/**
	 * Keep only href and target="_blank" on links.
	 *
	 * @param DOMElement $element     Element.
	 * @param string     $tag         Tag name.
	 * @param bool       $for_display Add the new-tab marker.
	 */
	private static function strip_attributes( $element, $tag, $for_display ) {
		if ( 'a' === $tag ) {
			$href = $element->hasAttribute( 'href' ) ? $element->getAttribute( 'href' ) : '';
			$safe = self::safe_href( $href );
			if ( '' === $safe ) {
				self::unwrap( $element );
				return;
			}
			$element->setAttribute( 'href', $safe );
		}
		if ( $element->hasAttributes() ) {
			$remove = array();
			foreach ( $element->attributes as $attribute ) {
				$remove[] = $attribute->nodeName;
			}
			foreach ( $remove as $name ) {
				$keep = false;
				if ( 'a' === $tag && 'href' === strtolower( $name ) && '' !== self::safe_href( $element->getAttribute( 'href' ) ) ) {
					$keep = true;
				}
				if ( 'a' === $tag && 'target' === strtolower( $name ) && '_blank' === $element->getAttribute( 'target' ) ) {
					$keep = true;
				}
				if ( ( 'td' === $tag || 'th' === $tag ) && in_array( strtolower( $name ), array( 'colspan', 'rowspan' ), true ) && preg_match( '/^[1-9][0-9]?$/', $element->getAttribute( $name ) ) ) {
					$keep = true;
				}
				if ( 'th' === $tag && 'scope' === strtolower( $name ) && in_array( $element->getAttribute( 'scope' ), array( 'row', 'col' ), true ) ) {
					$keep = true;
				}
				if ( ! $keep ) {
					$element->removeAttribute( $name );
				}
			}
		}
		if ( 'a' === $tag && $for_display && '_blank' === $element->getAttribute( 'target' ) ) {
			$element->setAttribute( 'rel', 'noopener' );
			$document = $element->ownerDocument;
			$icon     = $document->createElement( 'svg' );
			$icon->setAttribute( 'aria-hidden', 'true' );
			$icon->setAttribute( 'class', 'factsheet-external-icon' );
			$icon->setAttribute( 'width', '14' );
			$icon->setAttribute( 'height', '14' );
			$icon->setAttribute( 'viewBox', '0 0 24 24' );
			$icon->setAttribute( 'fill', 'none' );
			$icon->setAttribute( 'stroke', 'currentColor' );
			$icon->setAttribute( 'stroke-width', '2.2' );
			$icon->setAttribute( 'aria-hidden', 'true' );
			$icon->setAttribute( 'focusable', 'false' );
			$box = $document->createElement( 'path' );
			$box->setAttribute( 'd', 'M14 4h6v6' );
			$arrow = $document->createElement( 'path' );
			$arrow->setAttribute( 'd', 'M10 14L20 4M18 14v6H4V6h6' );
			$icon->appendChild( $box );
			$icon->appendChild( $arrow );
			$element->appendChild( $icon );
			$hidden = $document->createElement( 'span', ' (opens in a new tab)' );
			$hidden->setAttribute( 'class', 'factsheet-screen-reader' );
			$element->appendChild( $hidden );
		}
	}

	/**
	 * Inner HTML of a node.
	 *
	 * @param DOMNode $node Node.
	 * @return string
	 */
	private static function inner_html( $node ) {
		$html = '';
		foreach ( $node->childNodes as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}
		return $html;
	}

	/**
	 * Icon and screen-reader text for a link that opens a new tab.
	 *
	 * @return string
	 */
	public static function external_marker() {
		return '<svg class="factsheet-external-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M14 4h6v6"/><path d="M10 14L20 4M18 14v6H4V6h6"/></svg><span class="factsheet-screen-reader"> (opens in a new tab)</span>';
	}

	/**
	 * Keep an href only when its protocol is http, https, or mailto.
	 *
	 * Uses WordPress's protocol check when WordPress is loaded.
	 *
	 * @param string $href Raw href.
	 * @return string Safe href, or an empty string.
	 */
	public static function safe_href( $href ) {
		$href = (string) $href;
		if ( function_exists( 'wp_kses_bad_protocol' ) ) {
			$href = wp_kses_bad_protocol( $href, array( 'http', 'https', 'mailto' ) );
		}
		if ( ! self::href_protocol_is_allowed( $href ) ) {
			return '';
		}
		return trim( $href );
	}

	/**
	 * Whether the decoded href starts with http, https, or mailto.
	 *
	 * @param string $href Href.
	 * @return bool
	 */
	private static function href_protocol_is_allowed( $href ) {
		$value = str_replace( "\0", '', (string) $href );
		$passes = 0;
		while ( $passes < 3 ) {
			$decoded = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
			if ( $decoded === $value ) {
				break;
			}
			$value = $decoded;
			$passes++;
		}
		$value = ltrim( $value, " \t\n\r\0\x0B" );
		$scheme = '';
		$length = strlen( $value );
		$index  = 0;
		$saw_colon = false;
		while ( $index < $length ) {
			$char = $value[ $index ];
			$index++;
			if ( ':' === $char ) {
				$saw_colon = true;
				break;
			}
			if ( preg_match( '/\s/', $char ) ) {
				continue;
			}
			if ( ! preg_match( '/[A-Za-z0-9+.\-]/', $char ) ) {
				return false;
			}
			$scheme .= $char;
		}
		if ( ! $saw_colon || '' === $scheme ) {
			return false;
		}
		return in_array( strtolower( $scheme ), array( 'http', 'https', 'mailto' ), true );
	}

	/**
	 * Allowed-tag cleanup when PHP's DOM extension is unavailable.
	 *
	 * The new-tab marker is skipped on this path.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function clean_html_fallback( $html ) {
		$blocked = 'script|style|iframe|object|embed|form|input|button|textarea|select|noscript';
		$html = preg_replace( '#<(' . $blocked . ')\b[^>]*>.*?</\1>#is', '', $html );
		$html = preg_replace( '#<(' . $blocked . ')\b[^>]*/?>#is', '', $html );
		if ( ! is_string( $html ) ) {
			return '';
		}

		if ( function_exists( 'wp_kses' ) ) {
			$html = wp_kses(
				$html,
				array(
					'p'      => array(),
					'br'     => array(),
					'strong' => array(),
					'em'     => array(),
					'ul'     => array(),
					'ol'     => array(),
					'li'     => array(),
					'h3'     => array(),
					'a'      => array(
						'href'   => true,
						'target' => true,
					),
					'table'   => array(),
					'caption' => array(),
					'thead'   => array(),
					'tbody'   => array(),
					'tfoot'   => array(),
					'tr'      => array(),
					'th'      => array(
						'scope'   => true,
						'colspan' => true,
						'rowspan' => true,
					),
					'td'      => array(
						'colspan' => true,
						'rowspan' => true,
					),
				)
			);
		} else {
			$html = strip_tags( $html, '<p><br><strong><em><ul><ol><li><h3><a><table><caption><thead><tbody><tfoot><tr><th><td>' );
		}

		$html = preg_replace_callback(
			'#<a\b([^>]*)>(.*?)</a>#is',
			array( __CLASS__, 'fallback_anchor' ),
			$html
		);
		if ( ! is_string( $html ) ) {
			return '';
		}
		$html = preg_replace( '/<p>\s*<\/p>/', '', $html );
		return trim( (string) $html );
	}

	/**
	 * Keep a fallback anchor only when its href protocol is allowed.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	private static function fallback_anchor( $matches ) {
		$attributes = $matches[1];
		$inner      = $matches[2];
		if ( ! preg_match( '/href\s*=\s*([\"\'])(.*?)\1/i', $attributes, $href_match ) ) {
			return $inner;
		}
		$safe = self::safe_href( $href_match[2] );
		if ( '' === $safe ) {
			return $inner;
		}
		$target = '';
		if ( preg_match( '/target\s*=\s*([\"\'])_blank\1/i', $attributes ) ) {
			$target = ' target="_blank"';
		}
		return '<a href="' . htmlspecialchars( $safe, ENT_QUOTES, 'UTF-8' ) . '"' . $target . '>' . $inner . '</a>';
	}
}
