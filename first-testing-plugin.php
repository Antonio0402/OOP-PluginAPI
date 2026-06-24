<?php

/**
 * Plugin Name: First Testing Plugin
 * Plugin URI: https://antonio.com/
 * Description: Learn how to create an plugin for the first time.
 * Author: Antonio
 * Author URI: https://antonio.com/
 * Version: 1.0.0
 * Text Domain: wcpdomain
 * Domain Path: /languages
 **/

defined('ABSPATH') or die('No direct access!');
define('WCP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WCP_PLUGIN_URL', plugin_dir_url(__FILE__));
/*
* Option 1: Use the OOP on the plugin then init it with Plugin::load() to register all filters and hooks inside the AdminPage class
*/

// Load classes
require_once dirname(__FILE__) . '/AdminPage.php';
require_once dirname(__FILE__) . '/Options.php';
require_once dirname(__FILE__) . '/Plugin.php';
// require_once dirname(__FILE__) . '/Shortcode.php';


Plugin::load();


/*
* Option 2: Use the class with singleton and put all the filters and hooks inside the constructor
*/

class WordCountAndTimePlugin
{
    private static ?WordCountAndTimePlugin $instance = null;
    public static function get_instance(): WordCountAndTimePlugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }
    private function __construct()
    {
        /**
         * Register our adminPage to the admin_menu action hook.
         */
        add_action('admin_menu', [$this, 'adminPage']);
        /**
         * Register our settings to the admin_init action hook.
         */
        add_action('admin_init', [$this, 'renderSettings']);
        add_action('rest_api_init', [$this, 'renderSettings']);
        add_filter('the_content', [$this, 'add_to_the_end']);
        // add_action('init', [$this, 'languages']);
        add_action('plugins_loaded', [$this, 'languages']);
    }

    public function languages(): void
    {
        load_plugin_textdomain('wcpdomain', false, dirname(plugin_basename(__FILE__) . '/languages'));
    }

    public function add_to_the_end($content)
    {
        if (is_single() && is_main_query()) {
            if (
                get_option('wcp_charactercount', '1') ||
                get_option('wcp_wordcount', '1') ||
                get_option('wcp_readtime', '1')
            ) {
                return $this->createHTML($content);
            }
        }
        return $content;
    }

    protected function createHTML($content): string
    {
        $html = '<h3>' . esc_html__(get_option('wcp_headline', 'Post Statistics'), 'wcpdomain') . '</h3><p>';
        $wordCount = '';
        if (get_option('wcp_wordcount', '1') || get_option('wcp_readtime', '1')) {
            $wordCount = str_word_count(strip_tags($content));
        }

        if (get_option('wcp_wordcount', '1')) {
            $html .= esc_html__('This post has', 'wcpdomain') . ' ' . $wordCount . ' ' . esc_html__('words', 'wcpdomain') . '<br/>';
        }

        if (get_option('wcp_charactercount', '1')) {
            $html .= esc_html__('This post has', 'wcpdomain') . ' ' . strlen(strip_tags($content)) . ' ' . esc_html__('characters', 'wcpdomain') . '<br/>';
        }

        if (get_option('wcp_readtime', '1')) {
            $html .=  esc_html__('This post will take about', 'wcpdoamin') . ' ' . round($wordCount / 225) . ' ' . esc_html__('minute(s) to read', 'wcpdomain') . '<br/>';
        }

        $html .= '</p>';

        if (get_option('wcp_location', '0') == '0') {
            return $html . $content;
        }

        return $content . $html;
    }

    public function renderSettings(): void
    {
        // Register a new section in the "word-count-settings-pages" page.
        add_settings_section(
            'wcp_first_section',
            null,
            [$this, 'word_count_settings_pages_callback'],
            'word-count-settings-pages'
        );

        // Register a new field in the "wcp_first_section" section, inside the "wporg" page.
        add_settings_field(
            'wcp_location',
            __('Display Location', 'wcpdomain'),
            [$this, 'locationHTML'],
            'word-count-settings-pages',
            'wcp_first_section'
        );

        // Register a new setting for "wordcountplugin" page.
        register_setting(
            'wordcountplugin',
            'wcp_location',
            [
              'sanitize_callback' => [$this, 'sanitize_location'],
              'default' => '0'
            ]
        );

        add_settings_field(
            'wcp_headline',
            __('Headline Text', 'wcpdomain'),
            [$this, 'headlineHTML'],
            'word-count-settings-pages',
            'wcp_first_section'
        );
        register_setting('wordcountplugin', 'wcp_headline', [
          'sanitize_callback' => 'sanitize_text_field',
          'default' => 'Post Statistics'
        ]);

        add_settings_field(
            'wcp_wordcount',
            __('Word Count', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            'word-count-settings-pages',
            'wcp_first_section',
            ['name' => 'wcp_wordcount']
        );
        register_setting('wordcountplugin', 'wcp_wordcount', [
          'sanitize_callback' => 'sanitize_text_field',
          'default' => '1'
        ]);

        add_settings_field(
            'wcp_charactercount',
            __('Character Count', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            'word-count-settings-pages',
            'wcp_first_section',
            ['name' => 'wcp_charactercount']
        );
        register_setting('wordcountplugin', 'wcp_charactercount', [
          'sanitize_callback' => 'sanitize_text_field',
          'default' => '1'
        ]);

        add_settings_field(
            'wcp_readtime',
            __('Read Time', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            'word-count-settings-pages',
            'wcp_first_section',
            ['name' => 'wcp_readtime']
        );
        register_setting('wordcountplugin', 'wcp_readtime', [
          'sanitize_callback' => 'sanitize_text_field',
          'default' => '1'
        ]);
    }

    /**
     * Developers section callback function.
     *
     * @param array $args  The settings array, defining title, id, callback.
     */
    public function word_count_settings_pages_callback(array $args): void
    {
        ?>
<p id="<?php echo esc_attr($args['id']); ?>"><?php esc_html_e('Follow the white rabbit.', 'wcp_first_section'); ?></p>
<?php
    }

    public function sanitize_location($input)
    {
        if ($input != '0' and $input != '1') {
            add_settings_error('wcp_location', 'wcp_location_error', 'Display location must be either beginning or end.');
            return get_option('wcp_location');
        }

        return $input;
    }

    public function checkboxHTML($args): void
    { ?>
<input type="checkbox" name="<?php echo $args['name'] ?>" value="1" <?php checked(get_option($args['name']), 1) ?>>
<?php }

    public function headlineHTML(): void
    { ?>
<input type="text" name="wcp_headline" value="<?php echo esc_attr(get_option('wcp_headline')) ?>">
<?php }

    public function locationHTML(): void
    { ?>
<select name="wcp_location">
    <option value="0" <?php selected(get_option('wcp_location')) ?>>Beginning of post</option>
    <option value="1" <?php selected(get_option('wcp_location')) ?>>End of post</option>
</select>
<?php }

    /**
     * Add the top level menu page.
     */
    public function adminPage(): void
    {
        add_options_page(
            'Word Count Settings',
            __('Word Count', 'wcpdomain'),
            'manage_options',
            'word-count-settings-pages',
            [$this, 'pageHTML']
        );
    }

    public function pageHTML(): void
    {
        // check user capabilities
        if (! current_user_can('manage_options')) {
            return;
        }

        // add error/update messages

        // check if the user has submitted the settings
        // WordPress will add the "settings-updated" $_GET parameter to the url
        if (isset($_GET['settings-updated'])) {
            // add settings saved message with the class of "updated"
            add_settings_error('wcp_messages', 'wcp_message', __('Settings Saved', 'wcpdomain'), 'updated');
        }

        // show error/update messages
        settings_errors('wcp_messages');

        ?>
<div class="wrap">
    <h1>Word Count Settings</h1>
    <form action="options.php" method="post">
        <?php
              // output security fields for the registered setting of group name "wordcountplugin" which should match the group name used in register_setting()
              // print the input fields with names 'nonce', 'action' and 'option_page' in the form section

              settings_fields('wordcountplugin');

        // output heading (h2) and a table of all settings sections and their fields
        // (sections are registered for "word-count-settings-pages", each field is registered to a specific section)
        do_settings_sections('word-count-settings-pages');
        // output save settings button
        submit_button('Save Settings');
        ?>
    </form>
</div>
<?php }
    }

// $wordCountAndTimePlugin = WordCountAndTimePlugin::get_instance();
?>