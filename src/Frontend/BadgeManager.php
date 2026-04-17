<?php
namespace Zamzam\ProductBadge\Frontend;

use Zamzam\ProductBadge\Core\Settings;

if (! defined('ABSPATH')) {
    exit;
}

final class BadgeManager
{
    private Settings $settings;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;

        add_action('wp', function () {

            $settings = $this->settings->getAll();

            if (
                ($settings['enabled'] ?? 'no') === 'yes' &&
                ($settings['hide_theme_badges'] ?? 'no') === 'yes'
            ) {

                // WooCommerce default
                remove_action(
                    'woocommerce_before_single_product_summary',
                    'woocommerce_show_product_sale_flash',
                    10
                );

                // Astra
                if (class_exists('Astra_Woocommerce')) {
                    remove_action(
                        'woocommerce_before_single_product_summary',
                        [\Astra_Woocommerce::get_instance(), 'woocommerce_show_product_sale_flash'],
                        10
                    );
                }
            }
        });

        add_filter('woocommerce_sale_flash', function ($html, $post, $product) {

            $settings = $this->settings->getAll();

            if (
                ($settings['enabled'] ?? 'no') === 'yes' &&
                ($settings['hide_theme_badges'] ?? 'no') === 'yes'
            ) {
                return '';
            }

            return $html;

        }, 999, 3);
    }

    public function boot(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('woocommerce_before_shop_loop_item_title', [$this, 'renderShopBadges'], 1);
        add_action('woocommerce_before_single_product_summary', [$this, 'renderSingleBadges'], 1);
        add_filter('woocommerce_sale_flash', [$this, 'maybeHideThemeBadge'], 10, 3);
        add_filter('post_class', [$this, 'addProductCardClass'], 10, 3);
        add_filter('body_class', [$this, 'addBodyClass']);

        add_filter('astra_addon_shop_cards_buttons_html', [$this, 'handleAstraBadge'], 99);
    }

    public function enqueueAssets(): void
    {
        if (! is_woocommerce() && ! is_product_taxonomy() && ! is_shop() && ! is_product()) {
            return;
        }

        wp_enqueue_style(
            'zzpb-frontend',
            ZZPB_URL . 'assets/frontend.css',
            [],
            ZZPB_VERSION
        );
    }

    public function renderShopBadges(): void
    {
        global $product;

        if (! $product instanceof \WC_Product) {
            return;
        }

        echo wp_kses_post($this->getBadgeMarkup($product, 'shop'));
    }

    public function renderSingleBadges(): void
    {
        global $product;

        if (! $product instanceof \WC_Product) {
            return;
        }

        echo wp_kses_post($this->getBadgeMarkup($product, 'product'));
    }

    public function maybeHideThemeBadge(string $html, $post, $product): string
    {
        $settings = $this->settings->getAll();

        if (($settings['enabled'] ?? 'no') !== 'yes' || ($settings['hide_theme_badges'] ?? 'no') !== 'yes') {
            return $html;
        }

        $resolvedProduct = $product instanceof \WC_Product ? $product : wc_get_product($post instanceof \WP_Post ? $post->ID : 0);
        if (! $resolvedProduct instanceof \WC_Product) {
            return $html;
        }

        if (($settings['hide_theme_badges_applicable'] ?? 'all_products') === 'products_with_custom_badges' && ! $this->settings->hasCustomBadgesEnabled($resolvedProduct->get_id())) {
            return $html;
        }

        return '';
    }

    public function addProductCardClass(array $classes, array $class, int $postId): array
    {
        if (get_post_type($postId) === 'product') {
            $classes[] = 'zzpb-product-card';

            if ($this->shouldHideThemeBadgesForProduct($postId)) {
                $classes[] = 'zzpb-hide-theme-badges';
            }
        }

        return $classes;
    }

    public function addBodyClass(array $classes): array
    {
        $classes[] = 'zzpb-badges-active';

        if (is_product()) {
            $productId = get_the_ID();

            if ($productId && $this->shouldHideThemeBadgesForProduct((int) $productId)) {
                $classes[] = 'zzpb-hide-theme-badges';
            }
        }

        return $classes;
    }

    public function handleAstraBadge($html)
    {
        global $product;

        if (!$product instanceof \WC_Product) {
            return $html;
        }

        if ($this->shouldHideThemeBadgesForProduct($product->get_id())) {
            return '';
        }

        return $html;
    }

    private function getBadgeMarkup(\WC_Product $product, string $context): string
    {
        $settings = $this->settings->getAll();

        if (($settings['enabled'] ?? 'no') !== 'yes') {
            return '';
        }

        $badges = $this->getResolvedBadges($product);
        if (empty($badges)) {
            return '';
        }

        $positionKey = $context === 'product' ? 'product_page_image_position' : 'shop_page_image_position';
        $position    = (string) ($settings[$positionKey] ?? 'top-left');
        $groupDisplay = 'horizontal';

        foreach ($badges as $badge) {
            if (($badge['group_display'] ?? 'horizontal') === 'vertical') {
                $groupDisplay = 'vertical';
                break;
            }
        }

        $classes = [
            'zzpb-badge-group',
            'zzpb-badge-group--' . sanitize_html_class($position),
            'zzpb-badge-group--' . sanitize_html_class($groupDisplay),
            'zzpb-badge-group--' . sanitize_html_class($context),
        ];

        $markup = '<div class="' . esc_attr(implode(' ', $classes)) . '" style="--zzpb-gap:' . esc_attr((string) absint($settings['group_badge_gap'] ?? 8)) . 'px;">';

        foreach ($badges as $badge) {
            $markup .= $this->renderSingleBadge($badge);
        }

        $markup .= '</div>';

        return (string) apply_filters('zzpb_badge_group_markup', $markup, $badges, $product, $context, $settings);
    }

    private function getResolvedBadges(\WC_Product $product): array
    {
        $resolved = [];

        foreach ($this->settings->getAll()['badges'] as $badge) {
            if (! $this->settings->badgeAppliesToProduct($badge, $product->get_id())) {
                continue;
            }

            if (! $this->passesCondition($badge, $product)) {
                continue;
            }

            $resolved[] = $this->resolveBadgeData($badge, $product);
        }

        return array_values(array_filter($resolved));
    }

    private function passesCondition(array $badge, \WC_Product $product): bool
    {
        $condition = (string) ($badge['dynamic_condition'] ?? 'sale');

        switch ($condition) {
            case 'sale':
                $result = $product->is_on_sale();
                break;

            case 'featured':
                $result = $product->is_featured();
                break;

            case 'out_of_stock':
                $result = ! $product->is_in_stock();
                break;

            case 'best_selling':
                $result = (int) $product->get_total_sales() > 0;
                break;

            case 'new_arrival':
                $created = $product->get_date_created();
                $result  = $created instanceof \WC_DateTime && $created->getTimestamp() >= strtotime('-30 days');
                break;

            case 'pre_order':
                $result = (bool) apply_filters('zzpb_is_pre_order_product', false, $product, $badge);
                break;

            default:
                $result = (bool) apply_filters('zzpb_unknown_badge_condition_result', false, $condition, $product, $badge);
                break;
        }

        return (bool) apply_filters('zzpb_badge_condition_result', $result, $condition, $product, $badge);
    }

    private function resolveBadgeData(array $badge, \WC_Product $product): array
    {
        $badgeText = (string) ($badge['badge_text'] ?? '');

        if (($badge['show_percentage'] ?? 'no') === 'yes') {
            $percentage = $this->getSalePercentage($product);
            if ($percentage !== null) {
                $badgeText = $percentage . '%';
            }
        }

        if ($badgeText === '') {
            $badgeText = ucfirst(str_replace('_', ' ', (string) ($badge['dynamic_condition'] ?? 'badge')));
        }

        $resolved = [
            'label'            => $badgeText,
            'preset'           => (string) ($badge['text_badge_preset'] ?? 'preset-1'),
            'text_color'       => (string) ($badge['text_color'] ?? '#ffffff'),
            'background_color' => (string) ($badge['background_color'] ?? '#0f172a'),
        ];

        return (array) apply_filters('zzpb_resolved_badge_data', array_merge($badge, $resolved), $product, $this->settings);
    }

    private function renderSingleBadge(array $badge): string
    {
        $classes = [
            'zzpb-badge',
            'zzpb-badge--' . sanitize_html_class((string) ($badge['text_badge_preset'] ?? 'preset-1')),
        ];

        $style = sprintf(
            '--zzpb-text-color:%1$s;--zzpb-bg-color:%2$s;',
            esc_attr((string) ($badge['text_color'] ?? '#ffffff')),
            esc_attr((string) ($badge['background_color'] ?? '#0f172a'))
        );

        $markup  = '<span class="' . esc_attr(implode(' ', $classes)) . '" style="' . $style . '">';
        $markup .= esc_html((string) ($badge['label'] ?? 'Badge'));
        $markup .= '</span>';

        return (string) apply_filters('zzpb_single_badge_markup', $markup, $badge);
    }

    private function getSalePercentage(\WC_Product $product): ?int
    {
        $regularPrice = (float) $product->get_regular_price();
        $salePrice    = (float) $product->get_sale_price();

        if ($regularPrice <= 0 || $salePrice <= 0 || $salePrice >= $regularPrice) {
            return null;
        }

        return max(1, (int) round((($regularPrice - $salePrice) / $regularPrice) * 100));
    }

    private function shouldHideThemeBadgesForProduct(int $productId): bool
    {
        $settings = $this->settings->getAll();

        if (($settings['enabled'] ?? 'no') !== 'yes' || ($settings['hide_theme_badges'] ?? 'no') !== 'yes') {
            return false;
        }

        if (($settings['hide_theme_badges_applicable'] ?? 'all_products') === 'products_with_custom_badges') {
            return $this->settings->hasCustomBadgesEnabled($productId);
        }

        return true;
    }
}
