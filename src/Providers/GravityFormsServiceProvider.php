<?php

declare(strict_types=1);

/**
 * Register settings service provider.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.0.0
 */

namespace OWCGravityFormsZGW\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GFAddOn;
use GFForms;
use OWCGravityFormsZGW\Controllers\ActionSchedulerController;
use OWCGravityFormsZGW\GravityForms\Controllers\EntryMergeTagsController;
use OWCGravityFormsZGW\GravityForms\Controllers\IdentificationValidationController;
use OWCGravityFormsZGW\GravityForms\Controllers\NotificationController;
use OWCGravityFormsZGW\GravityForms\Controllers\PaymentController;
use OWCGravityFormsZGW\GravityForms\Controllers\ProductChoicesController;
use OWCGravityFormsZGW\GravityForms\Controllers\UploadOwnershipController;
use OWCGravityFormsZGW\GravityForms\Controllers\ZaakMergeTagsController;
use OWCGravityFormsZGW\GravityForms\FieldGroups;
use OWCGravityFormsZGW\GravityForms\FieldSettings;
use OWCGravityFormsZGW\GravityForms\FormSettings;
use OWCGravityFormsZGW\GravityForms\ZaakeigenschappenMigrator;
use OWCGravityFormsZGW\GravityForms\ZGWAddon;
use OWCGravityFormsZGW\Transactions\Controllers\TransactionController;

/**
 * Register settings service provider.
 *
 * @since 1.0.0
 */
class GravityFormsServiceProvider extends ServiceProvider
{
	public function register(): void
	{
		$this->register_hooks();
		$this->register_addon();
	}

	/**
	 * @since 1.0.0
	 */
	private function register_hooks(): void
	{
		// Form settings.
		add_action( 'admin_init', ( new FormSettings() )->sync_zaaktypen_on_settings_page( ... ), 9 );
		add_action( 'admin_enqueue_scripts', ( new FormSettings() )->enqueue_settings_scripts( ... ) );
		add_filter( 'gform_form_settings_fields', ( new FormSettings() )->add_form_settings( ... ), 10, 2 );
		add_filter( 'gform_pre_form_settings_save', ( new ZaakeigenschappenMigrator() )->migrate_on_form_settings_save( ... ), 10, 1 );
		add_filter( 'gform_admin_pre_render', ( new ZaakeigenschappenMigrator() )->migrate_on_form_editor( ... ), 10, 1 );
		add_action( 'wp_ajax_owcgfzgw_get_producten_of_diensten', ( new ProductChoicesController() )->handle( ... ) );

		// Field tab settings.
		add_action( 'gform_editor_js', ( new FieldSettings() )->add_select_script( ... ), 10, 0 );
		add_action( 'gform_editor_js', ( new FieldSettings() )->add_pdf_exclude_script( ... ), 10, 0 );
		add_action( 'gform_field_appearance_settings', ( new FieldSettings() )->add_pdf_exclude_setting( ... ), 10, 2 );
		add_filter( 'gform_field_groups_form_editor', ( new FieldGroups() )->field_groups_form_editor( ... ), 10, 1 );
		add_filter( 'gform_field_settings_tabs', ( new FieldGroups() )->add_tabs( ... ), 10, 1 );
		add_action( 'gform_field_settings_tab_content_owc_gf_zgw', ( new FieldGroups() )->add_tab_content( ... ), 10, 1 );

		// Notifications and merge tags.
		add_filter( 'gform_disable_notification', ( new NotificationController() )->disable_notifications( ... ), PHP_INT_MAX, 4 );
		add_filter( 'gform_notification', ( new NotificationController() )->track_sent_notification( ... ), 10, 3 );
		add_filter( 'gform_replace_merge_tags', ( new ZaakMergeTagsController() )->replace_zaak_merge_tags( ... ), 10, 7 );
		add_filter( 'gform_custom_merge_tags', ( new ZaakMergeTagsController() )->add_zaak_merge_tags( ... ), 10, 2 );

		// Validation hooks.
		$identification_validation = new IdentificationValidationController();
		add_filter( 'gform_validation', $identification_validation->validate( ... ), 10, 1 );
		add_filter( 'gform_validation_message', $identification_validation->validation_message( ... ), 10, 2 );

		// Submission hooks.
		add_filter( 'gform_submission_files_pre_save_field_value', ( new UploadOwnershipController() )->filter_submission_files( ... ), 10, 4 );
		add_filter( 'gform_entry_post_save', ( new EntryMergeTagsController() )->translate_entry_merge_tags( ... ), 10, 2 );

		// After submission hooks.
		add_action( 'gform_after_submission', ( new TransactionController() )->capture_identification_for_pending_payment( ... ), 10, 2 );
		add_action( 'gform_after_submission', ( new ActionSchedulerController() )->schedule_single_actions( ... ), 10, 2 );
		add_action( 'gform_after_submission', ( new TransactionController() )->create( ... ), 10, 2 );

		// Post payment hooks.
		add_action( 'gform_post_payment_action', ( new PaymentController() )->post_payment_failed( ... ), 10, 2 );
		add_action( 'gform_post_payment_completed', ( new PaymentController() )->post_payment_completed( ... ), 10, 2 );

		// Action scheduler hooks.
		add_action( OWC_GRAVITYFORMS_ZGW_ACTION_SCHEDULER_HOOK_ZAAK, ( new ActionSchedulerController() )->handle_zaak_creation( ... ), 30, 2 );
	}

	/**
	 * @since 1.0.0
	 */
	public function register_addon(): void
	{
		if ( ! method_exists( 'GFForms', 'include_addon_framework' ) ) {
			return;
		}

		GFForms::include_addon_framework();
		GFAddOn::register( ZGWAddon::class );
		ZGWAddon::get_instance();
	}
}
