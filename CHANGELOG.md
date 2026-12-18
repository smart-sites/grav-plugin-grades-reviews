# v1.0.1
## 2026-12-17

1. [](#bugfix)
    * Grav 2 with Admin2: pasted widget code is now cleaned on save, like on Admin 1 (thanks to rhukster)
    * The settings page is recognized by both route forms, `grades-reviews` and `/plugins/grades-reviews`
1. [](#improved)
    * Tests are left out of the release package

# v1.0.0
## 2026-12-16

1. [](#new)
    * First release
    * `[grades-widget]` shortcode (needs the Shortcode Core plugin) and `grades_widget()` Twig function
    * Default widget code in the plugin settings
    * Only the widget's data attributes are kept from pasted code; scripts are never stored or printed
    * The Grades.com loader is added once per page, however many widgets the page has
