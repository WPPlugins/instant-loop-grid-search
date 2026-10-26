# Loop Grid Filter Suite for Elementor

A free WordPress plugin for instant AJAX search and taxonomy filtering in Elementor Pro Loop Grid. It works with regular posts, custom post types, and WooCommerce products while preserving the existing Loop Item design and query restrictions.

## Included widgets

- **Loop Grid Live Search** searches titles as the visitor types.
- **Loop Grid Taxonomy Filter** filters by categories, tags, product categories, product tags, or another public taxonomy.

Both widgets appear under the **Loop Grid Filter Suite** category in Elementor. They can target the same Loop Grid and combine their active conditions.

## Requirements

- WordPress 6.2 or newer.
- PHP 7.4 or newer.
- Elementor.
- Elementor Pro with the Loop Grid widget.
- WooCommerce is optional and is only required for product grids.

## Installation

1. In WordPress, open **Plugins > Add New Plugin > Upload Plugin**.
2. Select `instant-loop-grid-search-1.15.1.zip`, install it, and activate it.
3. Open the page or template in Elementor.
4. Set the target Loop Grid's **Advanced > CSS ID** to `instant-loop-grid`.
5. Add **Loop Grid Live Search** and/or **Loop Grid Taxonomy Filter** to the same page or template.

The default target selector is `#instant-loop-grid`. You can use another simple ID or class as long as the same selector is configured in every search/filter widget targeting that grid.

## Search behavior

Search runs against `post_title`. Every entered word must occur in the title, so full copied titles, partial titles, punctuation, hyphens, and repeated spaces behave predictably. The original Loop Grid keeps its Loop Item template, columns, responsive settings, pagination, post type, taxonomy limits, and WooCommerce query restrictions.

The search widget includes:

- Configurable debounce, minimum characters, URL parameter, and target selector.
- Responsive placeholder text and icon visibility.
- Elementor Icons support for search and clear icons.
- Responsive field states for Normal, Hover, and Focus.
- Responsive colors, backgrounds, borders, radii, padding, icon sizing, spacing, and hover scale.
- A configurable nothing-found message below the field.

## Taxonomy filtering

Choose any public taxonomy, including post categories/tags and WooCommerce product categories/tags. The filter supports:

- An optional **All** item.
- Hidden or visible empty terms.
- Child-term inclusion.
- Multiple filter widgets combined on one Loop Grid.
- A selected parent category with direct children or all descendants.
- Collapsible child categories rendered as inline tabs or a dropdown.
- Responsive layout plus Normal, Hover, Active, and Focus styling.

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
