<?php

namespace wpengine\sign_on_plugin;

require_once __DIR__ . '/security-checks.php';
\wpengine\sign_on_plugin\check_security();

class RedirectValidator {

	/**
	 * Maximum URL decode iterations.
	 *
	 * Set to 10 to handle legitimate multi-encoded URLs (e.g., from URL shorteners or proxies)
	 * while preventing DoS from excessive encoding depth. URLs needing >10 decode iterations
	 * are rejected as suspicious.
	 */
	const MAX_DECODE_ITERATIONS = 10;

	/**
	 * Sanitize and validate a wp-admin redirect URL.
	 *
	 * Portal performs exact-match validation per ASKSEC-9015 security review.
	 * Plugin trusts Portal validation (via secure SSH/signed JWT) and performs
	 * format validation to verify wp-admin structure.
	 *
	 * @param mixed  $redirect_to Raw redirect URL.
	 * @param string $user_email User email for logging.
	 * @return string|false Validated URL or false if invalid. Never returns empty string.
	 */
	public static function validate( $redirect_to, $user_email = null ) {
		if ( ! is_string( $redirect_to ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				'REJECTED: redirect must be a string, got ' . gettype( $redirect_to ),
				$user_email,
				PWP_NAME
			);
			return false;
		}

		$sanitized = esc_url_raw( $redirect_to );
		$validated = wp_validate_redirect( $sanitized, false );

		if ( false === $validated ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: wp_validate_redirect failed for {$redirect_to} (external URL or invalid)",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		$parsed_url = wp_parse_url( $validated );
		if ( ! isset( $parsed_url['path'] ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: No path component in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Decode until stable so encoded traversal sequences (e.g. %2e%2e, %252e%252e) are caught by the .. check.
		// Limit iterations to prevent DoS from deeply nested encoding, but reject if not stable after limit.
		// We allow MAX_DECODE_ITERATIONS actual decodes, plus one more to confirm stability.
		$path       = $parsed_url['path'];
		$iterations = 0;
		do {
			$previous = $path;
			$path     = rawurldecode( $path );
			$iterations++;
			// Allow up to MAX_DECODE_ITERATIONS decodes, plus one more to verify stability.
			if ( $path === $previous || $iterations > self::MAX_DECODE_ITERATIONS ) {
				break;
			}
		} while ( true );

		// If we hit the limit and path still isn't stable, reject (potential deep encoding attack).
		if ( $iterations > self::MAX_DECODE_ITERATIONS && $path !== $previous ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				'REJECTED: Excessive URL encoding depth (>' . self::MAX_DECODE_ITERATIONS . ' layers) in ' . $redirect_to,
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Also check for any remaining encoded dots (%2e) that could become traversal sequences.
		if ( false !== stripos( $path, '%2e' ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: Encoded dots remaining after decode in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Normalize /wp-admin to /wp-admin/ (WordPress auto-corrects this, so we do too).
		// Update both $path (for validation checks) and $validated (the return value).
		// Note: If wp_validate_redirect() returned an absolute URL (e.g., https://site.com/wp-admin),
		// $validated starts with the scheme and won't match the strpos check below. This is intentional:
		// absolute URLs from wp_validate_redirect() are already validated against allowed hosts,
		// and we only need to normalize $path for our validation checks.
		if ( '/wp-admin' === $path ) {
			$path = '/wp-admin/';
			// Only replace the path portion - check if it starts with '/wp-admin' and replace it.
			if ( 0 === strpos( $validated, '/wp-admin' ) ) {
				// Preserve query string if present: /wp-admin?foo → /wp-admin/?foo.
				$validated = '/wp-admin/' . substr( $validated, strlen( '/wp-admin' ) );
			}
		}

		// Must start with /wp-admin/ and not contain path traversal sequences.
		if ( ! preg_match( '#^/wp-admin/#', $path ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: Path must start with /wp-admin/ in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Check for path traversal sequences: /../ or \..\
		// Pattern breakdown: (^|/) = start of string or slash, \.\. = two dots, (\\|/|$) = backslash, slash, or end.
		// This catches both Unix (../) and Windows (..\) style traversal at any position.
		if ( preg_match( '#(^|/)\.\.(\\\\|/|$)#', $path ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: Path traversal sequence detected in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Reject three or more consecutive dots as potential edge case exploitation.
		if ( false !== strpos( $path, '...' ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: Multiple consecutive dots detected in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		// Final safety check: ensure we're returning a non-empty string.
		if ( empty( $validated ) || ! is_string( $validated ) ) {
			Logger::log(
				Logger::DEEP_LINKING_ERROR,
				"REJECTED: Validated URL is empty or invalid type in {$redirect_to}",
				$user_email,
				PWP_NAME
			);
			return false;
		}

		return $validated;
	}
}
