<?php

use OWC\IdpUserData\DigiDSession;
use OWCGravityFormsZGW\Services\EncryptionService;
use OWCGravityFormsZGW\Transactions\Controllers\TransactionController;

require_once dirname( __DIR__ ) . '/Fakes/DigiDSession.php';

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

		// Entry meta, kept per test.
		$this->meta = array();
		WP_Mock::userFunction( 'gform_get_meta', array( 'return' => fn ( $entry_id, $key ) => $this->meta[ $entry_id ][ $key ] ?? false ) );

		$this->entry = array(
			'id'           => 7,
			'form_id'      => 3,
			'date_created' => '2026-12-18 12:00:00',
		);

		// A form that offers DigiD next to reporting anonymously, which needs the dummy BSN.
		$this->form = array(
			'owc-gravityforms-zgw-form-setting-overwrite-bsn' => '999999999',
			'fields' => array(
				(object) array(
					'id'   => 2,
					'type' => 'owc-signicat-openid-digid',
				),
			),
		);

		DigiDSession::$bsn = null;
	}
);

afterEach(
	function () {
		DigiDSession::$bsn = null;

		WP_Mock::tearDown();
	}
);

function transaction_bsn( array $entry, array $form ): ?string
{
	$metadata = ( new ReflectionMethod( TransactionController::class, 'add_metadata' ) )->invoke( null, $entry, $form );

	return isset( $metadata['transaction_user_bsn'] ) ? EncryptionService::decrypt( $metadata['transaction_user_bsn'] ) : null;
}

it(
	'stores the DigiD BSN of a submitter who logged in on a form with a dummy BSN',
	function () {
		DigiDSession::$bsn = '111222333';

		expect( transaction_bsn( $this->entry, $this->form ) )->toBe( '111222333' );
	}
);

it(
	'stores the dummy BSN when nobody logged in',
	function () {
		expect( transaction_bsn( $this->entry, $this->form ) )->toBe( '999999999' );
	}
);

it(
	'stores the BSN captured at submission instead of the dummy BSN when the payment is completed later',
	function () {
		$this->meta[7]['owc_zgw_pending_bsn'] = EncryptionService::encrypt( '111222333' );

		expect( transaction_bsn( $this->entry, $this->form ) )->toBe( '111222333' );
	}
);
