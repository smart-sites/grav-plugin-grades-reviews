<?php

/**
 * @package    Grades.com Reviews
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin;

use Grav\Common\Plugin;
use Grav\Plugin\GradesReviews\WidgetCode;
use RocketTheme\Toolbox\Event\Event;

require_once __DIR__ . '/classes/WidgetCode.php';

/**
 * Shows Grades.com review widgets through a shortcode and the grades_widget() Twig function.
 */
class GradesReviewsPlugin extends Plugin
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized' => ['onPluginsInitialized', 0],
            // Subscribed here, not in onPluginsInitialized: isAdmin() is false during Admin2's API requests.
            'onAdminSave' => ['onAdminSave', 0],
            // Grav 2: lets grades_widget() run in page-content Twig under the sandbox.
            'onBuildTwigSandboxPolicy' => ['onBuildTwigSandboxPolicy', 0],
        ];
    }

    /**
     * grades_widget() is safe for content authors: it only prints validated data attributes.
     */
    public function onBuildTwigSandboxPolicy(Event $event): void
    {
        $functions = $event['functions'];
        $functions[] = 'grades_widget';
        $event['functions'] = $functions;
    }

    public function onPluginsInitialized(): void
    {
        if ($this->isAdmin()) {
            return;
        }

        $this->enable([
            'onTwigInitialized' => ['onTwigInitialized', 0],
            // Only fired when the Shortcode Core plugin is installed.
            'onShortcodeHandlers' => ['onShortcodeHandlers', 0],
            'onOutputGenerated' => ['onOutputGenerated', -100],
        ]);
    }

    /**
     * Registers [grades-widget].
     */
    public function onShortcodeHandlers(): void
    {
        $this->grav['shortcode']->registerAllShortcodes(__DIR__ . '/shortcodes');
    }

    /**
     * Registers grades_widget() for themes.
     */
    public function onTwigInitialized(): void
    {
        $this->grav['twig']->twig()->addFunction(
            new \Twig\TwigFunction('grades_widget', [$this, 'widget'], ['is_safe' => ['html']])
        );
    }

    /**
     * The widget element for embed code, a settings map, or (with nothing) the default widget code.
     *
     * @param mixed $input
     */
    public function widget($input = null): string
    {
        if ($input === null || $input === '' || $input === []) {
            $input = (string) $this->config->get('plugins.grades-reviews.default_code', '');
        }

        return WidgetCode::render(WidgetCode::settings($input));
    }

    /**
     * Adds the Grades.com loader once per page that has a widget, whatever the theme prints.
     */
    public function onOutputGenerated(): void
    {
        $output = $this->grav->output;

        if (\is_string($output)) {
            $this->grav->output = WidgetCode::addLoader($output);
        }
    }

    /**
     * Saves only the widget settings of the default widget code, never scripts.
     */
    public function onAdminSave(Event $event): void
    {
        $admin = $this->grav['admin'] ?? null;
        $object = $event['object'] ?? null;

        if (!$admin || !self::isSettingsRoute($admin->location ?? null, $admin->route ?? null)
            || !\is_object($object) || !method_exists($object, 'get') || !method_exists($object, 'set')) {
            return;
        }

        $code = (string) $object->get('default_code', '');
        $clean = WidgetCode::filter($code);
        $object->set('default_code', $clean);

        if (trim($code) !== '' && $clean === '' && method_exists($admin, 'setMessage')) {
            $admin->setMessage('This is not a Grades.com widget code. Copy the whole code again from Review Widgets.', 'error');
        }
    }

    /**
     * True for this plugin's settings page: Admin 1 (location "plugins", route "grades-reviews")
     * or Admin2 (route "/plugins/grades-reviews").
     *
     * @param mixed $location
     * @param mixed $route
     */
    public static function isSettingsRoute($location, $route): bool
    {
        if (!\is_string($route)) {
            return false;
        }

        $route = trim($route, '/');

        if (strpos($route, 'plugins/') === 0) {
            $location = 'plugins';
            $route = substr($route, \strlen('plugins/'));
        }

        return $location === 'plugins' && $route === 'grades-reviews';
    }
}
