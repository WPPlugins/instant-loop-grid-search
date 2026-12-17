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

Free AJAX search, category filters, and sorting for Elementor Pro Loop Grid. Works with WordPress posts and WooCommerce products.

== Description ==

Add live search, filters, and sorting to your existing Elementor Pro Loop Grid. Visitors can find posts or WooCommerce products by title and refine the results without reloading the page. Elementor renders your original Loop Item template and responsive layout.

= Quick start in 30 seconds =

https://www.youtube.com/watch?v=E6qT1q2PHjY

[Try the live demo](https://alexivanov-h3.cloud/borsh-library/demo/) and switch between **Posts** and **Products** to test the filters.

= Widget video tutorials =

[Watch the full playlist on YouTube](https://www.youtube.com/playlist?list=PLcAO16xJTAJ8) or start with the widget you need. All five lessons include English captions and chapter markers.

1. [Connect Live Search to a Loop Grid](https://www.youtube.com/watch?v=VI9nUfPmtn4&list=PLcAO16xJTAJ8) (3:09)
2. [Filter by category, subcategory, or multiple terms](https://www.youtube.com/watch?v=HSgyYuWAso0&list=PLcAO16xJTAJ8) (3:05)
3. [Add a WooCommerce price slider, results counter, and reset button](https://www.youtube.com/watch?v=0WWLSp4Bgd0&list=PLcAO16xJTAJ8) (2:28)
4. [Build a mobile filter popup with a sticky button](https://www.youtube.com/watch?v=DW9_bYgQgmo&list=PLcAO16xJTAJ8) (2:54)
5. [Sort posts and WooCommerce products with a custom dropdown](https://www.youtube.com/watch?v=VKxOdaWj_XY&list=PLcAO16xJTAJ8) (2:50)

= Seven free Elementor widgets =

* **Loop Grid Live Search** — search post and product titles as you type.
* **Loop Grid Taxonomy Filter** — filter by categories, tags, product categories, product tags, and public custom taxonomies. Supports multiple selections and child terms.
* **Loop Grid Sort** — offer sorting by date, title, and other fields. For products, add price, ratings, sales, stock, and sale status.
* **Loop Grid Price Range** — let shoppers set minimum and maximum prices with a dual-handle slider.
* **Loop Grid Results Counter** — show a count such as “Showing 6 of 12” that updates with filters and pagination.
* **Loop Grid Clear Filters** — reset search, filters, and sorting with one button.
* **Loop Grid Filter Popup** — group filters and other Elementor widgets in a customizable popup with a static or sticky trigger.

Use the same grid as the target for controls that should work together. Style the widgets for desktop, tablet, and mobile in Elementor.

All seven widgets are free. Elementor and Elementor Pro are required for Loop Grid. WooCommerce is required for product features, including the price slider.

Elementor and WooCommerce are trademarks of their respective owners. This independent plugin is
not affiliated with or endorsed by those projects.

English is the default language, and a Russian translation is included. Created by [Ilya BORSHIDZE](https://profiles.wordpress.org/borshidze/).

**Contact:** [Telegram](https://t.me/borshidzee) · [Email](mailto:prototip1029@gmail.com) · [Instagram](https://www.instagram.com/borshidze/) · [WhatsApp](https://wa.link/1b4xfa).

== Installation ==

1. Install and activate Filter Loop Grid for Elementor. Make sure Elementor and Elementor Pro are active.
2. Edit a page that has an Elementor Pro Loop Grid.
3. Add a widget from **Filter Loop Grid** and choose your grid under **Target Loop Grid**. Use the same target in each control that should update that grid.
4. For the price slider, activate WooCommerce and add **Loop Grid Price Range** from **Loop Grid Filter WooCommerce**.
5. Publish the Elementor page and try the filters on the front end.

== Screenshots ==

1. Live search updates the Loop Grid as you type, showing only matching posts.
2. Filter posts by category and see the active selection and updated results count.
3. Filter WooCommerce products by price and sort the results from highest to lowest.
4. Open the mobile filter popup to adjust categories, price, and sorting while browsing products.
5. Choose which Loop Grid the Live Search widget should update in the Elementor editor.

== Frequently Asked Questions ==

= Does the plugin require Elementor Pro? =

Yes. Elementor Pro is required because Loop Grid is an Elementor Pro widget. WooCommerce is optional.

= Does it work with WooCommerce products? =

Yes. Search matches product titles, the taxonomy widget supports product categories and product tags, and Loop Grid Price Range filters products by price. WooCommerce remains optional for every non-product feature.

= Can search and filters be used together? =

Yes. Choose the same **Target Loop Grid** in both widgets. The grid updates using their combined criteria.

= What if my grid is missing from the target list? =

Give the grid a unique **CSS ID** under **Advanced**. Choose **Manual selector / another document** in the filter and enter the ID with `#` in **Loop Grid CSS selector**. For example, enter `#blog-grid` if the CSS ID is `blog-grid`.

= Is any functionality paid? =

No. The complete plugin is free and all controls are available after activation.

= Is Russian available? =

Yes. English is the source language and a complete Russian translation is bundled. It loads automatically when the WordPress site language is set to Russian.

= Where can I find the widget demos? =

You can [try the public demo](https://alexivanov-h3.cloud/borsh-library/demo/) or open **Loop Grid Filters** in your WordPress dashboard for the local demo and widget descriptions.

= Does it replace my Loop Item template? =

No. Elementor renders the existing Loop Grid and its original Loop Item template during AJAX updates.

== Privacy ==

The plugin does not collect analytics, track visitors, or contact external services automatically.
Contact and donation links open when clicked.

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
