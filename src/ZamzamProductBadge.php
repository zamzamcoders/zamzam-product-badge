<?php
namespace Zamzam\ProductBadge;

use Zamzam\ProductBadge\Admin\SettingsPage;
use Zamzam\ProductBadge\Core\Settings;
use Zamzam\ProductBadge\Frontend\BadgeManager;

if (! defined('ABSPATH')) {
    exit;
}

final class ZamzamProductBadge
{
    public function boot(): void
    {
        $settings = new Settings();

        (new SettingsPage($settings))->boot();
        (new BadgeManager($settings))->boot();
    }
}
