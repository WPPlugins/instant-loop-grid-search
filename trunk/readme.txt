=== Filter Loop Grid for Elementor ===
Contributors: borshidze
Tags: elementor, loop grid, ajax search, filters, popup
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.25.5
Donate link: https://paypal.me/BORSHIDZE
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live search, sorting, taxonomy and WooCommerce price filters, counters, reset controls, and filter popups for Elementor Pro Loop Grid.

== Description ==

Filter Loop Grid for Elementor adds seven native Elementor widgets:

* Loop Grid Live Search — instant AJAX title search for posts and WooCommerce products.
* Loop Grid Taxonomy Filter — category, tag, product category, product tag, and public taxonomy filtering.
* Loop Grid Results Counter — a responsive “Showing 6 of 12” counter that follows pagination, search, and filters.
* Loop Grid Clear Filters — a customizable button that resets search, taxonomy filters, pagination, duplicate filter widgets, and the results counter together.
* Loop Grid Filter Popup — a nested, responsive popup for any Elementor widgets or containers, with Static and parent-bound Sticky triggers.
* Loop Grid Price Range — an optional WooCommerce dual-handle price filter with live values, responsive display modes, and complete Elementor styling.
* Loop Grid Sort — a customizable responsive select for date, update time, title, comments, menu order, price, sales, rating, reviews, sale status, stock status, and SKU sorting.

The original Loop Grid renders every result, so your Loop Item template, responsive columns,
pagination, query restrictions, product filters, and empty-state design remain intact. Search and
taxonomy and price filters can work together on the same grid without resetting each other.

WooCommerce is optional. The main plugin and its six general Loop Grid widgets continue to work
without WooCommerce; only Loop Grid Price Range waits for WooCommerce to be activated.

Everything is available for free. There are no premium-only controls or locked features.

Elementor and WooCommerce are trademarks of their respective owners. This independent plugin is
not affiliated with or endorsed by those projects.

Created by Ilya BORSHIDZE. Telegram: https://t.me/borshidzee | Email: prototip1029@gmail.com
Support development: https://paypal.me/BORSHIDZE

== Installation ==

1. Upload the ZIP through Plugins > Add New Plugin > Upload Plugin.
2. Activate the plugin. Elementor and Elementor Pro must already be active.
3. Set Advanced > CSS ID on the target Loop Grid to `instant-loop-grid`.
4. Add the search, taxonomy filter, results counter, clear button, popup, and/or price range widgets to the same page or template.
5. Keep the default target selector, or enter the same simple CSS ID or class in the widgets you use.

== Frequently Asked Questions ==

= Does the plugin require Elementor Pro? =

Yes. Elementor Pro is required because Loop Grid is an Elementor Pro widget. WooCommerce is optional.

= Does it work with WooCommerce products? =

Yes. Search matches product titles, the taxonomy widget supports product categories and product tags, and Loop Grid Price Range filters products by price. WooCommerce remains optional for every non-product feature.

= Can search and filters be used together? =

Yes. Give both widgets the same Loop Grid CSS selector. Their active conditions are combined.

= Is any functionality paid? =

No. The complete plugin is free and all controls are available after activation.

= Is Russian available? =

Yes. English is the source language and a complete Russian translation is bundled. It loads automatically when the WordPress site language is set to Russian.

= Where can I find the widget demos? =

Open Loop Grid Filters in the WordPress admin menu. The page contains an interactive local demo, widget descriptions, author contacts, and support links. It opens once after the first activation.

= Does it replace my Loop Item template? =

No. Elementor renders the existing Loop Grid and its original Loop Item template during AJAX updates.

== Privacy ==

The plugin does not collect analytics, track visitors, or contact external services automatically.
Telegram and PayPal links are opened only when an administrator explicitly clicks them.

== Credits ==

Plugin artwork and directory assets by Ilya BORSHIDZE, licensed under GPLv2 or later.

== Changelog ==

= 1.25.5 =
* Fixed Plugin Check's unsafe database identifier warning by preparing the WooCommerce lookup table name with WordPress's `%i` placeholder.
* Prevented scrolling inside a long sorting menu from triggering popup repositioning and jumping back to the top.
* Renamed the plugin to Filter Loop Grid for Elementor while keeping its existing WordPress.org slug and update path.

= 1.25.4 =
* Moved open sorting dropdowns to the browser top layer so popup overflow cannot clip them on desktop or mobile.
* Prevented long dropdown options from shrinking and overlapping when the menu becomes scrollable.
* Raised open sorting menus above neighboring popup content while preserving the configured design.
* Added the author email to the plugin screen, Elementor widget cards, dashboard, and documentation.

= 1.25.3 =
* Fixed responsive device controls overlapping Show/Hide choices in Elementor.
* Restored Elementor's native label layout for block labels and long translated controls.
* Kept compact device spacing limited to the widget sections that require it.

= 1.25.2 =
* Added a dedicated sorting spinner and stopped using the dropdown arrow as a loading indicator.
* Made dropdown height content-driven and limited it only when the list would leave the viewport, with automatic upward opening when useful.
* Added None, Fade, Slide, Scale, and Blur dropdown animations with duration in seconds and easing controls.
* Prevented long option labels from creating horizontal scrolling and shortened several Russian Elementor control labels.
* Restored compact device-switcher spacing and translated-label wrapping across every plugin widget panel.
* Preserved placeholder defaults where the displayed value exactly matches the widget's base CSS.

= 1.25.1 =
* Replaced the native sorting select with a fully customizable and keyboard-accessible dropdown.
* Added an optional icon to every sort choice and independent dropdown option styles for normal, hover, selected, and focus states.
* Converted the field icon, value, and arrow to collision-free flex elements with responsive gaps and padding controls.
* Added dropdown background, border, radius, shadow, offset, padding, typography, icon size, and option spacing controls.
* Fixed left, center, and right widget alignment by applying width and alignment to the complete sorting control.
* Replaced hard-coded Elementor dimension values with visible placeholder defaults that match the actual CSS.

= 1.25.0 =
* Added the Loop Grid Sort Elementor widget for posts, custom post types, and WooCommerce products.
* Added reorderable and renamable sort choices, including date, modified date, title, comments, menu order, price, sales, rating, review count, sale status, stock status, and SKU.
* Added responsive labels, visibility, width, padding, typography, icon, colors, borders, radii, hover and focus styling, URL persistence, and per-widget empty messages.
* Integrated sorting with live search, taxonomy filters, price filtering, pagination, duplicate sort controls, result counters, response caching, and Clear Filters.
* Added indexed WooCommerce sorting through the product lookup table while keeping WooCommerce optional.

Older release history is available in `changelog.txt`.
