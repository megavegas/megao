<?php
/**
 * Conventional WordPress admin screens for the store manager.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_Admin
{
    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_action('admin_post_megao_save_settings', [self::class, 'save_settings']);
        add_action('admin_post_megao_run_audit', [self::class, 'run_audit']);
        add_action('admin_post_megao_fill_alt', [self::class, 'fill_alt']);
        add_action('admin_post_megao_save_redirect', [self::class, 'save_redirect']);
        add_action('admin_post_megao_delete_redirect', [self::class, 'delete_redirect']);
        add_action('admin_post_megao_save_product_seo', [self::class, 'save_product_seo']);
        add_action('add_meta_boxes', [self::class, 'metabox']);
        add_action('product_cat_edit_form_fields', [self::class, 'category_fields']);
        add_action('product_cat_add_form_fields', [self::class, 'category_fields_add']);
    }

    public static function menu(): void
    {
        add_menu_page(
            __('MegaO', 'megao'),
            __('MegaO', 'megao'),
            'manage_woocommerce',
            'megao',
            [self::class, 'screen_overview'],
            'dashicons-chart-area',
            56
        );
        $pages = [
            'megao-catalog' => __('Catalog', 'megao'),
            'megao-audit' => __('Health', 'megao'),
            'megao-redirects' => __('Redirects', 'megao'),
            'megao-settings' => __('Settings', 'megao'),
            'megao-license' => __('License', 'megao'),
        ];
        foreach ($pages as $slug => $label) {
            add_submenu_page('megao', $label, $label, 'manage_woocommerce', $slug, [self::class, 'route']);
        }
    }

    public static function route(): void
    {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'megao';
        $map = [
            'megao' => 'screen_overview',
            'megao-catalog' => 'screen_catalog',
            'megao-audit' => 'screen_audit',
            'megao-redirects' => 'screen_redirects',
            'megao-settings' => 'screen_settings',
            'megao-license' => 'screen_license',
        ];
        $method = $map[$page] ?? 'screen_overview';
        self::$method();
    }

    public static function assets(string $hook): void
    {
        if (strpos($hook, 'megao') === false && $hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }
        wp_enqueue_style('megao-admin', MEGAO_URL . 'assets/css/admin.css', [], MEGAO_VERSION);
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($page === 'megao-license') {
            wp_enqueue_script('megao-qrcode', MEGAO_URL . 'assets/js/qrcode.js', [], '1.0.0', true);
            wp_enqueue_script('megao-admin', MEGAO_URL . 'assets/js/admin.js', ['megao-qrcode'], MEGAO_VERSION, true);
            wp_localize_script('megao-admin', 'megaoAdmin', [
                'root' => esc_url_raw(rest_url('megao/v1')),
                'nonce' => wp_create_nonce('wp_rest'),
                'i18n' => [
                    'copy' => __('Copy', 'megao'),
                    'copied' => __('Copied', 'megao'),
                    'checking' => __('Checking the network…', 'megao'),
                    'renew' => __('Renew for another year', 'megao'),
                    'active' => __('Annual license is active.', 'megao'),
                    'until' => __('Paid until', 'megao'),
                    'amount' => __('Amount', 'megao'),
                    'address' => __('Address', 'megao'),
                    'txid' => __('Transaction id', 'megao'),
                    'check' => __('Check payment', 'megao'),
                ],
            ]);
        }
    }

    public static function screen_overview(): void
    {
        self::guard();
        $active = MegaO_License::is_active();
        $companion = MegaO_Settings::companion_plugin();
        $audit = MegaO_Audit::last();
        self::open(__('Store SEO', 'megao'), __('MegaO prints search data through WordPress theme hooks, so the active theme keeps its own layout.', 'megao'));
        echo '<div class="megao-grid">';
        self::card(__('License', 'megao'), $active ? __('Active for this year', 'megao') : __('Payment required', 'megao'), admin_url('admin.php?page=megao-license'));
        self::card(__('Output mode', 'megao'), $companion !== '' ? sprintf(__('Companion mode beside %s', 'megao'), $companion) : __('MegaO prints titles, social tags, and schema', 'megao'), admin_url('admin.php?page=megao-settings'));
        self::card(__('Open issues', 'megao'), isset($audit['issues']) ? (string) count($audit['issues']) : __('Run a health check', 'megao'), admin_url('admin.php?page=megao-audit'));
        echo '</div>';
        echo '<div class="megao-panel"><h2>' . esc_html__('What the engine covers', 'megao') . '</h2><ul class="megao-list">';
        $items = [
            __('Product, category, and page titles with a live search preview.', 'megao'),
            __('Canonical URLs for filtered and sorted catalog pages.', 'megao'),
            __('Product schema that repeats the visible price, currency, and stock.', 'megao'),
            __('Sitemaps for products, categories, pages, posts, and product images.', 'megao'),
            __('robots.txt rules for cart, checkout, search, and catalog filters.', 'megao'),
            __('llms.txt generated from the store name, contact details, and catalog.', 'megao'),
            __('A 301 redirect when a published product slug changes.', 'megao'),
            __('A catalog check for short descriptions, missing images, alt text, SKU, and duplicate titles.', 'megao'),
        ];
        foreach ($items as $item) {
            echo '<li>' . esc_html($item) . '</li>';
        }
        echo '</ul></div>';
        self::close();
    }

    public static function screen_catalog(): void
    {
        self::guard();
        self::require_license();
        $paged = max(1, (int) ($_GET['paged'] ?? 1));
        $query = new WP_Query([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => 20,
            'paged' => $paged,
        ]);
        self::open(__('Catalog', 'megao'), __('Edit the search title and description without changing the product name shoppers see.', 'megao'));
        echo '<table class="widefat megao-table"><thead><tr><th>' . esc_html__('Product', 'megao') . '</th><th>' . esc_html__('Search title', 'megao') . '</th><th>' . esc_html__('Description', 'megao') . '</th><th></th></tr></thead><tbody>';
        foreach ($query->posts as $post) {
            $title = (string) get_post_meta($post->ID, '_megao_title', true);
            $description = (string) get_post_meta($post->ID, '_megao_description', true);
            echo '<tr><td>' . esc_html(get_the_title($post)) . '</td><td>' . esc_html($title !== '' ? $title : '—') . '</td><td>' . esc_html($description !== '' ? MegaO_Settings::clip($description, 80) : '—') . '</td><td><a href="' . esc_url(get_edit_post_link($post->ID)) . '">' . esc_html__('Edit', 'megao') . '</a></td></tr>';
        }
        echo '</tbody></table>';
        $pages = (int) $query->max_num_pages;
        if ($pages > 1) {
            echo '<p class="megao-pager">';
            for ($i = 1; $i <= $pages; $i++) {
                echo '<a href="' . esc_url(admin_url('admin.php?page=megao-catalog&paged=' . $i)) . '">' . esc_html((string) $i) . '</a> ';
            }
            echo '</p>';
        }
        self::close();
    }

    public static function screen_audit(): void
    {
        self::guard();
        self::require_license();
        $report = MegaO_Audit::last();
        self::open(__('Catalog health', 'megao'), __('Checks the latest published products and lists fixes a manager can make.', 'megao'));
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="megao-actions">';
        wp_nonce_field('megao_audit');
        echo '<input type="hidden" name="action" value="megao_run_audit" />';
        submit_button(__('Run health check', 'megao'), 'primary', 'submit', false);
        echo '</form> ';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="megao-actions">';
        wp_nonce_field('megao_alt');
        echo '<input type="hidden" name="action" value="megao_fill_alt" />';
        submit_button(__('Fill empty image alt text', 'megao'), 'secondary', 'submit', false);
        echo '</form>';
        if (!empty($_GET['alt'])) {
            echo '<div class="notice notice-success"><p>' . esc_html(sprintf(__('Updated alt text on %d images.', 'megao'), (int) $_GET['alt'])) . '</p></div>';
        }
        if ($report) {
            echo '<p>' . esc_html(sprintf(__('Checked %1$d products. %2$d issues.', 'megao'), (int) $report['products'], count($report['issues']))) . '</p>';
            echo '<table class="widefat megao-table"><thead><tr><th>' . esc_html__('Product', 'megao') . '</th><th>' . esc_html__('Issue', 'megao') . '</th></tr></thead><tbody>';
            foreach ($report['issues'] as $issue) {
                echo '<tr><td><a href="' . esc_url((string) $issue['edit']) . '">' . esc_html((string) $issue['title']) . '</a></td><td>' . esc_html((string) $issue['message']) . '</td></tr>';
            }
            echo '</tbody></table>';
        }
        self::close();
    }

    public static function screen_redirects(): void
    {
        self::guard();
        self::open(__('Redirects', 'megao'), __('Saved redirects keep working if the annual license ends, so old product links still arrive.', 'megao'));
        if (MegaO_License::is_active()) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="megao-form">';
            wp_nonce_field('megao_redirect');
            echo '<input type="hidden" name="action" value="megao_save_redirect" />';
            echo '<label>' . esc_html__('Old path', 'megao') . '<input name="from" placeholder="/product/old-name" required /></label>';
            echo '<label>' . esc_html__('Destination URL', 'megao') . '<input name="to" type="url" required /></label>';
            submit_button(__('Save redirect', 'megao'));
            echo '</form>';
        }
        echo '<table class="widefat megao-table"><thead><tr><th>' . esc_html__('From', 'megao') . '</th><th>' . esc_html__('To', 'megao') . '</th><th></th></tr></thead><tbody>';
        foreach (MegaO_Redirects::all() as $from => $row) {
            echo '<tr><td>' . esc_html((string) $from) . '</td><td>' . esc_html((string) $row['to']) . '</td><td>';
            if (MegaO_License::is_active()) {
                echo '<a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=megao_delete_redirect&from=' . rawurlencode((string) $from)), 'megao_delete_redirect')) . '">' . esc_html__('Remove', 'megao') . '</a>';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        self::close();
    }

    public static function screen_settings(): void
    {
        self::guard();
        self::require_license();
        $s = MegaO_Settings::all();
        self::open(__('Settings', 'megao'), __('Templates use %%title%%, %%sitename%%, %%sep%%, %%excerpt%%, %%sku%%, and %%price%%.', 'megao'));
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="megao-form">';
        wp_nonce_field('megao_settings');
        echo '<input type="hidden" name="action" value="megao_save_settings" />';
        self::field('home_title', __('Home title', 'megao'), $s['home_title']);
        self::area('home_description', __('Home description', 'megao'), $s['home_description']);
        self::field('separator', __('Title separator', 'megao'), $s['separator']);
        self::field('product_title', __('Product title template', 'megao'), $s['product_title']);
        self::field('product_description', __('Product description template', 'megao'), $s['product_description']);
        self::field('category_title', __('Category title template', 'megao'), $s['category_title']);
        self::field('org_name', __('Organization name', 'megao'), $s['org_name']);
        self::area('org_description', __('Organization description', 'megao'), $s['org_description']);
        self::field('org_logo', __('Logo URL', 'megao'), $s['org_logo']);
        self::field('default_image', __('Default social image URL', 'megao'), $s['default_image']);
        self::field('phone', __('Support phone', 'megao'), $s['phone']);
        self::field('email', __('Support email', 'megao'), $s['email']);
        self::field('address', __('Store address', 'megao'), $s['address']);
        self::field('twitter', __('Twitter username', 'megao'), $s['twitter']);
        self::area('llms_summary', __('Summary for llms.txt', 'megao'), $s['llms_summary']);
        self::check('noindex_cart', __('Keep cart, checkout, and account out of the index', 'megao'), $s['noindex_cart']);
        self::check('noindex_filters', __('Keep filtered and sorted catalog URLs out of the index', 'megao'), $s['noindex_filters']);
        self::check('noindex_search', __('Keep search results out of the index', 'megao'), $s['noindex_search']);
        self::check('noindex_tags', __('Keep product tags out of the index', 'megao'), $s['noindex_tags']);
        self::check('noindex_oos', __('Keep out-of-stock products out of the index', 'megao'), $s['noindex_oos']);
        self::check('breadcrumbs', __('Add breadcrumb structured data on product pages', 'megao'), $s['breadcrumbs']);
        self::check('enhance_schema', __('Match product schema to the visible price and stock', 'megao'), $s['enhance_schema']);
        self::check('sitemap', __('Publish MegaO sitemaps', 'megao'), $s['sitemap']);
        self::check('llms', __('Publish llms.txt', 'megao'), $s['llms']);
        echo '<label>' . esc_html__('AI crawlers', 'megao') . '<select name="ai_crawlers">';
        echo '<option value="allow"' . selected($s['ai_crawlers'], 'allow', false) . '>' . esc_html__('Allow search and training crawlers', 'megao') . '</option>';
        echo '<option value="block_training"' . selected($s['ai_crawlers'], 'block_training', false) . '>' . esc_html__('Block training crawlers and allow search crawlers', 'megao') . '</option>';
        echo '</select></label>';
        submit_button(__('Save settings', 'megao'));
        echo '</form>';
        self::close();
    }

    public static function screen_license(): void
    {
        self::guard();
        self::open(__('Annual license', 'megao'), __('The store SEO engine is 100 USD per year. Pay with USDT on Tron or DOGE on BNB Smart Chain.', 'megao'));
        echo '<div id="megao-license" class="megao-license" data-state="loading"><p>' . esc_html__('Loading payment details…', 'megao') . '</p></div>';
        self::close();
    }

    public static function metabox(): void
    {
        add_meta_box('megao-seo', __('MegaO search appearance', 'megao'), [self::class, 'render_metabox'], 'product', 'normal', 'high');
    }

    public static function render_metabox(WP_Post $post): void
    {
        wp_nonce_field('megao_seo', 'megao_seo_nonce');
        $title = (string) get_post_meta($post->ID, '_megao_title', true);
        $description = (string) get_post_meta($post->ID, '_megao_description', true);
        $canonical = (string) get_post_meta($post->ID, '_megao_canonical', true);
        $focus = (string) get_post_meta($post->ID, '_megao_focus', true);
        $noindex = (string) get_post_meta($post->ID, '_megao_noindex', true);
        $preview_title = $title !== '' ? $title : get_the_title($post);
        $preview_desc = $description !== '' ? $description : wp_strip_all_tags($post->post_excerpt);
        echo '<div class="megao-snippet"><strong>' . esc_html($preview_title) . '</strong><span>' . esc_html(get_permalink($post)) . '</span><p>' . esc_html(MegaO_Settings::clip($preview_desc, 160)) . '</p></div>';
        echo '<p><label>' . esc_html__('Search title', 'megao') . '<input class="widefat" name="megao_title" value="' . esc_attr($title) . '" /></label></p>';
        echo '<p><label>' . esc_html__('Search description', 'megao') . '<textarea class="widefat" name="megao_description" rows="3">' . esc_textarea($description) . '</textarea></label></p>';
        echo '<p><label>' . esc_html__('Focus phrase', 'megao') . '<input class="widefat" name="megao_focus" value="' . esc_attr($focus) . '" /></label></p>';
        echo '<p><label>' . esc_html__('Canonical URL', 'megao') . '<input class="widefat" name="megao_canonical" value="' . esc_attr($canonical) . '" /></label></p>';
        echo '<p><label><input type="checkbox" name="megao_noindex" value="1"' . checked($noindex, '1', false) . ' /> ' . esc_html__('Hide this product from search indexes', 'megao') . '</label></p>';
        if (!MegaO_License::is_active()) {
            echo '<p>' . esc_html__('These fields are saved, and the storefront uses them after the annual license is active.', 'megao') . '</p>';
        }
    }

    public static function category_fields($term): void
    {
        $title = $term instanceof WP_Term ? (string) get_term_meta($term->term_id, '_megao_title', true) : '';
        $description = $term instanceof WP_Term ? (string) get_term_meta($term->term_id, '_megao_description', true) : '';
        echo '<tr class="form-field"><th><label for="megao_title">' . esc_html__('Search title', 'megao') . '</label></th><td><input name="megao_title" id="megao_title" value="' . esc_attr($title) . '" /></td></tr>';
        echo '<tr class="form-field"><th><label for="megao_description">' . esc_html__('Search description', 'megao') . '</label></th><td><textarea name="megao_description" id="megao_description" rows="3">' . esc_textarea($description) . '</textarea></td></tr>';
    }

    public static function category_fields_add(): void
    {
        echo '<div class="form-field"><label for="megao_title">' . esc_html__('Search title', 'megao') . '</label><input name="megao_title" id="megao_title" /></div>';
        echo '<div class="form-field"><label for="megao_description">' . esc_html__('Search description', 'megao') . '</label><textarea name="megao_description" id="megao_description" rows="3"></textarea></div>';
    }

    public static function save_settings(): void
    {
        self::guard_post('megao_settings');
        MegaO_Settings::save(wp_unslash($_POST));
        wp_safe_redirect(admin_url('admin.php?page=megao-settings&saved=1'));
        exit;
    }

    public static function run_audit(): void
    {
        self::guard_post('megao_audit');
        MegaO_Audit::run();
        wp_safe_redirect(admin_url('admin.php?page=megao-audit'));
        exit;
    }

    public static function fill_alt(): void
    {
        self::guard_post('megao_alt');
        $count = MegaO_Audit::fill_missing_alt();
        wp_safe_redirect(admin_url('admin.php?page=megao-audit&alt=' . $count));
        exit;
    }

    public static function save_redirect(): void
    {
        self::guard_post('megao_redirect');
        MegaO_Redirects::add((string) ($_POST['from'] ?? ''), (string) ($_POST['to'] ?? ''), 301);
        wp_safe_redirect(admin_url('admin.php?page=megao-redirects'));
        exit;
    }

    public static function delete_redirect(): void
    {
        if (!current_user_can('manage_woocommerce') || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? '')), 'megao_delete_redirect')) {
            wp_die(esc_html__('You cannot change redirects.', 'megao'));
        }
        MegaO_Redirects::remove((string) ($_GET['from'] ?? ''));
        wp_safe_redirect(admin_url('admin.php?page=megao-redirects'));
        exit;
    }

    public static function save_product_seo(): void
    {
        wp_safe_redirect(admin_url('admin.php?page=megao-catalog'));
        exit;
    }

    private static function require_license(): void
    {
        if (MegaO_License::is_active()) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . esc_html__('Activate the annual license to use this screen.', 'megao') . ' <a href="' . esc_url(admin_url('admin.php?page=megao-license')) . '">' . esc_html__('Open license', 'megao') . '</a></p></div>';
    }

    private static function guard(): void
    {
        if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
            wp_die(esc_html__('You cannot manage MegaO.', 'megao'));
        }
    }

    private static function guard_post(string $action): void
    {
        self::guard();
        if (!MegaO_License::is_active() && $action !== 'megao_redirect') {
            wp_die(esc_html__('Activate the annual license first.', 'megao'));
        }
        check_admin_referer($action);
    }

    private static function open(string $title, string $lead): void
    {
        echo '<div class="wrap megao-wrap"><h1>' . esc_html($title) . '</h1><p class="megao-lead">' . esc_html($lead) . '</p>';
    }

    private static function close(): void
    {
        echo '</div>';
    }

    private static function card(string $label, string $value, string $url): void
    {
        echo '<a class="megao-card" href="' . esc_url($url) . '"><span>' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong></a>';
    }

    private static function field(string $name, string $label, string $value): void
    {
        echo '<label>' . esc_html($label) . '<input name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" /></label>';
    }

    private static function area(string $name, string $label, string $value): void
    {
        echo '<label>' . esc_html($label) . '<textarea name="' . esc_attr($name) . '" rows="3">' . esc_textarea($value) . '</textarea></label>';
    }

    private static function check(string $name, string $label, string $value): void
    {
        echo '<label class="megao-check"><input type="checkbox" name="' . esc_attr($name) . '" value="1"' . checked($value, '1', false) . ' /> ' . esc_html($label) . '</label>';
    }
}
