# Advanced Form Builder

**Version:** 3.0.0  
**Author:** Lemmecode India  
**License:** GPL v2 or later  
**Requires:** WordPress 5.8+, PHP 7.4+

A comprehensive, secure WordPress form builder plugin with entry management, email notifications, reCAPTCHA protection, and more.

---

## Table of Contents

- [Features](#features)
- [Installation](#installation)
- [Usage](#usage)
- [Security Features](#security-features)
- [Shortcode](#shortcode)
- [Developer API](#developer-api)
- [Database Schema](#database-schema)
- [Troubleshooting](#troubleshooting)
- [Changelog](#changelog)

---

## Features

### Core Features
- **Drag-and-Drop Form Builder** - Create forms with 12+ field types
- **Entry Management** - View, search, filter, and export form submissions
- **Email Notifications** - Configurable email alerts for new submissions
- **CSV Export** - Download form entries for analysis

### Field Types
- Text Input
- Email
- Phone (Tel)
- Number
- URL
- Paragraph Text (Textarea)
- Dropdown (Select)
- Radio Buttons
- Checkboxes
- File Upload
- Date Picker
- Time Picker

### Advanced Features
- **reCAPTCHA v2 Integration** - Bot protection
- **Rate Limiting** - Prevent spam submissions
- **Form Scheduling** - Set open/close dates
- **Entry Limits** - Cap total submissions
- **File Upload Security** - MIME type validation, unique filenames
- **GDPR Compliance Ready** - Data export and deletion support

---

## Installation

### Automatic Installation
1. Go to WordPress Admin → Plugins → Add New
2. Upload the plugin ZIP file
3. Click "Install Now" and then "Activate"

### Manual Installation
1. Upload the `advanced-form-builder` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. The plugin will automatically create required database tables

### Post-Installation
1. Navigate to **AF Builder** in the WordPress admin menu
2. Go to **Settings** to configure reCAPTCHA and rate limiting
3. Create your first form using **Add New**

---

## Usage

### Creating a Form

1. Go to **AF Builder → Add New**
2. Enter a form title
3. Click **Add Field** to add form fields
4. Configure each field:
   - Label (used as field name)
   - Type (text, email, select, etc.)
   - Options (for dropdown, radio, checkbox)
   - Required checkbox
5. Click **Save Form**

### Displaying a Form

Use the shortcode provided in the All Forms list:

```
[advanced_form id="1"]
```

Where `id` is the form ID number.

### Managing Entries

1. Go to **AF Builder → Entries**
2. Select a form from the dropdown (or view all)
3. Use search and filters to find specific entries
4. Click **Export CSV** to download entries
5. Delete individual entries as needed

### Configuring Settings

Go to **AF Builder → Settings**:

- **reCAPTCHA**: Enter your Google reCAPTCHA v2 keys
- **Rate Limiting**: Set max submissions per IP per time window
- **Email**: Configure default sender name

---

## Security Features

### Built-in Security Measures

| Feature | Description |
|---------|-------------|
| **Nonce Verification** | CSRF protection on all forms |
| **Capability Checks** | Only admins can manage forms/entries |
| **Input Sanitization** | All user input is sanitized |
| **Output Escaping** | All output is properly escaped |
| **Prepared Statements** | SQL injection prevention |
| **File Upload Validation** | MIME type and extension checking |
| **Rate Limiting** | Prevents submission flooding |
| **reCAPTCHA** | Bot protection |
| **Unique Filenames** | Prevents file overwriting attacks |

### reCAPTCHA Setup

1. Visit [Google reCAPTCHA Admin](https://www.google.com/recaptcha/admin)
2. Register your domain (choose reCAPTCHA v2 "Checkbox")
3. Copy the Site Key and Secret Key
4. Enter them in **AF Builder → Settings**
5. Enable reCAPTCHA per-form or globally

### Rate Limiting

Default: 5 submissions per IP per 60 minutes

Configure in **Settings**:
- **Max Submissions**: Number of allowed submissions
- **Time Window**: Minutes for the rate limit window

---

## Shortcode

### Basic Usage

```
[advanced_form id="1"]
```

### Parameters

| Parameter | Required | Description |
|-----------|----------|-------------|
| `id` | Yes | The form ID to display |

### Example in Theme Template

```php
<?php echo do_shortcode('[advanced_form id="1"]'); ?>
```

---

## Developer API

### Hooks and Filters

#### Actions

```php
// After form submission
do_action('afb_form_submitted', $form_id, $entry_id, $entry_data);

// Before form display
do_action('afb_before_form', $form);

// After form display
do_action('afb_after_form', $form);
```

#### Filters

```php
// Modify form fields before rendering
apply_filters('afb_form_fields', $fields, $form_id);

// Modify email notification data
apply_filters('afb_email_data', $entry_data, $form);

// Modify allowed file types
apply_filters('afb_allowed_file_types', $allowed_types);
```

### Custom reCAPTCHA Field

```php
// Add reCAPTCHA to frontend forms
do_action('afb_recaptcha_field');
```

### Example: Custom Email Notification

```php
add_filter('afb_email_data', function($entry_data, $form) {
    // Add custom data to email
    $entry_data['Custom Field'] = 'Custom Value';
    return $entry_data;
}, 10, 2);
```

---

## Database Schema

### Tables

The plugin creates three tables (with WordPress prefix, e.g., `wp_afb_forms`):

#### `wp_afb_forms`

| Column | Type | Description |
|--------|------|-------------|
| `id` | mediumint | Primary key |
| `form_title` | varchar(255) | Form title |
| `form_fields` | longtext | JSON-encoded field definitions |
| `form_settings` | longtext | JSON-encoded settings |
| `email_to` | varchar(255) | Notification email recipient |
| `email_subject` | varchar(255) | Email subject line |
| `email_from_name` | varchar(255) | Email sender name |
| `enable_recaptcha` | tinyint(1) | reCAPTCHA enabled flag |
| `entry_limit` | mediumint | Maximum entries allowed |
| `schedule_start` | datetime | Form open date |
| `schedule_end` | datetime | Form close date |
| `created_at` | datetime | Creation timestamp |
| `updated_at` | datetime | Last update timestamp |

#### `wp_afb_entries`

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `form_id` | mediumint | Reference to form |
| `entry_data` | longtext | JSON-encoded submission data |
| `user_ip` | varchar(100) | Submitter's IP address |
| `user_agent` | varchar(255) | Browser user agent |
| `user_id` | bigint | WordPress user ID (if logged in) |
| `status` | varchar(20) | Entry status (new/read/archived) |
| `created_at` | datetime | Submission timestamp |

#### `wp_afb_rate_limit`

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `ip_address` | varchar(100) | IP address |
| `form_id` | mediumint | Form ID |
| `attempt_time` | datetime | Attempt timestamp |

---

## Troubleshooting

### Form Not Saving

- Ensure you have at least one field added
- Check that field labels are not empty
- Verify you have administrator permissions

### File Uploads Not Working

- Check `upload_max_filesize` and `post_max_size` in php.ini
- Ensure `wp-content/uploads` is writable
- Verify file type is in the allowed list

### reCAPTCHA Not Showing

- Verify keys are entered correctly in Settings
- Ensure your domain is registered with reCAPTCHA
- Check for JavaScript conflicts in browser console

### Email Notifications Not Sending

- Check WordPress mail configuration
- Verify the recipient email address
- Consider using an SMTP plugin for reliable delivery

### Rate Limiting Too Strict

- Increase the limit in **Settings → Rate Limiting**
- Clear the rate limit table if needed:
  ```sql
  TRUNCATE TABLE wp_afb_rate_limit;
  ```

---

## Changelog

### Version 3.0.0
- **Added:** reCAPTCHA v2 integration
- **Added:** Rate limiting for spam protection
- **Added:** CSV export functionality
- **Added:** Entry search and pagination
- **Added:** Form scheduling (open/close dates)
- **Added:** Entry limits per form
- **Added:** Enhanced file upload security
- **Added:** Email notification customization
- **Improved:** Security hardening throughout
- **Improved:** Better error messages with HTTP status codes
- **Fixed:** Various bug fixes and performance improvements

### Version 2.0.2
- Improved error handling with descriptive messages
- Fixed nonce verification issues

### Version 2.0.1
- Initial stable release with core form builder functionality

---

## Support

For support and feature requests:
- **Documentation:** [Link to docs]
- **Support Forum:** [Link to support]
- **Email:** support@example.com

---

## Credits

- **Author:** Lemmecode India
- **Contributors:** [List contributors]
- **License:** [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html)

---

## Privacy Policy

This plugin collects and stores form submissions in the WordPress database. Ensure your privacy policy discloses:

- What data is collected through forms
- How long submissions are stored
- How users can request data export or deletion

The plugin supports GDPR compliance through entry deletion and data export features.
