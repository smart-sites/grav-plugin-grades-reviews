<?php

/**
 * Plain PHP checks of the parser, printer and loader, no Grav needed: php tests/WidgetCodeTest.php
 *
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

require __DIR__ . '/../classes/WidgetCode.php';

use Grav\Plugin\GradesReviews\WidgetCode;

$failures = 0;
$check = static function (string $name, bool $ok) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
};

// Parser (same cases as the Drupal and Joomla modules).
$check('script only is refused', WidgetCode::parse('<script>alert(1)</script>') === []);
$check('empty is refused', WidgetCode::filter('') === '');
$check('widget without key is refused', WidgetCode::parse('<div data-grades-widget="carousel"></div>') === []);
$check('bad key is refused', WidgetCode::parse('<div data-grades-widget="carousel" data-key="a b"></div>') === []);
$check('bad type is refused', WidgetCode::parse('<div data-grades-widget="x1" data-key="k"></div>') === []);
$check('non-string is refused', WidgetCode::filter(['x']) === '');
$check('very long code is refused', WidgetCode::parse('<div data-grades-widget="list" data-key="k"></div>' . str_repeat(' ', 20001)) === []);

$code = '<div data-grades-widget="carousel" data-key="demo" data-theme="dark" onclick="alert(1)" style="x"'
    . ' data-label="A &quot;quoted&quot; &lt;b&gt;" data-x_y="no"></div>'
    . '<script src="https://example.com/evil.js"></script>';
$saved = WidgetCode::filter($code);
$check('filter keeps only data attributes', $saved === '<div data-grades-widget="carousel" data-key="demo" data-theme="dark" data-label="A &quot;quoted&quot; &lt;b&gt;"></div>');
$check('saved code parses to the same settings', WidgetCode::parse($saved) === ['grades-widget' => 'carousel', 'key' => 'demo', 'theme' => 'dark', 'label' => 'A "quoted" <b>']);
$check('filter is stable', WidgetCode::filter($saved) === $saved);
$check('saved code has no script', stripos($saved, 'script') === false && strpos($saved, 'onclick') === false);
$check('showcase instead of key is accepted', WidgetCode::parse('<span data-grades-widget="pill" data-showcase="abc_1"></span>') !== []);
$check('first widget wins', WidgetCode::parse('<div data-grades-widget="badge" data-key="one"></div><div data-grades-widget="list" data-key="two"></div>')['key'] === 'one');
$check('long values are dropped', !isset(WidgetCode::parse('<div data-grades-widget="list" data-key="k" data-note="' . str_repeat('a', 501) . '"></div>')['note']));
$check('UTF-8 survives', WidgetCode::parse('<div data-grades-widget="list" data-key="k" data-label="Café ★"></div>')['label'] === 'Café ★');
$check('widget inside other markup is found', WidgetCode::parse('<p>Hi</p><section><div data-grades-widget="grid" data-key="k"></div></section><script>x()</script>') === ['grades-widget' => 'grid', 'key' => 'k']);

// Parameters (shortcode and Twig).
$check('type and key parameters', WidgetCode::fromParams(['type' => 'carousel', 'key' => 'demo', 'theme' => 'dark']) === ['grades-widget' => 'carousel', 'key' => 'demo', 'theme' => 'dark']);
$check('layout is an alias of type', WidgetCode::fromParams(['layout' => 'grid', 'key' => 'k']) === ['grades-widget' => 'grid', 'key' => 'k']);
$check('parameters without key are refused', WidgetCode::fromParams(['type' => 'carousel']) === []);
$check('event handler parameters are dropped', WidgetCode::fromParams(['type' => 'list', 'key' => 'k', 'on click' => 'x', 'Onload' => 'y']) === ['grades-widget' => 'list', 'key' => 'k']);
$check('non-scalar parameters are dropped', WidgetCode::fromParams(['type' => 'list', 'key' => 'k', 'x' => ['a']]) === ['grades-widget' => 'list', 'key' => 'k']);
$check('settings() reads code', WidgetCode::settings($code)['key'] === 'demo');
$check('settings() reads code parameter', WidgetCode::settings(['code' => $code])['key'] === 'demo');
$check('settings() reads a map', WidgetCode::settings(['type' => 'badge', 'key' => 'k'])['grades-widget'] === 'badge');
$check('settings() refuses other input', WidgetCode::settings(42) === [] && WidgetCode::settings(null) === []);

// Printed element, with hostile values that could only come from a hand-edited config file.
$html = WidgetCode::render(['grades-widget' => 'carousel', 'key' => 'k', 'label' => '"><script>alert(1)</script>', 'bad name' => 'x']);
$check('render escapes values and drops bad names', $html === '<div class="grades-widget" data-grades-widget="carousel" data-key="k" data-label="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"></div>');
$check('pill prints a span', str_starts_with(WidgetCode::render(['grades-widget' => 'pill', 'key' => 'k']), '<span class="grades-widget" data-grades-widget="pill"'));
$check('nothing printed without settings', WidgetCode::render([]) === '');
$check('nothing printed for invalid settings', WidgetCode::render(['grades-widget' => 'list', 'key' => 'a b']) === '');
$check('render never prints the loader', strpos(WidgetCode::render(WidgetCode::parse($code)), 'script') === false);

// Loader once per page.
$loader = '<script src="https://app.grades.com/embed/widget.js" defer></script>';
$two = '<html><body>' . WidgetCode::render(['grades-widget' => 'carousel', 'key' => 'a'])
    . WidgetCode::render(['grades-widget' => 'pill', 'key' => 'b']) . '</body></html>';
$page = WidgetCode::addLoader($two);
$check('loader added once for two widgets', substr_count($page, $loader) === 1);
$check('loader goes before </body>', strpos($page, $loader . "\n</body>") !== false);
$check('loader not added twice', WidgetCode::addLoader($page) === $page);
$check('existing loader is kept alone', WidgetCode::addLoader(str_replace('</body>', '<script defer src="https://app.grades.com/embed/widget.js"></script></body>', $two)) === str_replace('</body>', '<script defer src="https://app.grades.com/embed/widget.js"></script></body>', $two));
$check('no widget, no loader', WidgetCode::addLoader('<html><body><p>Hi</p></body></html>') === '<html><body><p>Hi</p></body></html>');
$check('no </body>, no change', WidgetCode::addLoader('<div class="grades-widget" data-grades-widget="list" data-key="k"></div>') === '<div class="grades-widget" data-grades-widget="list" data-key="k"></div>');
$check('text mentioning a widget is not a widget', WidgetCode::addLoader('<body><code>&lt;div class="grades-widget" data-x&gt;</code></body>') === '<body><code>&lt;div class="grades-widget" data-x&gt;</code></body>');

echo $failures ? "$failures failed" . PHP_EOL : 'All passed' . PHP_EOL;
exit($failures ? 1 : 0);
