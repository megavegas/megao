<?php
/**
 * Front-end titles, descriptions, canonical URLs, robots, and social tags.
 * Output uses WordPress hooks so conventional themes keep their own markup.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_SEO
{
    public static function boot(): void
    {
        add_action('save_post_product', [self::class, 'save_product'], 10, 1);
        add_action('edited_product_cat', [self::class, 'save_category'], 10, 1);
        add_action('created_product_cat', [self::class, 'save_category'], 10, 1);

        if (!MegaO_Settings::owns_head()) {
            return;
        }

        add_filter('pre_get_document_title', [self::class, 'document_title'], 20);
        add_filter('get_canonical_url', [self::class, 'canonical'], 20, 2);
        add_filter('wp_robots', [self::class, 'robots']);
        add_action('wp_head', [self::class, 'head'], 1);
        add_filter('wp_sitemaps_enabled', [self::class, 'core_sitemaps']);
    }

    public static function core_sitemaps($enabled)
    {
        if (MegaO_Settings::enabled('sitemap')) {
            return false;
        }
        return $enabled;
    }

    public static function document_title($title)
    {
        $resolved = self::current_title();
        return $resolved !== '' ? $resolved : $title;
    }

    public static function canonical($canonical, $post)
    {
        if (self::is_filtered_catalog()) {
            return self::clean_catalog_url();
        }
        if ($post instanceof WP_Post) {
            $custom = (string) get_post_meta($post->ID, '_megao_canonical', true);
            if ($custom !== '') {
                return $custom;
            }
        }
        if (is_singular() || is_front_page() || is_home()) {
            return $canonical;
        }
        $current = self::current_url();
        return $current !== '' ? $current : $canonical;
    }

    public static function robots(array $robots): array
    {
        if (self::should_noindex()) {
            $robots['noindex'] = true;
            $robots['follow'] = true;
            unset($robots['index']);
        }
        return $robots;
    }

    public static function head(): void
    {
        $description = self::current_description();
        $canonical = self::current_canonical();
        $title = self::current_title();
        if ($title === '') {
            $title = wp_get_document_title();
        }
        $image = self::current_image();
        $type = is_singular('product') ? 'product' : 'website';

        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
        }
        if ($canonical !== '' && !is_singular()) {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }

        echo '<meta property="og:locale" content="' . esc_attr(str_replace('-', '_', get_locale())) . '" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr($type) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        if ($description !== '') {
            echo '<meta property="og:description" content="' . esc_attr($description) . '" />' . "\n";
        }
        if ($canonical !== '') {
            echo '<meta property="og:url" content="' . esc_url($canonical) . '" />' . "\n";
        }
        if ($image !== '') {
            echo '<meta property="og:image" content="' . esc_url($image) . '" />' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
        if ($description !== '') {
            echo '<meta name="twitter:description" content="' . esc_attr($description) . '" />' . "\n";
        }
        if ($image !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($image) . '" />' . "\n";
        }
        $twitter = MegaO_Settings::get('twitter');
        if ($twitter !== '') {
            echo '<meta name="twitter:site" content="' . esc_attr($twitter) . '" />' . "\n";
        }
    }

    public static function current_title(): string
    {
        $settings = MegaO_Settings::all();
        $sitename = get_bloginfo('name');
        $sep = $settings['separator'];

        if (is_front_page()) {
            $custom = $settings['home_title'];
            return $custom !== '' ? $custom : MegaO_Settings::render_template('%%sitename%% %%sep%% %%excerpt%%', [
                'sitename' => $sitename,
                'sep' => $sep,
                'excerpt' => get_bloginfo('description'),
            ]);
        }

        if (is_singular('product')) {
            $post = get_queried_object();
            if (!$post instanceof WP_Post) {
                return '';
            }
            $custom = (string) get_post_meta($post->ID, '_megao_title', true);
            if ($custom !== '') {
                return $custom;
            }
            $product = function_exists('wc_get_product') ? wc_get_product($post->ID) : null;
            return MegaO_Settings::render_template($settings['product_title'], [
                'title' => get_the_title($post),
                'sitename' => $sitename,
                'sep' => $sep,
                'sku' => $product ? (string) $product->get_sku() : '',
                'price' => $product ? wp_strip_all_tags(wc_price($product->get_price())) : '',
                'excerpt' => self::product_excerpt($post),
            ]);
        }

        if (is_product_category()) {
            $term = get_queried_object();
            if (!$term instanceof WP_Term) {
                return '';
            }
            $custom = (string) get_term_meta($term->term_id, '_megao_title', true);
            if ($custom !== '') {
                return $custom;
            }
            return MegaO_Settings::render_template($settings['category_title'], [
                'title' => $term->name,
                'sitename' => $sitename,
                'sep' => $sep,
                'excerpt' => wp_strip_all_tags($term->description),
            ]);
        }

        if (is_singular()) {
            $post = get_queried_object();
            if (!$post instanceof WP_Post) {
                return '';
            }
            $custom = (string) get_post_meta($post->ID, '_megao_title', true);
            if ($custom !== '') {
                return $custom;
            }
            return MegaO_Settings::render_template($settings['page_title'], [
                'title' => get_the_title($post),
                'sitename' => $sitename,
                'sep' => $sep,
            ]);
        }

        return '';
    }

    public static function current_description(): string
    {
        $settings = MegaO_Settings::all();
        if (is_front_page()) {
            $custom = $settings['home_description'];
            $text = $custom !== '' ? $custom : get_bloginfo('description');
            return MegaO_Settings::clip($text, 160);
        }
        if (is_singular('product')) {
            $post = get_queried_object();
            if (!$post instanceof WP_Post) {
                return '';
            }
            $custom = (string) get_post_meta($post->ID, '_megao_description', true);
            if ($custom !== '') {
                return MegaO_Settings::clip($custom, 160);
            }
            $product = function_exists('wc_get_product') ? wc_get_product($post->ID) : null;
            $rendered = MegaO_Settings::render_template($settings['product_description'], [
                'title' => get_the_title($post),
                'sitename' => get_bloginfo('name'),
                'sep' => $settings['separator'],
                'excerpt' => self::product_excerpt($post),
                'sku' => $product ? (string) $product->get_sku() : '',
                'price' => $product ? wp_strip_all_tags(wc_price($product->get_price())) : '',
            ]);
            return MegaO_Settings::clip($rendered, 160);
        }
        if (is_product_category()) {
            $term = get_queried_object();
            if (!$term instanceof WP_Term) {
                return '';
            }
            $custom = (string) get_term_meta($term->term_id, '_megao_description', true);
            $text = $custom !== '' ? $custom : $term->description;
            if ($text === '') {
                $text = MegaO_Settings::render_template($settings['category_description'], [
                    'title' => $term->name,
                    'sitename' => get_bloginfo('name'),
                    'sep' => $settings['separator'],
                    'excerpt' => $term->name,
                ]);
            }
            return MegaO_Settings::clip($text, 160);
        }
        if (is_singular()) {
            $post = get_queried_object();
            if (!$post instanceof WP_Post) {
                return '';
            }
            $custom = (string) get_post_meta($post->ID, '_megao_description', true);
            $text = $custom !== '' ? $custom : ($post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content);
            return MegaO_Settings::clip($text, 160);
        }
        return '';
    }

    public static function current_canonical(): string
    {
        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof WP_Post) {
                $custom = (string) get_post_meta($post->ID, '_megao_canonical', true);
                if ($custom !== '') {
                    return $custom;
                }
                return (string) get_permalink($post);
            }
        }
        if (self::is_filtered_catalog()) {
            return self::clean_catalog_url();
        }
        return self::current_url();
    }

    public static function current_image(): string
    {
        if (is_singular('product')) {
            $post = get_queried_object();
            if ($post instanceof WP_Post) {
                $image_id = get_post_thumbnail_id($post);
                if ($image_id) {
                    $url = wp_get_attachment_image_url($image_id, 'full');
                    if (is_string($url) && $url !== '') {
                        return $url;
                    }
                }
            }
        }
        if (is_product_category()) {
            $term = get_queried_object();
            if ($term instanceof WP_Term) {
                $thumb = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
                if ($thumb) {
                    $url = wp_get_attachment_image_url($thumb, 'full');
                    if (is_string($url) && $url !== '') {
                        return $url;
                    }
                }
            }
        }
        $fallback = MegaO_Settings::get('default_image');
        if ($fallback !== '') {
            return $fallback;
        }
        return MegaO_Settings::get('org_logo');
    }

    public static function should_noindex(): bool
    {
        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof WP_Post && get_post_meta($post->ID, '_megao_noindex', true) === '1') {
                return true;
            }
            if ($post instanceof WP_Post && $post->post_type === 'product' && MegaO_Settings::enabled('noindex_oos') && function_exists('wc_get_product')) {
                $product = wc_get_product($post->ID);
                if ($product && !$product->is_in_stock()) {
                    return true;
                }
            }
        }
        if (MegaO_Settings::enabled('noindex_cart') && function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return true;
        }
        if (MegaO_Settings::enabled('noindex_search') && is_search()) {
            return true;
        }
        if (MegaO_Settings::enabled('noindex_tags') && is_product_tag()) {
            return true;
        }
        if (MegaO_Settings::enabled('noindex_filters') && self::is_filtered_catalog()) {
            return true;
        }
        return false;
    }

    public static function is_filtered_catalog(): bool
    {
        if (!function_exists('is_shop')) {
            return false;
        }
        if (!(is_shop() || is_product_category() || is_product_tag() || is_post_type_archive('product'))) {
            return false;
        }
        $keys = ['orderby', 'min_price', 'max_price', 'rating_filter', 'filter_', 'query_type_'];
        foreach (array_keys($_GET) as $key) {
            $key = (string) $key;
            foreach ($keys as $prefix) {
                if ($key === $prefix || strpos($key, $prefix) === 0) {
                    return true;
                }
            }
            if (strpos($key, 'pa_') === 0) {
                return true;
            }
        }
        return false;
    }

    public static function save_product(int $post_id): void
    {
        if (!isset($_POST['megao_seo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['megao_seo_nonce'])), 'megao_seo')) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        self::store_post_fields($post_id, $_POST);
    }

    public static function save_category(int $term_id): void
    {
        if (!current_user_can('manage_product_terms')) {
            return;
        }
        $title = isset($_POST['megao_title']) ? sanitize_text_field(wp_unslash($_POST['megao_title'])) : '';
        $description = isset($_POST['megao_description']) ? sanitize_textarea_field(wp_unslash($_POST['megao_description'])) : '';
        update_term_meta($term_id, '_megao_title', $title);
        update_term_meta($term_id, '_megao_description', $description);
    }

    public static function store_post_fields(int $post_id, array $source): void
    {
        $title = isset($source['megao_title']) ? sanitize_text_field(wp_unslash($source['megao_title'])) : '';
        $description = isset($source['megao_description']) ? sanitize_textarea_field(wp_unslash($source['megao_description'])) : '';
        $canonical = isset($source['megao_canonical']) ? esc_url_raw(wp_unslash($source['megao_canonical'])) : '';
        $focus = isset($source['megao_focus']) ? sanitize_text_field(wp_unslash($source['megao_focus'])) : '';
        update_post_meta($post_id, '_megao_title', $title);
        update_post_meta($post_id, '_megao_description', $description);
        update_post_meta($post_id, '_megao_canonical', $canonical);
        update_post_meta($post_id, '_megao_focus', $focus);
        update_post_meta($post_id, '_megao_noindex', !empty($source['megao_noindex']) ? '1' : '0');
    }

    private static function product_excerpt(WP_Post $post): string
    {
        if ($post->post_excerpt !== '') {
            return wp_strip_all_tags($post->post_excerpt);
        }
        return wp_strip_all_tags($post->post_content);
    }

    private static function current_url(): string
    {
        if (is_front_page()) {
            return home_url('/');
        }
        if (is_singular()) {
            return (string) get_permalink();
        }
        if (is_tax() || is_category() || is_tag()) {
            $term = get_queried_object();
            if ($term instanceof WP_Term) {
                $link = get_term_link($term);
                return is_wp_error($link) ? '' : $link;
            }
        }
        if (function_exists('is_shop') && is_shop()) {
            return (string) get_permalink(wc_get_page_id('shop'));
        }
        return '';
    }

    private static function clean_catalog_url(): string
    {
        $url = self::current_url();
        return $url !== '' ? $url : home_url('/');
    }

}
