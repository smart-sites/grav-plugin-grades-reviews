<?php

/**
 * @package    Grades.com Reviews
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin\GradesReviews;

/**
 * Reads the widget settings out of the embed code Grades.com gives.
 *
 * Only data attributes of the widget element are kept. Scripts, styles and any
 * other markup in the pasted code are never stored or printed.
 */
final class WidgetCode
{
    /** The Grades.com loader, added once per page that has a widget. */
    public const LOADER_URL = 'https://app.grades.com/embed/widget.js';

    /**
     * The widget's data attributes, or an empty array when there is no widget.
     *
     * @param string $code The pasted embed code.
     *
     * @return array<string, string> Values keyed by name without "data-", such as "key".
     */
    public static function parse(string $code): array
    {
        if (trim($code) === '' || \strlen($code) > 20000) {
            return [];
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $code . '</body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $nodes = (new \DOMXPath($document))->query('//*[@data-grades-widget]');
        $element = $nodes ? $nodes->item(0) : null;

        if (!$element instanceof \DOMElement) {
            return [];
        }

        $attributes = [];

        foreach ($element->attributes as $attribute) {
            if (strpos($attribute->name, 'data-') === 0) {
                $attributes[substr($attribute->name, 5)] = $attribute->value;
            }
        }

        return self::validate($attributes);
    }

    /**
     * Settings from shortcode or Twig parameters, such as ['type' => 'carousel', 'key' => 'abc'].
     *
     * "type" (or "layout") becomes the widget type; other names become data attributes.
     * The same rules as parse() apply.
     *
     * @param array<mixed> $params
     *
     * @return array<string, string>
     */
    public static function fromParams(array $params): array
    {
        $attributes = [];

        foreach ($params as $name => $value) {
            if (!\is_string($name) || !is_scalar($value)) {
                continue;
            }
            if ($name === 'type' || $name === 'layout') {
                $name = 'grades-widget';
            }
            $attributes[$name] = (string) $value;
        }

        return self::validate($attributes);
    }

    /**
     * Settings from whatever a theme or shortcode passes: embed code, a settings map, or nothing.
     *
     * @param mixed $input
     *
     * @return array<string, string>
     */
    public static function settings($input): array
    {
        if (\is_array($input)) {
            return isset($input['code']) && \is_string($input['code'])
                ? self::parse($input['code'])
                : self::fromParams($input);
        }

        return \is_string($input) ? self::parse($input) : [];
    }

    /**
     * The embed code for stored settings: a single empty element with only the data attributes.
     *
     * @param array<string, string> $settings Settings from parse().
     */
    public static function build(array $settings): string
    {
        if (!$settings) {
            return '';
        }

        $attributes = '';

        foreach ($settings as $name => $value) {
            $attributes .= ' data-' . $name . '="' . self::escape($value) . '"';
        }

        return '<div' . $attributes . '></div>';
    }

    /**
     * Cleans pasted code for saving: rebuilt from the validated attributes only.
     *
     * @param mixed $value
     */
    public static function filter($value): string
    {
        return self::build(self::parse(\is_string($value) ? $value : ''));
    }

    /**
     * The widget element printed on the page, or an empty string without valid settings.
     *
     * @param array<string, string> $settings
     */
    public static function render(array $settings): string
    {
        // Settings may come from a hand-edited config file: check them again.
        $settings = self::validate($settings);

        if (!$settings) {
            return '';
        }

        // The rating pill sits inside a line of text.
        $tag = $settings['grades-widget'] === 'pill' ? 'span' : 'div';
        $attributes = ' class="grades-widget"';

        foreach ($settings as $name => $value) {
            $attributes .= ' data-' . $name . '="' . self::escape($value) . '"';
        }

        return '<' . $tag . $attributes . '></' . $tag . '>';
    }

    /**
     * Adds the loader before </body> once, when the page has a widget and no loader yet.
     */
    public static function addLoader(string $html): string
    {
        if (!preg_match('/<(?:div|span) class="grades-widget" data-/', $html)) {
            return $html;
        }

        if (preg_match('#<script\b[^>]*\bsrc\s*=\s*["\']?' . preg_quote(self::LOADER_URL, '#') . '#i', $html)) {
            return $html;
        }

        $position = strripos($html, '</body>');

        if ($position === false) {
            return $html;
        }

        return substr($html, 0, $position)
            . '<script src="' . self::LOADER_URL . '" defer></script>' . "\n"
            . substr($html, $position);
    }

    /**
     * Keeps only well-formed data attributes and requires a widget type and a key or showcase.
     *
     * @param array<mixed> $attributes Values keyed by name without "data-".
     *
     * @return array<string, string>
     */
    private static function validate(array $attributes): array
    {
        $settings = [];

        foreach ($attributes as $name => $value) {
            if (\is_string($name) && \is_string($value)
                && preg_match('/^[a-z][a-z0-9-]{0,40}$/', $name) && \strlen($value) <= 500) {
                $settings[$name] = $value;
            }
        }

        $valid = preg_match('/^[a-z]{1,30}$/', $settings['grades-widget'] ?? '')
            && preg_match('/^[A-Za-z0-9_-]{1,120}$/', $settings['key'] ?? $settings['showcase'] ?? '');

        if (!$valid) {
            return [];
        }

        // The widget type first, as in the embed code.
        return ['grades-widget' => $settings['grades-widget']] + $settings;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
