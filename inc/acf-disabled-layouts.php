<?php
/**
 * Keep flexible content loops right when an editor disables a row.
 *
 * ACF Pro (6.5+) lets editors switch a flexible content row to "Disabled" to
 * hide it without deleting it. ACF drops disabled rows from the formatted
 * value but keeps the original row numbers, so the array has a gap
 * (e.g. 0, 2, 3 ...). Once that value is loaded (any get_sub_field() or
 * get_field() call on the field does it), have_rows() / the_row() step
 * through it by position: the row after the gap shows twice and the last
 * row goes missing.
 *
 * Found Dec 14, 2026 on Wildwoods (activity 63814): with Christmas at
 * Wildwoods and Adventure Race disabled, Fort Tuck After Dark showed twice
 * and Bedtime at the Barn was missing.
 *
 * Renumbering the rows from 0 closes the gap. Disabled rows stay hidden.
 */
add_filter( 'acf/format_value/type=flexible_content', 'bellaworks_reindex_flexible_rows', 5 );
function bellaworks_reindex_flexible_rows( $value ) {
	return is_array( $value ) ? array_values( $value ) : $value;
}
