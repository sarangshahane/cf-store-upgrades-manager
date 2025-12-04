<?php
/**
 * UTM Tracker
 *
 * Handles UTM parameter preservation across upgrade flow.
 * Stores UTM parameters in session and applies them to URLs.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UtmTracker
 *
 * Manages UTM parameter tracking and preservation.
 */
class UtmTracker {

	use SingletonTrait;

	/**
	 * Session key for storing UTM parameters.
	 */
	private const SESSION_KEY = 'cf_utm_params';

	/**
	 * UTM parameter names to track.
	 *
	 * @var array
	 */
	private array $utm_params = array(
		'utm_source',
		'utm_medium',
		'utm_campaign',
		'utm_term',
		'utm_content',
	);

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Initialize session if needed
		add_action( 'init', array( $this, 'maybe_start_session' ), 1 );
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Capture UTM parameters on page load
		add_action( 'wp', array( $this, 'capture_utm_params' ) );

		// Apply UTM parameters to upgrade URLs
		add_filter( 'cf_upgrades_add_to_cart_url', array( $this, 'add_utm_to_url' ), 10, 1 );
		add_filter( 'cf_upgrades_bundle_add_to_cart_url', array( $this, 'add_utm_to_url' ), 10, 1 );
	}

	/**
	 * Start session if not already started.
	 *
	 * @return void
	 */
	public function maybe_start_session(): void {
		if ( ! session_id() && ! headers_sent() ) {
			session_start();
		}
	}

	/**
	 * Capture UTM parameters from current request.
	 *
	 * @return void
	 */
	public function capture_utm_params(): void {
		$captured_params = array();
		$has_new_params  = false;

		foreach ( $this->utm_params as $param ) {
			if ( isset( $_GET[ $param ] ) ) {
				$captured_params[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
				$has_new_params            = true;
			}
		}

		// Only update session if we have new UTM parameters
		if ( $has_new_params ) {
			$this->store_utm_params( $captured_params );
		}
	}

	/**
	 * Store UTM parameters in session.
	 *
	 * @param array $params UTM parameters to store.
	 * @return void
	 */
	public function store_utm_params( array $params ): void {
		if ( empty( $params ) ) {
			return;
		}

		// Get existing params
		$existing_params = $this->get_stored_utm_params();

		// Merge with new params (new params take precedence)
		$merged_params = array_merge( $existing_params, $params );

		// Store in session
		$_SESSION[ self::SESSION_KEY ] = $merged_params;
	}

	/**
	 * Get stored UTM parameters from session.
	 *
	 * @return array Stored UTM parameters.
	 */
	public function get_stored_utm_params(): array {
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) && is_array( $_SESSION[ self::SESSION_KEY ] ) ) {
			return $_SESSION[ self::SESSION_KEY ];
		}

		return array();
	}

	/**
	 * Get a specific UTM parameter.
	 *
	 * @param string $param Parameter name (e.g., 'utm_source').
	 * @return string|null Parameter value or null if not set.
	 */
	public function get_utm_param( string $param ): ?string {
		$params = $this->get_stored_utm_params();

		return $params[ $param ] ?? null;
	}

	/**
	 * Clear stored UTM parameters.
	 *
	 * @return void
	 */
	public function clear_utm_params(): void {
		unset( $_SESSION[ self::SESSION_KEY ] );
	}

	/**
	 * Add UTM parameters to URL.
	 *
	 * @param string $url URL to add UTM parameters to.
	 * @return string URL with UTM parameters.
	 */
	public function add_utm_to_url( string $url ): string {
		$utm_params = $this->get_stored_utm_params();

		if ( empty( $utm_params ) ) {
			return $url;
		}

		// Only add params that are not already in the URL
		$existing_params = array();
		$parsed_url      = wp_parse_url( $url );

		if ( isset( $parsed_url['query'] ) ) {
			parse_str( $parsed_url['query'], $existing_params );
		}

		// Filter out params that already exist
		$params_to_add = array_diff_key( $utm_params, $existing_params );

		if ( empty( $params_to_add ) ) {
			return $url;
		}

		return add_query_arg( $params_to_add, $url );
	}

	/**
	 * Check if UTM parameters are present in current request.
	 *
	 * @return bool True if UTM parameters are present.
	 */
	public function has_utm_params(): bool {
		foreach ( $this->utm_params as $param ) {
			if ( isset( $_GET[ $param ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if any UTM parameters are stored.
	 *
	 * @return bool True if stored UTM parameters exist.
	 */
	public function has_stored_utm_params(): bool {
		$params = $this->get_stored_utm_params();

		return ! empty( $params );
	}

	/**
	 * Get UTM string for display (e.g., in admin).
	 *
	 * @return string UTM parameters as query string.
	 */
	public function get_utm_string(): string {
		$params = $this->get_stored_utm_params();

		if ( empty( $params ) ) {
			return '';
		}

		return http_build_query( $params );
	}

	/**
	 * Extract UTM parameters from URL.
	 *
	 * @param string $url URL to extract parameters from.
	 * @return array Extracted UTM parameters.
	 */
	public function extract_utm_from_url( string $url ): array {
		$parsed_url = wp_parse_url( $url );
		$params     = array();

		if ( isset( $parsed_url['query'] ) ) {
			parse_str( $parsed_url['query'], $query_params );

			foreach ( $this->utm_params as $param ) {
				if ( isset( $query_params[ $param ] ) ) {
					$params[ $param ] = sanitize_text_field( $query_params[ $param ] );
				}
			}
		}

		return $params;
	}
}
