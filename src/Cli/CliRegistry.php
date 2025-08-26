<?php

namespace Leat\Cli;

use WP_CLI;

/**
 * Registry for CLI commands.
 *
 * @package Leat\Cli
 */
class CliRegistry {

	/**
	 * Initialize and register all CLI commands.
	 */
	public static function init() {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			return;
		}

		WP_CLI::add_command( 'leat', LeatCommand::class );

		WP_CLI::add_command( 'leat product', ProductCommand::class );

		WP_CLI::add_command( 'leat category', CategoryCommand::class );
	}
}
