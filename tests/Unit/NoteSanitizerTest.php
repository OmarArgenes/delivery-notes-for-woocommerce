<?php
/**
 * Unit tests for Note_Sanitizer.
 *
 * @package DeliveryNotes
 */

namespace DeliveryNotes\Tests\Unit;

use DeliveryNotes\Note_Sanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \DeliveryNotes\Note_Sanitizer
 */
final class NoteSanitizerTest extends TestCase {

	/**
	 * Cases: raw input => expected clean note.
	 *
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public static function clean_cases(): array {
		return array(
			'plain text is kept'          => array( 'Leave it at the gate', 'Leave it at the gate' ),
			'html tags are removed'       => array( '<b>Ring</b> twice<script>alert(1)</script>', 'Ring twicealert(1)' ),
			'whitespace is collapsed'     => array( "  Gate\n\n code\t 1234  ", 'Gate code 1234' ),
			'control characters removed'  => array( "Back\x00door\x07", 'Backdoor' ),
			'accents and emoji survive'   => array( 'Timbre del 3.º piso 🚪', 'Timbre del 3.º piso 🚪' ),
			'numbers are cast to strings' => array( 12345, '12345' ),
			'arrays become empty'         => array( array( 'x' ), '' ),
			'null becomes empty'          => array( null, '' ),
		);
	}

	/**
	 * @param mixed  $raw      Raw input.
	 * @param string $expected Expected output.
	 */
	#[DataProvider( 'clean_cases' )]
	public function test_clean( $raw, string $expected ): void {
		$this->assertSame( $expected, Note_Sanitizer::clean( $raw ) );
	}

	public function test_clean_truncates_to_max_length_multibyte_safe(): void {
		$raw   = str_repeat( 'ñ', Note_Sanitizer::MAX_LENGTH + 50 );
		$clean = Note_Sanitizer::clean( $raw );

		$this->assertSame( Note_Sanitizer::MAX_LENGTH, mb_strlen( $clean ) );
		$this->assertTrue( mb_check_encoding( $clean, 'UTF-8' ) );
	}

	public function test_is_too_long(): void {
		$this->assertFalse( Note_Sanitizer::is_too_long( str_repeat( 'a', Note_Sanitizer::MAX_LENGTH ) ) );
		$this->assertTrue( Note_Sanitizer::is_too_long( str_repeat( 'a', Note_Sanitizer::MAX_LENGTH + 1 ) ) );
		$this->assertFalse( Note_Sanitizer::is_too_long( array( 'not', 'scalar' ) ) );
	}

	public function test_surrounding_whitespace_does_not_count_towards_length(): void {
		$raw = '   ' . str_repeat( 'a', Note_Sanitizer::MAX_LENGTH ) . '   ';
		$this->assertFalse( Note_Sanitizer::is_too_long( $raw ) );
	}
}
