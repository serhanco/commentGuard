<?php
/**
 * Plugin Name: CommentGuard
 * Plugin URI: https://serhandemirel.com
 * Description: CommentGuard is a powerful and lightweight plugin that completely disables all comment-related functionality on your WordPress site. It's a simple and effective way to prevent spam, reduce database bloat, and streamline your website. With a single click, CommentGuard removes comment forms, existing comments, admin menu items, and even disables the comment RSS feed and REST API endpoints. Keep your site clean and focused with CommentGuard.
 * Version: 1.0
 * Author: Serhan Demirel
 * Author URI: https://serhandemirel.com
 * Text Domain: commentguard
 * Domain Path: /languages
 */

// Load the text domain
add_action('plugins_loaded', 'commentguard_load_textdomain');
function commentguard_load_textdomain() {
    load_plugin_textdomain('commentguard', false, dirname(plugin_basename(__FILE__)) . '/languages/');
}

add_filter('comments_open', 'commentguard_comments_open', 20, 2);
function commentguard_comments_open($open, $post_id) {
    $options = get_option('commentguard_settings');
    $post = get_post($post_id);
    $post_type = $post->post_type;

    // Check if the post is whitelisted
    $whitelist = (isset($options['whitelist'])) ? explode(',', $options['whitelist']) : [];
    if (in_array($post_id, $whitelist)) {
        return true;
    }

    // Check if comments are disabled for this post type
    if (isset($options['post_types'][$post_type])) {
        return false;
    }

    return $open;
}

// Hide existing comments
add_filter('comments_array', '__return_empty_array', 10, 2);

// Remove comments page in menu
add_action('admin_menu', function () {
    remove_menu_page('edit-comments.php');
});

// Remove comments links from admin bar
add_action('init', function () {
    if (is_admin_bar_showing()) {
        remove_action('admin_bar_menu', 'wp_admin_bar_comments_menu', 60);
    }
});

// Disable comments post type
add_action('init', function () {
    unregister_post_type('comment');
});

// Disable comment-related widgets
add_action('widgets_init', function () {
    unregister_widget('WP_Widget_Recent_Comments');
});

// Disable comment feed
add_filter('feed_links_show_comments_feed', '__return_false');

// Disable comment-related REST API endpoints
add_filter('rest_endpoints', function ($endpoints) {
    unset($endpoints['/wp/v2/comments']);
    unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
    return $endpoints;
});

// Add settings page
add_action('admin_menu', 'commentguard_add_admin_menu');
add_action('admin_init', 'commentguard_settings_init');

function commentguard_add_admin_menu() {
    add_options_page(
        __('CommentGuard', 'commentguard'),
        __('CommentGuard', 'commentguard'),
        'manage_options',
        'commentguard',
        'commentguard_options_page',
        'dashicons-shield-alt'
    );
}

function commentguard_settings_init() {
    register_setting('commentguard', 'commentguard_settings');

    add_settings_section(
        'commentguard_section_post_types',
        __('Disable Comments on Post Types', 'commentguard'),
        'commentguard_section_post_types_callback',
        'commentguard'
    );

    add_settings_section(
        'commentguard_section_whitelist',
        __('Whitelist Posts', 'commentguard'),
        'commentguard_section_whitelist_callback',
        'commentguard'
    );

    add_settings_section(
        'commentguard_section_delete',
        __('Delete All Comments', 'commentguard'),
        'commentguard_section_delete_callback',
        'commentguard'
    );
}

function commentguard_section_post_types_callback() {
    $options = get_option('commentguard_settings');
    $post_types = get_post_types(['public' => true], 'objects');
    foreach ($post_types as $post_type) {
        $checked = (isset($options['post_types'][$post_type->name])) ? 'checked' : '';
        echo "<label><input type='checkbox' name='commentguard_settings[post_types][{$post_type->name}]' value='1' {$checked}> {$post_type->label}</label><br>";
    }
}

function commentguard_section_whitelist_callback() {
    $options = get_option('commentguard_settings');
    $whitelist = (isset($options['whitelist'])) ? $options['whitelist'] : '';
    echo "<textarea name='commentguard_settings[whitelist]' rows='5' cols='50' placeholder='" . __('Enter a comma-separated list of post IDs to whitelist.', 'commentguard') . "'>{$whitelist}</textarea>";
}

function commentguard_section_delete_callback() {
    echo '<p>' . __('This will permanently delete all comments from your database. This action cannot be undone.', 'commentguard') . '</p>';
    echo '<p><a href="#" class="button button-primary" id="commentguard-delete-comments">' . __('Delete All Comments', 'commentguard') . '</a></p>';
    ?>
    <script>
        document.getElementById('commentguard-delete-comments').addEventListener('click', function(e) {
            e.preventDefault();
            if (prompt("<?php _e('Are you sure you want to delete all comments? Type \'DELETE\' to confirm.', 'commentguard'); ?>") === 'DELETE') {
                // We will handle the deletion with a separate AJAX request
                var data = {
                    'action': 'commentguard_delete_all_comments',
                    'nonce': '<?php echo wp_create_nonce('commentguard_delete_all_comments'); ?>'
                };
                jQuery.post(ajaxurl, data, function(response) {
                    alert(response);
                });
            }
        });
    </script>
    <?php
}

function commentguard_section_uninstall_callback() {
    $options = get_option('commentguard_settings');
    $checked = (isset($options['delete_on_uninstall'])) ? 'checked' : '';
    echo "<label><input type='checkbox' name='commentguard_settings[delete_on_uninstall]' value='1' {$checked}> " . __('Delete all settings when deleting the plugin.', 'commentguard') . "</label>";
}

function commentguard_section_post_types_callback() {
    $options = get_option('commentguard_settings');
    $post_types = get_post_types(['public' => true], 'objects');
    foreach ($post_types as $post_type) {
        $checked = (isset($options['post_types'][$post_type->name])) ? 'checked' : '';
        echo "<label><input type='checkbox' name='commentguard_settings[post_types][{$post_type->name}]' value='1' {$checked}> {$post_type->label}</label><br>";
    }
}

function commentguard_section_whitelist_callback() {
    $options = get_option('commentguard_settings');
    $whitelist = (isset($options['whitelist'])) ? $options['whitelist'] : '';
    echo "<textarea name='commentguard_settings[whitelist]' rows='5' cols='50' placeholder='" . __('Enter a comma-separated list of post IDs to whitelist.', 'commentguard') . "'>{$whitelist}</textarea>";
}

function commentguard_section_delete_callback() {
    echo '<p>' . __('This will permanently delete all comments from your database. This action cannot be undone.', 'commentguard') . '</p>';
    echo '<p><a href="#" class="button button-primary" id="commentguard-delete-comments">' . __('Delete All Comments', 'commentguard') . '</a></p>';
    ?>
    <script>
        document.getElementById('commentguard-delete-comments').addEventListener('click', function(e) {
            e.preventDefault();
            if (prompt("<?php _e('Are you sure you want to delete all comments? Type \'DELETE\' to confirm.', 'commentguard'); ?>") === 'DELETE') {
                // We will handle the deletion with a separate AJAX request
                var data = {
                    'action': 'commentguard_delete_all_comments',
                    'nonce': '<?php echo wp_create_nonce('commentguard_delete_all_comments'); ?>'
                };
                jQuery.post(ajaxurl, data, function(response) {
                    alert(response);
                });
            }
        });
    </script>
    <?php
}

function commentguard_options_page() {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields('commentguard');
            do_settings_sections('commentguard');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Handle the delete all comments AJAX request
add_action('wp_ajax_commentguard_delete_all_comments', 'commentguard_delete_all_comments');
function commentguard_delete_all_comments() {
    if (!wp_verify_nonce($_POST['nonce'], 'commentguard_delete_all_comments')) {
        wp_die(__('Security check failed.', 'commentguard'));
    }

    global $wpdb;
    $wpdb->query("TRUNCATE TABLE {$wpdb->comments}");
    $wpdb->query("TRUNCATE TABLE {$wpdb->commentmeta}");

    echo __('All comments have been deleted.', 'commentguard');
    wp_die();
}


// Add settings link to plugins page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'commentguard_add_action_links');

function commentguard_add_action_links($links) {
    $settings_link = '<a href="' . admin_url('options-general.php?page=commentguard') . '">' . __('Settings', 'commentguard') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}