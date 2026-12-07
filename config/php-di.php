<?php

declare(strict_types=1);

use Exception;
use OWCGravityFormsZGW\Settings\Settings;
use OWCGravityFormsZGW\Vendor_Prefixed\DI\Container;

return array(
	/**
	 * Suppliers
	 *
	 * Best kept in sync with:
	 * https://github.com/OpenWebconcept/owc-zgw-api/blob/main/src/WordPress/SettingsProvider.php#L50
	 */
	'suppliers'                  => array(
		'mozart'    => 'Mozart',
		'openwave'  => 'OpenWave',
		'openzaak'  => 'OpenZaak',
		'xxllnc'    => 'Xxllnc',
		'rxmission' => 'RxMission',
		'decosjoin' => 'DecosJoin',
		'procura'   => 'Procura',
		'enable-u'  => 'EnableU',
	),

	/**
	 * Generic client settings.
	 */
	'zgw.get-configured-client'  => function ( Container $container, string $type, string $name ) {
		$clients = $container->make( 'zgw.api.settings', array( 'zgw-api-configured-clients' ) ) ?: array();
		$clients = array_filter(
			$clients,
			function ( $client ) use ( $name ) {
				return $name === $client['client_type'];
			}
		);
		$client  = reset( $clients );

		return is_array( $client ) && 0 < count( $client ) ? $client : array();
	},
	'zgw.api-configured-clients' => function ( Container $container ) {
		return $container->make( 'zgw.api.settings', array( 'zgw-api-configured-clients' ) );
	},
	'zgw.api.settings'           => function ( Container $container, string $type, string $name ) {
		return Settings::make( 'zgw_api_settings' )->get( $name );
	},
	'zgw.rsin'                   => function ( Container $container ) {
		return $container->make( 'zgw.addon.settings', array( 'owc-gf-zgw-add-on-organization-rsin' ) );
	},
	'zgw.addon.settings'         => function ( Container $container, string $type, string $name ) {
		return Settings::make( 'gravityformsaddon_owc-gravityforms-zgw_settings' )->get( $name );
	},
	'zgw.site_options'           => OWCGravityFormsZGW\Singletons\SiteOptionsSingleton::get_instance( get_option( OWC_GRAVITYFORMS_ZGW_SITE_OPTION_NAME, array() ) ),

	/**
	 * ZGW error logging.
	 */
	'message.logger.active'      => function ( Container $container ) {
		return (bool) $container->make( 'zgw.addon.settings', array( 'owc-gf-zgw-add-on-logging-enabled' ) );
	},
	/**
	 * The default dirname(ABSPATH) resolves to the public webroot when WordPress
	 * is installed in a subdirectory (e.g. Bedrock), so allow overriding it.
	 * Resolves to null when the directory is invalid, in which case file logging is skipped.
	 *
	 * @since NEXT
	 */
	'message.logger.directory'   => function ( Container $container ) {
		$directory = defined( 'OWC_GRAVITYFORMS_ZGW_LOG_DIR' ) ? OWC_GRAVITYFORMS_ZGW_LOG_DIR : dirname( ABSPATH );
		$directory = apply_filters( 'owcgfzgw::logger/log_directory', $directory );

		if ( ! is_string( $directory ) || '' === $directory || ! is_dir( $directory ) || ! wp_is_writable( $directory ) ) {
			if ( $container->get( 'message.logger.active' ) ) {
				do_action(
					'owcgfzgw::exception/intercept',
					new Exception( sprintf( 'Log directory "%s" does not exist or is not writable, file logging is disabled.', is_string( $directory ) ? $directory : gettype( $directory ) ), 300 ),
					'warning'
				);
			}

			return null;
		}

		return untrailingslashit( $directory );
	},
	'message.logger'             => function ( Container $container ) {
		$logger    = new OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Logger( 'owc_zgw_log' );
		$directory = $container->get( 'message.logger.directory' );

		if ( null === $directory ) {
			$logger->pushHandler( new OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Handler\NullHandler() );

			return $logger;
		}

		$maxFiles = apply_filters( 'owcgfzgw::logger/rotating_filer_handler_max_files', OWC_GRAVITYFORMS_ZGW_LOGGER_DEFAULT_MAX_FILES );

		$handler = ( new OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Handler\RotatingFileHandler(
			filename: sprintf( '%s/owc-zgw-log.json', $directory ),
			maxFiles: is_int( $maxFiles ) && 0 < $maxFiles ? $maxFiles : OWC_GRAVITYFORMS_ZGW_LOGGER_DEFAULT_MAX_FILES,
			level: OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Level::Debug
		) )->setFormatter( new OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Formatter\JsonFormatter() );

		$logger->pushHandler( $handler );
		$logger->pushProcessor( new OWCGravityFormsZGW\Vendor_Prefixed\Monolog\Processor\IntrospectionProcessor() );

		return $logger;
	},

	'logger.zgw'                 => function ( Container $container ) {
		return new \OWCGravityFormsZGW\LoggerZGW( $container->get( 'message.logger' ) );
	},
);
