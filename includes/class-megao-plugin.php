<?php
/**
 * Plugin bootstrap.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Plugin
{
    public static function boot(): void
    {
        load_plugin_textdomain('megao', false, dirname(plugin_basename(MEGAO_FILE)) . '/languages');

        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', [self::class, 'woocommerce_notice']);
            return;
        }

        MegaO_Redirects::boot();
        MegaO_SEO::boot();
        MegaO_Schema::boot();
        MegaO_Sitemap::boot();
        MegaO_Discovery::boot();
        MegaO_REST::boot();

        if (is_admin()) {
            MegaO_Admin::boot();
        }
    }

    public static function activate(): void
    {
        MegaO_Sitemap::add_rewrites();
        MegaO_Discovery::add_rewrites();
        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }

    public static function woocommerce_notice(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-error"><p>' . esc_html__('MegaO needs WooCommerce to be active.', 'megao') . '</p></div>';
    }
}
