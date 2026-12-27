<?php
/**
 * Saved redirects. Existing redirects keep working after the annual license ends.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Redirects
{
    public const OPTION = 'megao_redirects';

    public static function boot(): void
    {
        add_action('template_redirect', [self::class, 'maybe_redirect'], 1);
        add_action('post_updated', [self::class, 'product_slug_changed'], 10, 3);
        add_action('edit_terms', [self::class, 'remember_term_slug'], 10, 2);
        add_action('edited_term', [self::class, 'term_slug_changed'], 10, 3);
    }

    public static function all(): array
    {
        $rows = get_option(self::OPTION, []);
        return is_array($rows) ? $rows : [];
    }

    public static function add(string $from, string $to, int $code = 301): bool
    {
        $from = self::normalize_path($from);
        $to = esc_url_raw($to);
        if ($from === '' || $to === '' || !in_array($code, [301, 302], true)) {
            return false;
        }
        $rows = self::all();
        $rows[$from] = [
            'to' => $to,
            'code' => $code,
            'created' => time(),
        ];
        if (count($rows) > 500) {
            $rows = array_slice($rows, -500, null, true);
        }
        update_option(self::OPTION, $rows, false);
        return true;
    }

    public static function remove(string $from): void
    {
        $rows = self::all();
        unset($rows[self::normalize_path($from)]);
        update_option(self::OPTION, $rows, false);
    }

    public static function maybe_redirect(): void
    {
        if (is_admin()) {
            return;
        }
        $path = self::normalize_path((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
        $rows = self::all();
        if ($path === '' || !isset($rows[$path])) {
            return;
        }
        $target = (string) $rows[$path]['to'];
        $code = (int) $rows[$path]['code'];
        if ($target === '') {
            return;
        }
        wp_redirect($target, $code === 302 ? 302 : 301);
        exit;
    }

    public static function product_slug_changed(int $post_id, $after, $before): void
    {
        if (!MegaO_License::is_active()) {
            return;
        }
        if (!$after instanceof WP_Post || !$before instanceof WP_Post) {
            return;
        }
        if ($after->post_type !== 'product' || $after->post_status !== 'publish') {
            return;
        }
        if ($before->post_name === '' || $before->post_name === $after->post_name) {
            return;
        }
        $old = get_permalink($post_id);
        $new = get_permalink($post_id);
        if (!is_string($old) || !is_string($new)) {
            return;
        }
        $old_path = str_replace('/' . $after->post_name, '/' . $before->post_name, (string) wp_parse_url($new, PHP_URL_PATH));
        self::add($old_path, $new, 301);
    }

    public static function remember_term_slug(int $term_id, string $taxonomy): void
    {
        if ($taxonomy !== 'product_cat') {
            return;
        }
        $term = get_term($term_id, $taxonomy);
        if ($term instanceof WP_Term) {
            update_term_meta($term_id, '_megao_previous_slug', $term->slug);
        }
    }

    public static function term_slug_changed(int $term_id, int $tt_id, string $taxonomy): void
    {
        if (!MegaO_License::is_active() || $taxonomy !== 'product_cat') {
            return;
        }
        $term = get_term($term_id, $taxonomy);
        if (!$term instanceof WP_Term) {
            return;
        }
        $previous = (string) get_term_meta($term_id, '_megao_previous_slug', true);
        if ($previous !== '' && $previous !== $term->slug) {
            $link = get_term_link($term);
            if (!is_wp_error($link)) {
                $old = str_replace('/' . $term->slug, '/' . $previous, (string) wp_parse_url($link, PHP_URL_PATH));
                self::add($old, $link, 301);
            }
        }
        update_term_meta($term_id, '_megao_previous_slug', $term->slug);
    }

    public static function normalize_path(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $path = untrailingslashit($path);
        return $path === '' ? '/' : strtolower($path);
    }
}
