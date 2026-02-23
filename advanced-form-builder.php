<?php
/**
 * Plugin Name: Advanced Form Builder
 * Plugin URI: https://example.com/plugins/advanced-form-builder
 * Description: A comprehensive form builder plugin with entry management, email notifications, and secure submissions.
 * Version: 3.0.0
 * Author: Lemmecode India
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: advanced-form-builder
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('WPINC')) {
    die;
}

// Plugin constants
define('AFB_VERSION', '3.0.0');
define('AFB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AFB_PLUGIN_URL', plugin_dir_url(__FILE__));

// Create database tables on plugin activation
function afb_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    // Forms table with additional settings
    $forms_table = $wpdb->prefix . 'afb_forms';
    $forms_sql = "CREATE TABLE IF NOT EXISTS $forms_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        form_title varchar(255) NOT NULL,
        form_fields longtext NOT NULL,
        form_settings longtext,
        email_to varchar(255),
        email_subject varchar(255),
        email_from_name varchar(255),
        enable_recaptcha tinyint(1) DEFAULT 0,
        entry_limit mediumint(9) DEFAULT 0,
        schedule_start datetime DEFAULT NULL,
        schedule_end datetime DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY form_id (id)
    ) $charset_collate;";

    // Entries table with additional metadata
    $entries_table = $wpdb->prefix . 'afb_entries';
    $entries_sql = "CREATE TABLE IF NOT EXISTS $entries_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        form_id mediumint(9) NOT NULL,
        entry_data longtext NOT NULL,
        user_ip varchar(100),
        user_agent varchar(255),
        user_id bigint(20) DEFAULT 0,
        status varchar(20) DEFAULT 'new',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY form_id (form_id),
        KEY status (status),
        KEY created_at (created_at)
    ) $charset_collate;";

    // Rate limiting table
    $rate_table = $wpdb->prefix . 'afb_rate_limit';
    $rate_sql = "CREATE TABLE IF NOT EXISTS $rate_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        ip_address varchar(100) NOT NULL,
        form_id mediumint(9) NOT NULL,
        attempt_time datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY ip_form (ip_address, form_id),
        KEY attempt_time (attempt_time)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($forms_sql);
    dbDelta($entries_sql);
    dbDelta($rate_sql);

    // Add default options
    add_option('afb_recaptcha_site_key', '');
    add_option('afb_recaptcha_secret_key', '');
    add_option('afb_enable_global_recaptcha', 0);
    add_option('afb_rate_limit_count', 5);
    add_option('afb_rate_limit_window', 60);
    add_option('afb_default_email_from', 'WordPress Site');
}
register_activation_hook(__FILE__, 'afb_create_tables');

// Plugin deactivation
function afb_deactivate() {
    // Clear any scheduled hooks
    wp_clear_scheduled_hook('afb_cleanup_rate_limit');
}
register_deactivation_hook(__FILE__, 'afb_deactivate');

// Scheduled cleanup for rate limit table
function afb_cleanup_rate_limit() {
    global $wpdb;
    $rate_table = $wpdb->prefix . 'afb_rate_limit';
    $window = intval(get_option('afb_rate_limit_window', 60));
    $wpdb->query($wpdb->prepare(
        "DELETE FROM $rate_table WHERE attempt_time < DATE_SUB(NOW(), INTERVAL %d MINUTE)",
        $window + 10
    ));
}
add_action('afb_cleanup_rate_limit', 'afb_cleanup_rate_limit');

// Admin menu setup
function afb_admin_menu() {
    add_menu_page('Advanced Form Builder', 'AF Builder', 'manage_options', 'af-builder', 'afb_forms_page', 'dashicons-feedback', 30);
    add_submenu_page('af-builder', 'All Forms', 'All Forms', 'manage_options', 'af-builder', 'afb_forms_page');
    add_submenu_page('af-builder', 'Add New Form', 'Add New', 'manage_options', 'af-builder-new', 'afb_new_form_page');
    add_submenu_page('af-builder', 'Form Entries', 'Entries', 'manage_options', 'af-builder-entries', 'afb_entries_page');
    add_submenu_page('af-builder', 'Settings', 'Settings', 'manage_options', 'af-builder-settings', 'afb_settings_page');
}
add_action('admin_menu', 'afb_admin_menu');

// Enqueue admin styles
function afb_enqueue_admin_styles($hook) {
    // Only load on plugin pages
    if (strpos($hook, 'af-builder') === false) {
        return;
    }
    wp_enqueue_style('afb-admin-style', AFB_PLUGIN_URL . 'css/admin-style.css', array(), AFB_VERSION);
}
add_action('admin_enqueue_scripts', 'afb_enqueue_admin_styles');

// Enqueue frontend styles
function afb_enqueue_frontend_styles() {
    wp_enqueue_style('afb-frontend-style', AFB_PLUGIN_URL . 'css/frontend-style.css', array(), AFB_VERSION);
}
add_action('wp_enqueue_scripts', 'afb_enqueue_frontend_styles');

// All Forms page
function afb_forms_page() {
    global $wpdb;
    $forms_table = $wpdb->prefix . 'afb_forms';
    $forms = $wpdb->get_results("SELECT * FROM $forms_table ORDER BY created_at DESC");
    ?>
    <div class="wrap">
        <h1>All Forms <a href="?page=af-builder-new" class="page-title-action">Add New</a></h1>
        
        <?php if (isset($_GET['saved']) && $_GET['saved'] == 1): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Form saved successfully!', 'advanced-form-builder'); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == 1): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Entry deleted successfully!', 'advanced-form-builder'); ?></p>
        </div>
        <?php endif; ?>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Shortcode</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($forms)): ?>
                <tr>
                    <td colspan="4"><?php _e('No forms found. Create your first form!', 'advanced-form-builder'); ?></td>
                </tr>
                <?php else: ?>
                <?php foreach ($forms as $form): ?>
                <tr>
                    <td><?php echo esc_html($form->form_title); ?></td>
                    <td><code>[advanced_form id="<?php echo $form->id; ?>"]</code></td>
                    <td><?php echo esc_html($form->created_at); ?></td>
                    <td>
                        <a href="?page=af-builder-new&edit=<?php echo $form->id; ?>">Edit</a> |
                        <a href="?page=af-builder-entries&form_id=<?php echo $form->id; ?>">View Entries</a> |
                        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=afb_delete_form&id=' . $form->id), 'afb_delete_form_' . $form->id); ?>" 
                           onclick="return confirm('Are you sure you want to delete this form?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// Handle form deletion
function afb_handle_delete_form() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $form_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$form_id) {
        wp_die('Invalid form ID');
    }

    check_admin_referer('afb_delete_form_' . $form_id);

    global $wpdb;
    $forms_table = $wpdb->prefix . 'afb_forms';
    $entries_table = $wpdb->prefix . 'afb_entries';

    // Delete associated entries first
    $wpdb->delete($entries_table, array('form_id' => $form_id), array('%d'));
    
    // Delete the form
    $wpdb->delete($forms_table, array('id' => $form_id), array('%d'));

    wp_redirect(admin_url('admin.php?page=af-builder&deleted=1'));
    exit;
}
add_action('admin_post_afb_delete_form', 'afb_handle_delete_form');

// Handle form save action
function afb_handle_save_form() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    if (!isset($_POST['afb_nonce']) || !wp_verify_nonce($_POST['afb_nonce'], 'afb_save_form')) {
        wp_die('Nonce verification failed');
    }

    global $wpdb;
    $forms_table = $wpdb->prefix . 'afb_forms';

    $form_title = sanitize_text_field($_POST['form_title']);
    $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;

    // Build fields array from POST data
    $fields = array();
    if (isset($_POST['field_label']) && is_array($_POST['field_label'])) {
        $labels = $_POST['field_label'];
        $types = $_POST['field_type'];
        $options = isset($_POST['field_options']) ? $_POST['field_options'] : array();
        $required = isset($_POST['field_required']) ? $_POST['field_required'] : array();

        foreach ($labels as $index => $label) {
            if (empty($label)) continue;

            $field = array(
                'label' => sanitize_text_field($label),
                'type' => sanitize_text_field($types[$index]),
                'required' => isset($required[$index]) ? true : false
            );

            if (!empty($options[$index])) {
                $field['options'] = sanitize_textarea_field($options[$index]);
            }

            $fields[] = $field;
        }
    }

    if (empty($fields)) {
        wp_die('Please add at least one field.');
    }

    $fields_json = json_encode($fields);

    if ($form_id) {
        // Update existing form
        $wpdb->update(
            $forms_table,
            array(
                'form_title' => $form_title,
                'form_fields' => $fields_json
            ),
            array('id' => $form_id),
            array('%s', '%s'),
            array('%d')
        );
        $redirect = admin_url('admin.php?page=af-builder&saved=1');
    } else {
        // Insert new form
        $wpdb->insert(
            $forms_table,
            array(
                'form_title' => $form_title,
                'form_fields' => $fields_json
            ),
            array('%s', '%s')
        );
        $redirect = admin_url('admin.php?page=af-builder&saved=1');
    }

    wp_redirect($redirect);
    exit;
}
add_action('admin_post_afb_save_form', 'afb_handle_save_form');

// New/Edit Form page
function afb_new_form_page() {
    $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
    $form_data = null;
    $fields = array();

    if ($edit_id) {
        global $wpdb;
        $forms_table = $wpdb->prefix . 'afb_forms';
        $form_data = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $edit_id));
        if ($form_data) {
            $fields = json_decode($form_data->form_fields, true);
        }
    }
    ?>
    <div class="wrap">
        <h1><?php echo $edit_id ? 'Edit Form' : 'Create New Form'; ?></h1>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('afb_save_form', 'afb_nonce'); ?>
            <input type="hidden" name="action" value="afb_save_form">
            <?php if ($edit_id): ?>
            <input type="hidden" name="form_id" value="<?php echo $edit_id; ?>">
            <?php endif; ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="form_title">Form Title</label></th>
                    <td>
                        <input type="text" name="form_title" id="form_title" class="regular-text"
                               value="<?php echo $form_data ? esc_attr($form_data->form_title) : ''; ?>" required>
                    </td>
                </tr>
            </table>

            <div id="form_fields" class="afb-form-builder">
                <?php
                if (!empty($fields)) {
                    foreach ($fields as $index => $field) {
                        $label = esc_attr($field['label']);
                        $type = esc_attr($field['type']);
                        $required = isset($field['required']) ? 'checked' : '';
                        $options = isset($field['options']) ? esc_textarea($field['options']) : '';
                        $options_display = in_array($type, array('select', 'radio', 'checkbox')) ? 'block' : 'none';

                        echo "<div class='field-row'>";
                        echo "<h3>Field " . ($index + 1) . "</h3>";
                        echo "<p><label>Label:</label><input type='text' name='field_label[]' value='{$label}' required></p>";
                        echo "<p><label>Type:</label><select name='field_type[]' onchange='toggleOptions(this)'>";
                        echo afb_get_field_type_options($type);
                        echo "</select></p>";
                        echo "<p class='options-row' style='display: {$options_display};'><label>Options:</label><textarea name='field_options[]' placeholder='One option per line'>{$options}</textarea></p>";
                        echo "<p><label><input type='checkbox' name='field_required[]' {$required}> Required</label></p>";
                        echo "<button type='button' class='button' onclick='this.parentElement.parentElement.remove()'>Remove Field</button>";
                        echo "</div>";
                    }
                }
                ?>
            </div>

            <button type="button" class="button" onclick="addField()">Add Field</button>

            <p class="submit">
                <input type="submit" name="submit" class="button button-primary" value="<?php echo $edit_id ? 'Update Form' : 'Save Form'; ?>">
            </p>
        </form>
    </div>

    <script>
    const fieldTypes = {
        text: 'Text Input',
        email: 'Email',
        tel: 'Phone',
        number: 'Number',
        url: 'URL',
        textarea: 'Paragraph Text',
        select: 'Dropdown',
        radio: 'Radio Buttons',
        checkbox: 'Checkboxes',
        file: 'File Upload',
        date: 'Date Picker',
        time: 'Time Picker'
    };

    function addField() {
        const container = document.getElementById('form_fields');
        const fieldCount = container.children.length;
        
        const fieldDiv = document.createElement('div');
        fieldDiv.className = 'field-row';
        
        let typeOptions = '';
        for (const [value, label] of Object.entries(fieldTypes)) {
            typeOptions += `<option value="${value}">${label}</option>`;
        }

        fieldDiv.innerHTML = `
            <h3>Field ${fieldCount + 1}</h3>
            <p>
                <label>Label:</label>
                <input type="text" name="field_label[]" required>
            </p>
            <p>
                <label>Type:</label>
                <select name="field_type[]" onchange="toggleOptions(this)">
                    ${typeOptions}
                </select>
            </p>
            <p class="options-row" style="display: none;">
                <label>Options:</label>
                <textarea name="field_options[]" placeholder="One option per line"></textarea>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="field_required[]">
                    Required
                </label>
            </p>
            <button type="button" class="button" onclick="this.parentElement.remove()">Remove Field</button>
        `;
        
        container.appendChild(fieldDiv);
    }

    function toggleOptions(selectEl) {
        const optionsRow = selectEl.parentElement.nextElementSibling;
        if (selectEl.value === 'select' || selectEl.value === 'radio' || selectEl.value === 'checkbox') {
            optionsRow.style.display = 'block';
        } else {
            optionsRow.style.display = 'none';
        }
    }
    </script>
    <?php
}

// Helper function to get field type options HTML
function afb_get_field_type_options($selected = '') {
    $fieldTypes = array(
        'text' => 'Text Input',
        'email' => 'Email',
        'tel' => 'Phone',
        'number' => 'Number',
        'url' => 'URL',
        'textarea' => 'Paragraph Text',
        'select' => 'Dropdown',
        'radio' => 'Radio Buttons',
        'checkbox' => 'Checkboxes',
        'file' => 'File Upload',
        'date' => 'Date Picker',
        'time' => 'Time Picker'
    );

    $output = '';
    foreach ($fieldTypes as $value => $label) {
        $selected_attr = ($value === $selected) ? 'selected' : '';
        $output .= "<option value='{$value}' {$selected_attr}>{$label}</option>";
    }
    return $output;
}

// Form Entries page
function afb_entries_page() {
    global $wpdb;
    $entries_table = $wpdb->prefix . 'afb_entries';
    $forms_table = $wpdb->prefix . 'afb_forms';

    $form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
    $form_title = '';

    if ($form_id) {
        $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $form_id));
        if ($form) {
            $form_title = $form->form_title;
        }
    }

    // Get all forms for dropdown
    $forms = $wpdb->get_results("SELECT * FROM $forms_table ORDER BY form_title ASC");

    // Build query
    if ($form_id) {
        $entries = $wpdb->get_results($wpdb->prepare("SELECT * FROM $entries_table WHERE form_id = %d ORDER BY created_at DESC", $form_id));
    } else {
        $entries = $wpdb->get_results("SELECT * FROM $entries_table ORDER BY created_at DESC LIMIT 100");
    }
    ?>
    <div class="wrap">
        <h1>Form Entries</h1>

        <form method="get" action="" style="margin-bottom: 20px;">
            <input type="hidden" name="page" value="af-builder-entries">
            <label for="form_id">Select Form:</label>
            <select name="form_id" id="form_id">
                <option value="0">All Forms</option>
                <?php foreach ($forms as $f): ?>
                <option value="<?php echo $f->id; ?>" <?php echo ($f->id == $form_id) ? 'selected' : ''; ?>>
                    <?php echo esc_html($f->form_title); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <input type="submit" class="button" value="Filter">
        </form>

        <?php if ($form_title): ?>
        <h2><?php echo esc_html($form_title); ?></h2>
        <?php endif; ?>

        <?php if (empty($entries)): ?>
        <p>No entries found.</p>
        <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Form</th>
                    <th>Entry Data</th>
                    <th>IP Address</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry): 
                    $entry_data = json_decode($entry->entry_data, true);
                    $entry_form = $wpdb->get_row($wpdb->prepare("SELECT form_title FROM $forms_table WHERE id = %d", $entry->form_id));
                ?>
                <tr>
                    <td><?php echo $entry->id; ?></td>
                    <td><?php echo $entry_form ? esc_html($entry_form->form_title) : 'Unknown'; ?></td>
                    <td>
                        <?php if (is_array($entry_data)): ?>
                        <dl>
                            <?php foreach ($entry_data as $key => $value): 
                                $display_value = is_array($value) ? implode(', ', $value) : $value;
                            ?>
                            <dt><strong><?php echo esc_html($key); ?>:</strong></dt>
                            <dd><?php echo esc_html($display_value); ?></dd>
                            <?php endforeach; ?>
                        </dl>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($entry->user_ip); ?></td>
                    <td><?php echo esc_html($entry->created_at); ?></td>
                    <td>
                        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=afb_delete_entry&id=' . $entry->id), 'afb_delete_entry_' . $entry->id); ?>" 
                           onclick="return confirm('Are you sure you want to delete this entry?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php
}

// Handle entry deletion
function afb_handle_delete_entry() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $entry_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$entry_id) {
        wp_die('Invalid entry ID');
    }

    check_admin_referer('afb_delete_entry_' . $entry_id);

    global $wpdb;
    $entries_table = $wpdb->prefix . 'afb_entries';

    $wpdb->delete($entries_table, array('id' => $entry_id), array('%d'));

    wp_redirect(admin_url('admin.php?page=af-builder-entries&deleted=1'));
    exit;
}
add_action('admin_post_afb_delete_entry', 'afb_handle_delete_entry');

// Handle form submission on frontend
function afb_handle_form_submission() {
    // Verify nonce
    if (!isset($_POST['afb_form_id']) || !wp_verify_nonce($_POST['afb_nonce'], 'afb_form_submit')) {
        wp_die('Form validation failed. Please refresh the page and try again.', 'Security Error', array('response' => 403));
    }

    global $wpdb;
    $form_id = intval($_POST['afb_form_id']);
    $forms_table = $wpdb->prefix . 'afb_forms';
    $entries_table = $wpdb->prefix . 'afb_entries';

    $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $form_id));
    if (!$form) {
        wp_die('Form not found.', 'Error', array('response' => 404));
    }

    // Check if form is scheduled
    $current_time = current_time('mysql');
    if (!empty($form->schedule_start) && $current_time < $form->schedule_start) {
        wp_die('This form is not yet open for submissions.', 'Form Closed', array('response' => 403));
    }
    if (!empty($form->schedule_end) && $current_time > $form->schedule_end) {
        wp_die('This form is no longer accepting submissions.', 'Form Closed', array('response' => 403));
    }

    // Check entry limit
    if (!empty($form->entry_limit)) {
        $entry_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $entries_table WHERE form_id = %d",
            $form_id
        ));
        if ($entry_count >= $form->entry_limit) {
            wp_die('This form has reached its submission limit.', 'Form Closed', array('response' => 403));
        }
    }

    // Rate limiting check
    if (!afb_check_rate_limit($form_id)) {
        wp_die('You have exceeded the maximum number of submissions allowed. Please try again later.', 'Rate Limit Exceeded', array('response' => 429));
    }

    // Verify reCAPTCHA if enabled
    $enable_recaptcha = $form->enable_recaptcha || get_option('afb_enable_global_recaptcha', 0);
    if ($enable_recaptcha) {
        $recaptcha_response = isset($_POST['g-recaptcha-response']) ? sanitize_text_field($_POST['g-recaptcha-response']) : '';
        if (!afb_verify_recaptcha($recaptcha_response)) {
            wp_die('reCAPTCHA verification failed. Please try again.', 'Security Error', array('response' => 403));
        }
    }

    $fields = json_decode($form->form_fields, true);
    if (!$fields) {
        wp_die('Invalid form fields data.', 'Error', array('response' => 500));
    }

    $entry_data = array();

    foreach ($fields as $field) {
        $field_name = sanitize_key($field['label']);
        $field_label = esc_html($field['label']);
        $field_type = esc_attr($field['type']);
        $is_required = isset($field['required']) && $field['required'];

        // Handle file uploads with enhanced security
        if ($field_type === 'file') {
            if (!empty($_FILES[$field_name]['name'])) {
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                require_once(ABSPATH . 'wp-admin/includes/image.php');
                require_once(ABSPATH . 'wp-admin/includes/media.php');

                $file = $_FILES[$field_name];
                
                // Validate file type using WP function
                $wp_filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
                $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain');
                
                if (!in_array($wp_filetype['type'], $allowed_types)) {
                    if ($is_required) {
                        wp_die("Invalid file type for {$field_label}. Allowed: JPG, PNG, GIF, PDF, DOC, DOCX, TXT", 'Upload Error', array('response' => 400));
                    }
                    continue;
                }

                if ($file['size'] > 5 * 1024 * 1024) {
                    wp_die("File {$field_label} is too large. Maximum size: 5MB", 'Upload Error', array('response' => 400));
                }

                // Generate unique filename
                $upload_overrides = array(
                    'test_form' => false,
                    'unique_filename_callback' => function($dir, $name, $ext) {
                        return wp_generate_password(32, false) . '_' . time() . $ext;
                    }
                );
                
                $upload = wp_handle_upload($file, $upload_overrides);
                if (isset($upload['error'])) {
                    wp_die("Upload error for {$field_label}: " . $upload['error'], 'Upload Error', array('response' => 500));
                }
                $entry_data[$field_label] = $upload['url'];
            } elseif ($is_required) {
                wp_die("Field '{$field_label}' is required.", 'Validation Error', array('response' => 400));
            }
            continue;
        }

        // Handle other field types
        if ($field_type === 'checkbox') {
            if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
                $entry_data[$field_label] = array_map('sanitize_text_field', $_POST[$field_name]);
            } elseif ($is_required) {
                wp_die("Field '{$field_label}' is required.", 'Validation Error', array('response' => 400));
            } else {
                $entry_data[$field_label] = array();
            }
        } else {
            if (isset($_POST[$field_name])) {
                $value = is_array($_POST[$field_name]) 
                    ? array_map('sanitize_text_field', $_POST[$field_name])
                    : sanitize_text_field($_POST[$field_name]);
                if (empty($value) && $is_required) {
                    wp_die("Field '{$field_label}' is required.", 'Validation Error', array('response' => 400));
                }
                $entry_data[$field_label] = $value;
            } elseif ($is_required) {
                wp_die("Field '{$field_label}' is required.", 'Validation Error', array('response' => 400));
            }
        }
    }

    $inserted = $wpdb->insert(
        $entries_table,
        array(
            'form_id'    => $form_id,
            'entry_data' => json_encode($entry_data),
            'user_ip'    => sanitize_text_field($_SERVER['REMOTE_ADDR']),
            'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT']),
            'user_id'    => get_current_user_id(),
            'status'     => 'new'
        ),
        array('%d', '%s', '%s', '%s', '%d', '%s')
    );

    if ($inserted === false) {
        wp_die('Failed to save form submission. Please try again.', 'Error', array('response' => 500));
    }

    // Send notification email
    afb_send_notification_email($form, $entry_data);

    wp_redirect(add_query_arg('form_submitted', '1', wp_get_referer()));
    exit;
}
add_action('admin_post_nopriv_afb_submit_form', 'afb_handle_form_submission');
add_action('admin_post_afb_submit_form', 'afb_handle_form_submission');

// Shortcode to display the form
function afb_form_shortcode($atts) {
    $atts = shortcode_atts(array('id' => 0), $atts);
    if (!$atts['id']) return 'Please specify a form ID';

    global $wpdb;
    $forms_table = $wpdb->prefix . 'afb_forms';
    $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $atts['id']));
    if (!$form) return 'Form not found';

    $fields = json_decode($form->form_fields, true);
    $output = '<div class="afb-form-wrapper">';
    
    if (isset($_GET['form_submitted'])) {
        $output .= '<div class="afb-message afb-success">Form submitted successfully!</div>';
    }
    
    $output .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="advanced-form" enctype="multipart/form-data">';
    $output .= wp_nonce_field('afb_form_submit', 'afb_nonce', true, false);
    $output .= '<input type="hidden" name="action" value="afb_submit_form">';
    $output .= '<input type="hidden" name="afb_form_id" value="' . $atts['id'] . '">';
    $output .= '<h2>' . esc_html($form->form_title) . '</h2>';

    foreach ($fields as $field) {
        $output .= afb_render_field($field);
    }

    $output .= '<button type="submit">Submit</button>';
    $output .= '</form></div>';

    return $output;
}
add_shortcode('advanced_form', 'afb_form_shortcode');

// Helper function to render form fields
function afb_render_field($field) {
    $label = esc_html($field['label']);
    $type = esc_attr($field['type']);
    $required = isset($field['required']) ? 'required' : '';
    $required_mark = isset($field['required']) ? ' <span class="afb-required">*</span>' : '';
    $field_name = sanitize_key($field['label']);

    $output = "<div class='afb-field afb-field-{$type}'>";
    $output .= "<label for='{$field_name}'>{$label}{$required_mark}</label>";

    switch ($type) {
        case 'text':
        case 'email':
        case 'tel':
        case 'number':
        case 'url':
        case 'date':
        case 'time':
            $output .= "<input type='{$type}' id='{$field_name}' name='{$field_name}' class='afb-input' {$required}>";
            break;

        case 'textarea':
            $output .= "<textarea id='{$field_name}' name='{$field_name}' class='afb-textarea' {$required}></textarea>";
            break;

        case 'select':
            $output .= "<select id='{$field_name}' name='{$field_name}' class='afb-select' {$required}>";
            $output .= "<option value=''>-- Select --</option>";
            if (!empty($field['options'])) {
                $options = explode("\n", $field['options']);
                foreach ($options as $option) {
                    $option = trim($option);
                    $output .= "<option value='" . esc_attr($option) . "'>" . esc_html($option) . "</option>";
                }
            }
            $output .= "</select>";
            break;

        case 'radio':
            if (!empty($field['options'])) {
                $options = explode("\n", $field['options']);
                foreach ($options as $index => $option) {
                    $option = trim($option);
                    $output .= "<label class='afb-radio-label'>";
                    $output .= "<input type='radio' name='{$field_name}' value='" . esc_attr($option) . "' {$required}> ";
                    $output .= esc_html($option) . "</label><br>";
                }
            }
            break;

        case 'checkbox':
            if (!empty($field['options'])) {
                $options = explode("\n", $field['options']);
                foreach ($options as $index => $option) {
                    $option = trim($option);
                    $output .= "<label class='afb-checkbox-label'>";
                    $output .= "<input type='checkbox' name='{$field_name}[]' value='" . esc_attr($option) . "'> ";
                    $output .= esc_html($option) . "</label><br>";
                }
            }
            break;

        case 'file':
            $output .= "<input type='file' id='{$field_name}' name='{$field_name}' class='afb-file' {$required}>";
            $output .= "<span class='afb-file-hint'>Allowed: JPG, PNG, GIF, PDF, DOC, TXT (Max 5MB)</span>";
            break;
    }

    $output .= "</div>";
    return $output;
}

// Settings page
function afb_settings_page() {
    // Handle form submission
    if (isset($_POST['afb_save_settings']) && check_admin_referer('afb_settings_save', 'afb_settings_nonce')) {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }

        update_option('afb_recaptcha_site_key', sanitize_text_field($_POST['recaptcha_site_key']));
        update_option('afb_recaptcha_secret_key', sanitize_text_field($_POST['recaptcha_secret_key']));
        update_option('afb_enable_global_recaptcha', isset($_POST['enable_global_recaptcha']) ? 1 : 0);
        update_option('afb_rate_limit_count', intval($_POST['rate_limit_count']));
        update_option('afb_rate_limit_window', intval($_POST['rate_limit_window']));
        update_option('afb_default_email_from', sanitize_text_field($_POST['default_email_from']));

        // Schedule cleanup job
        if (!wp_next_scheduled_hook('afb_cleanup_rate_limit')) {
            wp_schedule_event(time(), 'hourly', 'afb_cleanup_rate_limit');
        }

        echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully!</p></div>';
    }

    $recaptcha_site_key = get_option('afb_recaptcha_site_key', '');
    $recaptcha_secret_key = get_option('afb_recaptcha_secret_key', '');
    $enable_global_recaptcha = get_option('afb_enable_global_recaptcha', 0);
    $rate_limit_count = get_option('afb_rate_limit_count', 5);
    $rate_limit_window = get_option('afb_rate_limit_window', 60);
    $default_email_from = get_option('afb_default_email_from', 'WordPress Site');
    ?>
    <div class="wrap">
        <h1><?php _e('Advanced Form Builder Settings', 'advanced-form-builder'); ?></h1>

        <form method="post" action="">
            <?php wp_nonce_field('afb_settings_save', 'afb_settings_nonce'); ?>

            <h2><?php _e('reCAPTCHA Settings', 'advanced-form-builder'); ?></h2>
            <p class="description"><?php _e('Get your API keys from <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA</a>', 'advanced-form-builder'); ?></p>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="recaptcha_site_key"><?php _e('Site Key', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <input type="text" name="recaptcha_site_key" id="recaptcha_site_key" class="regular-text"
                               value="<?php echo esc_attr($recaptcha_site_key); ?>">
                        <p class="description"><?php _e('Enter your reCAPTCHA v2 site key', 'advanced-form-builder'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="recaptcha_secret_key"><?php _e('Secret Key', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <input type="password" name="recaptcha_secret_key" id="recaptcha_secret_key" class="regular-text"
                               value="<?php echo esc_attr($recaptcha_secret_key); ?>">
                        <p class="description"><?php _e('Enter your reCAPTCHA v2 secret key', 'advanced-form-builder'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="enable_global_recaptcha"><?php _e('Enable Globally', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <label>
                            <input type="checkbox" name="enable_global_recaptcha" id="enable_global_recaptcha" value="1"
                                   <?php checked($enable_global_recaptcha, 1); ?>>
                            <?php _e('Enable reCAPTCHA on all forms by default', 'advanced-form-builder'); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <h2><?php _e('Rate Limiting (Spam Protection)', 'advanced-form-builder'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="rate_limit_count"><?php _e('Max Submissions', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <input type="number" name="rate_limit_count" id="rate_limit_count" class="small-text" min="1"
                               value="<?php echo esc_attr($rate_limit_count); ?>">
                        <p class="description"><?php _e('Maximum submissions allowed per IP', 'advanced-form-builder'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rate_limit_window"><?php _e('Time Window (minutes)', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <input type="number" name="rate_limit_window" id="rate_limit_window" class="small-text" min="1"
                               value="<?php echo esc_attr($rate_limit_window); ?>">
                        <p class="description"><?php _e('Time window for rate limiting', 'advanced-form-builder'); ?></p>
                    </td>
                </tr>
            </table>

            <h2><?php _e('Email Settings', 'advanced-form-builder'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="default_email_from"><?php _e('Default From Name', 'advanced-form-builder'); ?></label></th>
                    <td>
                        <input type="text" name="default_email_from" id="default_email_from" class="regular-text"
                               value="<?php echo esc_attr($default_email_from); ?>">
                        <p class="description"><?php _e('Default sender name for notification emails', 'advanced-form-builder'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save Settings', 'advanced-form-builder')); ?>
        </form>
    </div>
    <?php
}

// Rate limiting check
function afb_check_rate_limit($form_id) {
    global $wpdb;
    $rate_table = $wpdb->prefix . 'afb_rate_limit';
    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR']);

    $max_submissions = intval(get_option('afb_rate_limit_count', 5));
    $window = intval(get_option('afb_rate_limit_window', 60));

    // Clean old entries
    $wpdb->query($wpdb->prepare(
        "DELETE FROM $rate_table WHERE attempt_time < DATE_SUB(NOW(), INTERVAL %d MINUTE)",
        $window
    ));

    // Count recent submissions
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $rate_table WHERE ip_address = %s AND form_id = %d AND attempt_time > DATE_SUB(NOW(), INTERVAL %d MINUTE)",
        $ip, $form_id, $window
    ));

    if ($count >= $max_submissions) {
        return false;
    }

    // Log this attempt
    $wpdb->insert(
        $rate_table,
        array(
            'ip_address' => $ip,
            'form_id' => $form_id
        ),
        array('%s', '%d')
    );

    return true;
}

// Verify reCAPTCHA
function afb_verify_recaptcha($response) {
    $secret_key = get_option('afb_recaptcha_secret_key', '');

    if (empty($secret_key) || empty($response)) {
        return false;
    }

    $verify_response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
        'body' => array(
            'secret' => $secret_key,
            'response' => $response
        )
    ));

    if (is_wp_error($verify_response)) {
        return false;
    }

    $result = json_decode(wp_remote_retrieve_body($verify_response), true);

    return isset($result['success']) && $result['success'] === true;
}

// Add reCAPTCHA to form
function afb_add_recaptcha_field() {
    $site_key = get_option('afb_recaptcha_site_key', '');

    if (empty($site_key)) {
        return;
    }

    echo '<div class="afb-recaptcha">';
    echo '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
    echo '<div class="g-recaptcha" data-sitekey="' . esc_attr($site_key) . '"></div>';
    echo '</div>';
}
add_action('afb_recaptcha_field', 'afb_add_recaptcha_field');

// Send notification email
function afb_send_notification_email($form, $entry_data) {
    $admin_email = !empty($form->email_to) ? $form->email_to : get_option('admin_email');
    $from_name = !empty($form->email_from_name) ? $form->email_from_name : get_option('afb_default_email_from', 'WordPress Site');
    $subject = !empty($form->email_subject) ? $form->email_subject : "New Submission: {$form->form_title}";

    $message = "A new entry has been submitted to '{$form->form_title}'.\n\n";
    $message .= "Submission Details:\n";
    $message .= str_repeat('-', 40) . "\n";
    
    foreach ($entry_data as $key => $value) {
        $display_value = is_array($value) ? implode(', ', $value) : $value;
        $message .= "{$key}: {$display_value}\n";
    }
    
    $message .= "\n" . str_repeat('-', 40) . "\n";
    $message .= "Submitted from IP: " . sanitize_text_field($_SERVER['REMOTE_ADDR']) . "\n";
    $message .= "Time: " . current_time('mysql') . "\n";

    $headers = array(
        'From: ' . $from_name . ' <' . get_option('admin_email') . '>',
        'Content-Type: text/plain; charset=UTF-8'
    );

    wp_mail($admin_email, $subject, $message, $headers);
}

// Export entries to CSV
function afb_export_entries() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized', 'Permission Denied', array('response' => 403));
    }

    $form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
    if (!$form_id) {
        wp_die('Invalid form ID', 'Error', array('response' => 400));
    }

    check_admin_referer('afb_export_entries_' . $form_id);

    global $wpdb;
    $forms_table = $wpdb->prefix . 'afb_forms';
    $entries_table = $wpdb->prefix . 'afb_entries';

    $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $form_id));
    if (!$form) {
        wp_die('Form not found', 'Error', array('response' => 404));
    }

    $fields = json_decode($form->form_fields, true);
    if (!$fields) {
        wp_die('Invalid form data', 'Error', array('response' => 500));
    }

    $entries = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $entries_table WHERE form_id = %d ORDER BY created_at DESC",
        $form_id
    ));

    // Prepare CSV data
    $csv_data = array();
    
    // Header row
    $headers = array('ID', 'Submitted At', 'IP Address', 'Status');
    foreach ($fields as $field) {
        $headers[] = $field['label'];
    }
    $csv_data[] = $headers;

    // Data rows
    foreach ($entries as $entry) {
        $entry_data = json_decode($entry->entry_data, true);
        $row = array(
            $entry->id,
            $entry->created_at,
            $entry->user_ip,
            $entry->status
        );

        foreach ($fields as $field) {
            $value = isset($entry_data[$field['label']]) ? $entry_data[$field['label']] : '';
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $row[] = $value;
        }

        $csv_data[] = $row;
    }

    // Output CSV
    $filename = sanitize_title($form->form_title) . '-entries-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    foreach ($csv_data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}
add_action('admin_post_afb_export_entries', 'afb_export_entries');

// Update entries page with search, pagination, and export
function afb_entries_page() {
    global $wpdb;
    $entries_table = $wpdb->prefix . 'afb_entries';
    $forms_table = $wpdb->prefix . 'afb_forms';

    $form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
    $search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
    $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 20;

    $form_title = '';
    if ($form_id) {
        $form = $wpdb->get_row($wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $form_id));
        if ($form) {
            $form_title = $form->form_title;
        }
    }

    $forms = $wpdb->get_results("SELECT * FROM $forms_table ORDER BY form_title ASC");

    // Build WHERE clause
    $where_clauses = array();
    if ($form_id) {
        $where_clauses[] = $wpdb->prepare("e.form_id = %d", $form_id);
    }
    if ($search) {
        $where_clauses[] = $wpdb->prepare("e.entry_data LIKE %s", '%' . $wpdb->esc_like($search) . '%');
    }
    if ($status) {
        $where_clauses[] = $wpdb->prepare("e.status = %s", $status);
    }

    $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

    // Get total count
    $total = $wpdb->get_var("SELECT COUNT(*) FROM $entries_table e $where_sql");
    $total_pages = ceil($total / $per_page);
    $offset = ($paged - 1) * $per_page;

    // Get entries with pagination
    $entries = $wpdb->get_results($wpdb->prepare(
        "SELECT e.*, f.form_title FROM $entries_table e
         LEFT JOIN $forms_table f ON e.form_id = f.id
         $where_sql
         ORDER BY e.created_at DESC
         LIMIT %d OFFSET %d",
        $per_page, $offset
    ));
    ?>
    <div class="wrap">
        <h1>
            Form Entries
            <?php if ($form_id): ?>
            <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=afb_export_entries&form_id=' . $form_id), 'afb_export_entries_' . $form_id); ?>" 
               class="page-title-action">Export CSV</a>
            <?php endif; ?>
        </h1>

        <form method="get" action="" style="margin-bottom: 20px;">
            <input type="hidden" name="page" value="af-builder-entries">
            
            <label for="form_id">Select Form:</label>
            <select name="form_id" id="form_id">
                <option value="0">All Forms</option>
                <?php foreach ($forms as $f): ?>
                <option value="<?php echo $f->id; ?>" <?php selected($f->id, $form_id); ?>>
                    <?php echo esc_html($f->form_title); ?>
                </option>
                <?php endforeach; ?>
            </select>

            <label for="search">Search:</label>
            <input type="text" name="search" id="search" value="<?php echo esc_attr($search); ?>" placeholder="Search entries...">

            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="">All</option>
                <option value="new" <?php selected($status, 'new'); ?>>New</option>
                <option value="read" <?php selected($status, 'read'); ?>>Read</option>
                <option value="archived" <?php selected($status, 'archived'); ?>>Archived</option>
            </select>

            <input type="submit" class="button" value="Filter">
            <?php if ($form_id || $search || $status): ?>
            <a href="<?php echo admin_url('admin.php?page=af-builder-entries'); ?>" class="button">Clear</a>
            <?php endif; ?>
        </form>

        <?php if ($form_title): ?>
        <h2><?php echo esc_html($form_title); ?></h2>
        <?php endif; ?>

        <?php if (empty($entries)): ?>
        <p>No entries found.</p>
        <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Form</th>
                    <th>Entry Data</th>
                    <th>IP Address</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry): 
                    $entry_data = json_decode($entry->entry_data, true);
                ?>
                <tr>
                    <td><?php echo $entry->id; ?></td>
                    <td><?php echo esc_html($entry->form_title ?: 'Unknown'); ?></td>
                    <td>
                        <?php if (is_array($entry_data)): ?>
                        <dl>
                            <?php foreach ($entry_data as $key => $value): 
                                $display_value = is_array($value) ? implode(', ', $value) : $value;
                            ?>
                            <dt><strong><?php echo esc_html($key); ?>:</strong></dt>
                            <dd><?php echo esc_html($display_value); ?></dd>
                            <?php endforeach; ?>
                        </dl>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($entry->user_ip); ?></td>
                    <td>
                        <span class="afb-status-badge afb-status-<?php echo esc_attr($entry->status); ?>">
                            <?php echo esc_html(ucfirst($entry->status)); ?>
                        </span>
                    </td>
                    <td><?php echo esc_html($entry->created_at); ?></td>
                    <td>
                        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=afb_delete_entry&id=' . $entry->id), 'afb_delete_entry_' . $entry->id); ?>" 
                           onclick="return confirm('Are you sure you want to delete this entry?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
        <div class="tablenav">
            <div class="tablenav-pages">
                <span class="displaying-num"><?php echo sprintf(_n('%s item', '%s items', $total), number_format_i18n($total)); ?></span>
                <span class="pagination-links">
                    <?php
                    $current_url = remove_query_arg('paged');
                    for ($i = 1; $i <= $total_pages; $i++):
                    ?>
                    <a class="<?php echo ($i === $paged) ? 'current' : ''; ?>" 
                       href="<?php echo add_query_arg('paged', $i, $current_url); ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </span>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

