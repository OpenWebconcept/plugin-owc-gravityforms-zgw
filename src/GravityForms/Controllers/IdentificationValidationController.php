<?php

declare(strict_types=1);

/**
 * Identification validation controller.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.18.1
 */

namespace OWCGravityFormsZGW\GravityForms\Controllers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWCGravityFormsZGW\Auth\DigiD;
use OWCGravityFormsZGW\Auth\eHerkenning;
use OWCGravityFormsZGW\Auth\eIDAS;
use OWCGravityFormsZGW\GravityForms\FormUtils;

/**
 * Blocks the final submission of a ZGW form when no BSN or KVK is available.
 *
 * Creating the "rol" of a "zaak" requires a BSN or KVK. This identification is read from
 * the DigiD/eHerkenning/eIDAS session when the form is submitted, the "zaak" itself is created
 * later in a background process. Login fields usually guard the session, but are skipped
 * during validation when they are hidden, for example by conditional logic depending on
 * values posted by the browser. Validating the identification here, independent of the
 * fields on the form, prevents a submission (and a "zaak") without an initiator.
 *
 * @since 1.18.1
 */
class IdentificationValidationController
{
	/**
	 * IDs of the forms that failed validation because of missing identification during this request.
	 *
	 * @var int[]
	 */
	private array $failed_form_ids = array();

	/**
	 * IDs of the forms that failed validation because the eIDAS session does not provide a BSN.
	 *
	 * @var int[]
	 */
	private array $failed_eidas_form_ids = array();

	/**
	 * Hooked to 'gform_validation'.
	 */
	public function validate( array $validation_result ): array
	{
		$form = $validation_result['form'] ?? array();

		if ( ! is_array( $form ) || ! $this->is_final_submission( $form ) || ! $this->is_form_zgw( $form ) ) {
			return $validation_result;
		}

		if ( $this->has_identification( $form ) ) {
			return $validation_result;
		}

		$this->failed_form_ids[] = (int) ( $form['id'] ?? 0 );

		if ( $this->has_eidas_session_without_bsn() ) {
			$this->failed_eidas_form_ids[] = (int) ( $form['id'] ?? 0 );
		}

		$validation_result['is_valid'] = false;

		return $validation_result;
	}

	/**
	 * Hooked to 'gform_validation_message', replaces the generic message when identification is missing.
	 */
	public function validation_message( string $message, array $form ): string
	{
		if ( ! in_array( (int) ( $form['id'] ?? 0 ), $this->failed_form_ids, true ) ) {
			return $message;
		}

		if ( in_array( (int) ( $form['id'] ?? 0 ), $this->failed_eidas_form_ids, true ) ) {
			return sprintf(
				'<h2 class="gform_submission_error hide_summary">%s</h2>',
				esc_html__( 'Je bent ingelogd met eIDAS, maar er is geen burgerservicenummer (BSN) van je bekend. Daarom kun je dit formulier niet versturen.', 'owc-gravityforms-zgw' )
			);
		}

		return sprintf(
			'<h2 class="gform_submission_error hide_summary">%s</h2>',
			esc_html__( 'Je bent niet (meer) ingelogd. Log opnieuw in met DigiD, eHerkenning of eIDAS om het formulier te versturen.', 'owc-gravityforms-zgw' )
		);
	}

	protected function is_form_zgw( array $form ): bool
	{
		return FormUtils::is_form_zgw( $form );
	}

	/**
	 * Uses the same sources as the transaction post, which the "zaak" creation reads the identification from.
	 *
	 * @see \OWCGravityFormsZGW\Transactions\Controllers\TransactionController::add_metadata()
	 */
	protected function has_identification( array $form ): bool
	{
		if ( null !== FormUtils::overwrite_bsn_form_setting( $form ) || null !== FormUtils::overwrite_kvk_form_setting( $form ) ) {
			return true;
		}

		return '' !== $this->session_bsn() || '' !== $this->session_kvk();
	}

	/**
	 * @since NEXT
	 */
	protected function session_bsn(): string
	{
		$bsn = DigiD::make()->bsn();

		return '' !== $bsn ? $bsn : eIDAS::make()->bsn();
	}

	/**
	 * @since NEXT
	 */
	protected function session_kvk(): string
	{
		return eHerkenning::make()->kvk();
	}

	/**
	 * Users logged in with eIDAS from other EU countries often have no BSN, a "zaak" can't be created for them.
	 *
	 * @since NEXT
	 */
	protected function has_eidas_session_without_bsn(): bool
	{
		$eidas = eIDAS::make();

		return $eidas->is_logged_in() && '' === $eidas->bsn();
	}

	/**
	 * Multi-page forms are validated on every page change, only the final submission (target page 0) requires identification.
	 *
	 * The posted target page is not trusted as is: Gravity Forms submits the form when it exceeds the last page,
	 * for example when an out-of-range page number is posted or when all following pages are hidden.
	 */
	protected function is_final_submission( array $form ): bool
	{
		return 0 === $this->get_target_page( $form );
	}

	/**
	 * Resolves the target page the same way Gravity Forms does when processing the submission.
	 *
	 * @since 1.20.0
	 */
	protected function get_target_page( array $form ): int
	{
		if ( class_exists( 'GFFormDisplay' ) && method_exists( 'GFFormDisplay', 'get_target_page' ) && method_exists( 'GFFormDisplay', 'get_source_page' ) ) {
			$field_values = class_exists( 'GFForms' ) ? \GFForms::post( 'gform_field_values' ) : array();

			return (int) \GFFormDisplay::get_target_page( $form, \GFFormDisplay::get_source_page( (int) ( $form['id'] ?? 0 ) ), $field_values );
		}

		$target_page = rgpost( sprintf( 'gform_target_page_number_%d', (int) ( $form['id'] ?? 0 ) ) );
		$target_page = is_numeric( $target_page ) ? absint( $target_page ) : 1;

		return $target_page > $this->get_max_page_number( $form ) ? 0 : $target_page;
	}

	/**
	 * Mirrors GFFormDisplay::get_max_page_number(), used when Gravity Forms is not loaded.
	 *
	 * @since 1.20.0
	 */
	protected function get_max_page_number( array $form ): int
	{
		$page_fields = array_filter(
			(array) ( $form['fields'] ?? array() ),
			fn( $field ) => 'page' === ( is_object( $field ) ? ( $field->type ?? '' ) : ( $field['type'] ?? '' ) )
		);

		return 0 === count( $page_fields ) ? 0 : count( $page_fields ) + 1;
	}
}
