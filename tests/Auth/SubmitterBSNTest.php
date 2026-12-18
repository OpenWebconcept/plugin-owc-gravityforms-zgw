<?php

use OWCGravityFormsZGW\Auth\SubmitterBSN;

beforeEach(
	function () {
		if ( ! defined( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX' ) ) {
			define( 'OWC_GRAVITYFORMS_ZGW_SETTINGS_PREFIX', 'owc-gravityforms-zgw' );
		}
	}
);

it(
	'uses the DigiD BSN on a form without a dummy BSN, also without a DigiD field',
	function () {
		expect( ( new SubmitterBSNTestDouble( '111222333' ) )->from_digid( SubmitterBSNTestDouble::form( null ), array( 'id' => 1 ) ) )->toBe( '111222333' );
	}
);

it(
	'uses the DigiD BSN instead of the dummy BSN when the submitter logged in on the form',
	function ( string $type ) {
		expect( ( new SubmitterBSNTestDouble( '111222333' ) )->from_digid( SubmitterBSNTestDouble::form( '999999999', $type ), array( 'id' => 1 ) ) )->toBe( '111222333' );
	}
)->with( array( 'digid', 'owc-signicat-openid-digid', 'owc-anoigo-openid-digid' ) );

it(
	'ignores the DigiD session when conditional logic hid the DigiD field of a form with a dummy BSN',
	function () {
		expect( ( new SubmitterBSNTestDouble( '111222333', array( 2 ) ) )->from_digid( SubmitterBSNTestDouble::form( '999999999', 'owc-signicat-openid-digid' ), array( 'id' => 1 ) ) )->toBe( '' );
	}
);

it(
	'ignores the DigiD session on a form with a dummy BSN and no DigiD field',
	function () {
		expect( ( new SubmitterBSNTestDouble( '111222333' ) )->from_digid( SubmitterBSNTestDouble::form( '999999999', 'owc-signicat-openid-eherkenning' ), array( 'id' => 1 ) ) )->toBe( '' );
	}
);

it(
	'returns no BSN when nobody logged in',
	function () {
		expect( ( new SubmitterBSNTestDouble( '' ) )->from_digid( SubmitterBSNTestDouble::form( '999999999', 'digid' ), array( 'id' => 1 ) ) )->toBe( '' );
	}
);

/**
 * Gravity Forms and the DigiD session are not loaded in tests.
 */
class SubmitterBSNTestDouble extends SubmitterBSN
{
	public function __construct( private string $session_bsn, private array $hidden_field_ids = array() ) {}

	/**
	 * A form with the given dummy BSN and a field of the given type with ID 2.
	 */
	public static function form( ?string $dummy_bsn, string $field_type = 'text' ): array
	{
		return array(
			'owc-gravityforms-zgw-form-setting-overwrite-bsn' => $dummy_bsn ?? '',
			'fields' => array(
				(object) array(
					'id'   => 2,
					'type' => $field_type,
				),
			),
		);
	}

	protected function session_bsn(): string
	{
		return $this->session_bsn;
	}

	protected function is_field_hidden( array $form, mixed $field, array $entry ): bool
	{
		return in_array( $field->id, $this->hidden_field_ids, true );
	}
}
