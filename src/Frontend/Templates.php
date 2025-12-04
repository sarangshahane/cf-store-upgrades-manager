<?php
/**
 * Frontend Templates
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class Templates
 *
 * Helper class for loading frontend templates safely with theme override support.
 */
class Templates {

	use SingletonTrait;

	/**
	 * Load a template file with data.
	 *
	 * Supports theme overrides by checking:
	 * 1. your-theme/store-upgrades-manager/{template-name}.php
	 * 2. plugin/templates/{template-name}.php
	 *
	 * @param string $template_name Template name (without .php extension).
	 * @param array  $data          Data to extract and pass to template.
	 * @return void
	 */
	public function load_template( string $template_name, array $data = array() ): void {
		// Locate the template file
		$template_file = $this->locate_template( $template_name );

		if ( ! $template_file ) {
			// Template not found
			echo '<!-- Template "' . esc_html( $template_name ) . '" not found -->';
			return;
		}

		// Allow filtering of template data before extraction
		$data = apply_filters( 'cf_upgrades_template_data', $data, $template_name );
		$data = apply_filters( "cf_upgrades_template_data_{$template_name}", $data );

		// Extract data to make variables available in template
		if ( ! empty( $data ) ) {
			// Use EXTR_SKIP to not overwrite existing variables
			extract( $data, EXTR_SKIP );
		}

		// Allow actions before template load
		do_action( 'cf_upgrades_before_template', $template_name, $data );
		do_action( "cf_upgrades_before_template_{$template_name}", $data );

		// Load the template file
		include $template_file;

		// Allow actions after template load
		do_action( 'cf_upgrades_after_template', $template_name, $data );
		do_action( "cf_upgrades_after_template_{$template_name}", $data );
	}

	/**
	 * Locate a template file.
	 *
	 * Checks theme directory first, then plugin templates directory.
	 *
	 * @param string $template_name Template name (without .php extension).
	 * @return string|false Template file path or false if not found.
	 */
	private function locate_template( string $template_name ) {
		$template_name = sanitize_file_name( $template_name );
		$template_file = $template_name . '.php';

		// Check theme directory first
		$theme_template = locate_template(
			array(
				'store-upgrades-manager/' . $template_file,
				'cf-store-upgrades-manager/' . $template_file,
			)
		);

		if ( $theme_template ) {
			return $theme_template;
		}

		// Check plugin templates directory
		$plugin_template = CF_STORE_UPGRADES_MANAGER_DIR . 'templates/' . $template_file;

		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		// Allow filtering of template path
		$template_path = apply_filters( 'cf_upgrades_template_path', false, $template_name );

		if ( $template_path && file_exists( $template_path ) ) {
			return $template_path;
		}

		return false;
	}

	/**
	 * Get template part.
	 *
	 * Loads a template part (e.g., for reusable components).
	 *
	 * @param string $slug Template slug.
	 * @param string $name Template name (optional).
	 * @param array  $data Data to pass to template.
	 * @return void
	 */
	public function get_template_part( string $slug, string $name = '', array $data = array() ): void {
		$template_name = $slug;

		if ( $name ) {
			$template_name .= '-' . $name;
		}

		$this->load_template( $template_name, $data );
	}

	/**
	 * Output a template with buffering.
	 *
	 * Useful for getting template output as a string.
	 *
	 * @param string $template_name Template name.
	 * @param array  $data          Data to pass to template.
	 * @return string Template output.
	 */
	public function get_template_html( string $template_name, array $data = array() ): string {
		ob_start();
		$this->load_template( $template_name, $data );
		return ob_get_clean();
	}
}
