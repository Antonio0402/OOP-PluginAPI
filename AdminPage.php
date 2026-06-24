<?php

namespace FirstTestingPlugin;

use FirstTestingPlugin\Options;
use FirstTestingPlugin\AbstractAdminPage;

class AdminPage extends AbstractAdminPage
{
    public function __construct(Options $options)
    {
        parent::__construct($options);
    }

    /**
     * Register the admin page class with all the appropriate WordPress hooks.
     *
     * @param Options $options
     */
    public static function register(Options $options)
    {
        $page = new self($options);
        parent::register($page);

        add_filter('the_content', [$page, 'addToTheEnd']);
        // add_action('init', [$this, 'languages']);
        add_action('plugins_loaded', [$page, 'languages']);

    }

    /**
     * Adds the admin page to the menu.
     */
    public function addAdminPage()
    {
        add_options_page(
            __($this->get_page_title() . " Settings", 'wcpdomain'),
            __($this->get_page_title(), 'wcpdomain'),
            'manage_options', // or install_plugins
            $this->get_page_slug(),
            [$this, 'render']
        );

    }

    /**
     * Configure the option page using the settings API.
     */
    public function configure()
    {
        // Register a new section in the "word-count-settings-pages" page.
        add_settings_section(
            $this->get_section_by_order('first'), // section ID
            null,
            [$this, 'settingPagesCallback'],
            $this->get_page_slug() // page ID
        );

        // Register a new field in the "wcp_first_section" section, inside the "wporg" page.
        add_settings_field(
            $this->get_setting_field('location'), // field ID
            __('Display Location', 'wcpdomain'),
            [$this, 'locationHTML'],
            $this->get_page_slug(), // page ID
            $this->get_section_by_order('first') // section ID
        );

        // Register a new setting for "wordcountplugin" page.
        register_setting(
            $this->get_group_option_name(), // group name
            $this->get_option_name('location'), // option name
            [
              'sanitize_callback' => [$this, 'sanitizeLocation'],
              'default' => '0'
            ]
        );

        add_settings_field(
            $this->get_setting_field('headline'),
            __('Headline Text', 'wcpdomain'),
            [$this, 'headlineHTML'],
            $this->get_page_slug(),
            $this->get_section_by_order('first')
        );
        register_setting(
            $this->get_group_option_name(),
            $this->get_option_name('headline'),
            [
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'Post Statistics'
            ]
        );

        add_settings_field(
            $this->get_setting_field('wordcount'),
            __('Word Count', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            $this->get_page_slug(),
            $this->get_section_by_order('first'),
            ['name' => 'wcp_wordcount']
        );
        register_setting(
            $this->get_group_option_name(),
            $this->get_option_name('wordcount'),
            [
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '1'
            ]
        );

        add_settings_field(
            $this->get_setting_field('charactercount'),
            __('Character Count', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            $this->get_page_slug(),
            $this->get_section_by_order('first'),
            ['name' => 'wcp_charactercount']
        );
        register_setting(
            $this->get_group_option_name(),
            $this->get_option_name('charactercount'),
            [
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '1'
            ]
        );

        add_settings_field(
            $this->get_setting_field('readtime'),
            __('Read Time', 'wcpdomain'),
            [$this, 'checkboxHTML'],
            $this->get_page_slug(),
            $this->get_section_by_order('first'),
            ['name' => 'wcp_readtime']
        );
        register_setting(
            $this->get_group_option_name(),
            $this->get_option_name('readtime'),
            [
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '1'
            ]
        );

    }

    protected function get_page_title()
    {
        return 'Word Count';
    }

    protected function get_group_option_name()
    {
        $lowercase = str_replace(' ', '', trim(strtolower($this->get_page_title())));

        return $lowercase . 'plugin';
    }

    protected function get_page_slug()
    {
        return 'word-count-settings-pages';
    }

    protected function get_section_by_order($order)
    {
        return 'wcp_' . $order . '_section';
    }

    protected function get_option_name($name)
    {
        return 'wcp_' . $name;
    }

    protected function get_setting_field($name)
    {
        return $this->get_option_name($name) . '_field';
    }

    public function languages(): void
    {
        load_plugin_textdomain('wcpdomain', false, dirname(plugin_basename(__FILE__) . '/languages'));
    }

    public function addToTheEnd($content)
    {
        if (is_single() && is_main_query()) {
            if (
                $this->options->get('wcp_charactercount', '1') ||
                $this->options->get('wcp_wordcount', '1') ||
                $this->options->get('wcp_readtime', '1')
            ) {
                return $this->createHTML($content);
            }
        }
        return $content;
    }

    protected function createHTML($content): string
    {
        $html = '<h3>' . esc_html__($this->options->get('wcp_headline', 'Post Statistics'), 'wcpdomain') . '</h3><p>';
        $wordCount = '';
        if ($this->options->get('wcp_wordcount', '1') || $this->options->get('wcp_readtime', '1')) {
            $wordCount = str_word_count(strip_tags($content));
        }

        if ($this->options->get('wcp_wordcount', '1')) {
            $html .= esc_html__('This post has', 'wcpdomain') . ' ' . $wordCount . ' ' . esc_html__('words', 'wcpdomain') . '<br/>';
        }

        if ($this->options->get('wcp_charactercount', '1')) {
            $html .= esc_html__('This post has', 'wcpdomain') . ' ' . strlen(strip_tags($content)) . ' ' . esc_html__('characters', 'wcpdomain') . '<br/>';
        }

        if ($this->options->get('wcp_readtime', '1')) {
            $html .=  esc_html__('This post will take about', 'wcpdoamin') . ' ' . round($wordCount / 225) . ' ' . esc_html__('minute(s) to read', 'wcpdomain') . '<br/>';
        }

        $html .= '</p>';

        if ($this->options->get('wcp_location', '0') == '0') {
            return $html . $content;
        }

        return $content . $html;
    }

    /**
     * Renders the admin page using the Settings API.
     */
    public function render()
    {

        // check user capabilities
        if (! current_user_can('manage_options')) {
            return;
        }


        /** add error/update messages */

        // check if the user has submitted the settings
        // WordPress will add the "settings-updated" $_GET parameter to the url
        if (isset($_GET['settings-updated'])) {
            // add settings saved message with the class of "updated"
            add_settings_error('wcp_messages', 'wcp_message', __('Settings Saved', 'wcpdomain'), 'updated');
        }

        // show error/update messages
        settings_errors('wcp_messages');


        ?>
<div class="wrap" id="">
    <h1>
        <?php _e('Word Count Settings', 'wcpdomain'); ?>
    </h1>

    <form action="options.php" method="POST">

        <?php
              // output security fields for the registered setting of group name "wordcountplugin" which should match the group name used in register_setting()
              // print the input fields with names 'nonce', 'action' and 'option_page' in the form section

              settings_fields($this->get_group_option_name());

        // output heading (h2) and a table of all settings sections and their fields
        // (sections are registered for "word-count-settings-pages", each field is registered to a specific section)
        do_settings_sections($this->get_page_slug());
        // output save settings button
        submit_button('Save Settings');
        ?>

    </form>

</div>

<?php
    }

    /**
     * Sanitizes the location field
     */
    public function sanitizeLocation($input)
    {
        if ($input != '0' and $input != '1') {
            add_settings_error('wcp_location', 'wcp_location_error', 'Display location must be either beginning or end.');
            return $this->options->get($this->get_setting_field('location'));
        }

        return $input;
    }

    /*
    * Developer section callback function
    */

    public function settingPagesCallback(array $args): void
    {
        ?>
<p id="<?php echo esc_attr($args['id']); ?>"><?php esc_html_e('Follow the white rabbit.', $this->get_section_by_order('first')); ?></p>
<?php
    }

    /*
     * Renders the location field
     */
    public function locationHTML(): void
    { ?>
<select name="<?php echo $this->get_option_name('location') ?>"> <!-- wcp_location is the option name -->
    <option value="0" <?php selected($this->options->get($this->get_setting_field('location'))) ?>>Beginning of post</option>
    <option value="1" <?php selected($this->options->get($this->get_setting_field('location'))) ?>>End of post</option>
</select>
<?php }

    /*
     * Renders the headline field
    */
    public function headlineHTML(): void
    { ?>
<input type="text" name="wcp_headline" value="<?php echo esc_attr($this->options->get($this->get_setting_field('headline'))) ?>">
<?php }

    /*
     * Renders the checkbox
    */
    public function checkboxHTML($args): void
    { ?>
<input type="checkbox" name="<?php echo $args['name'] ?>" value="1" <?php checked($this->options->get($args['name']), 1) ?>>
<?php }

    }
?>