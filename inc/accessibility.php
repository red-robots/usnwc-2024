<?php
/**
 * Accessibility (WCAG 2.1 AA) fixes that change nothing visually.
 *
 * From the Dec 12, 2026 audit (docs/ada-audit-2026-12-12.md). Everything here
 * only adds landmarks, names and attributes for screen readers and keyboard
 * users; no markup that sighted visitors see is added or moved.
 *
 * @package bellaworks
 */

/**
 * Remember whether the template WordPress is about to load has its own <main>.
 *
 * About half the templates wrap their content in <main id="main">; the rest
 * have no main landmark at all. For those, header.php marks #content as the
 * main landmark instead (role="main" on the existing div: no layout change).
 *
 * @param string $template Template file path.
 * @return string Unchanged.
 */
function bellaworks_a11y_note_template_main( $template ) {
	$has_main = false;
	if ( $template && is_readable( $template ) ) {
		$has_main = ( false !== stripos( (string) file_get_contents( $template ), '<main' ) );
	}
	$GLOBALS['bellaworks_template_has_main'] = $has_main;
	return $template;
}
add_filter( 'template_include', 'bellaworks_a11y_note_template_main', PHP_INT_MAX );

/**
 * Attribute string for the #content div in header.php.
 *
 * @return string ' role="main"' when the template has no <main>, else ''.
 */
function bellaworks_a11y_content_role() {
	if ( isset( $GLOBALS['bellaworks_template_has_main'] ) && false === $GLOBALS['bellaworks_template_has_main'] ) {
		return ' role="main"';
	}
	return '';
}

/**
 * Screen-reader name for a photo that is shown as a CSS background.
 *
 * Sliders and cards paint the photo with background-image and put a blank
 * placeholder <img> on top, so the photo had no text alternative. Use it as:
 * <div class="slide-image" style="..."<?php echo bellaworks_bg_image_a11y( $img ); ?>>
 *
 * @param array|int|string $image ACF image array, attachment ID, or URL.
 * @return string ' role="img" aria-label="…"', or '' when there is no usable text.
 */
function bellaworks_bg_image_a11y( $image ) {
	$alt = '';
	if ( is_array( $image ) ) {
		$alt = ! empty( $image['alt'] ) ? $image['alt'] : '';
		if ( ! $alt && ! empty( $image['ID'] ) ) {
			$alt = get_post_meta( (int) $image['ID'], '_wp_attachment_image_alt', true );
		}
	} elseif ( is_numeric( $image ) ) {
		$alt = get_post_meta( (int) $image, '_wp_attachment_image_alt', true );
	} elseif ( is_string( $image ) && $image ) {
		$id  = attachment_url_to_postid( $image );
		$alt = $id ? get_post_meta( $id, '_wp_attachment_image_alt', true ) : '';
	}
	$alt = trim( wp_strip_all_tags( (string) $alt ) );
	if ( '' === $alt ) {
		return '';
	}
	return ' role="img" aria-label="' . esc_attr( $alt ) . '"';
}

/**
 * Give iframes in post content a title when the editor didn't (YouTube,
 * Google Maps embeds pasted as HTML). Theme-built iframes get theirs in the
 * template; anything injected later (accesso) is handled in custom.js.
 *
 * @param string $content Post content.
 * @return string
 */
function bellaworks_a11y_iframe_titles( $content ) {
	if ( false === stripos( $content, '<iframe' ) ) {
		return $content;
	}
	return preg_replace_callback(
		'/<iframe\b(?![^>]*\btitle\s*=)([^>]*)>/i',
		function ( $m ) {
			$src   = '';
			$title = __( 'Embedded content', 'bellaworks' );
			if ( preg_match( '/\bsrc\s*=\s*["\']([^"\']+)/i', $m[1], $s ) ) {
				$src = $s[1];
			}
			if ( preg_match( '#youtube\.com|youtu\.be#i', $src ) ) {
				$title = __( 'YouTube video', 'bellaworks' );
			} elseif ( false !== stripos( $src, 'vimeo.com' ) ) {
				$title = __( 'Vimeo video', 'bellaworks' );
			} elseif ( false !== stripos( $src, 'google.com/maps' ) ) {
				$title = __( 'Google map', 'bellaworks' );
			}
			return '<iframe title="' . esc_attr( $title ) . '"' . $m[1] . '>';
		},
		$content
	);
}
add_filter( 'the_content', 'bellaworks_a11y_iframe_titles', 20 );
add_filter( 'acf/format_value/type=wysiwyg', 'bellaworks_a11y_iframe_titles', 20 );
add_filter( 'acf/format_value/type=oembed', 'bellaworks_a11y_iframe_titles', 20 );
add_filter( 'acf/format_value/type=textarea', 'bellaworks_a11y_iframe_titles', 20 );

/**
 * Gravity Forms: declare input purpose (WCAG 1.3.5) on name, email, phone and
 * address inputs, so browsers and assistive tech can fill them in. Only adds
 * an autocomplete attribute where the field has none; nothing visible changes.
 *
 * @param string   $content Field markup.
 * @param GF_Field $field   Field.
 * @return string
 */
function bellaworks_a11y_gf_autocomplete( $content, $field ) {
	if ( is_admin() || ! is_object( $field ) ) {
		return $content;
	}
	$map = array();
	switch ( $field->type ) {
		case 'email':
			$map = array( '' => 'email' );
			break;
		case 'phone':
			$map = array( '' => 'tel' );
			break;
		case 'name':
			$map = array(
				'2' => 'honorific-prefix',
				'3' => 'given-name',
				'4' => 'additional-name',
				'6' => 'family-name',
				'8' => 'honorific-suffix',
			);
			break;
		case 'address':
			$map = array(
				'1' => 'address-line1',
				'2' => 'address-line2',
				'3' => 'address-level2',
				'4' => 'address-level1',
				'5' => 'postal-code',
				'6' => 'country-name',
			);
			break;
		default:
			return $content;
	}
	foreach ( $map as $sub => $token ) {
		$id      = 'input_' . $field->formId . '_' . $field->id . ( '' === $sub ? '' : '_' . $sub );
		$content = preg_replace(
			'/(<(?:input|select)\b(?![^>]*\bautocomplete\s*=)[^>]*\bid=[\'"]' . preg_quote( $id, '/' ) . '[\'"])/i',
			'$1 autocomplete="' . $token . '"',
			$content
		);
	}
	return $content;
}
add_filter( 'gform_field_content', 'bellaworks_a11y_gf_autocomplete', 20, 2 );
