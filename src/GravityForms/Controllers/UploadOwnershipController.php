<?php

declare(strict_types=1);

/**
 * Upload ownership controller.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.20.0
 */

namespace OWCGravityFormsZGW\GravityForms\Controllers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWCGravityFormsZGW\ContainerResolver;
use OWCGravityFormsZGW\GravityForms\FormUtils;

/**
 * Prevents a submission of a ZGW form from claiming files that were uploaded by someone else.
 *
 * Files of an upload field are posted as a list ("gform_uploaded_files"). A file with a "temp_filename"
 * was uploaded during this submission and is moved from the temporary folder. A file without one is treated
 * by Gravity Forms as an existing file: when it does not belong to the entry, Gravity Forms resolves its
 * "uploaded_filename" to the upload folder of the form, without checking who uploaded it. A crafted submission
 * could therefore reference the upload of another citizen, which would then be added to the zaak.
 *
 * Only files uploaded during this submission and files that already belong to the entry being saved are kept.
 *
 * @since 1.20.0
 */
class UploadOwnershipController
{
	/**
	 * Hooked to 'gform_submission_files_pre_save_field_value'.
	 *
	 * @param mixed $files See GF_Field_FileUpload::get_submission_files() for the format.
	 * @param mixed $field The upload field the files are for.
	 * @param mixed $entry The entry being saved.
	 * @param mixed $form  The form being processed.
	 *
	 * @return mixed
	 */
	public function filter_submission_files( $files, $field, $entry, $form )
	{
		if ( ! is_array( $files ) || empty( $files['existing'] ) || ! is_array( $files['existing'] ) ) {
			return $files;
		}

		if ( ! is_array( $form ) || ! $this->is_form_zgw( $form ) || ! is_object( $field ) ) {
			return $files;
		}

		$entry_id = is_array( $entry ) ? absint( $entry['id'] ?? 0 ) : 0;
		$existing = array();

		foreach ( $files['existing'] as $file ) {
			if ( $this->is_owned_file( $file, $field, $entry_id ) ) {
				$existing[] = $file;

				continue;
			}

			ContainerResolver::make()->get( 'logger.zgw' )->error(
				sprintf( 'Ignored a file of field %s that was not uploaded with this submission.', (string) ( $field->id ?? '' ) ),
				array( 'form_id' => $form['id'] ?? null )
			);
		}

		$files['existing'] = $existing;

		return $files;
	}

	protected function is_form_zgw( array $form ): bool
	{
		return FormUtils::is_form_zgw( $form );
	}

	/**
	 * @param mixed  $file  A file of the submission, as posted in "gform_uploaded_files".
	 * @param object $field The upload field the file is for.
	 */
	protected function is_owned_file( $file, object $field, int $entry_id ): bool
	{
		if ( is_string( $file ) ) {
			$file = array( 'uploaded_filename' => $file ); // Backwards compatibility, see GF_Field_FileUpload::get_submission_files().
		}

		if ( ! is_array( $file ) ) {
			return false;
		}

		// Uploaded during this submission, Gravity Forms moves it from the temporary folder of the form.
		if ( isset( $file['temp_filename'] ) && is_string( $file['temp_filename'] ) && '' !== $file['temp_filename'] ) {
			return true;
		}

		return $this->belongs_to_entry( $file, $field, $entry_id );
	}

	/**
	 * Uses the same check as Gravity Forms: the file belongs to the entry when the saved entry already contains it.
	 * A new entry has no saved files yet, so files that were not uploaded with the submission are never accepted.
	 */
	protected function belongs_to_entry( array $file, object $field, int $entry_id ): bool
	{
		if ( 1 > $entry_id || ! method_exists( $field, 'check_existing_entry' ) ) {
			return false;
		}

		return is_string( $field->check_existing_entry( $entry_id, sprintf( 'input_%d', (int) ( $field->id ?? 0 ) ), $file ) );
	}
}
