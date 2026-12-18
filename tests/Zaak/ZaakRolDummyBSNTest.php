<?php

use OWCGravityFormsZGW\Actions\CreateZaakAction;
use OWCGravityFormsZGW\Contracts\AbstractCreateZaakAction;
use OWCGravityFormsZGW\Services\EncryptionService;

beforeEach(
	function () {
		WP_Mock::setUp();

		if ( ! defined( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX' ) ) {
			define( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX', 'owc-gravityforms-zgw' );
		}

		if ( ! defined( 'OWC_GRAVITYFORMS_ZGW_ENCRYPTION_KEY' ) ) {
			define( 'OWC_GRAVITYFORMS_ZGW_ENCRYPTION_KEY', str_repeat( 'k', 32 ) );
		}

		WP_Mock::userFunction( 'maybe_unserialize', array( 'return' => fn ( $value ) => unserialize( $value ) ) );

		// The transaction posts of the entry, with their encrypted BSN.
		$this->transactions = array();
		WP_Mock::userFunction( 'get_posts', array( 'return' => fn () => array_keys( $this->transactions ) ? array( new WP_Post() ) : array() ) );
		WP_Mock::userFunction( 'get_post_meta', array( 'return' => fn ( $post_id, $key ) => $this->transactions[ $post_id ][ $key ] ?? '' ) );

		$this->action = ( new ReflectionClass( CreateZaakAction::class ) )->newInstanceWithoutConstructor();

		foreach ( array(
			'entry' => array( 'id' => 7 ),
			'form'  => array( 'owc-gravityforms-zgw-form-setting-overwrite-bsn' => '999999999' ),
		) as $property => $value ) {
			( new ReflectionProperty( $this->action, $property ) )->setValue( $this->action, $value );
		}
	}
);

afterEach(
	function () {
		WP_Mock::tearDown();
	}
);

it(
	'registers the zaak under the BSN of the transaction instead of the dummy BSN',
	function () {
		$this->transactions[11]['transaction_user_bsn'] = EncryptionService::encrypt( '111222333' );

		expect( ( new ReflectionMethod( AbstractCreateZaakAction::class, 'get_bsn_for_zaak_rol' ) )->invoke( $this->action ) )->toBe( '111222333' );
	}
);

it(
	'falls back to the dummy BSN without a transaction',
	function () {
		expect( ( new ReflectionMethod( AbstractCreateZaakAction::class, 'get_bsn_for_zaak_rol' ) )->invoke( $this->action ) )->toBe( '999999999' );
	}
);

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post // phpcs:ignore -- Minimal stand-in for WordPress, which is not loaded in the tests.
	{
		public int $ID = 11;
	}
}
