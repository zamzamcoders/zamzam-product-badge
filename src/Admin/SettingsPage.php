<?php
namespace Zamzam\ProductBadge\Admin;

use Zamzam\ProductBadge\Core\Settings;

if (! defined('ABSPATH')) {
    exit;
}

final class SettingsPage
{
    private Settings $settings;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
    }

    public function boot(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_head', [$this, 'hideNoticesOnSettingsPage'], 999);
    }

    public function registerMenu(): void
    {
        add_menu_page(
            __('Product Badges', 'zamzam-product-badge'),
            __('Product Badges', 'zamzam-product-badge'),
            'manage_woocommerce',
            'zamzam-product-badge',
            [$this, 'renderPage'],
            'dashicons-awards',
            57
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            'zzpb_settings_group',
            Settings::OPTION_KEY,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this->settings, 'sanitize'],
                'default'           => $this->settings->defaults(),
            ]
        );
    }

    public function enqueueAssets(string $hook): void
    {
        if ($hook !== 'toplevel_page_zamzam-product-badge') {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('woocommerce_admin_styles');
        wp_enqueue_script('wc-enhanced-select');

        wp_enqueue_style(
            'zzpb-admin',
            ZZPB_URL . 'assets/admin.css',
            ['wp-color-picker', 'woocommerce_admin_styles'],
            ZZPB_VERSION
        );

        wp_enqueue_script(
            'zzpb-admin',
            ZZPB_URL . 'assets/admin.js',
            ['jquery', 'wp-color-picker', 'wc-enhanced-select'],
            ZZPB_VERSION,
            true
        );

        wp_localize_script(
            'zzpb-admin',
            'zzpbAdmin',
            [
                'badgeTemplate' => $this->getBadgeTemplate(),
                'badgeCount'    => count($this->settings->getAll()['badges']),
            ]
        );
    }

    public function renderPage(): void
    {
        $settings   = $this->settings->getAll();
        $badges     = $settings['badges'];
        $proEnabled = $this->settings->isProEnabled();
        ?>
        <div class="wrap zzpb-admin">
            <form method="post" action="options.php" class="zzpb-admin__form">
                <div class="zzpb-admin__footer zzpb-admin__footer--top">
                    <?php submit_button(__('Save Changes', 'zamzam-product-badge'), 'primary', 'submit', false); ?>
                </div>

                <?php settings_fields('zzpb_settings_group'); ?>

                <div class="zzpb-tabs">
                    <div class="zzpb-tabs__nav" role="tablist" aria-label="<?php esc_attr_e('Product badge settings tabs', 'zamzam-product-badge'); ?>">
                        <button type="button" class="zzpb-tab is-active" data-tab-target="general" role="tab" aria-selected="true"><?php esc_html_e('General', 'zamzam-product-badge'); ?></button>
                        <button type="button" class="zzpb-tab" data-tab-target="badges" role="tab" aria-selected="false"><?php esc_html_e('Badge', 'zamzam-product-badge'); ?></button>
                        <button type="button" class="zzpb-tab" data-tab-target="advanced" role="tab" aria-selected="false"><?php esc_html_e('Advanced Settings', 'zamzam-product-badge'); ?></button>
                    </div>

                    <div class="zzpb-tab-panel is-active" data-tab-panel="general" role="tabpanel">
                        <div class="zzpb-card">
                            <div class="zzpb-card__head">
                                <h2><?php esc_html_e('General Settings', 'zamzam-product-badge'); ?></h2>
                                <p><?php esc_html_e('These settings apply to the default WooCommerce layouts. Elementor widgets can use their own badge controls.', 'zamzam-product-badge'); ?></p>
                            </div>
                            <div class="zzpb-fields">
                                <?php $this->renderSwitcher('enabled', __('Enable Product Badges?', 'zamzam-product-badge'), __('Enabling Product Badges is mandatory to activate all other badge settings.', 'zamzam-product-badge'), $settings); ?>
                                <?php $this->renderSwitcher('hide_theme_badges', __('Hide Theme Badges', 'zamzam-product-badge'), __('Hide default sale or flash badges from the active WooCommerce theme.', 'zamzam-product-badge'), $settings); ?>
                                <div class="zzpb-field zzpb-field--conditional" data-condition-field="hide_theme_badges" data-condition-value="yes">
                                    
                                    <?php 
                                        $this->renderSelectField(
                                            Settings::OPTION_KEY,
                                            'hide_theme_badges_applicable',
                                            __('Applicable Products', 'zamzam-product-badge'),
                                            __('Choose whether to hide theme badges for all products or only products with custom badges enabled.', 'zamzam-product-badge'),
                                            $this->settings->badgeApplicableProduct(),
                                            (string) $settings['hide_theme_badges_applicable'],
                                            ! $proEnabled,
                                            __('PRO', 'zamzam-product-badge')
                                        ); 
                                        ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="zzpb-tab-panel" data-tab-panel="badges" role="tabpanel" hidden>
                        <div class="zzpb-card">
                            <div class="zzpb-card__head zzpb-card__head--row">
                                <div>
                                    <h2><?php esc_html_e('Badges', 'zamzam-product-badge'); ?></h2>
                                    <p><?php esc_html_e('Click Add New Badge to open a repeater box and configure each badge.', 'zamzam-product-badge'); ?></p>
                                </div>
                                <button type="button" class="button button-primary zzpb-add-badge"><?php esc_html_e('Add New Badge', 'zamzam-product-badge'); ?></button>
                            </div>
                            <div class="zzpb-badges" data-empty-text="<?php echo esc_attr__('No badges added yet. Click Add New Badge to create one.', 'zamzam-product-badge'); ?>">
                                <?php
                                if (! empty($badges)) {
                                    foreach (array_values($badges) as $index => $badge) {
                                        $this->renderBadgeBox((int) $index, (array) $badge, $proEnabled);
                                    }
                                } else {
                                    ?>
                                    <div class="zzpb-empty-state"><?php esc_html_e('No badges added yet. Click Add New Badge to create one.', 'zamzam-product-badge'); ?></div>
                                    <?php
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="zzpb-tab-panel" data-tab-panel="advanced" role="tabpanel" hidden>
                        <div class="zzpb-grid">
                            <div class="zzpb-card">
                                <div class="zzpb-card__head">
                                    <h2><?php esc_html_e('Common Advanced Settings', 'zamzam-product-badge'); ?></h2>
                                    <p><?php esc_html_e('Shared spacing controls for grouped badge output.', 'zamzam-product-badge'); ?></p>
                                </div>
                                <div class="zzpb-fields">
                                    <?php $this->renderNumber('group_badge_gap', __('Group Badge Gap/Spacing', 'zamzam-product-badge'), __('Adjust the space between grouped badges in shop and product layouts.', 'zamzam-product-badge'), $settings, 0, 40); ?>
                                </div>
                            </div>

                            <div class="zzpb-card">
                                <div class="zzpb-card__head">
                                    <h2><?php esc_html_e('Shop Page Settings', 'zamzam-product-badge'); ?></h2>
                                    <p><?php esc_html_e('Configure how grouped badges are shown on shop, archive, related, upsell, and cross-sell product cards.', 'zamzam-product-badge'); ?></p>
                                </div>
                                <div class="zzpb-fields">
                                    <?php $this->renderSelect('shop_page_group_position', __('Shop Page Group Position', 'zamzam-product-badge'), __('Multiple badges will be grouped and displayed based on the selected position on the shop page.', 'zamzam-product-badge'), $this->settings->groupPositionOptions(), $settings, ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                                    <?php $this->renderSelect('shop_page_image_position', __('Position Above Image', 'zamzam-product-badge'), __('Users can choose the badge position when the shop page group position is Floating Above Image.', 'zamzam-product-badge'), $this->settings->cornerPositionOptions(), $settings); ?>
                                </div>
                            </div>

                            <div class="zzpb-card">
                                <div class="zzpb-card__head">
                                    <h2><?php esc_html_e('Product Page Settings', 'zamzam-product-badge'); ?></h2>
                                    <p><?php esc_html_e('Configure how grouped badges are shown on the single product page layout.', 'zamzam-product-badge'); ?></p>
                                </div>
                                <div class="zzpb-fields">
                                    <?php $this->renderSelect('product_page_group_position', __('Product Page Group Position', 'zamzam-product-badge'), __('Choose the group badge position on the product page.', 'zamzam-product-badge'), $this->settings->groupPositionOptions(), $settings, ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                                    <?php $this->renderSelect('product_page_image_position', __('Position Above Image', 'zamzam-product-badge'), __('Users can choose the badge position when the product page group position is Floating Above Image.', 'zamzam-product-badge'), $this->settings->cornerPositionOptions(), $settings); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="zzpb-admin__footer">
                    <?php submit_button(__('Save Changes', 'zamzam-product-badge'), 'primary', 'submit', false); ?>
                </div>
            </form>
        </div>
        <?php
    }

    public function hideNoticesOnSettingsPage(): void
    {
        $screen = get_current_screen();

        if (! $screen || $screen->id !== 'toplevel_page_zamzam-product-badge') {
            return;
        }

        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('network_admin_notices');
        remove_all_actions('user_admin_notices');
    }

    private function getBadgeTemplate(): string
    {
        ob_start();
        $this->renderBadgeBox('__index__', $this->settings->badgeDefaults(), $this->settings->isProEnabled());

        return (string) ob_get_clean();
    }

    private function renderBadgeBox($index, array $badge, bool $proEnabled): void
    {
        $badge = wp_parse_args($badge, $this->settings->badgeDefaults());
        $title = $badge['badge_name'] !== '' ? $badge['badge_name'] : __('New Badge', 'zamzam-product-badge');
        $fieldPrefix = Settings::OPTION_KEY . '[badges][' . $index . ']';
        ?>
        <div class="zzpb-badge-box" data-badge-item>
            <div class="zzpb-badge-box__head">
                <div>
                    <h3 class="zzpb-badge-box__title"><?php echo esc_html($title); ?></h3>
                    <p><?php esc_html_e('Badge settings', 'zamzam-product-badge'); ?></p>
                </div>
                <div class="zzpb-badge-box__actions">
                    <button type="button" class="button-link zzpb-badge-toggle"><?php esc_html_e('Collapse', 'zamzam-product-badge'); ?></button>
                    <button type="button" class="button-link-delete zzpb-remove-badge"><?php esc_html_e('Remove', 'zamzam-product-badge'); ?></button>
                </div>
            </div>

            <div class="zzpb-badge-box__body">
                <input type="hidden" name="<?php echo esc_attr($fieldPrefix . '[id]'); ?>" value="<?php echo esc_attr((string) $badge['id']); ?>">
                <?php $this->renderTextField($fieldPrefix, 'badge_name', __('Badge Name', 'zamzam-product-badge'), __('Enter badge name.', 'zamzam-product-badge'), (string) $badge['badge_name'], 'zzpb-badge-name-input'); ?>
                <?php $this->renderSelectField($fieldPrefix, 'badge_type', __('Badge Type', 'zamzam-product-badge'), __('Select badge type. Upgrade to PRO unlock custom badge creation.', 'zamzam-product-badge'), $this->settings->badgeTypeOptions(), (string) $badge['badge_type'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderSelectField($fieldPrefix, 'dynamic_condition', __('Dynamic Badge Condition', 'zamzam-product-badge'), __('Specify dynamic badge condition.', 'zamzam-product-badge'), $this->settings->dynamicConditions(), (string) $badge['dynamic_condition']); ?>
                <?php $this->renderSelectField($fieldPrefix, 'show_badge_as', __('Show Badge As:', 'zamzam-product-badge'), __('Specify the badge display as Image or Text. Upgrade to PRO unlock image badge creation.', 'zamzam-product-badge'), $this->settings->displayAsOptions(), (string) $badge['show_badge_as'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderSelectField($fieldPrefix, 'text_badge_preset', __('Text Badge Preset', 'zamzam-product-badge'), __('Choose the badge appearance.', 'zamzam-product-badge'), $this->settings->textPresetOptions(), (string) $badge['text_badge_preset']); ?>
                <?php $this->renderTextField($fieldPrefix, 'badge_text', __('Enter Badge Text', 'zamzam-product-badge'), __('The badge text will be displayed when the dynamic percentage switch is turned off.', 'zamzam-product-badge'), (string) $badge['badge_text']); ?>
                <?php $this->renderSwitcherField($fieldPrefix, 'show_percentage', __('Show Badges Percentage (%)', 'zamzam-product-badge'), __('Switch on to show badge as dynamic percentage instead of text.', 'zamzam-product-badge'), (string) $badge['show_percentage']); ?>
                <?php $this->renderSelectField($fieldPrefix, 'applicable_for', __('Applicable For', 'zamzam-product-badge'), __('Badges will apply for selected products or categories. Upgrade to PRO to unlock product and category targeting.', 'zamzam-product-badge'), $this->settings->applicableForOptions(), (string) $badge['applicable_for'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderProductSearchField($fieldPrefix, 'applicable_ids', __('Applicable Products', 'zamzam-product-badge'), __('If Applicable For Product is selected, the badge will apply only to the specified products.', 'zamzam-product-badge'), (array) $badge['applicable_ids'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderProductSearchField($fieldPrefix, 'exclude_ids', __('Exclude Products', 'zamzam-product-badge'), __('Exclude badges for selected products. Upgrade to PRO to unlock product exclusions.', 'zamzam-product-badge'), (array) $badge['exclude_ids'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderSelectField($fieldPrefix, 'group_display', __('Group Badge Display Type', 'zamzam-product-badge'), __('Choose between horizontal and vertical layouts. Upgrade to PRO for vertical layout.', 'zamzam-product-badge'), $this->settings->groupDisplayOptions(), (string) $badge['group_display'], ! $proEnabled, __('PRO', 'zamzam-product-badge')); ?>
                <?php $this->renderColorField($fieldPrefix, 'text_color', __('Text Color', 'zamzam-product-badge'), __('Choose the badge text color from the color palette.', 'zamzam-product-badge'), (string) $badge['text_color']); ?>
                <?php $this->renderColorField($fieldPrefix, 'background_color', __('Background Color', 'zamzam-product-badge'), __('Select the background color of the badge.', 'zamzam-product-badge'), (string) $badge['background_color']); ?>
            </div>
        </div>
        <?php
    }

    private function renderSwitcher(string $key, string $label, string $help, array $settings): void
    {
        $name    = Settings::OPTION_KEY . '[' . $key . ']';
        $checked = ($settings[$key] ?? 'no') === 'yes';
        ?>
        <div class="zzpb-field zzpb-field--switch">
            <div class="zzpb-field__content">
                <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                <p><?php echo esc_html($help); ?></p>
            </div>
            <label class="zzpb-switch">
                <input type="hidden" name="<?php echo esc_attr($name); ?>" value="no">
                <input id="<?php echo esc_attr($key); ?>" type="checkbox" name="<?php echo esc_attr($name); ?>" value="yes" <?php checked($checked); ?>>
                <span class="zzpb-switch__slider"></span>
            </label>
        </div>
        <?php
    }

    private function renderSelect(string $key, string $label, string $help, array $options, array $settings, bool $disabled = false, string $badgeText = ''): void
    {
        $name  = Settings::OPTION_KEY . '[' . $key . ']';
        $value = (string) ($settings[$key] ?? '');
        ?>
        <div class="zzpb-field <?php echo $disabled ? 'zzpb-field--locked' : ''; ?>">
            <div class="zzpb-field__label-row">
                <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                <?php if ($badgeText !== '') : ?>
                    <span class="zzpb-pro-badge"><?php echo esc_html($badgeText); ?></span>
                <?php endif; ?>
            </div>
            <p><?php echo esc_html($help); ?></p>
            <select id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name); ?>" <?php disabled($disabled); ?>>
                <?php foreach ($options as $optionValue => $optionLabel) : ?>
                    <option value="<?php echo esc_attr((string) $optionValue); ?>" <?php selected($value, (string) $optionValue); ?>>
                        <?php echo esc_html($optionLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($disabled) : ?>
                <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
            <?php endif; ?>
        </div>
        <?php
    }

    private function renderNumber(string $key, string $label, string $help, array $settings, int $min, int $max): void
    {
        $name = Settings::OPTION_KEY . '[' . $key . ']';
        ?>
        <div class="zzpb-field">
            <label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
            <p><?php echo esc_html($help); ?></p>
            <input id="<?php echo esc_attr($key); ?>" type="number" min="<?php echo esc_attr((string) $min); ?>" max="<?php echo esc_attr((string) $max); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) ($settings[$key] ?? '')); ?>">
        </div>
        <?php
    }

    private function renderTextField(string $prefix, string $key, string $label, string $help, string $value, string $inputClass = ''): void
    {
        ?>
        <div class="zzpb-field">
            <label><?php echo esc_html($label); ?></label>
            <p><?php echo esc_html($help); ?></p>
            <input type="text" name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" value="<?php echo esc_attr($value); ?>" class="<?php echo esc_attr($inputClass); ?>">
        </div>
        <?php
    }

    private function renderSelectField(string $prefix, string $key, string $label, string $help, array $options, string $value, bool $disabled = false, string $badgeText = ''): void
    {
        ?>
        <div class="zzpb-field <?php echo $disabled ? 'zzpb-field--locked' : ''; ?>">
            <div class="zzpb-field__label-row">
                <label><?php echo esc_html($label); ?></label>
                <?php if ($badgeText !== '') : ?>
                    <span class="zzpb-pro-badge"><?php echo esc_html($badgeText); ?></span>
                <?php endif; ?>
            </div>
            <p><?php echo esc_html($help); ?></p>
            <select name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" <?php disabled($disabled); ?>>
                <?php foreach ($options as $optionValue => $optionLabel) : ?>
                    <option value="<?php echo esc_attr((string) $optionValue); ?>" <?php selected($value, (string) $optionValue); ?>>
                        <?php echo esc_html($optionLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($disabled) : ?>
                <input type="hidden" name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" value="<?php echo esc_attr($value); ?>">
            <?php endif; ?>
        </div>
        <?php
    }

    private function renderSwitcherField(string $prefix, string $key, string $label, string $help, string $value): void
    {
        ?>
        <div class="zzpb-field zzpb-field--switch">
            <div class="zzpb-field__content">
                <label><?php echo esc_html($label); ?></label>
                <p><?php echo esc_html($help); ?></p>
            </div>
            <label class="zzpb-switch">
                <input type="hidden" name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" value="no">
                <input type="checkbox" name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" value="yes" <?php checked($value, 'yes'); ?>>
                <span class="zzpb-switch__slider"></span>
            </label>
        </div>
        <?php
    }

    private function renderProductSearchField(string $prefix, string $key, string $label, string $help, array $productIds, bool $disabled = false, string $badgeText = ''): void
    {
        ?>
        <div class="zzpb-field <?php echo $disabled ? 'zzpb-field--locked' : ''; ?>">
            <div class="zzpb-field__label-row">
                <label><?php echo esc_html($label); ?></label>
                <?php if ($badgeText !== '') : ?>
                    <span class="zzpb-pro-badge"><?php echo esc_html($badgeText); ?></span>
                <?php endif; ?>
            </div>
            <p><?php echo esc_html($help); ?></p>
            <select
                class="wc-product-search"
                multiple="multiple"
                data-placeholder="<?php esc_attr_e('Search Products', 'zamzam-product-badge'); ?>"
                data-action="woocommerce_json_search_products_and_variations"
                data-allow_clear="true"
                name="<?php echo esc_attr($prefix . '[' . $key . '][]'); ?>"
                <?php disabled($disabled); ?>
            >
                <?php foreach ($productIds as $productId) : ?>
                    <?php $product = wc_get_product((int) $productId); ?>
                    <?php if ($product instanceof \WC_Product) : ?>
                        <option value="<?php echo esc_attr((string) $productId); ?>" selected="selected"><?php echo esc_html($product->get_formatted_name()); ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <?php
            if ($disabled) :
                foreach ($productIds as $productId) :
                    ?>
                    <input type="hidden" name="<?php echo esc_attr($prefix . '[' . $key . '][]'); ?>" value="<?php echo esc_attr((string) absint($productId)); ?>">
                    <?php
                endforeach;
            endif;
            ?>
        </div>
        <?php
    }

    private function renderColorField(string $prefix, string $key, string $label, string $help, string $value): void
    {
        ?>
        <div class="zzpb-field">
            <label><?php echo esc_html($label); ?></label>
            <p><?php echo esc_html($help); ?></p>
            <input type="text" class="zzpb-color-picker" name="<?php echo esc_attr($prefix . '[' . $key . ']'); ?>" value="<?php echo esc_attr($value); ?>">
        </div>
        <?php
    }
}
