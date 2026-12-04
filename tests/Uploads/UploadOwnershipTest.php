<?php

use OWCGravityFormsZGW\GravityForms\Controllers\UploadOwnershipController;

beforeEach(
	function () {
		WP_Mock::setUp();
		WP_Mock::userFunction( 'absint', array( 'return' => fn ( $value ) => abs( (int) $value ) ) );

		$this->logger = fake_zgw_logger();
	}
);

afterEach(
	function () {
		WP_Mock::tearDown();
	}
);

it(
	'keeps files that were uploaded during the submission',
	function () {
		$files = array(
			'existing' => array(
				array(
					'temp_filename'     => 'abc_input_1_paspoort.pdf',
					'uploaded_filename' => 'paspoort.pdf',
				),
			),
			'new'      => array(),
		);

		$result = ( new UploadOwnershipControllerTestDouble( true ) )->filter_submission_files( $files, UploadOwnershipFieldStub::make(), array( 'id' => 5 ), array( 'id' => 1 ) );

		expect( $result )->toBe( $files );
		expect( $this->logger->errors )->toBeEmpty();
	}
);

it(
	'removes files that reference an upload which does not belong to the entry',
	function ( array|string $file ) {
		$files = array(
			'existing' => array(
				array(
					'temp_filename'     => 'abc_input_1_eigen.pdf',
					'uploaded_filename' => 'eigen.pdf',
				),
				$file,
			),
			'new'      => array(),
		);

		$result = ( new UploadOwnershipControllerTestDouble( true ) )->filter_submission_files( $files, UploadOwnershipFieldStub::make(), array( 'id' => 5 ), array( 'id' => 1 ) );

		expect( $result['existing'] )->toBe(
			array(
				array(
					'temp_filename'     => 'abc_input_1_eigen.pdf',
					'uploaded_filename' => 'eigen.pdf',
				),
			)
		);
		expect( $this->logger->errors )->toHaveCount( 1 );
	}
)->with(
	array(
		'uploaded filename' => array( array( 'uploaded_filename' => 'paspoort-van-een-ander.pdf' ) ),
		'url'               => array(
			array(
				'url'               => 'https://example.com/wp-content/uploads/gravity_forms/1-hash/2026/12/paspoort.pdf',
				'uploaded_filename' => 'paspoort.pdf',
			),
		),
		'empty temp name'   => array(
			array(
				'temp_filename'     => '',
				'uploaded_filename' => 'paspoort.pdf',
			),
		),
		'string'            => array( 'paspoort.pdf' ),
	)
);

it(
	'keeps files that already belong to the entry being saved',
	function () {
		$files = array(
			'existing' => array( array( 'uploaded_filename' => 'bestaand.pdf' ) ),
			'new'      => array(),
		);

		$result = ( new UploadOwnershipControllerTestDouble( true ) )->filter_submission_files( $files, UploadOwnershipFieldStub::make( 'https://example.com/bestaand.pdf' ), array( 'id' => 5 ), array( 'id' => 1 ) );

		expect( $result )->toBe( $files );
	}
);

it(
	'does not change the files of forms that are not configured for ZGW',
	function () {
		$files = array(
			'existing' => array( array( 'uploaded_filename' => 'paspoort.pdf' ) ),
			'new'      => array(),
		);

		$result = ( new UploadOwnershipControllerTestDouble( false ) )->filter_submission_files( $files, UploadOwnershipFieldStub::make(), array( 'id' => 5 ), array( 'id' => 1 ) );

		expect( $result )->toBe( $files );
	}
);

class UploadOwnershipControllerTestDouble extends UploadOwnershipController
{
	public function __construct( private bool $is_zgw ) {}

	protected function is_form_zgw( array $form ): bool
	{
		return $this->is_zgw;
	}
}

/**
 * Mimics GF_Field_FileUpload::check_existing_entry(): returns the URL when the saved entry contains the file.
 */
class UploadOwnershipFieldStub
{
	public int $id = 1;

	public function __construct( private ?string $existing_url ) {}

	public static function make( ?string $existing_url = null ): self
	{
		return new self( $existing_url );
	}

	public function check_existing_entry( $entry_id, $input_name, $file_info )
	{
		return $this->existing_url ?? $file_info;
	}
}
