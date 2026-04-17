<?php
/**
 * Plugin Name:       Zamzam Product Badge
 * Plugin URI:        https://github.com/zamzamcoders/zamzam-product-badge
 * Description:       WooCommerce product badge plugin with repeater-based badge management and extendable hooks for free and pro features.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Zamzamcoders
 * Author URI:        https://profiles.wordpress.org/zamzamcoders/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 7.0
 * WC tested up to:    9.0
 * Requires Plugins:  woocommerce
 * Text Domain:       zamzam-product-badge
 */

if (! defined('ABSPATH')) {
    exit;
}

define('ZZPB_FILE', __FILE__);
define('ZZPB_PATH', plugin_dir_path(__FILE__));
define('ZZPB_URL', plugin_dir_url(__FILE__));
define('ZZPB_VERSION', '1.0.0');

spl_autoload_register(
    static function (string $class): void {
        $prefix = 'Zamzam\\ProductBadge\\';

        if (strpos($class, $prefix) !== 0) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        $relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
        $file     = ZZPB_PATH . 'src/' . $relative . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }
);

add_action(
    'plugins_loaded',
    static function (): void {
        if (! class_exists(\WooCommerce::class)) {
            return;
        }

        (new Zamzam\ProductBadge\ZamzamProductBadge())->boot();
    }
);

add_action(
    'before_woocommerce_init',
    static function (): void {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', plugin_basename(__FILE__), true);
        }
    }
);
