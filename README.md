# Filter Loop Grid for Elementor

A free WordPress plugin for instant AJAX search, taxonomy filtering, optional WooCommerce price filtering, result counting, and mobile filter popups in Elementor Pro Loop Grid. It works with regular posts, custom post types, and WooCommerce products while preserving the existing Loop Item design and query restrictions.

## Included widgets

- **Loop Grid Live Search** searches titles as the visitor types.
- **Loop Grid Taxonomy Filter** filters by categories, tags, product categories, product tags, or another public taxonomy.
- **Loop Grid Results Counter** displays a responsive cumulative count such as “Showing 6 of 12”.
- **Loop Grid Clear Filters** resets search, taxonomy selections, pagination, duplicate filters, and the counter with one customizable button.
- **Loop Grid Filter Popup** provides a nested popup container for any Elementor widgets, headings, or content.
- **Loop Grid Price Range** provides an optional WooCommerce dual-handle price slider with live filtering.

The six general widgets, including **Loop Grid Sort**, appear under **Filter Loop Grid**. The price slider appears in the separate **Loop Grid Filter WooCommerce** category immediately below it. All controls can target the same Loop Grid; the counter follows search, taxonomy, price, sorting, pagination, and clear actions automatically.

## Requirements

- WordPress 6.2 or newer.
- PHP 7.4 or newer.
- Elementor.
- Elementor Pro with the Loop Grid widget.
- WooCommerce is optional. It is required only when using **Loop Grid Price Range** or another product-specific feature; the plugin still installs and its general widgets keep working without WooCommerce.

## Languages

English is the source language. A complete Russian translation is bundled and loads automatically when the WordPress site language is set to **Русский**. The `languages` directory also contains the current POT template for WordPress.org and future community translations.

## Installation

1. In WordPress, open **Plugins > Add New Plugin > Upload Plugin**.
2. Select `instant-loop-grid-search-1.25.5.zip`, install it, and activate it.
3. Open the page or template in Elementor.
4. Set the target Loop Grid's **Advanced > CSS ID** to `instant-loop-grid`.
5. Add the **Loop Grid Live Search**, **Loop Grid Taxonomy Filter**, **Loop Grid Results Counter**, **Loop Grid Clear Filters**, **Loop Grid Filter Popup**, and/or **Loop Grid Price Range** widgets.

The default target selector is `#instant-loop-grid`. You can use another simple ID or class as long as the same selector is configured in every plugin widget targeting that grid.

After the first manual activation, WordPress opens the **Loop Grid Filters** dashboard once. It contains bilingual plugin information, author contacts, descriptions of every widget, and an interactive local demo. The demo never sends an AJAX request and does not modify site content.

Elementor's **Edit with AI** button is hidden only inside this plugin's widget panels; Elementor AI remains unchanged everywhere else.

## Search behavior

Search runs against `post_title`. Every entered word must occur in the title, so full copied titles, partial titles, punctuation, hyphens, and repeated spaces behave predictably. The original Loop Grid keeps its Loop Item template, columns, responsive settings, pagination, post type, taxonomy limits, and WooCommerce query restrictions.

The search widget includes:

- Configurable debounce, minimum characters, URL parameter, and target selector.
- Automatic selection of a Loop Grid detected in the current Elementor document.
- Responsive placeholder text and icon visibility.
- Elementor Icons support for search and clear icons.
- Responsive field states for Normal, Hover, and Focus.
- Responsive colors, backgrounds, borders, radii, padding, icon sizing, spacing, and hover scale.
- A configurable nothing-found message below the field.

## Taxonomy filtering

Choose any public taxonomy, including post categories/tags and WooCommerce product categories/tags. The filter supports:

- An optional **All** item.
- **Single** or **Multiple** selection. Multiple selected terms in one widget use OR; separate taxonomy widgets continue to use AND.
- Hidden or visible empty terms.
- Optional child terms in the complete taxonomy list.
- Separate responsive typography, spacing, nesting, borders, and interaction states for child terms.
- Child-term inclusion.
- Multiple filter widgets combined on one Loop Grid.
- A selected parent category with direct children or all descendants.
- Collapsible child categories rendered as inline tabs or a dropdown.
- Separate closed/open icons and responsive toggle state styling.
- Responsive Left, Right, and Space Between positioning for the dropdown icon.
- A Stretch layout alignment that distributes filter items across the available row width.
- Responsive layout plus Normal, Hover, Active, and Focus styling.
- A responsive, customizable nothing-found message shown directly below the taxonomy widget when it initiated an empty result.

## Results counter

The counter uses the Loop Grid query's exact total and the current pagination page. With six items per page it displays “Showing 6 of 12” on page one and “Showing 12 of 12” on page two. It does not run a second query or make an extra AJAX request. The text template, visibility, typography, alignment, spacing, colors, border, radius, and hover state can be configured responsively in Elementor.

## WooCommerce price range

The price widget is registered in the separate **Loop Grid Filter WooCommerce** Elementor category, but WooCommerce is not declared as a required plugin. Without WooCommerce, the editor shows an explanatory notice and the frontend price control stays hidden; every other suite widget remains available.

With WooCommerce active, the dual-handle slider can use the catalog's automatic minimum and maximum prices or a manual range. Price text can follow the handles, stay at the left and right edges, or be hidden independently on desktop, tablet, and mobile. Currency formatting, step, debounce, URL parameters, spacing, typography, track thickness, selected fill, handles, tooltips, borders, radii, Normal, Hover, Focus states, and the follow animation are configurable in Elementor.

Price conditions combine with title search and taxonomy selections, follow pagination, update duplicate price widgets, refresh the results counter, use the shared response cache, and reset through **Loop Grid Clear Filters**. Empty results are reported directly below the price widget that initiated the request, and extra space for scaled handles is calculated from the responsive handle size and Hover/Focus scale.

## Clear filters

The clear widget resets every search and taxonomy filter connected to the selected Loop Grid, including equivalent filters inside and outside a popup. It cancels active requests, clears matching URL parameters, restores the original grid and pagination, and refreshes the results counter without another AJAX request. Button text, icon visibility, icon choice and position, alignment, typography, spacing, borders, and Normal, Hover, and Focus states are responsive Elementor controls.

## Filter popup

The popup is a native nested Elementor widget. Drop headings, search fields, taxonomy filters, counters, buttons, or any other Elementor widgets into its inner container. Its trigger can stay in normal document flow or use a responsive Fixed position with configurable sides and offsets. The popup includes responsive sizing and styling, custom trigger and close icons, focus trapping, Escape and backdrop closing, and optional page-scroll locking. Every instance uses its own DOM references and dialog ID, so two or more popup widgets can safely share one page.

Unset tablet and mobile values inherit Desktop throughout the suite. A device-specific value only replaces Desktop after you explicitly change it for that device.

## Shortcodes

Search fallback:

```text
[instant_loop_search target_selector="#instant-loop-grid"]
```

Taxonomy filter fallback:

```text
[instant_loop_filter taxonomy="category" selection_mode="multiple" target_selector="#instant-loop-grid"]
```

For Theme Builder templates, you can explicitly pass the Elementor document ID:

```text
[instant_loop_search target_selector="#instant-loop-grid" document_id="123"]
```

## Author and support

Created by **Ilya BORSHIDZE**.

- Telegram: https://t.me/borshidzee
- Email: prototip1029@gmail.com
- PayPal: https://paypal.me/BORSHIDZE

The plugin is completely free and has no locked features. If it saves you time, you can support future development through PayPal.

## WordPress.org assets

The directory artwork is stored separately from the installable plugin, as required by WordPress.org:

- `../wordpress-org/assets/icon-128x128.png`
- `../wordpress-org/assets/icon-256x256.png`
- `../wordpress-org/assets/banner-772x250.png`
- `../wordpress-org/assets/banner-1544x500.png`

Copy these files to the top-level `/assets` directory of the WordPress.org SVN repository after the plugin is approved. Do not place them inside `trunk`, a version tag, or the installable ZIP.

The plugin does not collect analytics, track visitors, or contact external services automatically. Elementor and WooCommerce are trademarks of their respective owners; this independent plugin is not affiliated with or endorsed by those projects.

## Compatibility note

The public product name changed in version 1.14.0. The technical folder name, text domain, widget IDs, shortcodes, and query integration keys remain unchanged so existing Elementor pages and plugin updates continue to work.
