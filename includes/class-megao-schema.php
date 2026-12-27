<?php
/**
 * Structured data that matches the visible WooCommerce product.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Schema
{
    public static function boot(): void
    {
        if (!MegaO_License::is_active() || !MegaO_Settings::enabled('enhance_schema')) {
            return;
        }
        add_filter('woocommerce_structured_data_product', [self::class, 'product'], 20, 2);
        if (MegaO_Settings::owns_head()) {
            add_action('wp_head', [self::class, 'graph'], 5);
        }
    }

    public static function product($markup, $product)
    {
        if (!is_array($markup) || !is_object($product) || !method_exists($product, 'get_id')) {
            return $markup;
        }
        $markup['@id'] = get_permalink($product->get_id()) . '#product';
        $markup['url'] = get_permalink($product->get_id());
        if (empty($markup['sku']) && $product->get_sku()) {
            $markup['sku'] = $product->get_sku();
        }
        $gtin = (string) get_post_meta($product->get_id(), '_megao_gtin', true);
        if ($gtin === '' && method_exists($product, 'get_global_unique_id')) {
            $gtin = (string) $product->get_global_unique_id();
        }
        if ($gtin !== '') {
            $markup['gtin'] = $gtin;
        }
        $brand = self::brand_name($product);
        if ($brand !== '') {
            $markup['brand'] = [
                '@type' => 'Brand',
                'name' => $brand,
            ];
        }
        $image = wp_get_attachment_image_url($product->get_image_id(), 'full');
        if (is_string($image) && $image !== '') {
            $markup['image'] = $image;
        }
        $description = (string) get_post_meta($product->get_id(), '_megao_description', true);
        if ($description === '') {
            $description = $product->get_short_description() !== '' ? $product->get_short_description() : $product->get_description();
        }
        $markup['description'] = MegaO_Settings::clip($description, 5000);

        $price = $product->get_price();
        $currency = get_woocommerce_currency();
        $availability = $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
        $markup['offers'] = [
            '@type' => 'Offer',
            'url' => get_permalink($product->get_id()),
            'priceCurrency' => $currency,
            'price' => $price === '' ? '0' : wc_format_decimal($price, wc_get_price_decimals()),
            'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => [
                '@id' => home_url('/#organization'),
            ],
        ];

        if ((int) $product->get_review_count() < 1) {
            unset($markup['aggregateRating'], $markup['review']);
        }

        return $markup;
    }

    public static function graph(): void
    {
        $graph = [];
        if (is_front_page()) {
            $graph[] = self::organization();
            $graph[] = self::website();
        }
        if (MegaO_Settings::enabled('breadcrumbs')) {
            $crumbs = self::breadcrumbs();
            if ($crumbs) {
                $graph[] = $crumbs;
            }
        }
        if (!$graph) {
            return;
        }
        $payload = [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
        echo '<script type="application/ld+json">' . wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
    }

    private static function organization(): array
    {
        $name = MegaO_Settings::get('org_name');
        if ($name === '') {
            $name = get_bloginfo('name');
        }
        $logo = MegaO_Settings::get('org_logo');
        $org = [
            '@type' => 'Organization',
            '@id' => home_url('/#organization'),
            'name' => $name,
            'url' => home_url('/'),
        ];
        $description = MegaO_Settings::get('org_description');
        if ($description !== '') {
            $org['description'] = $description;
        }
        if ($logo !== '' && strpos($logo, '%') === false) {
            $org['logo'] = [
                '@type' => 'ImageObject',
                'url' => $logo,
            ];
        }
        $phone = MegaO_Settings::get('phone');
        $email = MegaO_Settings::get('email');
        if ($phone !== '' || $email !== '') {
            $org['contactPoint'] = [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'telephone' => $phone,
                'email' => $email,
            ];
        }
        $address = MegaO_Settings::get('address');
        if ($address !== '') {
            $org['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
            ];
        }
        return $org;
    }

    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => home_url('/#website'),
            'name' => get_bloginfo('name'),
            'url' => home_url('/'),
            'publisher' => ['@id' => home_url('/#organization')],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => home_url('/?s={search_term_string}&post_type=product'),
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    private static function breadcrumbs(): ?array
    {
        $items = [];
        $items[] = ['name' => get_bloginfo('name'), 'url' => home_url('/')];
        if (is_singular('product')) {
            $product_id = get_queried_object_id();
            $terms = get_the_terms($product_id, 'product_cat');
            if (is_array($terms) && $terms) {
                $term = $terms[0];
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    $items[] = ['name' => $term->name, 'url' => $link];
                }
            }
            $items[] = ['name' => get_the_title($product_id), 'url' => get_permalink($product_id)];
        } elseif (is_product_category()) {
            $term = get_queried_object();
            if ($term instanceof WP_Term) {
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    $items[] = ['name' => $term->name, 'url' => $link];
                }
            }
        } else {
            return null;
        }
        $list = [];
        foreach ($items as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    private static function brand_name($product): string
    {
        $taxonomies = ['product_brand', 'pa_brand', 'pwb-brand'];
        foreach ($taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_the_terms($product->get_id(), $taxonomy);
            if (is_array($terms) && isset($terms[0]->name)) {
                return (string) $terms[0]->name;
            }
        }
        return '';
    }
}
