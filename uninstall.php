<?php

// if uninstall.php is not called by WordPress, die
if (!defined('WP_UNINSTALL_PLUGIN')) {
    die;
}

$options = get_option('commentguard_settings');

if (isset($options['delete_on_uninstall']) && $options['delete_on_uninstall']) {
    delete_option('commentguard_settings');
}
