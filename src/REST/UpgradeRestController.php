<?php
/**
 * Upgrade REST Controller
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\REST;

use StoreUpgradesManager\Traits\SingletonTrait;
use StoreUpgradesManager\Data\UpgradeRepository;
use StoreUpgradesManager\Data\Validators;
use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class UpgradeRestController
 *
 * Handles REST API endpoints for upgrade configuration.
 * Route namespace: cf-upgrades/v1
 */
class UpgradeRestController extends WP_REST_Controller {

	use SingletonTrait;

	/**
	 * REST API namespace.
	 */
	private const NAMESPACE = 'cf-upgrades/v1';

	/**
	 * Upgrade repository instance.
	 *
	 * @var UpgradeRepository
	 */
	private UpgradeRepository $repository;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->repository = UpgradeRepository::instance();
		$this->register_hooks();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	private function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// GET /wp-json/cf-upgrades/v1/product/{id}
		register_rest_route(
			self::NAMESPACE,
			'/product/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_product_upgrades' ),
				'permission_callback' => array( $this, 'get_product_upgrades_permissions_check' ),
				'args'                => array(
					'id' => array(
						'description'       => __( 'The product ID.', 'cf-store-upgrades-manager' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
				),
			)
		);

		// POST /wp-json/cf-upgrades/v1/validate
		register_rest_route(
			self::NAMESPACE,
			'/validate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'validate_upgrades' ),
				'permission_callback' => array( $this, 'validate_upgrades_permissions_check' ),
				'args'                => array(
					'product_id' => array(
						'description'       => __( 'The product ID to validate upgrades for.', 'cf-store-upgrades-manager' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && $param > 0;
						},
					),
					'items'      => array(
						'description'       => __( 'Array of upgrade items to validate.', 'cf-store-upgrades-manager' ),
						'type'              => 'array',
						'required'          => true,
						'validate_callback' => function ( $param ) {
							return is_array( $param );
						},
					),
				),
			)
		);
	}

	/**
	 * Get upgrade configuration for a product.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error Response object or error.
	 */
	public function get_product_upgrades( WP_REST_Request $request ) {
		$product_id = $request->get_param( 'id' );

		// Validate product exists.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return new WP_Error(
				'invalid_product',
				__( 'Invalid product ID.', 'cf-store-upgrades-manager' ),
				array( 'status' => 404 )
			);
		}

		// Get upgrade items.
		$items   = $this->repository->get_for_product( $product_id );
		$enabled = $this->repository->is_enabled_for_product( $product_id );

		// Prepare response data.
		$response_data = array(
			'product_id' => $product_id,
			'enabled'    => $enabled,
			'items'      => $this->prepare_items_for_response( $items ),
		);

		/**
		 * Filter the REST API response for product upgrades.
		 *
		 * @param array $response_data The response data.
		 * @param int   $product_id    The product ID.
		 * @param array $items         The raw upgrade items.
		 */
		$response_data = apply_filters( 'cf_upgrades_rest_response', $response_data, $product_id, $items );

		return new WP_REST_Response( $response_data, 200 );
	}

	/**
	 * Validate upgrade configuration.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error Response object or error.
	 */
	public function validate_upgrades( WP_REST_Request $request ) {
		$product_id = $request->get_param( 'product_id' );
		$items      = $request->get_param( 'items' );

		// Validate product exists.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return new WP_Error(
				'invalid_product',
				__( 'Invalid product ID.', 'cf-store-upgrades-manager' ),
				array( 'status' => 404 )
			);
		}

		// Sanitize items.
		$sanitized_items = Validators::sanitize_items( $items );

		// Validate items.
		$validation_result = Validators::validate_items( $sanitized_items, $product_id );

		// Prepare response.
		$response_data = array(
			'valid'   => $validation_result['valid'],
			'errors'  => $validation_result['errors'],
			'product_id' => $product_id,
		);

		// If validation passed, include sanitized items.
		if ( $validation_result['valid'] ) {
			$response_data['items'] = $sanitized_items;
		}

		$status_code = $validation_result['valid'] ? 200 : 400;

		return new WP_REST_Response( $response_data, $status_code );
	}

	/**
	 * Check permissions for getting product upgrades.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return bool|WP_Error True if user has permission, WP_Error otherwise.
	 */
	public function get_product_upgrades_permissions_check( WP_REST_Request $request ) {
		// Allow logged-in users to read upgrade data.
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You must be logged in to access this resource.', 'cf-store-upgrades-manager' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}

	/**
	 * Check permissions for validating upgrades.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return bool|WP_Error True if user has permission, WP_Error otherwise.
	 */
	public function validate_upgrades_permissions_check( WP_REST_Request $request ) {
		// Require WooCommerce management capabilities.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to perform this action.', 'cf-store-upgrades-manager' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Prepare upgrade items for API response.
	 *
	 * @param array $items Array of upgrade items from repository.
	 * @return array Prepared items for response.
	 */
	private function prepare_items_for_response( array $items ): array {
		$prepared_items = array();

		foreach ( $items as $item ) {
			$prepared_item = array(
				'product_id'     => absint( $item['product_id'] ?? 0 ),
				'variation_id'   => isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : null,
				'discount_type'  => sanitize_text_field( $item['discount_type'] ?? 'percent' ),
				'discount_value' => floatval( $item['discount_value'] ?? 0 ),
				'sort_order'     => absint( $item['sort_order'] ?? 0 ),
			);

			// Add product title for convenience.
			$product = wc_get_product( $prepared_item['product_id'] );
			if ( $product ) {
				$prepared_item['product_name'] = $product->get_name();

				// Add variation name if applicable.
				if ( $prepared_item['variation_id'] ) {
					$variation = wc_get_product( $prepared_item['variation_id'] );
					if ( $variation ) {
						$prepared_item['variation_name'] = $variation->get_name();
					}
				}
			}

			$prepared_items[] = $prepared_item;
		}

		return $prepared_items;
	}
}
