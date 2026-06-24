<?php

namespace FirstTestingPlugin;

use FirstTestingPlugin\Options;

abstract class AbstractAdminPage
{
    /**
     * @var Options
     */
    private $options;

    /**
     * Constructor.
     *
     * @param Options $options
     */
    public function __construct(Options $options)
    {
        $this->options = $options;
    }

    /**
    * Register the admin page class with all the appropriate WordPress hooks.
    *
    * @param Options $options
    */
    public static function register($page = null)
    {

        if ($page === null) {
            $page = new static(get_option('general_options', array()));
        }
        /*
         * Register our adminPage to the admin_menu action hook.
         */
        add_action('admin_menu', [$page, 'addAdminPage']);
        /*
         * Register our settings to the admin_init action hook.
         */
        add_action('admin_init', [$page, 'configure']);
        add_action('rest_api_init', [$page, 'configure']);
    }

    /**
     * Adds the admin page to the menu.
     */
    abstract public function addAdminPage();


    /**
    * Configure the admin page using the settings API.
    */
    abstract public function configure(): void;

    /**
     * Render a form field.
     *
     * @param string $id
     * @param string $name
     * @param string $value
     * @param string $type
     */
    protected function render_form_field($id, $name, $value = '', $type = 'text')
    {
        ?>
        <input id="<?php echo $id; ?>" name="<?php echo $name; ?>" type="<?php echo $type; ?>" value="<?php echo $value; ?>" />
        <?php
    }

    /**
    * Get the admin page title.
    *
    * @return string
    */
    abstract protected function get_page_title(): string;
    /**
     * Get the admin page menu slug.
     *
     * @return string
     */
    abstract protected function get_page_slug(): string;
}
