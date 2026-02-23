=== Advanced Form Builder ===
Contributors: lemmecode, parthlemmecode
Donate link: https://example.com/donate
Tags: form builder, contact form, form, wpform, gravity forms, form creator, form maker
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 3.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A comprehensive, secure WordPress form builder with entry management, email notifications, reCAPTCHA protection, and more.

== Description ==

**Advanced Form Builder** is a powerful, user-friendly drag-and-drop form builder for WordPress. Create contact forms, survey forms, registration forms, and more with ease. Built with security and performance in mind.

= Key Features =

* **Drag-and-Drop Form Builder** - Easy-to-use visual form builder
* **12+ Field Types** - Text, Email, Phone, Number, URL, Textarea, Dropdown, Radio, Checkbox, File Upload, Date, Time
* **Entry Management** - View, search, filter, and export all form submissions
* **Email Notifications** - Get instant email alerts for new submissions
* **CSV Export** - Download form entries for analysis in Excel or Google Sheets
* **reCAPTCHA v2** - Protect your forms from spam and bots
* **Rate Limiting** - Prevent submission flooding from single IPs
* **Form Scheduling** - Set open and close dates for time-sensitive forms
* **Entry Limits** - Cap the total number of submissions per form
* **File Uploads** - Secure file upload with MIME type validation
* **GDPR Ready** - Data export and deletion support
* **Responsive Design** - Forms look great on all devices
* **Developer Friendly** - Hooks and filters for customization

= Field Types =

* Text Input
* Email
* Phone (Tel)
* Number
* URL
* Paragraph Text (Textarea)
* Dropdown (Select)
* Radio Buttons
* Checkboxes
* File Upload
* Date Picker
* Time Picker

= Security Features =

* Nonce verification (CSRF protection)
* Capability checks (admin only)
* Input sanitization and output escaping
* SQL injection prevention (prepared statements)
* File upload validation (MIME type + extension)
* Rate limiting per IP address
* reCAPTCHA v2 integration
* Unique filename generation for uploads

= Perfect For =

* Contact forms
* Lead generation forms
* Registration forms
* Survey forms
* Feedback forms
* Application forms
* Order forms
* Booking forms
* And much more!

= Developer Features =

* Custom hooks (actions and filters)
* Template overrides
* REST API ready
* Multisite compatible
* Translation ready

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to Plugins → Add New
3. Search for "Advanced Form Builder"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin ZIP file
2. Upload the `advanced-form-builder` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress

= After Activation =

1. Go to **AF Builder** in the WordPress admin menu
2. Click **Add New** to create your first form
3. Add fields and configure your form
4. Use the shortcode `[advanced_form id="1"]` to display it

== Frequently Asked Questions ==

= How do I create a form? =

1. Go to AF Builder → Add New
2. Enter a form title
3. Click "Add Field" to add form fields
4. Configure each field (label, type, options, required)
5. Click "Save Form"
6. Use the provided shortcode to display the form

= How do I display a form on my site? =

Use the shortcode provided in the All Forms list:
`[advanced_form id="1"]`

Replace `1` with your form's ID.

= How do I view form entries? =

1. Go to AF Builder → Entries
2. Select the form from the dropdown
3. View, search, filter, or export entries

= Can I export entries to CSV? =

Yes! Go to Entries, select a form, and click "Export CSV" to download all entries.

= How do I enable reCAPTCHA? =

1. Get your reCAPTCHA v2 keys from [Google reCAPTCHA](https://www.google.com/recaptcha/admin)
2. Go to AF Builder → Settings
3. Enter your Site Key and Secret Key
4. Enable reCAPTCHA per-form or globally

= Is this plugin GDPR compliant? =

Yes! The plugin supports GDPR compliance with entry deletion and data export features. Make sure your privacy policy discloses what data you collect.

= Can I customize the email notifications? =

Yes! You can customize the recipient email, subject line, and sender name in the form settings.

= What file types are allowed for uploads? =

By default: JPG, PNG, GIF, PDF, DOC, DOCX, TXT (max 5MB)

= How do I limit form submissions? =

Edit your form and set an "Entry Limit" to cap the total number of submissions.

= Can I schedule when my form is open? =

Yes! Set "Schedule Start" and "Schedule End" dates to control when the form accepts submissions.

== Screenshots ==

1. Form Builder Interface - Easy drag-and-drop form creation
2. Entry Management - View, search, and export all submissions
3. Settings Page - Configure reCAPTCHA, rate limiting, and email notifications
4. Frontend Form - Beautiful, responsive form design

== Changelog ==

= 3.0.0 - 2024-02-23 =
* Added: reCAPTCHA v2 integration for bot protection
* Added: Rate limiting to prevent spam submissions
* Added: CSV export functionality for entries
* Added: Entry search and pagination
* Added: Form scheduling (open/close dates)
* Added: Entry limits per form
* Added: Enhanced file upload security with unique filenames
* Added: Email notification customization
* Added: Admin and frontend CSS enqueue functions
* Improved: Security hardening throughout the plugin
* Improved: Better error messages with HTTP status codes
* Improved: Database schema with additional fields
* Fixed: Various bug fixes and performance improvements

= 2.0.2 =
* Improved error handling with descriptive messages
* Fixed nonce verification issues

= 2.0.1 =
* Initial stable release with core form builder functionality

== Upgrade Notice ==

= 3.0.0 =
Major update with reCAPTCHA, rate limiting, CSV export, and enhanced security. Recommended for all users!

== Additional Information ==

= Privacy Policy Notice =

This plugin collects and stores form submissions in the WordPress database. Ensure your privacy policy discloses:
* What data is collected through forms
* How long submissions are stored
* How users can request data export or deletion

= Support =

For support and feature requests:
* Documentation: https://example.com/docs
* Support Forum: https://example.com/support
* Email: support@example.com

= Credits =

* Author: Lemmecode India
* License: [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html)
