# Loop Grid Filter Suite for Elementor

A free WordPress plugin for instant AJAX search, taxonomy filtering, and result counting in Elementor Pro Loop Grid. It works with regular posts, custom post types, and WooCommerce products while preserving the existing Loop Item design and query restrictions.

## Included widgets

- **Loop Grid Live Search** searches titles as the visitor types.
- **Loop Grid Taxonomy Filter** filters by categories, tags, product categories, product tags, or another public taxonomy.
- **Loop Grid Results Counter** displays a responsive cumulative count such as “Showing 6 of 12”.

All three widgets appear under the **Loop Grid Filter Suite** category in Elementor. They can target the same Loop Grid; the counter follows search, filter, and pagination changes automatically.

## Requirements

- WordPress 6.2 or newer.
- PHP 7.4 or newer.
- Elementor.
- Elementor Pro with the Loop Grid widget.
- WooCommerce is optional and is only required for product grids.

## Installation

1. In WordPress, open **Plugins > Add New Plugin > Upload Plugin**.
2. Select `instant-loop-grid-search-1.18.2.zip`, install it, and activate it.
3. Open the page or template in Elementor.
4. Set the target Loop Grid's **Advanced > CSS ID** to `instant-loop-grid`.
5. Add **Loop Grid Live Search**, **Loop Grid Taxonomy Filter**, and/or **Loop Grid Results Counter** to the same page or template.

The default target selector is `#instant-loop-grid`. You can use another simple ID or class as long as the same selector is configured in every plugin widget targeting that grid.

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

## Results counter

The counter uses the Loop Grid query's exact total and the current pagination page. With six items per page it displays “Showing 6 of 12” on page one and “Showing 12 of 12” on page two. It does not run a second query or make an extra AJAX request. The text template, visibility, typography, alignment, spacing, colors, border, radius, and hover state can be configured responsively in Elementor.

## Shortcodes

Search fallback:

```text
[instant_loop_search target_selector="#instant-loop-grid"]
```

Taxonomy filter fallback:

```text
[instant_loop_filter taxonomy="category" target_selector="#instant-loop-grid"]
```

For Theme Builder templates, you can explicitly pass the Elementor document ID:

```text
[instant_loop_search target_selector="#instant-loop-grid" document_id="123"]
```

## Author and support

Created by **Ilya BORSHIDZE**.

- Telegram: https://t.me/borshidzee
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
