<?php

use OWCGravityFormsZGW\GravityForms\Controllers\EntryMergeTagsController;

beforeEach(
	function () {
		WP_Mock::setUp();
		WP_Mock::userFunction(
			'rgar',
			array(
				'return' => fn ( $array, $key ) => $array[ $key ] ?? '',
			)
		);
	}
);

afterEach(
	function () {
		WP_Mock::tearDown();
	}
);

function entry_merge_tags_field( int $id, string $type, string $mapping = '' ): object
{
	$field                      = new stdClass();
	$field->id                  = $id;
	$field->type                = $type;
	$field->mappedFieldValueZGW = $mapping;

	return $field;
}

it(
	'translates merge tags in mapped fields and saves them on the entry',
	function () {
		$form  = array(
			'fields' => array(
				entry_merge_tags_field( 1, 'text' ),
				entry_merge_tags_field( 2, 'hidden', 'omschrijving' ),
			),
		);
		$entry = array(
			'id' => 7,
			'1'  => 'Jan',
			'2'  => 'Aanvraag van [1]',
		);

		$controller = new EntryMergeTagsControllerTestDouble( true );
		$result     = $controller->translate_entry_merge_tags( $entry, $form );

		expect( $result['2'] )->toBe( 'Aanvraag van Jan' );
		expect( $controller->updates )->toBe( array( array( 7, '2', 'Aanvraag van Jan' ) ) );
	}
);

it(
	'keeps text between brackets that does not reference a field ID',
	function () {
		$form  = array( 'fields' => array( entry_merge_tags_field( 2, 'textarea', 'omschrijving' ) ) );
		$entry = array(
			'id' => 7,
			'2'  => 'Graag [spoed] behandelen',
		);

		$controller = new EntryMergeTagsControllerTestDouble( true );

		expect( $controller->translate_entry_merge_tags( $entry, $form ) )->toBe( $entry );
		expect( $controller->updates )->toBeEmpty();
	}
);

it(
	'leaves unmapped fields, excluded field types and forms without ZGW untouched',
	function ( bool $is_zgw, object $field ) {
		$form  = array( 'fields' => array( entry_merge_tags_field( 1, 'text' ), $field ) );
		$entry = array(
			'id' => 7,
			'1'  => 'Jan',
			'2'  => '[1]',
		);

		$controller = new EntryMergeTagsControllerTestDouble( $is_zgw );

		expect( $controller->translate_entry_merge_tags( $entry, $form ) )->toBe( $entry );
		expect( $controller->updates )->toBeEmpty();
	}
)->with(
	array(
		'form without ZGW' => array( false, entry_merge_tags_field( 2, 'hidden', 'omschrijving' ) ),
		'unmapped field'   => array( true, entry_merge_tags_field( 2, 'hidden' ) ),
		'upload field'     => array( true, entry_merge_tags_field( 2, 'fileupload', 'omschrijving' ) ),
		'multiselect'      => array( true, entry_merge_tags_field( 2, 'multiselect', 'omschrijving' ) ),
		'informatieobject' => array( true, entry_merge_tags_field( 2, 'hidden', 'informatieobject' ) ),
	)
);

class EntryMergeTagsControllerTestDouble extends EntryMergeTagsController
{
	public array $updates = array();

	public function __construct( private bool $is_zgw )
	{
	}

	protected function is_form_zgw( array $form ): bool
	{
		return $this->is_zgw;
	}

	protected function update_entry_field( int $entry_id, string $field_id, string $value ): void
	{
		$this->updates[] = array( $entry_id, $field_id, $value );
	}
}
