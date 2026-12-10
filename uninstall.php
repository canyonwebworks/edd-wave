<?php

defined( 'ABSPATH' ) || exit;

/**
 * Manages EDD Wave uninstallation
 * The goal is to remove ALL EDD Wave-related data in the database
 *
 */
class EDDWaveUninstall {

	/**
	 * Constructor: manages uninstall for multisite
	 *
	 */
	function __construct() {
		$this->uninstall();
	}

	/**
	 * Removes (most) all plugin data
	 * only when the relevant "LNT" option is active
	 *
	 * @return void
	 */
	function uninstall() {

		if ( function_exists( 'edd_delete_option' ) ) {
			edd_delete_option( 'edd_wave' ); // 👋🏼
		}

	}

}
new EDDWaveUninstall();