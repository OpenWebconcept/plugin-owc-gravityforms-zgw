# OWC GravityForms ZGW

This plugin integrates GravityForms with ZGW using the [owc/zgw-api package](https://github.com/OpenWebconcept/owc-zgw-api).
To ensure the connection works properly, make sure the ZGW registers are configured on the ZGW API settings page.

## Requirements

- PHP >= 8.1
- WordPress >= 6.7
- GravityForms >= 2.5

## Features

- Connect a form to a ZGW "zaaktype"
- Submit a form to create a zaak in a connected ZGW "zaaksysteem"
- Upload and attach documents to the created "zaak"
- Generate a PDF and attach it to a "zaak" (requires [Gravity PDF](https://gravitypdf.com/))
- Track "zaaksysteem" transactions and their status

## SSL Verification

SSL verification is enabled by default and only disabled when `WP_ENVIRONMENT_TYPE` is explicitly set to a non-production value (`staging`, `development`, or `local`). This accommodates environments where SSL certificates may not be valid.

When `WP_ENVIRONMENT_TYPE` is not defined or set to an unrecognized value, WordPress defaults to `production`, so SSL verification remains enabled.

## Logging

Enable logging in the add-on settings to monitor errors during communication with the "zaaksysteem".

- Logs are written daily to `owc-zgw-log{-date}.json` in the parent directory of the WordPress installation (`dirname(ABSPATH)`) by default.
- A rotating file handler keeps up to 7 log files by default, deleting the oldest as needed. Change this with the `owcgfzgw::logger/rotating_filer_handler_max_files` filter.
- When the log directory does not exist or is not writable, file logging is disabled. If logging is enabled, a warning is passed to the `owcgfzgw::exception/intercept` action.

### Log directory

When WordPress is installed in a subdirectory (e.g. a Composer/Bedrock based setup), `dirname(ABSPATH)` resolves to the public webroot, which would make the log files publicly accessible. Make sure the log files are stored outside of the webroot by defining the log directory in your `wp-config.php` (or `config/application.php` in Bedrock):

```php
// OWC GravityForms ZGW – Log directory (must exist and be writable, outside of the webroot)
define('OWC_GRAVITYFORMS_ZGW_LOG_DIR', '/path/outside/webroot/logs');
```

The directory can also be changed using the `owcgfzgw::logger/log_directory` filter. The filter receives the value of the `OWC_GRAVITYFORMS_ZGW_LOG_DIR` constant when defined, otherwise `dirname(ABSPATH)`:

```php
add_filter('owcgfzgw::logger/log_directory', function (string $directory): string {
    return dirname(ABSPATH, 2) . '/logs';
});
```

## Wiki

For detailed setup instructions and documentation, visit our [Wiki on GitHub](https://github.com/OpenWebconcept/plugin-owc-gravityforms-zgw/wiki).
