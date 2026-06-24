<?php

namespace FirstTestingPlugin;

use FirstTestingPlugin\Options;
use FirstTestingPlugin\AbstractAdminPage;

class Shortcode extends AbstractAdminPage
{
    public function __construct(Options $options)
    {
        parent::__construct($options);
    }

    /**
     * Handles the output of the shortcode.
     *
     * @param array  $attributes
     * @param string $content
     */
    public function handle(array $attributes, $content = null)
    {
        // Do nothing if no ID is given or it is not numeric
        if (!isset($attributes['id']) || !is_numeric($attributes['id'])) {
            return $content;
        }

        // If no size is given or it is not a numeric value, get default.
        if (!isset($attributes['size']) || !is_numeric($attributes['size'])) {
            $attributes['size'] = $this->options->get('size', '500');
        }

        return "<img src=\"http://cdn.memegenerator.net/instances/{$attributes['size']}x/{$attributes['id']}.jpg\" />";
    }

    public function configure()
    {
        add_shortcode('meme', [$this, 'handle']);
    }

    public function unregister()
    {
        remove_shortcode('meme', [$this, 'handle']);
    }

    public function get_page_title()
    {
        return 'Meme Shortcode';
    }

    public function get_page_slug()
    {
        return 'meme_shortcode';
    }


}
