<?php

namespace SmashPig\Tests\Http;

use SmashPig\Core\Http\CurlDebugLogFilter;
use SmashPig\Tests\BaseSmashPigUnitTestCase;

/**
 * @group Curl
 * @covers \SmashPig\Core\Http\CurlDebugLogFilter
 */
class CurlDebugLogFilterTest extends BaseSmashPigUnitTestCase {

	/** @var string[] */
	public static array $loggedLines = [];

	public static function logLine( string $line ): void {
		self::$loggedLines[] = $line;
	}

	public function testCredentialHeadersAreRedactedInLoggedLines(): void {
		self::$loggedLines = [];
		$stream = fopen( 'php://temp', 'r+' );
		stream_filter_register( 'CurlDebugLogFilter', CurlDebugLogFilter::class );
		stream_filter_append(
			$stream,
			'CurlDebugLogFilter',
			STREAM_FILTER_WRITE,
			[ self::class, 'logLine' ]
		);

		fwrite(
			$stream,
			"> POST /v71/payments HTTP/1.1\r\n" .
			"Host: checkout-test.adyen.com\r\n" .
			"x-API-key: AQEsecretAdyenKey\r\n" .
			"Authorization: Bearer secretBearerToken\r\n" .
			"X-Trans-Key: secretTransKey\r\n" .
			"content-type: application/json\r\n"
		);
		fclose( $stream );

		$logged = implode( "\n", self::$loggedLines );
		$this->assertStringNotContainsString( 'AQEsecretAdyenKey', $logged );
		$this->assertStringNotContainsString( 'secretBearerToken', $logged );
		$this->assertStringNotContainsString( 'secretTransKey', $logged );
		$this->assertStringContainsString( 'x-API-key: [redacted]', $logged );
		$this->assertStringContainsString( 'Host: checkout-test.adyen.com', $logged );
		$this->assertStringContainsString( 'content-type: application/json', $logged );
	}

	public function testHeaderOnFirstLineWithCurlPrefixIsRedacted(): void {
		$this->assertSame(
			"> x-api-key: [redacted]\nAccept: */*",
			CurlDebugLogFilter::redactSensitiveHeaders( "> x-api-key: secret\nAccept: */*" )
		);
	}

	public function testHttp2HeaderListingIsRedacted(): void {
		$this->assertSame(
			"* [HTTP/2] [1] [x-api-key: [redacted]\n" .
			"* [HTTP/2] [1] [content-type: application/json]",
			CurlDebugLogFilter::redactSensitiveHeaders(
				"* [HTTP/2] [1] [x-api-key: AQEsecretAdyenKey]\n" .
				"* [HTTP/2] [1] [content-type: application/json]"
			)
		);
	}

	public function testHeaderNameInsideAnotherHeaderIsNotTouched(): void {
		$data = 'X-Not-Authorization: keep-me';
		$this->assertSame( $data, CurlDebugLogFilter::redactSensitiveHeaders( $data ) );
	}
}
