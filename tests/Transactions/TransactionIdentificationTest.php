<?php

use OWC\IdpUserData\DigiDSession;
use OWC\IdpUserData\eHerkenningSession;
use OWCGravityFormsZGW\Services\EncryptionService;
use OWCGravityFormsZGW\Transactions\Controllers\TransactionController;

require_once dirname( __DIR__ ) . '/Fakes/DigiDSession.php';
require_once dirname( __DIR__ ) . '/Fakes/eHerkenningSession.php';

const SUBMITTER_BSN = '111111110';
const PAYER_BSN     = '222222220';

const SUBMITTER_KVK              = '11111111';
const SUBMITTER_VESTIGINGSNUMMER = '000011111111';
const PAYER_KVK                  = '22222222';
const PAYER_VESTIGINGSNUMMER     = '000022222222';

beforeEach(
	function () {
		WP_Mock::setUp();

		if ( ! defined( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX' ) ) {
			define( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX', 'owc-gravityforms-zgw' );
		}

		if ( ! defined( 'OWC_GRAVITYFORMS_ZGW_ENCRYPTION_KEY' ) ) {
			define( 'OWC_GRAVITYFORMS_ZGW_ENCRYPTION_KEY', str_repeat( 'k', 32 ) );
		}

		// Entry meta, kept per test.
		$this->meta = array();
		WP_Mock::userFunction( 'gform_get_meta', array( 'return' => fn ( $entry_id, $key ) => $this->meta[ $entry_id ][ $key ] ?? false ) );
		WP_Mock::userFunction(
			'gform_update_meta',
			array(
				'return' => function ( $entry_id, $key, $value ) {
					$this->meta[ $entry_id ][ $key ] = $value;
				},
			)
		);
		WP_Mock::userFunction( 'rgar', array( 'return' => fn ( $values, $key ) => $values[ $key ] ?? '' ) );
		WP_Mock::userFunction( 'maybe_unserialize', array( 'return' => fn ( $value ) => unserialize( $value ) ) );

		DigiDSession::$bsn                    = null;
		eHerkenningSession::$kvk              = null;
		eHerkenningSession::$vestigingsnummer = null;
	}
);

afterEach(
	function () {
		DigiDSession::$bsn                    = null;
		eHerkenningSession::$kvk              = null;
		eHerkenningSession::$vestigingsnummer = null;

		WP_Mock::tearDown();
	}
);

/**
 * Submit the entry: the identification is captured while the payment is still pending.
 */
function submit_unpaid_entry( array $entry, array $form ): void
{
	( new ReflectionMethod( TransactionController::class, 'capture_identification' ) )->invoke( null, $entry, $form );
}

/**
 * Get the metadata of the transaction that is created when the payment is completed.
 */
function transaction_metadata( array $entry, array $form ): array
{
	return ( new ReflectionMethod( TransactionController::class, 'add_metadata' ) )->invoke( null, $entry, $form );
}

function decrypted_bsn( array $metadata ): ?string
{
	return isset( $metadata['transaction_user_bsn'] ) ? EncryptionService::decrypt( $metadata['transaction_user_bsn'] ) : null;
}

function decrypted_meta( array $metadata, string $key ): ?string
{
	return isset( $metadata[ $key ] ) ? EncryptionService::decrypt( $metadata[ $key ] ) : null;
}

/**
 * A form with a field mapped to the "vestigingsnummer" of the initiator.
 */
function form_with_vestigingsnummer_field(): array
{
	$field                                  = new stdClass();
	$field->id                              = 5;
	$field->linkedFieldValueKvKBranchNumber = '1'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Field property set by the KVK prefill plugin.

	return array( 'fields' => array( $field ) );
}

$entry = array(
	'id'           => 7,
	'form_id'      => 3,
	'date_created' => '2026-12-03 12:00:00',
);

it(
	'uses the identification of the submitter when someone else completes the payment',
	function () use ( $entry ) {
		DigiDSession::$bsn = SUBMITTER_BSN;
		submit_unpaid_entry( $entry, array() );

		// Someone else opens the return URL of the payment while logged in.
		DigiDSession::$bsn = PAYER_BSN;

		expect( decrypted_bsn( transaction_metadata( $entry, array() ) ) )->toBe( SUBMITTER_BSN );
	}
);

it(
	'does not use the session completing the payment when no identification was captured',
	function () use ( $entry ) {
		submit_unpaid_entry( $entry, array() );

		DigiDSession::$bsn = PAYER_BSN;

		$metadata = transaction_metadata( $entry, array() );

		expect( $metadata )->not->toHaveKey( 'transaction_user_bsn' );
		expect( $metadata )->not->toHaveKey( 'transaction_user_kvk' );
	}
);

it(
	'uses the identification captured before the marker existed',
	function () use ( $entry ) {
		$this->meta[ $entry['id'] ]['owc_zgw_pending_bsn'] = EncryptionService::encrypt( SUBMITTER_BSN );

		DigiDSession::$bsn = PAYER_BSN;

		expect( decrypted_bsn( transaction_metadata( $entry, array() ) ) )->toBe( SUBMITTER_BSN );
	}
);

it(
	'captures the BSN overwritten by the form setting',
	function () use ( $entry ) {
		$form = array( 'owc-gravityforms-zgw-form-setting-overwrite-bsn' => '333333330' );

		submit_unpaid_entry( $entry, $form );

		DigiDSession::$bsn = PAYER_BSN;

		expect( decrypted_bsn( transaction_metadata( $entry, $form ) ) )->toBe( '333333330' );
	}
);

it(
	'uses the session of the submission when no payment has to be completed first',
	function () use ( $entry ) {
		DigiDSession::$bsn = SUBMITTER_BSN;

		expect( decrypted_bsn( transaction_metadata( $entry, array() ) ) )->toBe( SUBMITTER_BSN );
	}
);

it(
	'uses the KVK and "vestigingsnummer" of the submitter when someone else completes the payment',
	function () use ( $entry ) {
		$form = form_with_vestigingsnummer_field();

		eHerkenningSession::$kvk              = SUBMITTER_KVK;
		eHerkenningSession::$vestigingsnummer = SUBMITTER_VESTIGINGSNUMMER;
		submit_unpaid_entry( $entry, $form );

		// Someone else opens the return URL of the payment while logged in.
		eHerkenningSession::$kvk              = PAYER_KVK;
		eHerkenningSession::$vestigingsnummer = PAYER_VESTIGINGSNUMMER;

		$metadata = transaction_metadata( $entry, $form );

		expect( decrypted_meta( $metadata, 'transaction_user_kvk' ) )->toBe( SUBMITTER_KVK );
		expect( decrypted_meta( $metadata, 'transaction_user_vestigingsnummer' ) )->toBe( SUBMITTER_VESTIGINGSNUMMER );
	}
);

it(
	'does not use the "vestigingsnummer" of the session completing the payment when none was captured',
	function () use ( $entry ) {
		$form = form_with_vestigingsnummer_field();

		eHerkenningSession::$kvk = SUBMITTER_KVK;
		submit_unpaid_entry( $entry, $form );

		eHerkenningSession::$kvk              = PAYER_KVK;
		eHerkenningSession::$vestigingsnummer = PAYER_VESTIGINGSNUMMER;

		expect( transaction_metadata( $entry, $form ) )->not->toHaveKey( 'transaction_user_vestigingsnummer' );
	}
);

it(
	'uses the "vestigingsnummer" of the session when no payment has to be completed first',
	function () use ( $entry ) {
		eHerkenningSession::$kvk              = SUBMITTER_KVK;
		eHerkenningSession::$vestigingsnummer = SUBMITTER_VESTIGINGSNUMMER;

		$metadata = transaction_metadata( $entry, form_with_vestigingsnummer_field() );

		expect( decrypted_meta( $metadata, 'transaction_user_vestigingsnummer' ) )->toBe( SUBMITTER_VESTIGINGSNUMMER );
	}
);
