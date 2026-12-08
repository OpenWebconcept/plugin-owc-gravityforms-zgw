<?php

declare(strict_types=1);

/**
 * Vestigingsnummer Service.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   NEXT
 */

namespace OWCGravityFormsZGW\Services;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Exception;
use OWCGravityFormsZGW\Auth\eHerkenning;
use OWCGravityFormsZGW\ContainerResolver;
use OWCGravityFormsZGW\GravityForms\FormUtils;

/**
 * Determines the KVK "vestigingsnummer" for the initiator "rol" of a "zaak".
 *
 * The posted value of the field mapped to the "vestigingsnummer" can be altered by the
 * submitter, so it is never trusted on its own. Must be called while the eHerkenning
 * session of the submitter is still active, i.e. at submission time.
 *
 * @since NEXT
 */
class VestigingsnummerService
{
	private const MAPPED_FIELD_PROPERTY = 'linkedFieldValueKvKBranchNumber';

	/**
	 * In order of precedence:
	 * 1. The posted value, when the KVK is set by the overwrite form setting (the KVK is not the submitter's own).
	 * 2. The "vestigingsnummer" from the eHerkenning session.
	 * 3. The value retrieved from the KVK API with the KVK of the session, the same way
	 *    the KVK prefill fills the mapped field.
	 *
	 * Returns an empty string when none of these apply, so a value typed in by the submitter is ignored.
	 */
	public static function resolve( array $form, array $entry ): string
	{
		$field = self::get_mapped_field( $form );

		if ( null === $field ) {
			return '';
		}

		$posted_value = (string) rgar( $entry, (string) $field->id );
		$kvk_override = FormUtils::overwrite_kvk_form_setting( $form );

		if ( is_string( $kvk_override ) && '' !== $kvk_override ) {
			return $posted_value;
		}

		$vestigingsnummer = eHerkenning::make()->vestigingsnummer();

		if ( '' === $vestigingsnummer ) {
			$vestigingsnummer = self::get_from_kvk_prefill( $form, $field );
		}

		if ( '' !== $posted_value && $posted_value !== $vestigingsnummer ) {
			ContainerResolver::make()->get( 'logger.zgw' )->warning(
				sprintf( 'The posted "vestigingsnummer" of entry "%s" does not match the "vestigingsnummer" of the authenticated organization and is ignored.', $entry['id'] ?? '' )
			);
		}

		return $vestigingsnummer;
	}

	/**
	 * @since NEXT
	 */
	private static function get_mapped_field( array $form ): ?object
	{
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			if ( is_object( $field ) && '1' === ( $field->{self::MAPPED_FIELD_PROPERTY} ?? '' ) ) {
				return $field;
			}
		}

		return null;
	}

	/**
	 * Retrieves the value the KVK prefill plugin puts in the given field, based on the KVK of the session.
	 *
	 * @since NEXT
	 */
	private static function get_from_kvk_prefill( array $form, object $field ): string
	{
		$mapping = (string) ( $field->dataMappingValueKVK ?? '' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Field property set by the KVK prefill plugin.

		if ( '' === $mapping
			|| ! class_exists( '\OWC\PrefillGravityFormsKVK\Services\CompanyDataService' )
			|| ! function_exists( '\OWC\PrefillGravityFormsKVK\Foundation\Helpers\get_supplier' )
		) {
			return '';
		}

		$supplier = \OWC\PrefillGravityFormsKVK\Foundation\Helpers\get_supplier( $form );

		if ( '' === $supplier ) {
			return '';
		}

		try {
			return ( new \OWC\PrefillGravityFormsKVK\Services\CompanyDataService( $supplier ) )->get( $mapping );
		} catch ( Exception $e ) {
			ContainerResolver::make()->get( 'logger.zgw' )->error( sprintf( 'Failed to retrieve the "vestigingsnummer" from the KVK API: %s', $e->getMessage() ) );

			return '';
		}
	}
}
