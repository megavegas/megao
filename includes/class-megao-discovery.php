<?php
/**
 * robots.txt rules and llms.txt for search and answer engines.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Discovery
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'add_rewrites']);
        add_filter('query_vars', [self::class, 'query_vars']);
        add_action('template_redirect', [self::class, 'render_llms']);
        if (MegaO_License::is_active() && MegaO_Settings::companion_plugin() === '') {
            add_filter('robots_txt', [self::class, 'robots'], 20, 2);
        }
    }

    public static function add_rewrites(): void
    {
        add_rewrite_rule('^llms\.txt$', 'index.php?megao_llms=1', 'top');
    }

    public static function query_vars(array $vars): array
    {
        $vars[] = 'megao_llms';
        return $vars;
    }

    public static function render_llms(): void
    {
        if ((string) get_query_var('megao_llms') !== '1') {
            return;
        }
        if (!MegaO_License::is_active() || !MegaO_Settings::enabled('llms')) {
            status_header(404);
            exit;
        }
        header('Content-Type: text/plain; charset=UTF-8');
        echo self::llms_text();
        exit;
    }

    public static function robots(string $output, $public): string
    {
        if ((string) $public !== '1') {
            return $output;
        }
        $lines = [
            '',
            '# MegaO',
            'User-agent: *',
            'Disallow: /*?add-to-cart=',
            'Disallow: /*?*&add-to-cart=',
            'Disallow: /*?orderby=',
            'Disallow: /*?*&orderby=',
            'Disallow: /*?min_price=',
            'Disallow: /*?max_price=',
            'Disallow: /*?rating_filter=',
            'Disallow: /*?s=',
        ];
        if (function_exists('wc_get_page_permalink')) {
            foreach (['cart', 'checkout', 'myaccount'] as $page) {
                $url = wc_get_page_permalink($page);
                $path = is_string($url) ? (string) wp_parse_url($url, PHP_URL_PATH) : '';
                if ($path !== '') {
                    $lines[] = 'Disallow: ' . trailingslashit($path);
                }
            }
        }
        if (MegaO_Settings::get('ai_crawlers') === 'block_training') {
            foreach (['GPTBot', 'Google-Extended', 'CCBot', 'Bytespider', 'anthropic-ai', 'ClaudeBot'] as $bot) {
                $lines[] = '';
                $lines[] = 'User-agent: ' . $bot;
                $lines[] = 'Disallow: /';
            }
            foreach (['OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Claude-SearchBot'] as $bot) {
                $lines[] = '';
                $lines[] = 'User-agent: ' . $bot;
                $lines[] = 'Allow: /';
            }
        }
        if (MegaO_Settings::enabled('sitemap')) {
            $lines[] = '';
            $lines[] = 'Sitemap: ' . home_url('/megao-sitemap.xml');
        }
        if (MegaO_Settings::enabled('llms')) {
            $lines[] = '# llms: ' . home_url('/llms.txt');
        }
        return rtrim($output) . "\n" . implode("\n", $lines) . "\n";
    }

    public static function llms_text(): string
    {
        $name = MegaO_Settings::get('org_name');
        if ($name === '') {
            $name = get_bloginfo('name');
        }
        $summary = MegaO_Settings::get('llms_summary');
        if ($summary === '') {
            $summary = MegaO_Settings::get('org_description');
        }
        if ($summary === '') {
            $summary = get_bloginfo('description');
        }
        $lines = [
            '# ' . $name,
            '',
            '> ' . $summary,
            '',
            'Base URL: ' . home_url('/'),
            '',
            '## Store',
            '',
        ];
        $shop_id = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
        if ($shop_id > 0) {
            $lines[] = '- [Shop](' . get_permalink($shop_id) . '): Products currently for sale';
        }
        $lines[] = '- [Sitemap](' . home_url('/megao-sitemap.xml') . ')';
        $phone = MegaO_Settings::get('phone');
        $email = MegaO_Settings::get('email');
        $address = MegaO_Settings::get('address');
        if ($phone !== '' || $email !== '' || $address !== '') {
            $lines[] = '';
            $lines[] = '## Contact';
            $lines[] = '';
            if ($phone !== '') {
                $lines[] = '- Phone: ' . $phone;
            }
            if ($email !== '') {
                $lines[] = '- Email: ' . $email;
            }
            if ($address !== '') {
                $lines[] = '- Address: ' . $address;
            }
        }
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 40]);
        if (is_array($terms) && $terms) {
            $lines[] = '';
            $lines[] = '## Categories';
            $lines[] = '';
            foreach ($terms as $term) {
                if (!$term instanceof WP_Term) {
                    continue;
                }
                $link = get_term_link($term);
                if (is_wp_error($link)) {
                    continue;
                }
                $lines[] = '- [' . $term->name . '](' . $link . ')';
            }
        }
        $products = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 30,
            'orderby' => 'modified',
            'order' => 'DESC',
        ]);
        if ($products) {
            $lines[] = '';
            $lines[] = '## Recently updated products';
            $lines[] = '';
            $lines[] = 'Prices and stock on the product page are the current source. They can change before an order is placed.';
            $lines[] = '';
            foreach ($products as $product) {
                if (get_post_meta($product->ID, '_megao_noindex', true) === '1') {
                    continue;
                }
                $lines[] = '- [' . get_the_title($product) . '](' . get_permalink($product) . ')';
            }
        }
        $lines[] = '';
        $lines[] = '## Optional';
        $lines[] = '';
        $lines[] = '- Cart, checkout, account, search, and filtered catalog URLs are not index pages.';
        $lines[] = '- [robots.txt](' . home_url('/robots.txt') . ')';
        return implode("\n", $lines) . "\n";
    }
}
