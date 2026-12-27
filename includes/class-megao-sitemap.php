<?php
/**
 * Indexable sitemaps for products, categories, pages, posts, and images.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Sitemap
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'add_rewrites']);
        add_filter('query_vars', [self::class, 'query_vars']);
        add_action('template_redirect', [self::class, 'render']);
    }

    public static function add_rewrites(): void
    {
        add_rewrite_rule('^megao-sitemap\.xml$', 'index.php?megao_sitemap=index', 'top');
        add_rewrite_rule('^megao-sitemap-([a-z]+)\.xml$', 'index.php?megao_sitemap=$matches[1]', 'top');
    }

    public static function query_vars(array $vars): array
    {
        $vars[] = 'megao_sitemap';
        return $vars;
    }

    public static function render(): void
    {
        $type = (string) get_query_var('megao_sitemap');
        if ($type === '') {
            return;
        }
        if (!MegaO_License::is_active() || !MegaO_Settings::enabled('sitemap') || MegaO_Settings::companion_plugin() !== '') {
            status_header(404);
            exit;
        }
        header('Content-Type: application/xml; charset=UTF-8');
        if ($type === 'index') {
            echo self::index_xml();
            exit;
        }
        $xml = self::urlset($type);
        if ($xml === '') {
            status_header(404);
            exit;
        }
        echo $xml;
        exit;
    }

    public static function index_xml(): string
    {
        $types = ['products', 'categories', 'pages', 'posts', 'images'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($types as $type) {
            $xml .= '<sitemap><loc>' . esc_url(home_url('/megao-sitemap-' . $type . '.xml')) . '</loc>';
            $xml .= '<lastmod>' . esc_html(gmdate('c')) . '</lastmod></sitemap>' . "\n";
        }
        $xml .= '</sitemapindex>';
        return $xml;
    }

    public static function urlset(string $type): string
    {
        $rows = [];
        if ($type === 'products') {
            $rows = self::product_rows(false);
        } elseif ($type === 'categories') {
            $rows = self::category_rows();
        } elseif ($type === 'pages') {
            $rows = self::post_rows('page');
        } elseif ($type === 'posts') {
            $rows = self::post_rows('post');
        } elseif ($type === 'images') {
            $rows = self::product_rows(true);
        } else {
            return '';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        if ($type === 'images') {
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        } else {
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        }
        foreach ($rows as $row) {
            $xml .= '<url><loc>' . esc_url($row['loc']) . '</loc>';
            if (!empty($row['lastmod'])) {
                $xml .= '<lastmod>' . esc_html($row['lastmod']) . '</lastmod>';
            }
            foreach ($row['images'] ?? [] as $image) {
                $xml .= '<image:image><image:loc>' . esc_url($image) . '</image:loc></image:image>';
            }
            $xml .= '</url>' . "\n";
        }
        $xml .= '</urlset>';
        return $xml;
    }

    private static function product_rows(bool $images_only): array
    {
        $ids = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 1000,
            'fields' => 'ids',
            'orderby' => 'modified',
            'order' => 'DESC',
        ]);
        $rows = [];
        foreach ($ids as $id) {
            if (get_post_meta($id, '_megao_noindex', true) === '1') {
                continue;
            }
            if (MegaO_Settings::enabled('noindex_oos') && function_exists('wc_get_product')) {
                $product = wc_get_product($id);
                if ($product && !$product->is_in_stock()) {
                    continue;
                }
            }
            $images = [];
            $thumb = get_post_thumbnail_id($id);
            if ($thumb) {
                $url = wp_get_attachment_image_url($thumb, 'full');
                if (is_string($url) && $url !== '') {
                    $images[] = $url;
                }
            }
            if ($images_only && !$images) {
                continue;
            }
            $rows[] = [
                'loc' => get_permalink($id),
                'lastmod' => get_post_modified_time('c', true, $id),
                'images' => $images_only ? $images : [],
            ];
        }
        return $rows;
    }

    private static function category_rows(): array
    {
        $terms = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
        ]);
        if (!is_array($terms)) {
            return [];
        }
        $rows = [];
        foreach ($terms as $term) {
            if (!$term instanceof WP_Term || $term->slug === 'uncategorized') {
                continue;
            }
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            $rows[] = [
                'loc' => $link,
                'lastmod' => '',
                'images' => [],
            ];
        }
        $shop = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
        if ($shop > 0) {
            array_unshift($rows, [
                'loc' => get_permalink($shop),
                'lastmod' => get_post_modified_time('c', true, $shop),
                'images' => [],
            ]);
        }
        return $rows;
    }

    private static function post_rows(string $post_type): array
    {
        $ids = get_posts([
            'post_type' => $post_type,
            'post_status' => 'publish',
            'posts_per_page' => 1000,
            'fields' => 'ids',
        ]);
        $skip = [];
        if (function_exists('wc_get_page_id')) {
            $skip = [wc_get_page_id('cart'), wc_get_page_id('checkout'), wc_get_page_id('myaccount')];
        }
        $rows = [];
        foreach ($ids as $id) {
            if (in_array((int) $id, array_map('intval', $skip), true)) {
                continue;
            }
            if (get_post_meta($id, '_megao_noindex', true) === '1') {
                continue;
            }
            $rows[] = [
                'loc' => get_permalink($id),
                'lastmod' => get_post_modified_time('c', true, $id),
                'images' => [],
            ];
        }
        return $rows;
    }
}
