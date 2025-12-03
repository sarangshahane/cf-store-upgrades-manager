<?php
/**
 * Singleton Trait
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Traits;

/**
 * Trait SingletonTrait
 *
 * Provides a singleton pattern implementation for classes.
 */
trait SingletonTrait {

	/**
	 * Singleton instance.
	 *
	 * @var static|null
	 */
	private static ?self $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return static
	 */
	public static function instance(): static {
		if ( null === self::$instance ) {
			self::$instance = new static();
		}

		return self::$instance;
	}

	/**
	 * Prevent cloning of the instance.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserialization of the instance.
	 *
	 * @return void
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}
