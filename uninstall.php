<?php
/**
 * Remove MegaO options on uninstall.
 *
 * @package MegaO
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('megao_settings');
delete_option('megao_license');
delete_option('megao_license_invoice');
delete_option('megao_license_used');
delete_option('megao_redirects');
delete_option('megao_audit');
delete_transient('megao_doge_usd');
