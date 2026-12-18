<?php

declare(strict_types=1);

/**
 * Resolve the DigiD BSN of whoever submitted an entry.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   NEXT
 */

namespace OWCGravityFormsZGW\Auth;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GF_Field;
use GFFormsModel;
use OWCGravityFormsZGW\GravityForms\FormUtils;

/**
 * Resolve the DigiD BSN of whoever submitted an entry.
 *
 * The dummy BSN form setting is a fallback, not an override. Forms that offer DigiD next to
 * an option without login (e.g. reporting anonymously) need the dummy BSN for the latter,
 * but must not register the "zaak" of someone who logged in with DigiD under that dummy BSN.
 *
 * @since NEXT
 */
class SubmitterBSN
{
	public static function make(): self
	{
		return new static();
	}

	/**
	 * The BSN of the DigiD session, or an empty string when it does not apply to the entry.
	 *
	 * On a form with a dummy BSN the session only applies when the entry was submitted through
	 * a DigiD login field: a session left over from another form must not replace the dummy BSN
	 * of a submission that skipped the login.
	 */
	public function from_digid( array $form, array $entry ): string
	{
		$bsn = $this->session_bsn();

		if ( '' === $bsn || null === FormUtils::overwrite_bsn_form_setting( $form ) ) {
			return $bsn;
		}

		return $this->has_visible_digid_field( $form, $entry ) ? $bsn : '';
	}

	protected function session_bsn(): string
	{
		return DigiD::make()->bsn();
	}

	private function has_visible_digid_field( array $form, array $entry ): bool
	{
		foreach ( (array) ( $form['fields'] ?? array() ) as $field ) {
			if ( $this->is_digid_field( $field ) && ! $this->is_field_hidden( $form, $field, $entry ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Login field of owc-gravityforms-digid ("digid") or of the OpenID plugins ("owc-signicat-openid-digid", "owc-anoigo-openid-digid").
	 */
	private function is_digid_field( mixed $field ): bool
	{
		$type = (string) ( is_object( $field ) ? ( $field->type ?? '' ) : ( $field['type'] ?? '' ) );

		return 'digid' === $type || str_ends_with( $type, '-digid' );
	}

	/**
	 * Also hidden when the conditional logic of its section or page hides it.
	 */
	protected function is_field_hidden( array $form, mixed $field, array $entry ): bool
	{
		if ( ! $field instanceof GF_Field || ! class_exists( 'GFFormsModel' ) ) {
			return false;
		}

		return GFFormsModel::is_field_hidden( $form, $field, array(), $entry );
	}
}
