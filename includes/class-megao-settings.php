<?php
/**
 * Store SEO settings and template rendering.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Settings
{
    public const OPTION = 'megao_settings';

    public static function defaults(): array
    {
        return [
            'separator' => '|',
            'home_title' => '',
            'home_description' => '',
            'product_title' => '%%title%% %%sep%% %%sitename%%',
            'product_description' => '%%excerpt%%',
            'category_title' => '%%title%% %%sep%% %%sitename%%',
            'category_description' => '%%excerpt%%',
            'page_title' => '%%title%% %%sep%% %%sitename%%',
            'org_name' => '',
            'org_logo' => '',
            'org_description' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
            'default_image' => '',
            'twitter' => '',
            'noindex_cart' => '1',
            'noindex_filters' => '1',
            'noindex_search' => '1',
            'noindex_tags' => '0',
            'noindex_oos' => '0',
            'breadcrumbs' => '1',
            'enhance_schema' => '1',
            'sitemap' => '1',
            'llms' => '1',
            'ai_crawlers' => 'allow',
            'llms_summary' => '',
        ];
    }

    public static function all(): array
    {
        $stored = get_option(self::OPTION, []);
        if (!is_array($stored)) {
            $stored = [];
        }
        return array_merge(self::defaults(), $stored);
    }

    public static function get(string $key): string
    {
        $all = self::all();
        return isset($all[$key]) ? (string) $all[$key] : '';
    }

    public static function enabled(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function save(array $input): array
    {
        $current = self::all();
        $text = [
            'separator', 'home_title', 'home_description', 'product_title', 'product_description',
            'category_title', 'category_description', 'page_title', 'org_name', 'org_description',
            'phone', 'email', 'address', 'twitter', 'llms_summary',
        ];
        foreach ($text as $key) {
            if (array_key_exists($key, $input)) {
                $current[$key] = sanitize_textarea_field((string) $input[$key]);
            }
        }
        foreach (['org_logo', 'default_image'] as $key) {
            if (array_key_exists($key, $input)) {
                $current[$key] = esc_url_raw((string) $input[$key]);
            }
        }
        foreach (['noindex_cart', 'noindex_filters', 'noindex_search', 'noindex_tags', 'noindex_oos', 'breadcrumbs', 'enhance_schema', 'sitemap', 'llms'] as $key) {
            $current[$key] = !empty($input[$key]) ? '1' : '0';
        }
        $ai = sanitize_key((string) ($input['ai_crawlers'] ?? $current['ai_crawlers']));
        $current['ai_crawlers'] = in_array($ai, ['allow', 'block_training'], true) ? $ai : 'allow';
        if ($current['separator'] === '') {
            $current['separator'] = '|';
        }
        update_option(self::OPTION, $current, false);
        return $current;
    }

    public static function companion_plugin(): string
    {
        $plugins = [
            'Yoast SEO' => defined('WPSEO_VERSION'),
            'Rank Math' => defined('RANK_MATH_VERSION'),
            'All in One SEO' => defined('AIOSEO_VERSION'),
            'SEOPress' => defined('SEOPRESS_VERSION'),
            'The SEO Framework' => defined('THE_SEO_FRAMEWORK_VERSION'),
        ];
        foreach ($plugins as $name => $active) {
            if ($active) {
                return $name;
            }
        }
        return '';
    }

    public static function owns_head(): bool
    {
        return MegaO_License::is_active() && self::companion_plugin() === '';
    }

    public static function render_template(string $pattern, array $vars): string
    {
        $map = [
            '%%title%%' => (string) ($vars['title'] ?? ''),
            '%%sitename%%' => (string) ($vars['sitename'] ?? ''),
            '%%sep%%' => (string) ($vars['sep'] ?? '|'),
            '%%excerpt%%' => (string) ($vars['excerpt'] ?? ''),
            '%%sku%%' => (string) ($vars['sku'] ?? ''),
            '%%price%%' => (string) ($vars['price'] ?? ''),
        ];
        $text = strtr($pattern, $map);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim((string) $text);
    }

    public static function clip(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($text)));
        if ($text === '' || self::length($text) <= $limit) {
            return $text;
        }
        if (function_exists('mb_substr')) {
            $cut = mb_substr($text, 0, $limit - 1);
        } else {
            $cut = substr($text, 0, $limit - 1);
        }
        $cut = preg_replace('/\s+\S*$/u', '', $cut);
        return rtrim((string) $cut, " \t.,;:") . '…';
    }

    public static function length(string $text): int
    {
        return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    }
}
