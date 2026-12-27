<?php
/**
 * Admin REST routes for the annual license.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_REST
{
    public static function boot(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        register_rest_route('megao/v1', '/license', [
            'methods' => 'GET',
            'permission_callback' => [self::class, 'can_manage'],
            'callback' => static function () {
                return rest_ensure_response(self::license_payload());
            },
        ]);
        register_rest_route('megao/v1', '/license/check', [
            'methods' => 'POST',
            'permission_callback' => [self::class, 'can_manage'],
            'callback' => [self::class, 'check'],
        ]);
        register_rest_route('megao/v1', '/license/renew', [
            'methods' => 'POST',
            'permission_callback' => [self::class, 'can_manage'],
            'callback' => static function () {
                MegaO_License::create_invoice();
                return rest_ensure_response(self::license_payload());
            },
        ]);
    }

    public static function can_manage(): bool
    {
        return current_user_can('manage_woocommerce') || current_user_can('manage_options');
    }

    public static function check(WP_REST_Request $request)
    {
        $txid = sanitize_text_field((string) $request->get_param('txid'));
        $method = sanitize_key((string) $request->get_param('method'));
        $result = MegaO_License::check($txid, $method);
        if (is_wp_error($result)) {
            return $result;
        }
        return rest_ensure_response(self::license_payload());
    }

    public static function license_payload(): array
    {
        $state = MegaO_License::public_state();
        $state['warning'] = __('Check the currency, network, and address before you send. A mismatch can permanently lose the funds.', 'megao');
        $state['features'] = [
            'titles' => __('Search titles and descriptions', 'megao'),
            'schema' => __('Product structured data', 'megao'),
            'redirects' => __('Redirects', 'megao'),
            'audit' => __('Catalog health audit', 'megao'),
            'social' => __('Social previews', 'megao'),
            'sitemaps' => __('Sitemaps, robots, and llms.txt', 'megao'),
        ];
        if (isset($state['methods'][0])) {
            $state['methods'][0]['note'] = __('Send USDT on the Tron network only.', 'megao');
        }
        if (isset($state['methods'][1])) {
            $state['methods'][1]['note'] = __('Send DOGE on BNB Smart Chain only. Native Dogecoin does not arrive at this address.', 'megao');
        }
        return $state;
    }
}
