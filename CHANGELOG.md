# Changelog

## [v1.20.2] - 2026-12-21

-   Fix: use the BSN, KVK and vestigingsnummer of the submitter for zaken of forms that have to be paid first

## [v1.20.1] - 2026-12-17

-   Fix: save the translated merge tags of fields mapped to the zaak on the submission
-   Fix: only translate merge tags that reference a field ID, text such as [spoed] is kept
-   Fix: no longer translate merge tags in checkbox, multiselect, list and upload fields
-   Fix: merge tags referencing a checkbox or multiselect field no longer cause a fatal error

## [v1.20.0] - 2026-12-10

-   Added: make the log directory configurable to keep log files outside the webroot
-   Fix: only allow retrying failed transactions, a retry no longer deletes the zaak of a successful transaction
-   Fix: require a BSN or KVK when a submission posts a target page beyond the last page
-   Fix: ignore files in a submission that were not uploaded with it
-   Fix: only sync zaaktypen on the form settings page for users who can edit forms
-   Fix: take the initiator vestigingsnummer from the session or KVK API instead of the posted value

## [v1.19.2] - 2026-12-04

-   Fix: truncate the zaak omschrijving to 80 characters

## [v1.19.1] - 2026-11-17

-   Fix: make zaak uploads more reliable and fail on missing documents

## [v1.19.0] - 2026-11-11

-   Added: migrate zaakeigenschappen mappings to the new zaaktype version

## [v1.18.1] - 2026-11-10

-   Fix: require a BSN or KVK before submitting a form and creating a zaak

## [v1.18.0] - 2026-11-03

-   Added: name uploads after their document type
-   Fix: encode non-ASCII characters in uploaded file URLs

## [v1.17.6] - 2026-10-20

-   Fix: do not create a zaak when starting the payment fails

## [v1.17.5] - 2026-10-14

-   Fix: prevent submitters from overriding the session BSN/KVK on the rol
-   Fix: prevent SSRF when retrieving files mapped to informatieobject

## [v1.17.4] - 2026-09-24

-   Fix: log unreadable or empty submission PDF and add upload tests
-   Fix: log empty response body when retrieving an uploaded file (#40) (@Scottielee33)
-   Fix: do not create an informatieobject when file content is empty (#40) (@Scottielee33)

## [v1.17.3] - 2026-09-22

-   Added: button to exclude fields from PDF output

## [v1.17.2] - 2026-09-18

-   Fix: delayed notifications

## [v1.17.1] - 2026-08-24

-   Change: clean-up entry notifications after success

## [v1.17.0] - 2026-08-19

-   Chore: update owc/zgw-api package
-   Change: multiple email addresses transaction report

## [v1.16.0] - 2026-08-14

-   Added: product selection and use in Zaak creation

## [v1.15.3] - 2026-08-07

-   Fix: registers sharing a supplier leaked each other's http options and credentials

## [v1.15.2] - 2026-07-30

-   Chore: remove version attribute from composer.json

## [v1.15.1] - 2026-07-30

-   Chore: update deps + fix CVE-2026-45293

## [v1.15.0] - 2026-07-30

-   Added: supplier EnableU

## [v1.14.1] - 2026-07-27

-   Change: tighten types on plugin options settings methods

## [v1.14.0] - 2026-07-27

-   Added: add manual cache clearing for zaaktypen and informatieobjecttypen form settings
-   Change: standardize filter hook names under the `owcgfzgw::` namespace (`owc_gf_zgw_form_settings_cache_capability` →
    `owcgfzgw::form_settings/cache_capability`, `owc_zgw_transaction_cleanup_days` →
    `owcgfzgw::transaction/cleanup_days`); breaking change for integrations relying on the old filter names

## [v1.13.1] - 2026-06-04

-   Change: disable ssl verify for non production environments

## [v1.13.0] - 2026-06-02

-   Change: extract datetime localization into reusable trait and translate mailer strings to Dutch
-   Fix: guard against duplicate webhook delivery
-   Change: track sent notifications to prevent duplicates for ZGW forms

## [v1.12.0] - 2026-06-01

-   Chore: update gravity-pdf plugin slug, plugin relocated from gravity-forms-pdf-extended to gravity-pdf
-   Added: store and display zaak identificatie in entry meta and note

## [v1.11.1] - 2026-05-29

-   Fix: persist encrypted BSN and KVK for pending payment transactions

## [v1.11.0] - 2026-05-20

-   Change: add phpcs rule AlphabeticallySortedUses
-   Chore: improved validations and logging
-   Chore: update .pot file
-   Chore: require gravity-forms-pdf-extended in plugin header
-   Added: add zaak nummer to submission PDF with custom merge tag

## [v1.10.0] - 2026-05-19

-   Added: auto-migrate saved zaaktype URL to latest version on form settings load
-   Style: remove FunctionDeclarationArgumentSpacing exclusion from PHPCS config
-   Change: sort form settings types and filter zaaktypen by version date
-   Chore: add form settings tooltips

## [v1.9.4] - 2026-04-17

-   Fix: payment hooks to prevent wrong failure handling and duplicate transactions wiping BSN/KVK

## [v1.9.3] - 2026-04-13

-   Fix: overwriting of client http options
-   Change: cast object attributes to string while fetching form settings

## [v1.9.2] - 2026-03-20

-   Fix: per-supplier timeout applied to all suppliers

## [v1.9.1] - 2026-03-20

-   Added: implement creation of address object

## [v1.9.0] - 2026-03-20

-   Added: improve retry flow, partial DOM updates and admin column UX
-   Added: delete zaken after failed payments with cron event
-   Added: add default option to select elements in form settings
-   Fix: set content-type header to text/html in transation overview mail

## [v1.8.2] - 2026-03-11

-   Change: normalize roltype omschrijvingGeneriek to lowercase

## [v1.8.1] - 2026-03-11

-   Change: validations of form settings adapters
-   Fix: fallback to default option when mapped ZGW select value is invalid

## [v1.8.0] - 2026-03-05

-   Added: map extra Rol creation args and reorganize ZGW tab content

## [v1.7.0] - 2026-03-02

-   Added: make HTTP client options configurable via DI container

## [v1.6.1] - 2026-02-28

-   Chore: use tagged version of zgw-api package + update deps

## [v1.6.0] - 2026-02-28

-   Added: add configurable delay after zaak creation for supplier-specific post-processing

## [v1.5.3] - 2026-02-27

-   Added: add clients Mozart & OpenWave

## [v1.5.2] - 2026-02-26

-   Change: retrieve identification from transaction post to support Action Scheduler context

## [v1.5.1] - 2026-02-24

-   Chore: remove addition of timestamp to value of date fields conditionally

## [v1.5.0] - 2026-02-24

-   Added: implement action scheduler

## [v1.4.3] - 2026-02-18

-   Fix: avoid caching request state (DigiD BSN) in container
-   Fix: strict typing error

## [v1.4.2] - 2026-02-18

-   Change: use 'now' when adding timestamps to date arguments

## [v1.4.1] - 2026-02-17

-   Added: enrich creation date argument of informationobject with timestamp by setting

## [v1.4.0] - 2026-02-16

-   Added: add timestamp to value of date fields conditionally
-   Change: divide mapping options based on field type instead of all + new setting for date fields

## [v1.3.1] - 2026-02-13

-   Fix: cast param given to FormUtils::get_link_to_form_entry () to int

## [v1.3.0] - 2026-02-06

-   Add: ZGW field group and settings tab to form editor
-   Add: branch number kvk to role
-   Add: introduce DateTimeFormatService class
-   Change: display transaction_datetime in localized format
-   Change: enable strict types across the codebase

## [v1.2.1] - 2026-01-29

-   Chore: support .png/.jpeg uploads

## [v1.2.0] - 2026-01-19

-   Feat: implement kvk usage
-   Fix: multi-input field handling for zaak creation arguments

## [v1.1.7] - 2026-01-07

-   Fix: replace empty () with isset () in FieldSettings

## [v1.1.6] - 2026-01-06

-   Fix: name attribute of manual supplier form settings

## [v1.1.5] - 2026-01-05

-   Fix: fetching 'zaak' properties in form field settings

## [v1.1.4] - 2025-12-19

-   Change: make transaction report recipient configurable

## [v1.1.3] - 2025-12-18

-   Fix: restore default ZGW field mapping on field settings load in form editor

## [v1.1.2] - 2025-12-17

-   Change: release github workflow

## [v1.1.1] - 2025-12-16

-   Fix: missing class method time_to_execute in WPCronServiceProvider

## [v1.1.0] - 2025-12-16

-   Added: retry mechanism
-   Added: handle role capabilities of Transaction CPT via settings
-   Added: dummy BSN form setting option
-   Added: cron-job for retrieval of form settings ZGW types

## [v1.0.0] - 2025-10-31

-   Initial release of OWC GravityForms ZGW plugin
