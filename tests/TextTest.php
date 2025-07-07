<?php declare(strict_types=1);

namespace Starburst\Utils\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Starburst\Utils\Text;

final class TextTest extends TestCase
{
	#[TestWith(['short', 10])]
	#[TestWith(['just enough', 11])]
	public function testTruncateShorterThanMax(string $string, int $maxLength): void
	{
		// Test string shorter than max length.
		$result = Text::truncate($string, $maxLength);
		$this->assertEquals(
			$string,
			$result,
			'The truncated string should be same as original when less than or equal to max length',
		);
	}

	#[TestWith(['this string is too long for the limit', "this string is too\u{2026}", 20])]
	#[TestWith(['supercalifragilistic', "supercali\u{2026}", 10])]
	#[TestWith(['any string', "any\u{2026}", 5])]
	public function testTruncateLongerThanMax(string $string, string $expected, int $maxLength): void
	{
		$result = Text::truncate($string, $maxLength);
		$this->assertEquals(
			$expected,
			$result,
			'The truncated string should cut at word boundary and append ellipsis when longer than max length',
		);
	}

	public function testTruncateWithLongAppend(): void
	{
		$result = Text::truncate('test', 3, '123');
		$this->assertSame(
			'123',
			$result,
			'The truncated string should be the append string when max length is less than append string length',
		);
	}

	public function testSlugifyWithValidInput(): void
	{
		$this->assertEquals('abc-def', Text::slugify('abc def'));
		$this->assertEquals('abc-def-ghi', Text::slugify('abc def ghi'));
		$this->assertEquals('abc', Text::slugify('abc'));
	}

	public function testSlugifyWithInvalidLocale(): void
	{
		$this->expectException(\InvalidArgumentException::class);
		Text::slugify('abc def ghi', '-', true, 'xyz');
	}

	public function testSlugifyWithTransliterationFailure(): void
	{
		$this->expectException(\BadMethodCallException::class);
		Text::slugify('abc def ghi', '-', true, 'ru');
	}

	public function testSlugifyAllowsPeriodWhenSet(): void
	{
		$this->assertEquals('abcd.efg', Text::slugify('abcd.efg', '-', true, 'en'));
		$this->assertEquals('abcdef', Text::slugify('abc.def', '-', false, 'en'));
	}

	public function testSlugifyWithNonAsciiCharacters(): void
	{
		$this->assertEquals('i-c-e', Text::slugify('í c é', '-', false, 'is'));
		$this->assertEquals('oe-ae-toe', Text::slugify('ö ä tö', '-', false, 'de'));
		$this->assertEquals('hello-world', Text::slugify('héllo wôrld', '-', false, 'en'));
	}

	public function testNormalize(): void
	{
		// Use case 1: Testing with ASCII characters
		$string = "    Hello\n  World\r  \t";
		$expected = "    Hello\n  World";
		$this->assertEquals($expected, Text::normalize($string));

		// Use case 2: Testing with non-ASCII characters
		$string = "  Héllo\r\nWörlδ   ";
		$expected = "  Héllo\nWörlδ";
		$this->assertEquals($expected, Text::normalize($string));

		// Use case 3: Testing line breaks normalization
		$string = "Line\r\nbreaks\nshould\rbe\n\nnormalized";
		$expected = "Line\nbreaks\nshould\nbe\n\nnormalized";
		$this->assertEquals($expected, Text::normalize($string));
	}

	/**
	 * @return array<string, array{0: string, 1?: string}>
	 */
	public static function normalizeIcelandicPhoneNumberDataProvider(): array
	{
		return [
			'full number' => ['+3541234567'],
			'missing country code' => ['1234567', '+3541234567'],
			'removes none numbers' => ['+354 123-45-67', '+3541234567'],
		];
	}

	#[DataProvider('normalizeIcelandicPhoneNumberDataProvider')]
	public function testNormalizeIcelandicPhoneNumber(string $phoneNumber, ?string $expectedPhoneNumber = null): void
	{
		$expectedPhoneNumber ??= $phoneNumber;
		$normalizedPhoneNumber = Text::normalizeIcelandicPhoneNumber($phoneNumber);
		$this->assertSame($expectedPhoneNumber, $normalizedPhoneNumber);
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function invalidPhoneNumbers(): array
	{
		return [
			'to short' => ['123456'],
			'to long' => ['123456123456'],
			'contains letter' => ['123456U'],
			'invalid country code' => ['+4612345671'],
		];
	}

	#[DataProvider('invalidPhoneNumbers')]
	public function testInvalidIcelandicPhoneNumber(string $phoneNumber): void
	{
		$this->expectException(\InvalidArgumentException::class);
		$normalizedPhoneNumber = Text::normalizeIcelandicPhoneNumber($phoneNumber);
	}
}
