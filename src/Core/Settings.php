<?php
namespace Zamzam\ProductBadge\Core;

if (! defined('ABSPATH')) {
    exit;
}

final class Settings
{
    public const OPTION_KEY = 'zzpb_settings';

    public function getAll(): array
    {
        return wp_parse_args(get_option(self::OPTION_KEY, []), $this->defaults());
    }

    public function defaults(): array
    {
        return [
            'enabled'                      => 'yes',
            'hide_theme_badges'            => 'no',
            'hide_theme_badges_applicable' => 'all_products',
            'group_badge_gap'              => 8,
            'shop_page_group_position'     => 'floating_above_image',
            'shop_page_image_position'     => 'top-left',
            'product_page_group_position'  => 'floating_above_image',
            'product_page_image_position'  => 'top-left',
            'badges'                       => [],
        ];
    }

    public function isProEnabled(): bool
    {
        return (bool) apply_filters('zzpb_is_pro_active', false);
    }

    public function badgeTypeOptions(): array
    {
        $options = [
            'dynamic' => __('Dynamic', 'zamzam-product-badge'),
            'custom'  => __('Custom', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_badge_type_options', $options, $this->isProEnabled());
    }

    public function badgeApplicableProduct(): array
    {
        $options = [
            'all_products' => __('All Products', 'zamzam-product-badge'),
            'products_with_custom_badges'  => __('Products With Custom Badges', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_badge_applicable_product_options', $options, $this->isProEnabled());
    }

    public function displayAsOptions(): array
    {
        $options = [
            'text'  => __('Text', 'zamzam-product-badge'),
            'image' => __('Image', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_display_as_options', $options, $this->isProEnabled());
    }

    public function applicableForOptions(): array
    {
        $options = [
            'all_products' => __('All Products', 'zamzam-product-badge'),
            'products'     => __('Products', 'zamzam-product-badge'),
            'categories'   => __('Categories', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_applicable_for_options', $options, $this->isProEnabled());
    }

    public function groupDisplayOptions(): array
    {
        $options = [
            'horizontal' => __('Horizontal', 'zamzam-product-badge'),
            'vertical'   => __('Vertical', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_group_display_options', $options, $this->isProEnabled());
    }

    public function groupPositionOptions(): array
    {
        $options = [
            'floating_above_image' => __('Floating Above Image', 'zamzam-product-badge'),
            'custom'               => __('Custom Position', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_group_position_options', $options, $this->isProEnabled());
    }

    public function cornerPositionOptions(): array
    {
        $options = [
            'top-left'     => __('Top Left', 'zamzam-product-badge'),
            'top-right'    => __('Top Right', 'zamzam-product-badge'),
            'bottom-left'  => __('Bottom Left', 'zamzam-product-badge'),
            'bottom-right' => __('Bottom Right', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_corner_position_options', $options);
    }

    public function textPresetOptions(): array
    {
        $options = [
            'preset-1' => __('Preset 1', 'zamzam-product-badge'),
            'preset-2' => __('Preset 2', 'zamzam-product-badge'),
            'preset-3' => __('Preset 3', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_text_preset_options', $options);
    }

    public function dynamicConditions(): array
    {
        $conditions = [
            'sale'         => __('Products On Sale', 'zamzam-product-badge'),
            'featured'     => __('Featured Products', 'zamzam-product-badge'),
            'out_of_stock' => __('Out Of Stock Products', 'zamzam-product-badge'),
            'best_selling' => __('Best Selling Products', 'zamzam-product-badge'),
            'pre_order'    => __('Pre-order Products', 'zamzam-product-badge'),
            'new_arrival'  => __('New Arrival Products', 'zamzam-product-badge'),
        ];

        return (array) apply_filters('zzpb_dynamic_conditions', $conditions, $this->isProEnabled());
    }

    public function badgeDefaults(): array
    {
        return [
            'id'                => '',
            'badge_name'        => '',
            'badge_type'        => 'dynamic',
            'dynamic_condition' => 'sale',
            'show_badge_as'     => 'text',
            'text_badge_preset' => 'preset-1',
            'badge_text'        => __('New', 'zamzam-product-badge'),
            'show_percentage'   => 'no',
            'applicable_for'    => 'all_products',
            'applicable_ids'    => [],
            'exclude_ids'       => [],
            'text_color'        => '#ffffff',
            'background_color'  => '#0f172a',
            'group_display'     => 'horizontal',
        ];
    }

    public function sanitize(array $input): array
    {
        $defaults          = $this->defaults();
        $proEnabled        = $this->isProEnabled();
        $settings          = [];
        $settings['enabled']           = (! empty($input['enabled']) && $input['enabled'] === 'yes') ? 'yes' : 'no';
        $settings['hide_theme_badges'] = (! empty($input['hide_theme_badges']) && $input['hide_theme_badges'] === 'yes') ? 'yes' : 'no';

        $hideApplicable = isset($input['hide_theme_badges_applicable']) ? sanitize_key((string) $input['hide_theme_badges_applicable']) : $defaults['hide_theme_badges_applicable'];
        $settings['hide_theme_badges_applicable'] = in_array($hideApplicable, ['all_products', 'products_with_custom_badges'], true)
            ? $hideApplicable
            : $defaults['hide_theme_badges_applicable'];

        $settings['group_badge_gap'] = max(0, min(40, absint($input['group_badge_gap'] ?? $defaults['group_badge_gap'])));

        $settings['shop_page_group_position'] = $this->sanitizeGroupPosition($input['shop_page_group_position'] ?? $defaults['shop_page_group_position'], $proEnabled);
        $settings['shop_page_image_position'] = $this->sanitizeCornerPosition($input['shop_page_image_position'] ?? $defaults['shop_page_image_position']);
        $settings['product_page_group_position'] = $this->sanitizeGroupPosition($input['product_page_group_position'] ?? $defaults['product_page_group_position'], $proEnabled);
        $settings['product_page_image_position'] = $this->sanitizeCornerPosition($input['product_page_image_position'] ?? $defaults['product_page_image_position']);

        $badges = isset($input['badges']) && is_array($input['badges']) ? $input['badges'] : [];
        $settings['badges'] = $this->sanitizeBadges($badges, $proEnabled);

        return (array) apply_filters('zzpb_sanitized_settings', wp_parse_args($settings, $defaults), $input, $proEnabled, $this);
    }

    public function hasCustomBadgesEnabled(int $productId): bool
    {
        foreach ($this->getAll()['badges'] as $badge) {
            if ($this->badgeAppliesToProduct($badge, $productId)) {
                return true;
            }
        }

        return false;
    }

    public function badgeAppliesToProduct(array $badge, int $productId): bool
    {
        $product = wc_get_product($productId);

        if (! $product instanceof \WC_Product) {
            return false;
        }

        $applicableFor = (string) ($badge['applicable_for'] ?? 'all_products');
        $applicableIds = array_map('absint', (array) ($badge['applicable_ids'] ?? []));
        $excludeIds    = array_map('absint', (array) ($badge['exclude_ids'] ?? []));

        if (in_array($productId, $excludeIds, true)) {
            return false;
        }

        if ($applicableFor === 'products' && ! in_array($productId, $applicableIds, true)) {
            return false;
        }

        if ($applicableFor === 'categories' && ! empty($applicableIds)) {
            $termIds = wc_get_product_term_ids($productId, 'product_cat');
            if (empty(array_intersect($termIds, $applicableIds))) {
                return false;
            }
        }

        return (bool) apply_filters('zzpb_badge_applies_to_product', true, $badge, $product, $this);
    }

    private function sanitizeBadges(array $badges, bool $proEnabled): array
    {
        $sanitized = [];

        foreach ($badges as $badge) {
            if (! is_array($badge)) {
                continue;
            }

            $sanitizedBadge = wp_parse_args($badge, $this->badgeDefaults());
            $name           = sanitize_text_field((string) $sanitizedBadge['badge_name']);

            if ($name === '') {
                continue;
            }

            $type = sanitize_key((string) $sanitizedBadge['badge_type']);
            if (! $proEnabled) {
                $type = 'dynamic';
            }

            $displayAs = sanitize_key((string) $sanitizedBadge['show_badge_as']);
            if (! $proEnabled) {
                $displayAs = 'text';
            }

            $applicableFor = sanitize_key((string) $sanitizedBadge['applicable_for']);
            if (! $proEnabled) {
                $applicableFor = 'all_products';
            }

            $groupDisplay = sanitize_key((string) $sanitizedBadge['group_display']);
            if (! $proEnabled) {
                $groupDisplay = 'horizontal';
            }

            $condition = sanitize_key((string) $sanitizedBadge['dynamic_condition']);
            if (! array_key_exists($condition, $this->dynamicConditions())) {
                $condition = 'sale';
            }

            $preset = sanitize_key((string) $sanitizedBadge['text_badge_preset']);
            if (! array_key_exists($preset, $this->textPresetOptions())) {
                $preset = 'preset-1';
            }

            $applicable_product = sanitize_key((string) $sanitizedBadge['applicable_product']);
            if (! $proEnabled) {
                $applicable_product = 'all_products';
            }

            $sanitized[] = (array) apply_filters(
                'zzpb_sanitized_badge',
                [
                    'id'                => sanitize_key((string) ($sanitizedBadge['id'] ?: wp_generate_uuid4())),
                    'badge_name'        => $name,
                    'badge_type'        => in_array($type, array_keys($this->badgeTypeOptions()), true) ? $type : 'dynamic',
                    'dynamic_condition' => $condition,
                    'show_badge_as'     => in_array($displayAs, array_keys($this->displayAsOptions()), true) ? $displayAs : 'text',
                    'text_badge_preset' => $preset,
                    'badge_text'        => sanitize_text_field((string) $sanitizedBadge['badge_text']),
                    'show_percentage'   => (! empty($sanitizedBadge['show_percentage']) && $sanitizedBadge['show_percentage'] === 'yes') ? 'yes' : 'no',
                    'applicable_for'    => in_array($applicableFor, array_keys($this->applicableForOptions()), true) ? $applicableFor : 'all_products',
                    'applicable_ids'    => array_values(array_filter(array_map('absint', (array) $sanitizedBadge['applicable_ids']))),
                    'exclude_ids'       => array_values(array_filter(array_map('absint', (array) $sanitizedBadge['exclude_ids']))),
                    'text_color'        => sanitize_hex_color((string) $sanitizedBadge['text_color']) ?: '#ffffff',
                    'background_color'  => sanitize_hex_color((string) $sanitizedBadge['background_color']) ?: '#0f172a',
                    'group_display'     => in_array($groupDisplay, array_keys($this->groupDisplayOptions()), true) ? $groupDisplay : 'horizontal',
                    'applicable_product'     => in_array( $applicable_product, array_keys($this->badgeApplicableProduct()), true) ? $applicable_product : 'all_products',
                ],
                $badge,
                $proEnabled,
                $this
            );
        }

        return $sanitized;
    }

    private function sanitizeGroupPosition($value, bool $proEnabled): string
    {
        $value = sanitize_key((string) $value);
        if (! $proEnabled) {
            return 'floating_above_image';
        }

        return array_key_exists($value, $this->groupPositionOptions()) ? $value : 'floating_above_image';
    }

    private function sanitizeCornerPosition($value): string
    {
        $value = sanitize_key((string) $value);

        return array_key_exists($value, $this->cornerPositionOptions()) ? $value : 'top-left';
    }
}
