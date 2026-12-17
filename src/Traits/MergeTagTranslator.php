<?php

declare(strict_types=1);

/**
 * MergeTagTranslator trait.
 *
 * Translates merge tags in given strings based on the provided entry object.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.0.0
 */

namespace OWCGravityFormsZGW\Traits;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DateTime;
use Exception;
use GF_Field;

/**
 * MergeTagTranslator trait.
 *
 * @since 1.0.0
 */
trait MergeTagTranslator
{
	/**
	 * Translates merge tags in the given string based on the provided entry object.
	 * Merge tags are in the format [field_id] or [field_id.input_id], other text between brackets is left untouched.
	 *
	 * @since 1.0.0
	 */
	public function translate_merge_tags( array $entry, array $form, string $value ): string
	{
		return preg_replace_callback(
			'/\[\d+(?:\.\d+)?\]/',
			function ( $matches ) use ( $entry, $form ) {
				$field_id    = trim( $matches[0], '[]' );
				$field_value = $this->resolve_field_value( $form, $field_id, $entry );

				if ( ! is_string( $field_value ) || trim( $field_value ) === '' ) {
					return '';
				}

				$is_date = $this->format_possible_date_in_merge_tag( $field_value );

				return $is_date !== '' ? $is_date : $field_value;
			},
			$value
		);
	}

	/**
	 * Whether the value of a field may contain merge tags. Fields whose stored value is not plain text,
	 * e.g. a JSON encoded list, are excluded because their brackets would be mistaken for merge tags.
	 *
	 * @since 1.20.1
	 */
	protected function field_supports_merge_tags( object $field ): bool
	{
		return ! in_array( $field->type ?? '', array( 'fileupload', 'multiselect', 'list', 'checkbox' ), true );
	}

	/**
	 * Resolves the field value based on the field ID and entry.
	 *
	 * @since 1.0.0
	 */
	protected function resolve_field_value( array $form, string $field_id, array $entry ): mixed
	{
		if ( $field = $this->field_by_type( $form, $field_id, 'checkbox' ) ) {
			return $this->implode_with_conjunction( $this->handle_checkbox_field( $entry, $field ) );
		}

		if ( $this->field_by_type( $form, $field_id, 'multiselect' ) ) {
			$value = json_decode( rgar( $entry, $field_id ), true ) ?: array();

			return $this->implode_with_conjunction( $value );
		}

		return rgar( $entry, $field_id );
	}

	/**
	 * Handles the checkbox field by extracting the values from the entry.
	 *
	 * @since 1.0.0
	 */
	protected function handle_checkbox_field( array $entry, GF_Field $field ): array
	{
		$field_value = array();

		foreach ( $field->inputs as $input ) {
			$field_value[] = rgar( $entry, $input['id'] );
		}

		return array_filter( $field_value, fn ( $item ) => trim( $item ) !== '' );
	}

	/**
	 * Returns the field by ID and type if they match.
	 *
	 * @since 1.0.0
	 */
	protected function field_by_type( array $form, string $field_id, string $field_type ): ?GF_Field
	{
		$fields = array_filter(
			$form['fields'],
			function ( $field ) use ( $field_id, $field_type ) {
				return $field->id == $field_id && $field_type === $field->type;
			}
		);

		$field = reset( $fields );

		return $field instanceof GF_Field ? $field : null;
	}

	/**
	 * Converts an array of items to a string, separating them with commas and 'en' for the last item.
	 *
	 * @since 1.0.0
	 */
	protected function implode_with_conjunction( array $items, string $conjunction = 'en' ): ?string
	{
		$items = array_filter( $items, fn ( $item ) => trim( $item ) !== '' );

		if ( empty( $items ) ) {
			return null;
		}

		if ( count( $items ) === 1 ) {
			return reset( $items );
		}

		$lastItem = array_pop( $items );

		return sprintf( '%s %s %s', implode( ', ', $items ), $conjunction, $lastItem );
	}

	/**
	 * Converts a date within a merge tag to the specified format.
	 *
	 * @since 1.0.0
	 */
	protected function format_possible_date_in_merge_tag( string $value, string $format = 'd-m-Y' ): string
	{
		/**
		 * A valid date string has a length of 10.
		 */
		if ( strlen( $value ) !== 10 ) {
			return '';
		}

		try {
			$date = new DateTime( $value );
		} catch ( Exception $e ) {
			return '';
		}

		return $date->format( $format );
	}
}
