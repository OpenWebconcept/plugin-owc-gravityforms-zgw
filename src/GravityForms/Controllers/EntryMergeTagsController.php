<?php

declare(strict_types=1);

/**
 * Entry merge tags controller.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.20.1
 */

namespace OWCGravityFormsZGW\GravityForms\Controllers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GFAPI;
use OWCGravityFormsZGW\GravityForms\FormUtils;
use OWCGravityFormsZGW\Traits\MergeTagTranslator;

/**
 * Translates the merge tags ([field_id]) in the values of fields mapped to a "zaak" argument and saves them on the entry.
 *
 * The "zaak" is created with the translated values, without this the entry would still contain the raw merge tags.
 *
 * @since 1.20.1
 */
class EntryMergeTagsController
{
	use MergeTagTranslator;

	/**
	 * Hooked to 'gform_entry_post_save', which runs before 'gform_after_submission'
	 * so notifications and the scheduled "zaak" creation use the translated values.
	 *
	 * @param mixed $entry
	 * @param mixed $form
	 *
	 * @return mixed
	 */
	public function translate_entry_merge_tags( $entry, $form )
	{
		if ( ! is_array( $entry ) || ! is_array( $form ) || ! $this->is_form_zgw( $form ) ) {
			return $entry;
		}

		$original_entry = $entry;

		foreach ( $form['fields'] ?? array() as $field ) {
			if ( ! $this->is_translatable_field( $field ) ) {
				continue;
			}

			$field_id = (string) $field->id;
			$value    = rgar( $original_entry, $field_id );

			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}

			$translated = $this->translate_merge_tags( $original_entry, $form, $value );

			if ( $translated === $value ) {
				continue;
			}

			$entry[ $field_id ] = $translated;
			$this->update_entry_field( (int) rgar( $entry, 'id' ), $field_id, $translated );
		}

		return $entry;
	}

	protected function is_form_zgw( array $form ): bool
	{
		return FormUtils::is_form_zgw( $form );
	}

	protected function update_entry_field( int $entry_id, string $field_id, string $value ): void
	{
		if ( 1 > $entry_id ) {
			return;
		}

		GFAPI::update_entry_field( $entry_id, $field_id, $value );
	}

	/**
	 * Only single value fields mapped to a "zaak" argument, other fields are not translated when creating the "zaak" either.
	 *
	 * @param mixed $field
	 */
	private function is_translatable_field( $field ): bool
	{
		if ( ! is_object( $field ) || ! is_string( $field->mappedFieldValueZGW ?? null ) || '' === $field->mappedFieldValueZGW ) {
			return false;
		}

		if ( 'informatieobject' === $field->mappedFieldValueZGW || ! $this->field_supports_merge_tags( $field ) ) {
			return false;
		}

		return empty( $field->inputs );
	}
}
