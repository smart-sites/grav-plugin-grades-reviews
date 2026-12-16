<?php

/**
 * @package    Grades.com Reviews
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin\Shortcodes;

use Grav\Plugin\GradesReviews\WidgetCode;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * [grades-widget]                                  the default widget from the plugin settings
 * [grades-widget type="carousel" key="..."]        settings as parameters
 * [grades-widget]<div data-grades-widget=...>[/grades-widget]   pasted embed code
 */
class GradesWidgetShortcode extends Shortcode
{
    public function init()
    {
        $this->shortcode->getHandlers()->add('grades-widget', function (ShortcodeInterface $sc) {
            $content = trim((string) $sc->getContent());
            $params = $sc->getParameters();

            if ($content !== '') {
                $settings = WidgetCode::parse($this->decodeIfEscaped($content));
            } elseif ($params) {
                $settings = WidgetCode::settings($params);
            } else {
                $settings = WidgetCode::parse((string) $this->config->get('plugins.grades-reviews.default_code', ''));
            }

            // The loader is added once per page by the plugin (onOutputGenerated).
            return WidgetCode::render($settings);
        });
    }

    /**
     * Embed code pasted through an editor may arrive HTML-escaped (&lt;div ...&gt;).
     */
    private function decodeIfEscaped(string $content): string
    {
        // Raw widget markup (even next to escaped scripts) is used as it is, so quoted values keep their entities.
        if (preg_match('/<[a-z][^>]*\sdata-grades-widget=/i', $content)) {
            return $content;
        }

        return html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
