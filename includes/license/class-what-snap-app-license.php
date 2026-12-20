<?php
/**
 * Offline Ed25519 License Validator for What Snap App.
 *
 * @package What_Snap_App
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class What_Snap_App_License {

	/**
	 * Expected plugin slug inside signed license payloads.
	 */
	const PLUGIN_SLUG = 'what-snap-app';

	/**
	 * WordPress option name storing the license token.
	 */
	const OPTION_KEY = 'what_snap_app_license_key';

	/**
	 * In-memory static cache for the current request lifecycle.
	 *
	 * @var array|null
	 */
	private static $cached_result = null;

	/**
	 * Clear the in-memory validation cache.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		self::$cached_result = null;
	}

	/**
	 * Check whether the current installation has a valid active license.
	 *
	 * @return bool
	 */
	public static function is_valid() {
		$status = self::get_status();
		return ! empty( $status['valid'] );
	}

	/**
	 * Get full diagnostic license status for the stored token (cached per request).
	 *
	 * @return array
	 */
	public static function get_status() {
		if ( null !== self::$cached_result ) {
			return self::$cached_result;
		}

		$token = trim( (string) get_option( self::OPTION_KEY, '' ) );
		self::$cached_result = self::validate_token( $token );

		return self::$cached_result;
	}

	/**
	 * Validate a given license token completely offline using Ed25519.
	 *
	 * @param string $token Raw license token.
	 * @return array
	 */
	public static function validate_token( $token ) {
		$token   = trim( (string) $token );
		$has_key = '' !== $token;
		$domains = self::get_normalized_domains();
		$primary = ! empty( $domains ) ? $domains[0] : '';

		$base_result = [
			'valid'      => false,
			'status'     => 'locked',
			'reason'     => '',
			'expiry'     => '',
			'expiry_dmy' => '',
			'domain'     => $primary,
			'slug'       => '',
			'has_key'    => $has_key,
		];

		if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) || ! defined( 'SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES' ) || ! defined( 'SODIUM_CRYPTO_SIGN_BYTES' ) ) {
			$base_result['reason'] = __( 'PHP Sodium extension is not available on this server.', 'what-snap-app' );
			return $base_result;
		}

		if ( ! defined( 'WHAT_SNAP_APP_PUBLIC_KEY_B64' ) || '' === trim( (string) WHAT_SNAP_APP_PUBLIC_KEY_B64 ) ) {
			$base_result['reason'] = __( 'Plugin public key is not configured.', 'what-snap-app' );
			return $base_result;
		}

		$public_key = base64_decode( (string) WHAT_SNAP_APP_PUBLIC_KEY_B64, true );
		if ( false === $public_key || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== strlen( $public_key ) ) {
			$base_result['reason'] = __( 'Plugin public key is malformed.', 'what-snap-app' );
			return $base_result;
		}

		if ( ! $has_key ) {
			$base_result['reason'] = __( 'No license key has been entered.', 'what-snap-app' );
			return $base_result;
		}

		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
			$base_result['reason'] = __( 'Malformed license token format.', 'what-snap-app' );
			return $base_result;
		}

		$payload_raw = base64_decode( $parts[0], true );
		$signature   = base64_decode( $parts[1], true );

		if ( false === $payload_raw || '' === $payload_raw ) {
			$base_result['reason'] = __( 'License payload is not valid Base64.', 'what-snap-app' );
			return $base_result;
		}

		if ( false === $signature || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $signature ) ) {
			$base_result['reason'] = __( 'License signature is malformed (expected 64-byte Ed25519 signature).', 'what-snap-app' );
			return $base_result;
		}

		try {
			$verified = sodium_crypto_sign_verify_detached( $signature, $payload_raw, $public_key );
		} catch ( \SodiumException $e ) {
			$base_result['reason'] = __( 'Cryptographic verification failed.', 'what-snap-app' );
			return $base_result;
		} catch ( \Throwable $e ) {
			$base_result['reason'] = __( 'Unexpected verification error.', 'what-snap-app' );
			return $base_result;
		}

		if ( true !== $verified ) {
			$base_result['reason'] = __( 'Invalid cryptographic signature.', 'what-snap-app' );
			return $base_result;
		}

		$payload_parts = explode( '|', $payload_raw );
		if ( 3 !== count( $payload_parts ) ) {
			$base_result['reason'] = __( 'License payload structure is invalid.', 'what-snap-app' );
			return $base_result;
		}

		$signed_slug   = strtolower( trim( $payload_parts[0] ) );
		$signed_domain = strtolower( trim( $payload_parts[1] ) );
		$signed_expiry = trim( $payload_parts[2] );

		$base_result['slug'] = $signed_slug;

		if ( ! hash_equals( self::PLUGIN_SLUG, $signed_slug ) ) {
			$base_result['reason'] = __( 'License key is not issued for this plugin.', 'what-snap-app' );
			return $base_result;
		}

		$domain_matched = false;
		foreach ( $domains as $candidate_domain ) {
			if ( hash_equals( $candidate_domain, $signed_domain ) ) {
				$domain_matched        = true;
				$base_result['domain'] = $candidate_domain;
				break;
			}
		}

		if ( ! $domain_matched ) {
			$base_result['reason'] = sprintf(
				/* translators: 1: signed domain, 2: current site domain */
				__( 'License domain mismatch (licensed for "%1$s", current site is "%2$s").', 'what-snap-app' ),
				$signed_domain,
				$primary
			);
			return $base_result;
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $signed_expiry ) ) {
			$base_result['reason'] = __( 'License expiry date format is invalid.', 'what-snap-app' );
			return $base_result;
		}

		$date_parts = explode( '-', $signed_expiry );
		$year       = (int) $date_parts[0];
		$month      = (int) $date_parts[1];
		$day        = (int) $date_parts[2];

		if ( ! checkdate( $month, $day, $year ) ) {
			$base_result['reason'] = __( 'License expiry is not a valid calendar date.', 'what-snap-app' );
			return $base_result;
		}

		$expiry_dmy                = sprintf( '%02d-%02d-%04d', $day, $month, $year );
		$base_result['expiry']     = $signed_expiry;
		$base_result['expiry_dmy'] = $expiry_dmy;

		$today_utc = gmdate( 'Y-m-d' );
		if ( $signed_expiry < $today_utc ) {
			$base_result['reason'] = sprintf(
				/* translators: %s: expiry date in DD-MM-YYYY */
				__( 'License expired on %s.', 'what-snap-app' ),
				$expiry_dmy
			);
			return $base_result;
		}

		$base_result['valid']  = true;
		$base_result['status'] = 'active';
		$base_result['reason'] = '';

		return $base_result;
	}

	/**
	 * Extract normalized site domains from WordPress URLs and DB options.
	 * Never relies on unauthenticated $_SERVER['HTTP_HOST'].
	 *
	 * @return array
	 */
	public static function get_normalized_domains() {
		$urls = [
			home_url(),
			site_url(),
			(string) get_option( 'home', '' ),
			(string) get_option( 'siteurl', '' ),
		];

		$domains = [];
		foreach ( $urls as $url ) {
			$normalized = self::normalize_url_host( $url );
			if ( '' !== $normalized && ! in_array( $normalized, $domains, true ) ) {
				$domains[] = $normalized;
			}
		}

		return $domains;
	}

	/**
	 * Normalize a URL into lowercase host + port (omitting standard ports 80 and 443).
	 *
	 * @param string $url URL string.
	 * @return string
	 */
	private static function normalize_url_host( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}

		if ( false === strpos( $url, '://' ) ) {
			$url = 'https://' . $url;
		}

		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
			return '';
		}

		$host = strtolower( (string) $parsed['host'] );
		if ( ! empty( $parsed['port'] ) ) {
			$port = (int) $parsed['port'];
			if ( 80 !== $port && 443 !== $port ) {
				$host .= ':' . $port;
			}
		}

		return $host;
	}
}
