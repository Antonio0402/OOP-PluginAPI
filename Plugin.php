<?php

namespace FirstTestingPlugin;

use FirstTestingPlugin\Options;
use FirstTestingPlugin\AdminPage;

// use FirstTestingPlugin\Shortcode;

/**
 * WordPress Meme Shortcode Plugin.
 *
 * @author Carl Alexander
 */
class Plugin
{
    /**
     * Loads the plugin into WordPress.
     */
    public static function load()
    {
        $options = Options::load();

        AdminPage::register($options);
        // Shortcode::register($options);
    }
}
