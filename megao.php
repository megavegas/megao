<?php
/**
 * Plugin Name:       MegaO
 * Plugin URI:        https://github.com/megavegas/megao
 * Description:       Store SEO engine for WooCommerce. Titles, canonical URLs, structured data, sitemaps, robots, and catalog health, printed through ordinary WordPress theme hooks.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            megavegas
 * Author URI:        https://github.com/megavegas
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       megao
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.9
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MEGAO_VERSION', '1.0.0');
define('MEGAO_FILE', __FILE__);
define('MEGAO_DIR', plugin_dir_path(__FILE__));
define('MEGAO_URL', plugin_dir_url(__FILE__));

require_once MEGAO_DIR . 'includes/class-megao-license.php';
require_once MEGAO_DIR . 'includes/class-megao-settings.php';
require_once MEGAO_DIR . 'includes/class-megao-seo.php';
require_once MEGAO_DIR . 'includes/class-megao-schema.php';
require_once MEGAO_DIR . 'includes/class-megao-sitemap.php';
require_once MEGAO_DIR . 'includes/class-megao-discovery.php';
require_once MEGAO_DIR . 'includes/class-megao-redirects.php';
require_once MEGAO_DIR . 'includes/class-megao-audit.php';
require_once MEGAO_DIR . 'includes/class-megao-rest.php';
require_once MEGAO_DIR . 'includes/class-megao-admin.php';
require_once MEGAO_DIR . 'includes/class-megao-plugin.php';

register_activation_hook(__FILE__, ['MegaO_Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['MegaO_Plugin', 'deactivate']);

add_action('plugins_loaded', ['MegaO_Plugin', 'boot']);
