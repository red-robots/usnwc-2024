<?php
/**
 * Gravity Forms 3.2+ / Image Choices: keep product-image fields intact.
 *
 * Image Choices (1.7.0) adds the product image to a Product field by searching
 * the field markup for the exact text "<label class='gfield_label". Gravity
 * Forms 3.2 puts an id on that label first ("<label id='…' class='gfield_label"),
 * so the search misses. The image wrapper never opens, but its closing </div>
 * is still added, which closes the field early and leaves the product inputs
 * outside it. Gravity Forms then can't read the product, its total script
 * errors, and the form total stays at $0.00.
 *
 * Fix: just before Image Choices runs (priority 100), move the label's id
 * after its class so the markup matches what Image Choices expects. On older
 * Gravity Forms the label has no leading id and nothing changes.
 *
 * Safe to remove once Image Choices handles the new label markup itself.
 *
 * @package bellaworks
 */

/**
 * Put the label id after the class on Product fields.
 *
 * @param string   $content Field markup.
 * @param GF_Field $field   Field object.
 * @return string
 */
function bellaworks_gf_image_choices_label_compat( $content, $field ) {
	if ( ! is_object( $field ) || 'product' !== $field->type || ! is_string( $content ) ) {
		return $content;
	}
	if ( false === strpos( $content, "<label id='" ) ) {
		return $content;
	}

	$fixed = preg_replace(
		"/<label id='([^']*)' class='(gfield_label[^']*)'/",
		"<label class='$2' id='$1'",
		$content
	);

	return null === $fixed ? $content : $fixed;
}
add_filter( 'gform_field_content', 'bellaworks_gf_image_choices_label_compat', 99, 2 );
