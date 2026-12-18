<?php

/**
 * Checks of the admin save cleanup on Admin 1 and Admin2, with small Grav stand-ins: php tests/AdminSaveTest.php
 *
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

namespace Grav\Common {
    if (!class_exists(Plugin::class)) {
        /** Stand-in for Grav's Plugin: the container and an isAdmin() switch, nothing else. */
        abstract class Plugin
        {
            /** @var array<string, mixed> */
            public $grav;
            public bool $admin = false;
            /** @var array<string, mixed> */
            public array $enabled = [];

            /** @param array<string, mixed> $grav */
            public function __construct(array $grav = [])
            {
                $this->grav = $grav;
            }

            public function isAdmin(): bool
            {
                return $this->admin;
            }

            /** @param array<string, mixed> $events */
            protected function enable(array $events): void
            {
                $this->enabled += $events;
            }
        }
    }
}

namespace RocketTheme\Toolbox\Event {
    if (!class_exists(Event::class)) {
        /** Stand-in for the Toolbox event: array access over its arguments. */
        class Event extends \ArrayObject
        {
        }
    }
}

namespace {
    require __DIR__ . '/../grades-reviews.php';

    use Grav\Plugin\GradesReviewsPlugin;
    use RocketTheme\Toolbox\Event\Event;

    $failures = 0;
    $check = static function (string $name, bool $ok) use (&$failures): void {
        echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
        $failures += $ok ? 0 : 1;
    };

    /** The admin object as each Admin version sets it. */
    $admin = static function (?string $location, ?string $route): object {
        return new class ($location, $route) {
            public ?string $location;
            public ?string $route;
            /** @var array<int, array{0: string, 1: string}> */
            public array $messages = [];

            public function __construct(?string $location, ?string $route)
            {
                $this->location = $location;
                $this->route = $route;
            }

            public function setMessage(string $message, string $type): void
            {
                $this->messages[] = [$message, $type];
            }
        };
    };

    /** The saved settings object. */
    $settings = static function (string $code): object {
        return new class ($code) {
            /** @var array<string, mixed> */
            public array $data;

            public function __construct(string $code)
            {
                $this->data = ['enabled' => true, 'default_code' => $code];
            }

            /** @param mixed $default */
            public function get(string $key, $default = null)
            {
                return $this->data[$key] ?? $default;
            }

            /** @param mixed $value */
            public function set(string $key, $value): void
            {
                $this->data[$key] = $value;
            }
        };
    };

    $pasted = '<div data-grades-widget="carousel" data-key="demo" onclick="alert(1)"></div>'
        . '<script src="https://app.grades.com/embed/widget.js" defer></script>';
    $clean = '<div data-grades-widget="carousel" data-key="demo"></div>';

    // Route forms.
    $check('Admin 1 route is accepted', GradesReviewsPlugin::isSettingsRoute('plugins', 'grades-reviews'));
    $check('Admin2 route is accepted', GradesReviewsPlugin::isSettingsRoute(null, '/plugins/grades-reviews'));
    $check('Admin2 route with location is accepted', GradesReviewsPlugin::isSettingsRoute('plugins', '/plugins/grades-reviews'));
    $check('route without leading slash is accepted', GradesReviewsPlugin::isSettingsRoute(null, 'plugins/grades-reviews'));
    $check('route with trailing slash is accepted', GradesReviewsPlugin::isSettingsRoute('plugins', '/grades-reviews/'));
    $check('other plugin is refused', !GradesReviewsPlugin::isSettingsRoute('plugins', 'shortcode-core')
        && !GradesReviewsPlugin::isSettingsRoute(null, '/plugins/shortcode-core'));
    $check('bare route outside plugins is refused', !GradesReviewsPlugin::isSettingsRoute('pages', 'grades-reviews')
        && !GradesReviewsPlugin::isSettingsRoute(null, 'grades-reviews'));
    $check('themes route is refused', !GradesReviewsPlugin::isSettingsRoute(null, '/themes/grades-reviews'));
    $check('longer route is refused', !GradesReviewsPlugin::isSettingsRoute(null, '/plugins/grades-reviews/extra'));
    $check('missing route is refused', !GradesReviewsPlugin::isSettingsRoute('plugins', null));

    // Subscription: onAdminSave runs without onPluginsInitialized enabling it.
    $events = GradesReviewsPlugin::getSubscribedEvents();
    $check('onAdminSave is subscribed statically', ($events['onAdminSave'][0] ?? null) === 'onAdminSave');

    $plugin = new GradesReviewsPlugin();
    $plugin->admin = true;
    $plugin->onPluginsInitialized();
    $check('Admin 1 does not enable onAdminSave a second time', !isset($plugin->enabled['onAdminSave']));

    // Admin 1: isAdmin() true, location + route.
    $a1 = $admin('plugins', 'grades-reviews');
    $obj = $settings($pasted);
    $plugin = new GradesReviewsPlugin(['admin' => $a1]);
    $plugin->admin = true;
    $plugin->onPluginsInitialized();
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('Admin 1 save keeps only the widget settings', $obj->get('default_code') === $clean);

    // Admin2: API request, isAdmin() false, onPluginsInitialized ran the site branch.
    $a2 = $admin(null, '/plugins/grades-reviews');
    $obj = $settings($pasted);
    $plugin = new GradesReviewsPlugin(['admin' => $a2]);
    $plugin->admin = false;
    $plugin->onPluginsInitialized();
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('Admin2 save keeps only the widget settings', $obj->get('default_code') === $clean);
    $check('Admin2 save leaves other settings alone', $obj->get('enabled') === true);

    $obj = $settings('<script>alert(1)</script>');
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('Admin2 save of a non-widget code stores nothing', $obj->get('default_code') === '');
    $check('Admin2 save of a non-widget code shows an error', ($a2->messages[0][1] ?? null) === 'error');

    $obj = $settings('');
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('empty code saves without an error', $obj->get('default_code') === '' && \count($a2->messages) === 1);

    // Other saves are not touched.
    $obj = $settings($pasted);
    $plugin = new GradesReviewsPlugin(['admin' => $admin(null, '/plugins/shortcode-core')]);
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('other plugin save is not touched', $obj->get('default_code') === $pasted);

    $obj = $settings($pasted);
    $plugin = new GradesReviewsPlugin([]);
    $plugin->onAdminSave(new Event(['object' => $obj]));
    $check('save without admin is not touched', $obj->get('default_code') === $pasted);

    $plugin = new GradesReviewsPlugin(['admin' => $a2]);
    $plugin->onAdminSave(new Event(['object' => 'not an object']));
    $check('non-object save is ignored', true);

    echo $failures ? "$failures failed" . PHP_EOL : 'All passed' . PHP_EOL;
    exit($failures ? 1 : 0);
}
