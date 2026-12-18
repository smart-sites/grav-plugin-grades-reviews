# Grades.com Reviews for Grav

Show your Google reviews and reviews from other sites on your Grav site with a Grades.com review widget, added with a
shortcode or a Twig function. Reviews update on their own, so new reviews appear without editing your pages.

![Grades.com review carousel widget on a Grav page: Google review cards with star ratings and a 4.1 average from 260 reviews](https://raw.githubusercontent.com/smart-sites/grav-plugin-grades-reviews/main/assets/screenshot.png)

## Layouts

Choose the design in Grades.com; the plugin shows whichever one you pick:

- Rating badge
- Review button
- Carousel
- Grid
- List with replies
- Spotlight quote
- Floating badge

See them all at [grades.com/widgets](https://www.grades.com/widgets).

## Requirements

- Grav 1.7 or Grav 2.0
- A Grades.com plan with Review Widgets (Starter and up)
- For the shortcode: the [Shortcode Core](https://github.com/getgrav/grav-plugin-shortcode-core) plugin. Without it,
  the Twig function still works.

## Installation

With the Grav Package Manager:

```
bin/gpm install grades-reviews
```

Or in the Admin panel, go to Plugins > Add, search for "Grades.com Reviews" and install it.

To install by hand, download the latest release, unzip it into `user/plugins` and rename the folder to `grades-reviews`.

## Setup

1. In Grades.com, open [Review Widgets](https://my.grades.com/review-widgets), choose a design and copy its code.
2. In the Grav Admin panel, go to Plugins > Grades.com Reviews, paste the code into "Default widget code" and save.
   (Without Admin, copy `grades-reviews.yaml` to `user/config/plugins/grades-reviews.yaml` and paste it there.)
3. Add `[grades-widget]` to any page, or `{{ grades_widget() }}` to a theme template.

## Shortcode

```
[grades-widget]
```

Shows the default widget from the plugin settings.

```
[grades-widget type="carousel" key="YOUR_WIDGET_KEY"]
```

Shows a widget from its settings. `type` is the layout (`layout` works too) and `key` is the widget key from the
embed code. Any other setting in the embed code can be given the same way, without the `data-` prefix, such as
`theme="dark"`.

```
[grades-widget]<div data-grades-widget="grid" data-key="YOUR_WIDGET_KEY"></div>[/grades-widget]
```

Shows a widget from pasted embed code, for a page that needs a different widget from the default.

## Twig function

```twig
{{ grades_widget() }}
{{ grades_widget({type: 'carousel', key: 'YOUR_WIDGET_KEY', theme: 'dark'}) }}
{{ grades_widget('<div data-grades-widget="grid" data-key="YOUR_WIDGET_KEY"></div>') }}
```

With no argument it shows the default widget. On Grav 2, `grades_widget()` is also allowed in page content Twig
(`process: twig: true`) under the Twig sandbox.

## Privacy and security

Only the widget's settings (the `data-*` attributes of the widget element) are kept from pasted code. Scripts, styles
and any other markup in the pasted code are never stored or printed: the Admin panel saves only the cleaned settings,
and the settings are checked again when the widget is printed. Every value is escaped.

The plugin adds the Grades.com loader (`https://app.grades.com/embed/widget.js`) once per page, just before
`</body>`, however many widgets the page has, and only on pages that have a widget. If your theme already loads it,
the plugin does not add it again. The visitor's browser loads the widget from app.grades.com.

The plugin needs no API key. The key in the widget code is a publishable key that only reads public reviews.

## Tests

```
php tests/WidgetCodeTest.php
php tests/AdminSaveTest.php
```

Checks the parser, the parameter rules, the printed element, the loader and the settings cleanup on save (Admin 1 and
Admin2), with no Grav needed. The tests are in the repository only, not in the release package.

## Support

- Integrations: [grades.com/integrations](https://www.grades.com/integrations)
- Help: support@grades.com
- Bugs: [GitHub issues](https://github.com/smart-sites/grav-plugin-grades-reviews/issues)

## License

MIT; see `LICENSE`. The widget loaded from app.grades.com is part of the Grades.com service and is covered by the
[Grades.com Terms](https://www.grades.com/terms), not by this license.
