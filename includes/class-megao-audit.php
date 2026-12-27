<?php
/**
 * Catalog health checks a store manager can act on.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Audit
{
    public const OPTION = 'megao_audit';

    public static function last(): array
    {
        $stored = get_option(self::OPTION, []);
        return is_array($stored) ? $stored : [];
    }

    public static function run(): array
    {
        $ids = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 300,
            'fields' => 'ids',
        ]);
        $issues = [];
        $titles = [];
        foreach ($ids as $id) {
            $product = function_exists('wc_get_product') ? wc_get_product($id) : null;
            $title = (string) get_post_meta($id, '_megao_title', true);
            if ($title === '') {
                $title = get_the_title($id);
            }
            $description = (string) get_post_meta($id, '_megao_description', true);
            if ($description === '' && $product) {
                $description = $product->get_short_description() !== '' ? $product->get_short_description() : $product->get_description();
            }
            $key = strtolower($title);
            $titles[$key][] = $id;
            if (MegaO_Settings::length($title) < 15) {
                $issues[] = self::issue($id, 'short_title', __('The search title is shorter than 15 characters.', 'megao'));
            }
            if (MegaO_Settings::length(wp_strip_all_tags($description)) < 50) {
                $issues[] = self::issue($id, 'short_description', __('The search description is shorter than 50 characters.', 'megao'));
            }
            if (!has_post_thumbnail($id)) {
                $issues[] = self::issue($id, 'missing_image', __('The product has no featured image.', 'megao'));
            } else {
                $alt = (string) get_post_meta((int) get_post_thumbnail_id($id), '_wp_attachment_image_alt', true);
                if ($alt === '') {
                    $issues[] = self::issue($id, 'missing_alt', __('The featured image has no alt text.', 'megao'));
                }
            }
            if ($product && $product->get_sku() === '') {
                $issues[] = self::issue($id, 'missing_sku', __('The product has no SKU.', 'megao'));
            }
            if ($product && $product->get_price() === '') {
                $issues[] = self::issue($id, 'missing_price', __('The product has no price.', 'megao'));
            }
        }
        foreach ($titles as $group) {
            if (count($group) < 2) {
                continue;
            }
            foreach ($group as $id) {
                $issues[] = self::issue($id, 'duplicate_title', __('Another product uses the same search title.', 'megao'));
            }
        }
        $report = [
            'checked_at' => time(),
            'products' => count($ids),
            'issues' => $issues,
        ];
        update_option(self::OPTION, $report, false);
        return $report;
    }

    public static function fill_missing_alt(): int
    {
        $ids = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 300,
            'fields' => 'ids',
        ]);
        $updated = 0;
        foreach ($ids as $id) {
            $thumb = (int) get_post_thumbnail_id($id);
            if ($thumb < 1) {
                continue;
            }
            $alt = (string) get_post_meta($thumb, '_wp_attachment_image_alt', true);
            if ($alt !== '') {
                continue;
            }
            update_post_meta($thumb, '_wp_attachment_image_alt', get_the_title($id));
            $updated++;
        }
        return $updated;
    }

    private static function issue(int $id, string $code, string $message): array
    {
        return [
            'id' => $id,
            'title' => get_the_title($id),
            'edit' => get_edit_post_link($id, 'raw'),
            'code' => $code,
            'message' => $message,
        ];
    }
}
