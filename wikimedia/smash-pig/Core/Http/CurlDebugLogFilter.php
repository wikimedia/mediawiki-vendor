<?php

namespace SmashPig\Core\Http;

/**
 * This class is our custom stream_filter implementation that we use
 * to filter out unwanted log lines from the curl verbose logging in
 * the CurlWrapper::execute() call.
 *
 * Class CurlDebugLogFilter
 * @package SmashPig\Core\Http
 */
class CurlDebugLogFilter extends \php_user_filter {

	/**
	 * Request headers that carry credentials. cURL's verbose output echoes
	 * outgoing headers, so their values are replaced before logging.
	 */
	private const SENSITIVE_HEADERS = [
		'authorization',
		'proxy-authorization',
		'x-api-key',
		'x-login',
		'x-trans-key',
	];

	public function filter( $in, $out, &$consumed, $closing ): int {
		while ( $bucket = stream_bucket_make_writeable( $in ) ) {
			$bucket->data = $this->filterExpireLogLines( $bucket->data ) ?: $bucket->data;
			$bucket->data = $this->redactSensitiveHeaders( $bucket->data );
			if ( $bucket->data ) {
				foreach ( preg_split( '/\\R+/', $bucket->data ) as $line ) {
					call_user_func( $this->params, $line );
				}
			}
			$consumed += $bucket->datalen;
			stream_bucket_append( $out, $bucket );
		}
		return PSFS_PASS_ON;
	}

	/**
	 * Filter out '* Expire in 1 ms for 1 (transfer 0x561b6ead0240)' log lines
	 * @param string $data
	 * @return string|null
	 */
	private function filterExpireLogLines( string $data ): ?string {
		return preg_replace( '/\* Expire in.*\n?/', '', $data );
	}

	/**
	 * Replace the values of credential headers, e.g. 'x-API-key: abc' becomes
	 * 'x-API-key: [redacted]'. Matches with or without cURL's '> ' prefix,
	 * and in the '* [HTTP/2] [1] [x-api-key: abc]' form cURL uses to list
	 * HTTP/2 and HTTP/3 request headers.
	 * @param string $data
	 * @return string
	 */
	public static function redactSensitiveHeaders( string $data ): string {
		$names = implode( '|', array_map(
			static fn ( $name ) => preg_quote( $name, '/' ),
			self::SENSITIVE_HEADERS
		) );
		return preg_replace(
			'/^((?:> |\* \[HTTP\/[23]\] \[\d+\] \[)?(?:' . $names . ')[ \t]*:)[^\r\n]*/im',
			'$1 [redacted]',
			$data
		) ?? $data;
	}

}
