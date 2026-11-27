<?php
/**
 * Pure sanitizing logic for delivery notes, independent of WordPress so it can be unit tested.
 *
 * @package DeliveryNotes
 */

namespace DeliveryNotes;

/**
 * Normalizes and validates the delivery note entered by the customer.
 */
final class Note_Sanitizer {

	/**
	 * Maximum number of characters stored for a note.
	 */
	public const MAX_LENGTH = 500;

	/**
	 * Cleans a raw note: strips tags and control characters, collapses
	 * whitespace and truncates to MAX_LENGTH characters (multibyte safe).
	 *
	 * @param mixed $raw Raw value from the request.
	 * @return string Clean note, or an empty string.
	 */
	public static function clean( $raw ): string {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$note = strip_tags( (string) $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pure helper, no WP available.
		$note = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $note );
		$note = (string) preg_replace( '/\s+/u', ' ', $note );
		$note = trim( $note );

		if ( mb_strlen( $note ) > self::MAX_LENGTH ) {
			$note = rtrim( mb_substr( $note, 0, self::MAX_LENGTH ) );
		}

		return $note;
	}

	/**
	 * Checks whether a raw note exceeds the allowed length before cleaning.
	 *
	 * @param mixed $raw Raw value from the request.
	 * @return bool True when the note is too long.
	 */
	public static function is_too_long( $raw ): bool {
		if ( ! is_scalar( $raw ) ) {
			return false;
		}

		return mb_strlen( trim( (string) $raw ) ) > self::MAX_LENGTH;
	}
}
