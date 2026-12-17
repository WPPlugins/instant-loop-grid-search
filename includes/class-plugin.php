<?php
/**
 * Core plugin runtime.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {
	/** @var self|null */
	private static $instance = null;

	/** @var string */
	private $search_term = '';

	/** @var int */
	private $search_page = 1;

	/** @var bool */
	private $assets_localized = false;

	/** @var string */
	private $admin_page_hook = '';

	/** @var bool */
	private $is_rendering_search = false;

	/** @var string */
	private $fallback_post_type = '';

	/** @var bool */
	private $fallback_query_applied = false;

	/** @var string */
	private $filter_taxonomy = '';

	/** @var array<int,int> */
	private $filter_terms = array();

	/** @var bool */
	private $filter_include_children = true;

	/** @var array<int,array<string,mixed>> */
	private $filter_clauses = array();

	/** @var float|null */
	private $price_min = null;

	/** @var float|null */
	private $price_max = null;

	/** @var string */
	private $sort_order = 'default';

	/** @var \WP_Query|null */
	private $loop_grid_query = null;

	/** @var string */
	private $loop_grid_element_id = '';

	/** @var array<int,array<string,string>> */
	private $loop_grid_options_cache = array();

	/**
	 * Singleton accessor.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_ajax_ilgs_search', array( $this, 'ajax_search' ) );
		add_action( 'wp_ajax_nopriv_ilgs_search', array( $this, 'ajax_search' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_styles' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_scripts' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_activation_redirect' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_elementor_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'begin_loop_grid_capture' ) );
		add_filter( 'elementor/widget/render_content', array( $this, 'inject_loop_grid_stats' ), 10, 2 );
		add_action( 'elementor/frontend/widget/after_render', array( $this, 'end_loop_grid_capture' ) );
		add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
		add_action( 'created_term', array( $this, 'clear_term_options_cache' ) );
		add_action( 'edited_term', array( $this, 'clear_term_options_cache' ) );
		add_action( 'delete_term', array( $this, 'clear_term_options_cache' ) );
		add_filter( 'posts_where', array( $this, 'filter_title_where' ), 999, 2 );
		add_filter( 'posts_clauses', array( $this, 'filter_sort_clauses' ), 999, 2 );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_shortcode( 'instant_loop_search', array( $this, 'shortcode' ) );
		add_shortcode( 'instant_loop_filter', array( $this, 'filter_shortcode' ) );
	}

	/**
	 * Explain missing dependencies without breaking the site.
	 */
	public function dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = '';
		if ( ! did_action( 'elementor/loaded' ) ) {
			$message = __( 'Filter Loop Grid for Elementor requires Elementor.', 'instant-loop-grid-search' );
		} elseif ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$message = __( 'Filter Loop Grid for Elementor requires Elementor Pro because Loop Grid is a Pro widget.', 'instant-loop-grid-search' );
		}

		if ( $message ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
		}
	}

	/**
	 * Add author and support links to the Installed Plugins screen.
	 *
	 * @param array<int,string> $links       Existing plugin metadata links.
	 * @param string            $plugin_file Current plugin basename.
	 * @return array<int,string>
	 */
	public function plugin_row_meta( $links, $plugin_file ) {
		if ( plugin_basename( ILGS_FILE ) !== $plugin_file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( 'https://t.me/borshidzee' ),
			esc_html__( 'Telegram', 'instant-loop-grid-search' )
		);
		$links[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( 'mailto:prototip1029@gmail.com' ),
			esc_html__( 'Email', 'instant-loop-grid-search' )
		);
		$links[] = sprintf(
			'<span>%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a></span>',
			esc_html__( 'Want to support this free plugin?', 'instant-loop-grid-search' ),
			esc_url( 'https://paypal.me/BORSHIDZE' ),
			esc_html__( 'Donate via PayPal', 'instant-loop-grid-search' )
		);

		return $links;
	}

	/**
	 * Return a compact author card for both Elementor widget panels.
	 *
	 * @return string
	 */
	public function get_elementor_branding_html() {
		return sprintf(
			'<div class="ilgs-author-card"><span class="ilgs-author-card__eyebrow">%1$s</span><strong>Ilya BORSHIDZE</strong><div class="ilgs-author-card__links"><a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a><span aria-hidden="true">&middot;</span><a href="%4$s">%5$s</a><span aria-hidden="true">&middot;</span><a href="%6$s" target="_blank" rel="noopener noreferrer">%7$s</a></div></div>',
			esc_html__( 'Created by', 'instant-loop-grid-search' ),
			esc_url( 'https://t.me/borshidzee' ),
			esc_html__( 'Telegram', 'instant-loop-grid-search' ),
			esc_url( 'mailto:prototip1029@gmail.com' ),
			esc_html__( 'Email', 'instant-loop-grid-search' ),
			esc_url( 'https://paypal.me/BORSHIDZE' ),
			esc_html__( 'Support via PayPal', 'instant-loop-grid-search' )
		);
	}

	/**
	 * Refresh the parent-category selector after taxonomy terms change.
	 */
	public function clear_term_options_cache() {
		delete_transient( 'ilgs_parent_term_options' );
	}

	/**
	 * Register front-end assets.
	 */
	public function register_assets() {
		wp_register_style(
			'ilgs-search',
			ILGS_URL . 'assets/search.css',
			array(),
			ILGS_VERSION
		);

		wp_register_script(
			'ilgs-search',
			ILGS_URL . 'assets/search.js',
			array(),
			ILGS_VERSION,
			true
		);
	}

	/**
	 * Register the native Elementor widget when Elementor is available.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widget manager.
	 */
	public function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once ILGS_PATH . 'includes/class-elementor-widget.php';
		require_once ILGS_PATH . 'includes/class-elementor-filter-widget.php';
		require_once ILGS_PATH . 'includes/class-elementor-counter-widget.php';
		require_once ILGS_PATH . 'includes/class-elementor-clear-widget.php';
		require_once ILGS_PATH . 'includes/class-elementor-price-widget.php';
		require_once ILGS_PATH . 'includes/class-elementor-sort-widget.php';
		$widgets_manager->register( new Elementor_Widget() );
		$widgets_manager->register( new Elementor_Filter_Widget() );
		$widgets_manager->register( new Elementor_Counter_Widget() );
		$widgets_manager->register( new Elementor_Clear_Widget() );
		$widgets_manager->register( new Elementor_Price_Widget() );
		$widgets_manager->register( new Elementor_Sort_Widget() );
		if ( class_exists( '\\Elementor\\Modules\\NestedElements\\Base\\Widget_Nested_Base' ) ) {
			require_once ILGS_PATH . 'includes/class-elementor-popup-widget.php';
			$widgets_manager->register( new Elementor_Popup_Widget() );
		}
	}

	/**
	 * Return Loop Grid widgets saved in the current Elementor document.
	 *
	 * The array key is the stable Elementor element ID. The empty option keeps
	 * manual selectors available for Theme Builder and advanced configurations.
	 *
	 * @param int $document_id Optional Elementor document ID.
	 * @return array<string,string>
	 */
	public function get_loop_grid_options( $document_id = 0 ) {
		$document_id = absint( $document_id );
		if ( ! $document_id && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$document_id = absint( wp_unslash( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! $document_id ) {
			$document_id = absint( get_the_ID() );
		}

		$options = array(
			'' => esc_html__( 'Manual selector / another document', 'instant-loop-grid-search' ),
		);

		if ( ! $document_id || ! class_exists( '\\Elementor\\Plugin' ) || empty( \Elementor\Plugin::$instance->documents ) ) {
			return $options;
		}
		if ( isset( $this->loop_grid_options_cache[ $document_id ] ) ) {
			return $this->loop_grid_options_cache[ $document_id ];
		}

		$document = \Elementor\Plugin::$instance->documents->get( $document_id );
		if ( ! $document ) {
			return $options;
		}

		$elements = $document->get_elements_data();
		$grids    = array();
		if ( is_array( $elements ) ) {
			$this->collect_loop_grid_options( $elements, $grids );
		}

		foreach ( $grids as $index => $grid ) {
			$number = $index + 1;
			if ( '' !== $grid['css_id'] ) {
				$options[ $grid['id'] ] = sprintf(
					/* translators: 1: Loop Grid number, 2: CSS ID. */
					esc_html__( 'Loop Grid %1$d — CSS ID: #%2$s', 'instant-loop-grid-search' ),
					$number,
					$grid['css_id']
				);
			} else {
				$options[ $grid['id'] ] = sprintf(
					/* translators: 1: Loop Grid number, 2: Elementor element ID. */
					esc_html__( 'Loop Grid %1$d — Elementor ID: %2$s', 'instant-loop-grid-search' ),
					$number,
					$grid['id']
				);
			}
		}

		$this->loop_grid_options_cache[ $document_id ] = $options;
		return $options;
	}

	/**
	 * Pick the first detected Loop Grid for new and existing widgets.
	 *
	 * @param array<string,string> $options Loop Grid control options.
	 * @return string
	 */
	public function get_default_loop_grid_id( $options ) {
		$element_ids = array_values( array_filter( array_keys( $options ) ) );
		return 1 === count( $element_ids ) ? sanitize_key( $element_ids[0] ) : '';
	}

	/**
	 * Resolve automatic Loop Grid selection or the legacy manual settings.
	 *
	 * @param array<string,mixed> $settings         Widget settings.
	 * @param string              $default_query_id Query key used in manual mode.
	 * @return array{selector:string,query_id:string,element_id:string}
	 */
	public function resolve_loop_grid_target( $settings, $default_query_id = 'instant_loop_search' ) {
		$element_id = sanitize_key( $settings['target_grid'] ?? '' );
		if ( $element_id && preg_match( '/^[a-z0-9_-]+$/i', $element_id ) ) {
			return array(
				'selector'   => '[data-id="' . $element_id . '"]',
				'query_id'   => sanitize_key( $default_query_id ),
				'element_id' => $element_id,
			);
		}

		return array(
			'selector'   => $this->sanitize_target_selector( $settings['target_selector'] ?? '' ),
			'query_id'   => sanitize_key( $settings['query_id'] ?? $default_query_id ) ?: sanitize_key( $default_query_id ),
			'element_id' => '',
		);
	}

	/**
	 * Start capturing the query used by an Elementor Loop Grid.
	 *
	 * The captured object receives its found_posts value after WordPress runs the
	 * query, so the result counter can use exact totals without another request.
	 *
	 * @param \Elementor\Widget_Base $widget Elementor widget being rendered.
	 */
	public function begin_loop_grid_capture( $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || 'loop-grid' !== $widget->get_name() ) {
			return;
		}

		$this->loop_grid_query      = null;
		$this->loop_grid_element_id = method_exists( $widget, 'get_id' ) ? (string) $widget->get_id() : '';
		add_action( 'pre_get_posts', array( $this, 'capture_loop_grid_query' ), 1000 );
	}

	/**
	 * Remember the main content query while a Loop Grid is rendering.
	 *
	 * @param \WP_Query $query Query about to run.
	 */
	public function capture_loop_grid_query( $query ) {
		if ( '' === $this->loop_grid_element_id || $this->loop_grid_query || ! $query instanceof \WP_Query ) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		if ( 'elementor_library' === $post_type || ( is_array( $post_type ) && in_array( 'elementor_library', $post_type, true ) ) ) {
			return;
		}

		$this->loop_grid_query = $query;
	}

	/**
	 * Add exact pagination totals to the rendered Loop Grid markup.
	 *
	 * @param string                 $content Rendered widget content.
	 * @param \Elementor\Widget_Base $widget  Elementor widget instance.
	 * @return string
	 */
	public function inject_loop_grid_stats( $content, $widget ) {
		if (
			! is_object( $widget ) ||
			! method_exists( $widget, 'get_name' ) ||
			'loop-grid' !== $widget->get_name() ||
			! $this->loop_grid_query instanceof \WP_Query
		) {
			return $content;
		}

		$query    = $this->loop_grid_query;
		$total    = max( 0, (int) $query->found_posts );
		$count    = max( 0, (int) $query->post_count );
		$per_page = (int) $query->get( 'posts_per_page' );
		$page     = max( 1, (int) $query->get( 'paged' ), (int) $query->get( 'page' ) );

		if ( $per_page < 1 ) {
			$per_page = max( 1, $count, $total );
		}
		if ( $total < $count ) {
			$total = $count;
		}

		$shown = min( $total, max( 0, ( ( $page - 1 ) * $per_page ) + $count ) );
		$stats = sprintf(
			'<span class="ilgs-grid-stats" data-ilgs-grid-stats data-total="%1$d" data-shown="%2$d" data-page="%3$d" data-per-page="%4$d" hidden></span>',
			$total,
			$shown,
			$page,
			$per_page
		);

		return $content . $stats;
	}

	/**
	 * Stop query capture after the current Loop Grid has rendered.
	 *
	 * @param \Elementor\Widget_Base $widget Elementor widget being rendered.
	 */
	public function end_loop_grid_capture( $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || 'loop-grid' !== $widget->get_name() ) {
			return;
		}

		remove_action( 'pre_get_posts', array( $this, 'capture_loop_grid_query' ), 1000 );
		$this->loop_grid_query      = null;
		$this->loop_grid_element_id = '';
	}

	/**
	 * Keep both plugin widgets together in Elementor's widget panel.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor categories manager.
	 */
	public function register_elementor_category( $elements_manager ) {
		$elements_manager->add_category(
			'ilgs-widgets',
			array(
				'title' => esc_html__( 'Filter Loop Grid', 'instant-loop-grid-search' ),
				'icon'  => 'eicon-filter',
			)
		);
		$elements_manager->add_category(
			'ilgs-woocommerce',
			array(
				'title' => esc_html__( 'Loop Grid Filter WooCommerce', 'instant-loop-grid-search' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	/**
	 * Keep responsive device buttons aligned inside this widget's editor panel.
	 */
	public function enqueue_editor_styles() {
		wp_enqueue_style(
			'ilgs-editor',
			ILGS_URL . 'assets/editor.css',
			array(),
			ILGS_VERSION
		);
	}

	/**
	 * Make empty tablet/mobile fields visibly inherit their desktop value.
	 */
	public function enqueue_editor_scripts() {
		wp_enqueue_script(
			'ilgs-editor',
			ILGS_URL . 'assets/editor.js',
			array(),
			ILGS_VERSION,
			true
		);
	}

	/**
	 * Register a compact plugin dashboard in WordPress admin.
	 */
	public function register_admin_page() {
		$this->admin_page_hook = add_menu_page(
			__( 'Filter Loop Grid', 'instant-loop-grid-search' ),
			__( 'Loop Grid Filters', 'instant-loop-grid-search' ),
			'manage_options',
			'instant-loop-grid-search',
			array( $this, 'render_admin_page' ),
			'dashicons-filter',
			58
		);
	}

	/**
	 * Load dashboard assets only on the plugin page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( ! $this->admin_page_hook || $this->admin_page_hook !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'ilgs-admin',
			ILGS_URL . 'assets/admin.css',
			array( 'dashicons' ),
			ILGS_VERSION
		);
		wp_enqueue_script(
			'ilgs-admin',
			ILGS_URL . 'assets/admin.js',
			array(),
			ILGS_VERSION,
			true
		);
	}

	/**
	 * Open the local demo once after the first manual activation.
	 */
	public function maybe_activation_redirect() {
		if ( ! get_transient( 'ilgs_activation_redirect' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		delete_transient( 'ilgs_activation_redirect' );
		update_option( 'ilgs_onboarding_complete', '1', false );

		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=instant-loop-grid-search#welcome' ) );
		exit;
	}

	/**
	 * Render the bilingual plugin overview and local interactive demo.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'instant-loop-grid-search' ) );
		}

		$widgets = array(
			array(
				'icon'        => 'dashicons-search',
				'title'       => __( 'Loop Grid Live Search', 'instant-loop-grid-search' ),
				'description' => __( 'Instantly searches Loop Grid item titles without reloading the page.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-filter',
				'title'       => __( 'Loop Grid Taxonomy Filter', 'instant-loop-grid-search' ),
				'description' => __( 'Filters posts or products by categories, tags, and other public taxonomies, including child terms and multiple selection.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-editor-ol',
				'title'       => __( 'Loop Grid Results Counter', 'instant-loop-grid-search' ),
				'description' => __( 'Shows the cumulative number of displayed items and the total number of matching results.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-dismiss',
				'title'       => __( 'Loop Grid Clear Filters', 'instant-loop-grid-search' ),
				'description' => __( 'Resets search, taxonomy, price, pagination, and matching duplicate widgets with one button.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-admin-page',
				'title'       => __( 'Loop Grid Filter Popup', 'instant-loop-grid-search' ),
				'description' => __( 'Creates a responsive nested Elementor popup for filters, headings, containers, and any other widgets.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-money-alt',
				'title'       => __( 'Loop Grid Price Range', 'instant-loop-grid-search' ),
				'description' => __( 'Adds a customizable WooCommerce minimum and maximum price slider while keeping WooCommerce optional for the rest of the plugin.', 'instant-loop-grid-search' ),
			),
			array(
				'icon'        => 'dashicons-sort',
				'title'       => __( 'Loop Grid Sort', 'instant-loop-grid-search' ),
				'description' => __( 'Sorts posts and products by date, update time, title, comments, price, sales, rating, reviews, sale status, stock, or SKU.', 'instant-loop-grid-search' ),
			),
		);
		?>
		<div class="wrap ilgs-admin" id="welcome">
			<section class="ilgs-admin__hero">
				<div class="ilgs-admin__hero-copy">
					<span class="ilgs-admin__version"><?php echo esc_html( sprintf( /* translators: %s: Plugin version. */ __( 'Version %s', 'instant-loop-grid-search' ), ILGS_VERSION ) ); ?></span>
					<h1><?php echo esc_html__( 'Filter Loop Grid for Elementor', 'instant-loop-grid-search' ); ?></h1>
					<p class="ilgs-admin__lead"><?php echo esc_html__( 'Fast AJAX search, sorting, filters, counters, reset controls, and responsive popups for Elementor Pro Loop Grid.', 'instant-loop-grid-search' ); ?></p>
					<p class="ilgs-admin__free"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php echo esc_html__( 'Everything is free: no paid plans, locked controls, analytics, or automatic external requests.', 'instant-loop-grid-search' ); ?></p>
					<div class="ilgs-admin__actions">
						<a class="button button-primary" href="https://t.me/borshidzee" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Telegram', 'instant-loop-grid-search' ); ?></a>
						<a class="button" href="mailto:prototip1029@gmail.com"><?php echo esc_html__( 'Email', 'instant-loop-grid-search' ); ?></a>
						<a class="button" href="https://paypal.me/BORSHIDZE" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Support via PayPal', 'instant-loop-grid-search' ); ?></a>
					</div>
					<p class="ilgs-admin__language-note"><?php echo esc_html__( 'This page is available in English and Russian and follows your WordPress profile language.', 'instant-loop-grid-search' ); ?></p>
				</div>
				<div class="ilgs-admin__hero-mark" aria-hidden="true"><span class="dashicons dashicons-filter"></span></div>
			</section>

			<section class="ilgs-admin__section">
				<div class="ilgs-admin__section-heading">
					<div>
						<h2><?php echo esc_html__( 'About the plugin', 'instant-loop-grid-search' ); ?></h2>
						<p><?php echo esc_html__( 'The suite preserves your existing Loop Item design and works with posts, custom post types, and WooCommerce products. Filters can be combined and configured responsively in Elementor.', 'instant-loop-grid-search' ); ?></p>
					</div>
				</div>
			</section>

			<section class="ilgs-admin__section">
				<div class="ilgs-admin__section-heading"><div><h2><?php echo esc_html__( 'Included widgets', 'instant-loop-grid-search' ); ?></h2><p><?php echo esc_html__( 'Every widget includes responsive controls and is available without payment.', 'instant-loop-grid-search' ); ?></p></div></div>
				<div class="ilgs-admin__widget-grid">
					<?php foreach ( $widgets as $widget ) : ?>
						<article class="ilgs-admin__widget-card">
							<span class="dashicons <?php echo esc_attr( $widget['icon'] ); ?>" aria-hidden="true"></span>
							<div><h3><?php echo esc_html( $widget['title'] ); ?></h3><p><?php echo esc_html( $widget['description'] ); ?></p></div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="ilgs-admin__section ilgs-admin__demo" data-ilgs-admin-demo data-counter-template="<?php echo esc_attr__( 'Showing {shown} of {total}', 'instant-loop-grid-search' ); ?>" data-empty-text="<?php echo esc_attr__( 'No demo items match the selected filters.', 'instant-loop-grid-search' ); ?>">
				<div class="ilgs-admin__section-heading"><div><h2><?php echo esc_html__( 'Interactive demo', 'instant-loop-grid-search' ); ?></h2><p><?php echo esc_html__( 'Try the widgets together. This local demo changes only the example cards below and never sends a request.', 'instant-loop-grid-search' ); ?></p></div></div>
				<div class="ilgs-admin__demo-toolbar">
					<label class="screen-reader-text" for="ilgs-demo-search"><?php echo esc_html__( 'Search demo items', 'instant-loop-grid-search' ); ?></label>
					<div class="ilgs-admin__demo-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input id="ilgs-demo-search" type="search" placeholder="<?php echo esc_attr__( 'Search demo items', 'instant-loop-grid-search' ); ?>" data-ilgs-demo-search></div>
					<div class="ilgs-admin__demo-categories" role="group" aria-label="<?php echo esc_attr__( 'Demo categories', 'instant-loop-grid-search' ); ?>">
						<button type="button" class="button is-active" data-ilgs-demo-category="all" aria-pressed="true"><?php echo esc_html__( 'All', 'instant-loop-grid-search' ); ?></button>
						<button type="button" class="button" data-ilgs-demo-category="posts" aria-pressed="false"><?php echo esc_html__( 'Posts', 'instant-loop-grid-search' ); ?></button>
						<button type="button" class="button" data-ilgs-demo-category="products" aria-pressed="false"><?php echo esc_html__( 'Products', 'instant-loop-grid-search' ); ?></button>
					</div>
					<label class="ilgs-admin__demo-sort"><span><?php echo esc_html__( 'Sort by', 'instant-loop-grid-search' ); ?></span><select data-ilgs-demo-sort><option value="default"><?php echo esc_html__( 'Default Loop Grid order', 'instant-loop-grid-search' ); ?></option><option value="title_asc"><?php echo esc_html__( 'Title: A to Z', 'instant-loop-grid-search' ); ?></option><option value="price_asc"><?php echo esc_html__( 'Price: low to high', 'instant-loop-grid-search' ); ?></option><option value="price_desc"><?php echo esc_html__( 'Price: high to low', 'instant-loop-grid-search' ); ?></option></select></label>
					<div class="ilgs-admin__demo-price">
						<label for="ilgs-demo-price"><?php echo esc_html__( 'Maximum demo price', 'instant-loop-grid-search' ); ?>: <output data-ilgs-demo-price-output>50</output></label>
						<input id="ilgs-demo-price" type="range" min="10" max="50" step="5" value="50" data-ilgs-demo-price>
					</div>
					<div class="ilgs-admin__demo-actions">
						<button type="button" class="button" data-ilgs-demo-clear><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><?php echo esc_html__( 'Clear filters', 'instant-loop-grid-search' ); ?></button>
						<button type="button" class="button button-primary" data-ilgs-demo-popup-open><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><?php echo esc_html__( 'Open filter popup', 'instant-loop-grid-search' ); ?></button>
					</div>
				</div>
				<p class="ilgs-admin__demo-counter" data-ilgs-demo-counter aria-live="polite"></p>
				<div class="ilgs-admin__demo-grid">
					<article data-ilgs-demo-item data-category="posts" data-price="10" data-title="ajax search guide"><span><?php echo esc_html__( 'Post', 'instant-loop-grid-search' ); ?></span><h3><?php echo esc_html__( 'AJAX Search Guide', 'instant-loop-grid-search' ); ?></h3><strong>10</strong></article>
					<article data-ilgs-demo-item data-category="products" data-price="25" data-title="woocommerce filter setup"><span><?php echo esc_html__( 'Product', 'instant-loop-grid-search' ); ?></span><h3><?php echo esc_html__( 'WooCommerce Filter Setup', 'instant-loop-grid-search' ); ?></h3><strong>25</strong></article>
					<article data-ilgs-demo-item data-category="posts" data-price="35" data-title="portfolio case study"><span><?php echo esc_html__( 'Post', 'instant-loop-grid-search' ); ?></span><h3><?php echo esc_html__( 'Portfolio Case Study', 'instant-loop-grid-search' ); ?></h3><strong>35</strong></article>
					<article data-ilgs-demo-item data-category="posts" data-price="45" data-title="popup layout tutorial"><span><?php echo esc_html__( 'Post', 'instant-loop-grid-search' ); ?></span><h3><?php echo esc_html__( 'Popup Layout Tutorial', 'instant-loop-grid-search' ); ?></h3><strong>45</strong></article>
				</div>
				<p class="ilgs-admin__demo-empty" data-ilgs-demo-empty hidden><?php echo esc_html__( 'No demo items match the selected filters.', 'instant-loop-grid-search' ); ?></p>
				<div class="ilgs-admin__demo-overlay" data-ilgs-demo-popup hidden>
					<div class="ilgs-admin__demo-dialog" role="dialog" aria-modal="true" aria-labelledby="ilgs-demo-dialog-title">
						<button type="button" class="ilgs-admin__demo-close" data-ilgs-demo-popup-close aria-label="<?php echo esc_attr__( 'Close demo', 'instant-loop-grid-search' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
						<h3 id="ilgs-demo-dialog-title"><?php echo esc_html__( 'Demo filter popup', 'instant-loop-grid-search' ); ?></h3>
						<p><?php echo esc_html__( 'The real popup accepts any nested Elementor containers and widgets. This demo shows the opening and closing behavior.', 'instant-loop-grid-search' ); ?></p>
					</div>
				</div>
			</section>

			<section class="ilgs-admin__support">
				<div><h2><?php echo esc_html__( 'Support the project', 'instant-loop-grid-search' ); ?></h2><p><?php echo esc_html__( 'The plugin is free and maintained independently. If it saves you time, you can support future development or contact the author directly.', 'instant-loop-grid-search' ); ?></p></div>
				<div class="ilgs-admin__actions"><a class="button button-primary" href="https://t.me/borshidzee" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Contact on Telegram', 'instant-loop-grid-search' ); ?></a><a class="button" href="mailto:prototip1029@gmail.com"><?php echo esc_html__( 'Contact by email', 'instant-loop-grid-search' ); ?></a><a class="button" href="https://paypal.me/BORSHIDZE" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Support via PayPal', 'instant-loop-grid-search' ); ?></a></div>
			</section>
		</div>
		<?php
	}

	/**
	 * Shortcode fallback.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'placeholder'     => 'Search...',
				'placeholder_tablet' => '',
				'placeholder_mobile' => '',
				'label'           => 'Search posts',
				'show_search_icon' => 'yes',
				'show_search_icon_tablet' => '',
				'show_search_icon_mobile' => '',
				'show_clear_icon'  => 'yes',
				'show_clear_icon_tablet' => '',
				'show_clear_icon_mobile' => '',
				'show_empty_message' => 'yes',
				'show_empty_message_tablet' => '',
				'show_empty_message_mobile' => '',
				'empty_message'    => __( 'Nothing found.', 'instant-loop-grid-search' ),
				'empty_message_tablet' => '',
				'empty_message_mobile' => '',
				'target_selector' => '#instant-loop-grid',
				'query_id'        => 'instant_loop_search',
				'document_id'     => get_the_ID(),
				'debounce'        => 250,
				'min_chars'       => 1,
				'update_url'      => 'no',
				'url_param'       => 'loop_search',
			),
			$atts,
			'instant_loop_search'
		);

		return $this->render_search( $atts );
	}

	/**
	 * Taxonomy filter shortcode fallback.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function filter_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'taxonomy'       => 'category',
				'selection_mode'  => 'single',
				'term_scope'      => 'all',
				'parent_term'     => '',
				'children_depth'  => 'direct',
				'children_collapsible' => 'yes',
				'children_expanded' => 'no',
				'show_all'       => 'yes',
				'show_child_terms' => 'yes',
				'all_label'      => __( 'All', 'instant-loop-grid-search' ),
				'hide_empty'     => 'yes',
				'include_children' => 'yes',
				'terms_limit'     => 100,
				'target_selector' => '#instant-loop-grid',
				'query_id'        => 'instant_loop_filter',
				'document_id'     => get_the_ID(),
				'update_url'      => 'no',
				'url_param'       => 'loop_filter',
				'label'           => __( 'Filter content', 'instant-loop-grid-search' ),
			),
			$atts,
			'instant_loop_filter'
		);

		return $this->render_filter( $atts );
	}

	/**
	 * Render the taxonomy filter control.
	 *
	 * @param array<string,mixed> $settings Filter settings.
	 * @return string
	 */
	public function render_filter( $settings ) {
		$this->enqueue_assets();

		$taxonomy       = sanitize_key( $settings['taxonomy'] ?? 'category' );
		$taxonomy       = taxonomy_exists( $taxonomy ) ? $taxonomy : 'category';
		$selection_mode = 'multiple' === ( $settings['selection_mode'] ?? 'single' ) ? 'multiple' : 'single';
		$term_scope     = 'children' === ( $settings['term_scope'] ?? 'all' ) ? 'children' : 'all';
		$parent_term    = null;
		if ( 'children' === $term_scope ) {
			$parent_value = sanitize_text_field( $settings['parent_term'] ?? '' );
			if ( preg_match( '/^([a-z0-9_-]+):(\d+)$/i', $parent_value, $parent_match ) ) {
				$parent_taxonomy = sanitize_key( $parent_match[1] );
				$parent_object   = get_taxonomy( $parent_taxonomy );
				$parent_candidate = get_term( absint( $parent_match[2] ), $parent_taxonomy );
				if ( $parent_object && $parent_object->public && $parent_object->hierarchical && $parent_candidate && ! is_wp_error( $parent_candidate ) ) {
					$taxonomy    = $parent_taxonomy;
					$parent_term = $parent_candidate;
				}
			}
			if ( ! $parent_term ) {
				$term_scope = 'all';
			}
		}
		$target         = $this->resolve_loop_grid_target( $settings, 'instant_loop_filter' );
		$target_selector = $target['selector'];
		$query_id        = $target['query_id'];
		$document_id    = absint( $settings['document_id'] ?? get_the_ID() );
		$terms_limit    = min( 200, max( 1, absint( $settings['terms_limit'] ?? 100 ) ) );
		$show_all       = $this->is_enabled( $settings['show_all'] ?? 'yes' );
		$show_child_terms = $this->is_enabled( $settings['show_child_terms'] ?? 'yes' );
		$hide_empty     = $this->is_enabled( $settings['hide_empty'] ?? 'yes' );
		$include_children = $this->is_enabled( $settings['include_children'] ?? 'yes' );
		$children_depth = 'all' === ( $settings['children_depth'] ?? 'direct' ) ? 'all' : 'direct';
		$children_collapsible = $this->is_enabled( $settings['children_collapsible'] ?? 'yes' );
		$children_expanded = $this->is_enabled( $settings['children_expanded'] ?? 'no' ) || ! $children_collapsible;
		$update_url     = $this->is_enabled( $settings['update_url'] ?? 'no' );
		$url_param      = sanitize_key( $settings['url_param'] ?? 'loop_filter' );
		$label          = sanitize_text_field( $settings['label'] ?? __( 'Filter content', 'instant-loop-grid-search' ) );
		$all_label      = sanitize_text_field( $settings['all_label'] ?? __( 'All', 'instant-loop-grid-search' ) );
		$all_label_tablet = sanitize_text_field( $settings['all_label_tablet'] ?? '' );
		$all_label_mobile = sanitize_text_field( $settings['all_label_mobile'] ?? '' );
		$empty_message = sanitize_text_field( $settings['empty_message'] ?? __( 'Nothing found.', 'instant-loop-grid-search' ) );
		$empty_message_tablet = sanitize_text_field( $settings['empty_message_tablet'] ?? '' );
		$empty_message_mobile = sanitize_text_field( $settings['empty_message_mobile'] ?? '' );

		$term_args = array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => $hide_empty,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'number'     => $terms_limit,
			);
		if ( $parent_term ) {
			$term_args[ 'all' === $children_depth ? 'child_of' : 'parent' ] = $parent_term->term_id;
		} elseif ( ! $show_child_terms ) {
			$taxonomy_object = get_taxonomy( $taxonomy );
			if ( $taxonomy_object && $taxonomy_object->hierarchical ) {
				$term_args['parent'] = 0;
			}
		}
		$terms = get_terms( $term_args );
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}

		$instance_id = wp_unique_id( 'ilgs-filter-' );
		$status_id   = $instance_id . '-status';
		$config      = array(
			'action'          => 'ilgs_search',
			'targetSelector'  => $target_selector,
			'queryId'         => $query_id ?: 'instant_loop_filter',
			'documentId'      => $document_id,
			'taxonomy'        => $taxonomy,
			'selectionMode'   => $selection_mode,
			'includeChildren' => $include_children,
			'termScope'       => $term_scope,
			'parentTerm'      => $parent_term ? (string) $parent_term->term_id : '',
			'collapsible'     => $children_collapsible,
			'expanded'        => $children_expanded,
			'updateUrl'       => $update_url,
			'urlParam'        => $url_param ?: 'loop_filter',
			'allLabels'       => array(
				'desktop' => $all_label,
				'tablet'  => $all_label_tablet,
				'mobile'  => $all_label_mobile,
			),
			'emptyMessages'   => array(
				'desktop' => $empty_message,
				'tablet'  => $empty_message_tablet,
				'mobile'  => $empty_message_mobile,
			),
			'messages'        => array(
				'loading' => __( 'Filtering…', 'instant-loop-grid-search' ),
				'updated' => __( 'Filter results updated.', 'instant-loop-grid-search' ),
				'error'   => __( 'Filtering is temporarily unavailable. Please try again.', 'instant-loop-grid-search' ),
				'missing' => __( 'Loop Grid was not found. Check the target selector.', 'instant-loop-grid-search' ),
			),
		);
		$has_active = $show_all || (bool) $parent_term;
		$children_id = $instance_id . '-children';
		$closed_toggle_icon = $this->get_filter_toggle_icon_html( $settings['closed_toggle_icon'] ?? array(), 'closed' );
		$open_toggle_icon   = $this->get_filter_toggle_icon_html( $settings['open_toggle_icon'] ?? array(), 'open' );

		ob_start();
		?>
		<div class="ilgs-filter" data-ilgs-filter data-ilgs-filter-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="ilgs-filter__items" role="group" aria-label="<?php echo esc_attr( $label ); ?>" aria-describedby="<?php echo esc_attr( $status_id ); ?>">
				<?php if ( $show_all && ! $parent_term ) : ?>
					<button class="ilgs-filter__button is-active" type="button" data-ilgs-term="" aria-pressed="true">
						<span class="ilgs-filter__label" data-ilgs-all-label><?php echo esc_html( $all_label ); ?></span>
					</button>
				<?php endif; ?>
				<?php if ( $parent_term ) : ?>
					<div class="ilgs-filter__branch<?php echo $children_expanded ? ' is-open' : ''; ?>" data-ilgs-branch>
						<div class="ilgs-filter__parent-row">
							<button class="ilgs-filter__button ilgs-filter__parent is-active" type="button" data-ilgs-term="<?php echo esc_attr( (string) $parent_term->term_id ); ?>" aria-pressed="true" aria-expanded="<?php echo $children_expanded ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $children_id ); ?>">
								<span class="ilgs-filter__label"><?php echo esc_html( $parent_term->name ); ?></span>
							</button>
							<?php if ( $children_collapsible && $terms ) : ?>
								<button class="ilgs-filter__toggle" type="button" data-ilgs-toggle aria-label="<?php echo esc_attr__( 'Toggle child categories', 'instant-loop-grid-search' ); ?>" aria-expanded="<?php echo $children_expanded ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $children_id ); ?>">
									<span class="ilgs-filter__toggle-icon ilgs-filter__toggle-icon--closed"><?php echo $closed_toggle_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="ilgs-filter__toggle-icon ilgs-filter__toggle-icon--open"><?php echo $open_toggle_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</button>
							<?php endif; ?>
						</div>
						<div class="ilgs-filter__children" id="<?php echo esc_attr( $children_id ); ?>" data-ilgs-children<?php echo $children_expanded ? '' : ' hidden'; ?>>
							<?php foreach ( $terms as $term ) : ?>
								<?php $term_depth = max( 0, count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) ) - count( get_ancestors( $parent_term->term_id, $taxonomy, 'taxonomy' ) ) - 1 ); ?>
								<button class="ilgs-filter__button ilgs-filter__child" type="button" data-ilgs-term="<?php echo esc_attr( (string) $term->term_id ); ?>" data-depth="<?php echo esc_attr( (string) $term_depth ); ?>" style="--ilgs-child-depth: <?php echo esc_attr( (string) $term_depth ); ?>;" aria-pressed="false">
									<span class="ilgs-filter__label"><?php echo esc_html( $term->name ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				<?php else : ?>
					<?php foreach ( $terms as $term ) : ?>
						<?php
						$term_depth     = count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) );
						$is_child_term  = $term_depth > 0;
						$term_classes   = 'ilgs-filter__button';
						$term_classes  .= $is_child_term ? ' ilgs-filter__child' : '';
						$term_classes  .= $has_active ? '' : ' is-active';
						?>
						<button class="<?php echo esc_attr( $term_classes ); ?>" type="button" data-ilgs-term="<?php echo esc_attr( (string) $term->term_id ); ?>"<?php echo $is_child_term ? ' data-depth="' . esc_attr( (string) $term_depth ) . '" style="--ilgs-child-depth: ' . esc_attr( (string) $term_depth ) . ';"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-pressed="<?php echo $has_active ? 'false' : 'true'; ?>">
							<span class="ilgs-filter__label"><?php echo esc_html( $term->name ); ?></span>
						</button>
						<?php $has_active = true; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<div class="ilgs-filter__status" id="<?php echo esc_attr( $status_id ); ?>" role="status" aria-live="polite" aria-atomic="true"></div>
			<div class="ilgs-filter__empty" hidden><?php echo esc_html( $empty_message ); ?></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render the search control.
	 *
	 * @param array<string,mixed> $settings Search settings.
	 * @return string
	 */
	public function render_search( $settings ) {
		$this->enqueue_assets();

		$target          = $this->resolve_loop_grid_target( $settings, 'instant_loop_search' );
		$target_selector = $target['selector'];
		$query_id        = $target['query_id'];
		$document_id    = absint( $settings['document_id'] ?? get_the_ID() );
		$debounce       = min( 1500, max( 100, absint( $settings['debounce'] ?? 250 ) ) );
		$min_chars      = min( 10, max( 0, absint( $settings['min_chars'] ?? 1 ) ) );
		$url_param      = sanitize_key( $settings['url_param'] ?? 'loop_search' );
		$update_url     = in_array( (string) ( $settings['update_url'] ?? 'no' ), array( 'yes', '1', 'true' ), true );
		$show_search_icon = $this->is_responsive_enabled( $settings, 'show_search_icon', 'yes' );
		$show_clear_icon  = $this->is_responsive_enabled( $settings, 'show_clear_icon', 'yes' );
		$show_empty_message = $this->is_responsive_enabled( $settings, 'show_empty_message', 'yes' );
		$placeholder      = sanitize_text_field( $settings['placeholder'] ?? 'Search...' );
		$placeholder_tablet = sanitize_text_field( $settings['placeholder_tablet'] ?? '' );
		$placeholder_mobile = sanitize_text_field( $settings['placeholder_mobile'] ?? '' );
		$empty_message      = sanitize_text_field( $settings['empty_message'] ?? __( 'Nothing found.', 'instant-loop-grid-search' ) );
		$empty_message_tablet = sanitize_text_field( $settings['empty_message_tablet'] ?? '' );
		$empty_message_mobile = sanitize_text_field( $settings['empty_message_mobile'] ?? '' );
		$instance_id    = wp_unique_id( 'ilgs-' );
		$input_id       = $instance_id . '-input';
		$status_id      = $instance_id . '-status';
		$controls_id    = ( 0 === strpos( $target_selector, '#' ) ) ? substr( $target_selector, 1 ) : '';

		$config = array(
			'action'         => 'ilgs_search',
			'targetSelector' => $target_selector,
			'queryId'        => $query_id ?: 'instant_loop_search',
			'documentId'     => $document_id,
			'debounce'       => $debounce,
			'minChars'       => $min_chars,
			'updateUrl'      => $update_url,
			'urlParam'       => $url_param ?: 'loop_search',
			'placeholders'   => array(
				'desktop' => $placeholder,
				'tablet'  => $placeholder_tablet,
				'mobile'  => $placeholder_mobile,
			),
			'emptyMessages'  => array(
				'desktop' => $empty_message,
				'tablet'  => $empty_message_tablet,
				'mobile'  => $empty_message_mobile,
			),
			'messages'       => array(
				'loading' => __( 'Searching…', 'instant-loop-grid-search' ),
				'updated' => __( 'Search results updated.', 'instant-loop-grid-search' ),
				'error'   => __( 'Search is temporarily unavailable. Please try again.', 'instant-loop-grid-search' ),
				'missing' => __( 'Loop Grid was not found. Check the target selector.', 'instant-loop-grid-search' ),
			),
		);

		$label       = sanitize_text_field( $settings['label'] ?? __( 'Search posts', 'instant-loop-grid-search' ) );
		$search_icon = $show_search_icon ? $this->get_icon_html( $settings['search_icon'] ?? array(), 'search' ) : '';
		$clear_icon  = $show_clear_icon ? $this->get_icon_html( $settings['clear_icon'] ?? array(), 'clear' ) : '';

		ob_start();
		?>
		<div class="ilgs-search" data-ilgs-search data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<form class="ilgs-search__form" role="search" novalidate>
				<label class="ilgs-search__label" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $search_icon ) : ?>
					<span class="ilgs-search__icon ilgs-search__search-icon" aria-hidden="true"><?php echo $search_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php endif; ?>
				<input
					class="ilgs-search__input"
					id="<?php echo esc_attr( $input_id ); ?>"
					type="search"
					inputmode="search"
					autocomplete="off"
					spellcheck="false"
					placeholder="<?php echo esc_attr( $placeholder ); ?>"
					aria-describedby="<?php echo esc_attr( $status_id ); ?>"
					<?php if ( $controls_id ) : ?>aria-controls="<?php echo esc_attr( $controls_id ); ?>"<?php endif; ?>
				/>
				<span class="ilgs-search__actions<?php echo $clear_icon ? '' : ' ilgs-search__actions--spinner-only'; ?>">
					<?php if ( $clear_icon ) : ?>
						<button class="ilgs-search__clear" type="button" aria-label="<?php echo esc_attr__( 'Clear search', 'instant-loop-grid-search' ); ?>" hidden disabled>
							<span class="ilgs-search__clear-icon" aria-hidden="true"><?php echo $clear_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						</button>
					<?php endif; ?>
					<span class="ilgs-search__spinner" aria-hidden="true"></span>
				</span>
			</form>
			<div class="ilgs-search__status" id="<?php echo esc_attr( $status_id ); ?>" role="status" aria-live="polite" aria-atomic="true"></div>
			<?php if ( $show_empty_message ) : ?>
				<div class="ilgs-search__empty" hidden><?php echo esc_html( $empty_message ); ?></div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * AJAX endpoint: re-render the real Elementor Loop Grid with a search term.
	 */
	public function ajax_search() {
		check_ajax_referer( 'ilgs_search', 'nonce' );

		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->documents ) ) {
			wp_send_json_error( array( 'message' => __( 'Elementor is not available.', 'instant-loop-grid-search' ) ), 503 );
		}

		$document_id = isset( $_POST['document_id'] ) ? absint( wp_unslash( $_POST['document_id'] ) ) : 0;
		$element_id  = isset( $_POST['element_id'] ) ? sanitize_key( wp_unslash( $_POST['element_id'] ) ) : '';
		$query_id    = isset( $_POST['query_id'] ) ? sanitize_key( wp_unslash( $_POST['query_id'] ) ) : '';
		$search_term = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$taxonomy    = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : '';
		$term_ids    = isset( $_POST['terms'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['terms'] ) ) ) : array();
		$term_ids    = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $term_ids ) ) ) ), 0, 100 );
		$include_children = ! isset( $_POST['include_children'] ) || $this->is_enabled( sanitize_text_field( wp_unslash( $_POST['include_children'] ) ) );
		$filter_clauses = array();
		if ( isset( $_POST['filters'] ) ) {
			$decoded_filters = json_decode( sanitize_text_field( wp_unslash( $_POST['filters'] ) ), true );
			if ( is_array( $decoded_filters ) ) {
				foreach ( array_slice( $decoded_filters, 0, 8 ) as $filter ) {
					$filter_taxonomy = isset( $filter['taxonomy'] ) ? sanitize_key( $filter['taxonomy'] ) : '';
					$filter_terms    = isset( $filter['terms'] ) ? (array) $filter['terms'] : array();
					$filter_terms    = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $filter_terms ) ) ) ), 0, 100 );
					$taxonomy_object = $filter_taxonomy ? get_taxonomy( $filter_taxonomy ) : null;
					if ( $taxonomy_object && $taxonomy_object->public && $filter_terms ) {
						$filter_clauses[] = array(
							'taxonomy'         => $filter_taxonomy,
							'terms'            => $filter_terms,
							'include_children' => ! isset( $filter['includeChildren'] ) || (bool) $filter['includeChildren'],
						);
					}
				}
			}
		}
		$price_min = isset( $_POST['price_min'] ) ? $this->sanitize_price_request( sanitize_text_field( wp_unslash( $_POST['price_min'] ) ) ) : null;
		$price_max = isset( $_POST['price_max'] ) ? $this->sanitize_price_request( sanitize_text_field( wp_unslash( $_POST['price_max'] ) ) ) : null;
		$sort_order = isset( $_POST['sort'] ) ? $this->sanitize_sort_order( sanitize_key( wp_unslash( $_POST['sort'] ) ) ) : 'default';
		if ( null !== $price_min && null !== $price_max && $price_min > $price_max ) {
			$price_swap = $price_min;
			$price_min  = $price_max;
			$price_max  = $price_swap;
		}
		$page        = isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1;

		if ( function_exists( 'mb_substr' ) ) {
			$search_term = mb_substr( $search_term, 0, 100 );
		} else {
			$search_term = substr( $search_term, 0, 100 );
		}

		if ( ! $document_id || ! preg_match( '/^[a-z0-9_-]+$/i', $element_id ) || ! $query_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid search configuration.', 'instant-loop-grid-search' ) ), 400 );
		}

		$taxonomy_object = $taxonomy ? get_taxonomy( $taxonomy ) : null;
		if ( $taxonomy && ( ! $taxonomy_object || ! $taxonomy_object->public ) ) {
			wp_send_json_error( array( 'message' => __( 'The selected taxonomy is unavailable.', 'instant-loop-grid-search' ) ), 400 );
		}

		$document_post = get_post( $document_id );
		if ( ! $document_post || ( 'publish' !== $document_post->post_status && ! current_user_can( 'edit_post', $document_id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'The Elementor document is unavailable.', 'instant-loop-grid-search' ) ), 404 );
		}

		$render_cache_key = 'ilgs_render_' . md5(
			(string) wp_json_encode(
				array(
					'version'       => ILGS_VERSION,
					'document'      => $document_id,
					'document_time' => $document_post->post_modified_gmt ?: $document_post->post_modified,
					'content_time'  => get_lastpostmodified( 'gmt' ),
					'element'       => $element_id,
					'query_id'      => $query_id,
					'search'        => $search_term,
					'filters'       => $filter_clauses,
					'price_min'     => $price_min,
					'price_max'     => $price_max,
					'sort'          => $sort_order,
					'page'          => $page,
					'user'          => get_current_user_id(),
					'locale'        => determine_locale(),
				)
			)
		);
		$cached_html = get_transient( $render_cache_key );
		if ( is_string( $cached_html ) && '' !== $cached_html ) {
			wp_send_json_success(
				array(
					'html'   => $cached_html,
					'page'   => $page,
					'query'  => $search_term,
					'cached' => true,
				)
			);
		}

		$document = \Elementor\Plugin::$instance->documents->get( $document_id );
		if ( ! $document ) {
			wp_send_json_error( array( 'message' => __( 'The Elementor document could not be loaded.', 'instant-loop-grid-search' ) ), 404 );
		}

		$element_data = $this->get_ajax_element_data( $document, $document_post, $element_id );
		if ( ! $element_data || 'widget' !== ( $element_data['elType'] ?? '' ) || 'loop-grid' !== ( $element_data['widgetType'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => __( 'The target Elementor Loop Grid was not found.', 'instant-loop-grid-search' ) ), 404 );
		}

		// Inject the Query ID into the isolated widget instance. The visitor should
		// not have to duplicate this technical setting in the Loop Grid itself.
		if ( empty( $element_data['settings'] ) || ! is_array( $element_data['settings'] ) ) {
			$element_data['settings'] = array();
		}
		$element_data['settings']['query_id'] = $query_id;

		$documents_manager = \Elementor\Plugin::$instance->documents;
		$current_document  = method_exists( $documents_manager, 'get_current' ) ? $documents_manager->get_current() : null;
		$switched_document = false;
		if ( $current_document !== $document && method_exists( $documents_manager, 'switch_to_document' ) ) {
			$documents_manager->switch_to_document( $document );
			$switched_document = true;
		}

		try {
			$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $element_data );
		} catch ( \Throwable $error ) {
			$this->restore_document( $documents_manager, $switched_document );
			wp_send_json_error( array( 'message' => __( 'The target Elementor Loop Grid could not be initialized.', 'instant-loop-grid-search' ) ), 500 );
		}

		if ( ! $element || ! method_exists( $element, 'get_name' ) || 'loop-grid' !== $element->get_name() ) {
			$this->restore_document( $documents_manager, $switched_document );
			wp_send_json_error( array( 'message' => __( 'The target Elementor Loop Grid could not be initialized.', 'instant-loop-grid-search' ) ), 500 );
		}

		$this->search_term = $search_term;
		$this->search_page = $page;
		$this->filter_taxonomy = $taxonomy;
		$this->filter_terms    = $term_ids;
		$this->filter_include_children = $include_children;
		$this->filter_clauses = $filter_clauses;
		$this->price_min      = $price_min;
		$this->price_max      = $price_max;
		$this->sort_order     = $sort_order;
		if ( ! $this->filter_clauses && $taxonomy && $term_ids ) {
			$this->filter_clauses[] = array(
				'taxonomy'         => $taxonomy,
				'terms'            => $term_ids,
				'include_children' => $include_children,
			);
		}
		$hook              = 'elementor/query/' . $query_id;
		$this->is_rendering_search   = true;
		$this->fallback_post_type    = $this->get_fallback_post_type( $element_data );
		$this->fallback_query_applied = false;

		add_action( $hook, array( $this, 'filter_query' ), 999, 2 );
		add_action( 'pre_get_posts', array( $this, 'filter_render_query' ), 999 );
		ob_start();
		try {
			$element->print_element();
			$html = (string) ob_get_clean();
		} catch ( \Throwable $error ) {
			ob_end_clean();
			remove_action( $hook, array( $this, 'filter_query' ), 999 );
			remove_action( 'pre_get_posts', array( $this, 'filter_render_query' ), 999 );
			$this->reset_search_context();
			$this->restore_document( $documents_manager, $switched_document );
			wp_send_json_error( array( 'message' => __( 'The Loop Grid could not be rendered.', 'instant-loop-grid-search' ) ), 500 );
		}
		remove_action( $hook, array( $this, 'filter_query' ), 999 );
		remove_action( 'pre_get_posts', array( $this, 'filter_render_query' ), 999 );
		$this->reset_search_context();
		$this->restore_document( $documents_manager, $switched_document );
		set_transient( $render_cache_key, $html, MINUTE_IN_SECONDS );

		wp_send_json_success(
			array(
				'html'  => $html,
				'page'  => $page,
				'query' => $search_term,
			)
		);
	}

	/**
	 * Apply the search term to Elementor's WP_Query instance.
	 *
	 * @param \WP_Query              $query  Query instance.
	 * @param \Elementor\Widget_Base $widget Widget instance.
	 */
	public function filter_query( $query, $widget = null ) {
		if ( ! $query instanceof \WP_Query ) {
			return;
		}

		$title_terms = $this->get_title_search_terms( $this->search_term );

		// Do not use WP_Query's `s`: it also searches post content and excerpts,
		// and third-party search filters can change its behavior. Our dedicated
		// query var is applied to post_title only in filter_title_where().
		$query->set( 's', '' );
		$query->set( 'ilgs_title_terms', $title_terms );
		$query->set( 'ilgs_search_applied', true );
		$query->set( 'suppress_filters', false );
		$tax_query = $query->get( 'tax_query' );
		$tax_query = is_array( $tax_query ) ? $tax_query : array();
		foreach ( $this->filter_clauses as $filter_clause ) {
			$tax_query[] = array(
				'taxonomy'         => $filter_clause['taxonomy'],
				'field'            => 'term_id',
				'terms'            => $filter_clause['terms'],
				'operator'         => 'IN',
				'include_children' => $filter_clause['include_children'],
			);
		}
		if ( $this->filter_clauses ) {
			$query->set( 'tax_query', $tax_query );
		}
		$is_product_query = $this->query_has_post_type( $query, 'product' ) || 'product' === $this->fallback_post_type;
		if ( $is_product_query && ( null !== $this->price_min || null !== $this->price_max ) ) {
			$price_clause = array(
				'key'  => '_price',
				'type' => 'DECIMAL(20,6)',
			);
			if ( null !== $this->price_min && null !== $this->price_max ) {
				$price_clause['value']   = array( $this->price_min, $this->price_max );
				$price_clause['compare'] = 'BETWEEN';
			} elseif ( null !== $this->price_min ) {
				$price_clause['value']   = $this->price_min;
				$price_clause['compare'] = '>=';
			} else {
				$price_clause['value']   = $this->price_max;
				$price_clause['compare'] = '<=';
			}

			$existing_meta_query = $query->get( 'meta_query' );
			$existing_meta_query = is_array( $existing_meta_query ) ? $existing_meta_query : array();
			$query->set(
				'meta_query',
				$existing_meta_query
					? array( 'relation' => 'AND', $existing_meta_query, $price_clause )
					: array( $price_clause )
			);
		}
		if ( '' !== $this->search_term && empty( $title_terms ) ) {
			$query->set( 'post__in', array( 0 ) );
		}
		$query->set( 'paged', $this->search_page );

		// Elementor uses this argument for some paginated widgets.
		$query->set( 'page', $this->search_page );
		$this->apply_sort_order( $query );

		/**
		 * Allow site-specific search customization (meta fields, taxonomies, etc.).
		 *
		 * @param \WP_Query              $query       Query instance.
		 * @param string                 $search_term Search phrase.
		 * @param \Elementor\Widget_Base $widget      Loop Grid widget.
		 */
		do_action( 'ilgs/search/query', $query, $this->search_term, $widget );
	}

	/**
	 * Apply the search to Elementor's WooCommerce Loop Grid query.
	 *
	 * Elementor's product skin does not consistently run the custom Query ID
	 * action used by post-based Loop Grids. During this isolated AJAX render we
	 * therefore catch the first WP_Query for the product post type. The guard and
	 * one-shot flag keep template-internal or unrelated queries untouched.
	 *
	 * @param \WP_Query $query Query about to run.
	 */
	public function filter_render_query( $query ) {
		if (
			! $this->is_rendering_search ||
			$this->fallback_query_applied ||
			'' === $this->fallback_post_type ||
			! $query instanceof \WP_Query ||
			$query->get( 'ilgs_search_applied' ) ||
			! $this->query_has_post_type( $query, $this->fallback_post_type )
		) {
			return;
		}

		$this->fallback_query_applied = true;
		$this->filter_query( $query );
	}

	/**
	 * Restrict only this plugin's Elementor query to title matches.
	 *
	 * Every normalized word must occur in post_title. LIKE is intentionally used
	 * instead of REGEXP: it works consistently across MySQL and MariaDB versions
	 * and remains tolerant of copied dashes, punctuation and repeated whitespace.
	 *
	 * @param string    $where SQL WHERE clause.
	 * @param \WP_Query $query Query instance.
	 * @return string
	 */
	public function filter_title_where( $where, $query ) {
		$title_terms = $query->get( 'ilgs_title_terms' );
		if ( ! is_array( $title_terms ) || empty( $title_terms ) ) {
			return $where;
		}

		global $wpdb;
		foreach ( $title_terms as $term ) {
			$like   = '%' . $wpdb->esc_like( $term ) . '%';
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $like );
		}

		return $where;
	}

	/**
	 * Apply a validated sort mode without changing the active filters.
	 *
	 * Product-specific modes use WooCommerce's indexed lookup table in
	 * filter_sort_clauses() and therefore do not require slow postmeta scans.
	 *
	 * @param \WP_Query $query Loop Grid query.
	 */
	private function apply_sort_order( $query ) {
		$sort = $this->sort_order;
		if ( 'default' === $sort ) {
			return;
		}

		$standard = array(
			'date_desc'     => array( 'date', 'DESC' ),
			'date_asc'      => array( 'date', 'ASC' ),
			'modified_desc' => array( 'modified', 'DESC' ),
			'modified_asc'  => array( 'modified', 'ASC' ),
			'title_asc'     => array( 'title', 'ASC' ),
			'title_desc'    => array( 'title', 'DESC' ),
			'comments_desc' => array( 'comment_count', 'DESC' ),
			'comments_asc'  => array( 'comment_count', 'ASC' ),
			'menu_order'    => array( 'menu_order title', 'ASC' ),
		);
		if ( isset( $standard[ $sort ] ) ) {
			$query->set( 'orderby', $standard[ $sort ][0] );
			$query->set( 'order', $standard[ $sort ][1] );
			return;
		}

		$is_product_query = $this->query_has_post_type( $query, 'product' ) || 'product' === $this->fallback_post_type;
		if ( $is_product_query ) {
			$query->set( 'ilgs_wc_sort', $sort );
		}
	}

	/**
	 * Sort product Loop Grids with the WooCommerce product lookup table.
	 *
	 * @param array<string,string> $clauses SQL query clauses.
	 * @param \WP_Query            $query   Current query.
	 * @return array<string,string>
	 */
	public function filter_sort_clauses( $clauses, $query ) {
		$sort = $query instanceof \WP_Query ? $query->get( 'ilgs_wc_sort' ) : '';
		if ( ! is_string( $sort ) || 'default' === $sort || ! $this->is_product_sort( $sort ) ) {
			return $clauses;
		}

		global $wpdb;
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		$alias  = 'ilgs_wc_lookup';
		if ( false === strpos( $clauses['join'], $alias ) ) {
			$clauses['join'] .= " LEFT JOIN {$lookup} AS {$alias} ON {$wpdb->posts}.ID = {$alias}.product_id";
		}

		$order_by = array(
			'price_asc'    => "CASE WHEN {$alias}.min_price IS NULL THEN 1 ELSE 0 END ASC, {$alias}.min_price ASC",
			'price_desc'   => "{$alias}.max_price DESC",
			'sales_desc'   => "{$alias}.total_sales DESC",
			'rating_desc'  => "{$alias}.average_rating DESC, {$alias}.rating_count DESC",
			'reviews_desc' => "{$alias}.rating_count DESC, {$alias}.average_rating DESC",
			'sale_first'   => "{$alias}.onsale DESC, {$wpdb->posts}.post_date DESC",
			'stock_first'  => "CASE WHEN {$alias}.stock_status = 'instock' THEN 0 WHEN {$alias}.stock_status = 'onbackorder' THEN 1 ELSE 2 END ASC, {$wpdb->posts}.post_date DESC",
			'sku_asc'      => "CASE WHEN {$alias}.sku IS NULL OR {$alias}.sku = '' THEN 1 ELSE 0 END ASC, {$alias}.sku ASC",
		);
		if ( isset( $order_by[ $sort ] ) ) {
			$clauses['orderby'] = $order_by[ $sort ] . ", {$wpdb->posts}.ID DESC";
		}

		return $clauses;
	}

	/**
	 * Convert a visitor's phrase into safe title tokens.
	 *
	 * @param string $search_term Raw normalized search phrase.
	 * @return array<int,string>
	 */
	private function get_title_search_terms( $search_term ) {
		// A one-character query is too ambiguous and previously produced misleading
		// cards (for example, "Y" matched unrelated content). Existing Elementor
		// widgets saved with min_chars=1 are protected here as well.
		$compact = preg_replace( '/[^\p{L}\p{N}]+/u', '', trim( $search_term ) );
		if ( ! is_string( $compact ) || $this->string_length( $compact ) < 2 ) {
			return array();
		}

		$terms = preg_split( '/[^\p{L}\p{N}]+/u', trim( $search_term ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$terms = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $terms ) ) ) );
		return array_slice( $terms, 0, 16 );
	}

	/**
	 * Return a Unicode-aware string length when mbstring is available.
	 *
	 * @param string $value Text to measure.
	 * @return int
	 */
	private function string_length( $value ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}

	/**
	 * Collect Loop Grid IDs and optional CSS IDs recursively.
	 *
	 * @param array<int,array<string,mixed>>                      $elements Raw Elementor elements.
	 * @param array<int,array{id:string,css_id:string}> $grids    Collected grids.
	 */
	private function collect_loop_grid_options( $elements, &$grids ) {
		foreach ( $elements as $element ) {
			if (
				'widget' === ( $element['elType'] ?? '' ) &&
				'loop-grid' === ( $element['widgetType'] ?? '' ) &&
				! empty( $element['id'] )
			) {
				$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
				$grids[]  = array(
					'id'     => sanitize_key( $element['id'] ),
					'css_id' => sanitize_html_class( $settings['_element_id'] ?? '' ),
				);
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->collect_loop_grid_options( $element['elements'], $grids );
			}
		}
	}

	/**
	 * Find raw Elementor element data recursively.
	 *
	 * @param array<int,array<string,mixed>> $elements   Raw elements.
	 * @param string                         $element_id Elementor element ID.
	 * @return array<string,mixed>|null
	 */
	private function find_element_data( $elements, $element_id ) {
		foreach ( $elements as $element ) {
			if ( isset( $element['id'] ) && $element_id === $element['id'] ) {
				return $element;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = $this->find_element_data( $element['elements'], $element_id );
				if ( $found ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * Read one Loop Grid element without rebuilding the full Elementor tree on
	 * every AJAX request. The cache key includes the document modification time,
	 * so saving the page automatically creates a fresh entry.
	 *
	 * @param object   $document      Elementor document instance.
	 * @param \WP_Post $document_post Elementor document post.
	 * @param string   $element_id    Target Elementor element ID.
	 * @return array<string,mixed>|null
	 */
	private function get_ajax_element_data( $document, $document_post, $element_id ) {
		$modified  = $document_post->post_modified_gmt ?: $document_post->post_modified;
		$cache_key = 'ilgs_element_' . md5( $document_post->ID . '|' . $modified . '|' . $element_id );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) && isset( $cached['element'] ) && is_array( $cached['element'] ) ) {
			return $cached['element'];
		}

		$elements_data = null;
		$raw_data      = get_post_meta( $document_post->ID, '_elementor_data', true );
		if ( is_string( $raw_data ) && '' !== $raw_data ) {
			$decoded = json_decode( $raw_data, true );
			if ( is_array( $decoded ) ) {
				$elements_data = $decoded;
			}
		} elseif ( is_array( $raw_data ) ) {
			$elements_data = $raw_data;
		}

		if ( ! is_array( $elements_data ) && method_exists( $document, 'get_elements_data' ) ) {
			$elements_data = $document->get_elements_data();
		}

		$element_data = is_array( $elements_data ) ? $this->find_element_data( $elements_data, $element_id ) : null;
		if ( is_array( $element_data ) ) {
			set_transient( $cache_key, array( 'element' => $element_data ), DAY_IN_SECONDS );
			return $element_data;
		}

		return null;
	}

	/**
	 * Return the post type that needs a query fallback for this Loop Grid skin.
	 *
	 * @param array<string,mixed> $element_data Raw Elementor widget data.
	 * @return string
	 */
	private function get_fallback_post_type( $element_data ) {
		$settings = isset( $element_data['settings'] ) && is_array( $element_data['settings'] )
			? $element_data['settings']
			: array();

		return 'product' === ( $settings['_skin'] ?? '' ) ? 'product' : '';
	}

	/**
	 * Determine whether a WP_Query targets the requested post type.
	 *
	 * @param \WP_Query $query     Query instance.
	 * @param string    $post_type Expected post type.
	 * @return bool
	 */
	private function query_has_post_type( $query, $post_type ) {
		$query_post_type = $query->get( 'post_type' );

		if ( is_array( $query_post_type ) ) {
			return in_array( $post_type, $query_post_type, true );
		}

		return $post_type === $query_post_type;
	}

	/**
	 * Sanitize an optional decimal price from the AJAX request.
	 *
	 * @param mixed $value Raw request value.
	 * @return float|null
	 */
	private function sanitize_price_request( $value ) {
		$value = sanitize_text_field( (string) $value );
		if ( '' === $value ) {
			return null;
		}

		$value = str_replace( ',', '.', $value );
		if ( ! is_numeric( $value ) ) {
			return null;
		}

		return min( 999999999, max( 0, (float) $value ) );
	}

	/**
	 * Keep sort requests on a strict allowlist.
	 *
	 * @param string $value Requested sort key.
	 * @return string
	 */
	private function sanitize_sort_order( $value ) {
		$allowed = array(
			'default', 'date_desc', 'date_asc', 'modified_desc', 'modified_asc',
			'title_asc', 'title_desc', 'comments_desc', 'comments_asc', 'menu_order',
			'price_asc', 'price_desc', 'sales_desc', 'rating_desc', 'reviews_desc',
			'sale_first', 'stock_first', 'sku_asc',
		);
		return in_array( $value, $allowed, true ) ? $value : 'default';
	}

	/**
	 * Identify modes that require WooCommerce catalog data.
	 *
	 * @param string $value Sort key.
	 * @return bool
	 */
	private function is_product_sort( $value ) {
		return in_array( $value, array( 'price_asc', 'price_desc', 'sales_desc', 'rating_desc', 'reviews_desc', 'sale_first', 'stock_first', 'sku_asc' ), true );
	}

	/**
	 * Clear the short-lived AJAX render state.
	 */
	private function reset_search_context() {
		$this->is_rendering_search    = false;
		$this->fallback_post_type     = '';
		$this->fallback_query_applied = false;
		$this->filter_taxonomy        = '';
		$this->filter_terms           = array();
		$this->filter_include_children = true;
		$this->filter_clauses          = array();
		$this->price_min               = null;
		$this->price_max               = null;
		$this->sort_order              = 'default';
	}

	/**
	 * Restore Elementor's previous document context when this request changed it.
	 *
	 * @param object $documents_manager Elementor documents manager.
	 * @param bool   $switched          Whether a switch occurred.
	 */
	private function restore_document( $documents_manager, $switched ) {
		if ( $switched && method_exists( $documents_manager, 'restore_document' ) ) {
			$documents_manager->restore_document();
		}
	}

	/**
	 * Enqueue assets and expose the AJAX endpoint once.
	 */
	private function enqueue_assets() {
		if ( ! wp_style_is( 'ilgs-search', 'registered' ) ) {
			$this->register_assets();
		}

		wp_enqueue_style( 'ilgs-search' );
		wp_enqueue_script( 'ilgs-search' );

		if ( ! $this->assets_localized ) {
			wp_localize_script(
				'ilgs-search',
				'ILGS_GLOBAL',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'ilgs_search' ),
					'i18n'    => array(
						'requestFailed'      => __( 'Loop Grid request failed.', 'instant-loop-grid-search' ),
						'invalidResponse'    => __( 'Invalid Loop Grid response.', 'instant-loop-grid-search' ),
						'missingGrid'        => __( 'Loop Grid was not found.', 'instant-loop-grid-search' ),
						'missingProductGrid' => __( 'Product Loop Grid was not found.', 'instant-loop-grid-search' ),
						'nothingFound'       => __( 'Nothing found.', 'instant-loop-grid-search' ),
						'all'                => __( 'All', 'instant-loop-grid-search' ),
						'searching'          => __( 'Searching…', 'instant-loop-grid-search' ),
						'filtering'          => __( 'Filtering…', 'instant-loop-grid-search' ),
						'filteringPrices'    => __( 'Filtering prices…', 'instant-loop-grid-search' ),
						'searchUpdated'      => __( 'Search results updated.', 'instant-loop-grid-search' ),
						'filterUpdated'      => __( 'Filter results updated.', 'instant-loop-grid-search' ),
						'priceUpdated'       => __( 'Price results updated.', 'instant-loop-grid-search' ),
						'searchFailed'       => __( 'Search failed.', 'instant-loop-grid-search' ),
						'filterFailed'       => __( 'Filtering failed.', 'instant-loop-grid-search' ),
						'priceFailed'        => __( 'Price filtering failed.', 'instant-loop-grid-search' ),
						'sorting'            => __( 'Sorting…', 'instant-loop-grid-search' ),
						'sortUpdated'        => __( 'Sort order updated.', 'instant-loop-grid-search' ),
						'sortFailed'         => __( 'Sorting failed.', 'instant-loop-grid-search' ),
						'filtersCleared'     => __( 'All filters cleared.', 'instant-loop-grid-search' ),
						'clearFilters'       => __( 'Clear filters', 'instant-loop-grid-search' ),
						'counterTemplate'    => __( 'Showing {shown} of {total}', 'instant-loop-grid-search' ),
						'filters'            => __( 'Filters', 'instant-loop-grid-search' ),
					),
				)
			);
			$this->assets_localized = true;
		}
	}

	/**
	 * Keep selectors predictable and safe. A simple ID or class is sufficient
	 * because the Loop Grid widget has Elementor's Advanced > CSS ID field.
	 *
	 * @param string $selector Raw selector.
	 * @return string
	 */
	private function sanitize_target_selector( $selector ) {
		$selector = trim( (string) $selector );
		if ( preg_match( '/^[#.][A-Za-z][A-Za-z0-9_-]*$/', $selector ) ) {
			return $selector;
		}
		if ( preg_match( '/^\[data-id="[A-Za-z0-9_-]+"\]$/', $selector ) ) {
			return $selector;
		}

		return '#instant-loop-grid';
	}

	/**
	 * Normalize Elementor switcher and shortcode boolean values.
	 *
	 * @param mixed $value Raw setting value.
	 * @return bool
	 */
	private function is_enabled( $value ) {
		return in_array( (string) $value, array( 'yes', '1', 'true', 'on' ), true );
	}

	/**
	 * Keep responsive markup available when an element is enabled on any device.
	 *
	 * @param array<string,mixed> $settings Widget or shortcode settings.
	 * @param string              $key      Base Elementor setting key.
	 * @param string              $default  Desktop fallback.
	 * @return bool
	 */
	private function is_responsive_enabled( $settings, $key, $default = '' ) {
		$values = array(
			$settings[ $key ] ?? $default,
			$settings[ $key . '_tablet' ] ?? '',
			$settings[ $key . '_mobile' ] ?? '',
		);

		foreach ( $values as $value ) {
			if ( $this->is_enabled( $value ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Render the closed or open icon used by the taxonomy dropdown toggle.
	 *
	 * @param mixed  $icon  Elementor icon control value.
	 * @param string $state Toggle state: closed or open.
	 * @return string
	 */
	private function get_filter_toggle_icon_html( $icon, $state ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) && class_exists( '\\Elementor\\Icons_Manager' ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon(
				$icon,
				array(
					'aria-hidden' => 'true',
					'focusable'   => 'false',
				)
			);
			$html = (string) ob_get_clean();
			if ( '' !== trim( $html ) ) {
				return $html;
			}
		}

		if ( 'open' === $state ) {
			return '<svg viewBox="0 0 20 20" focusable="false" aria-hidden="true"><path d="M14.7 12.3a1 1 0 0 1-1.4 0L10 9 6.7 12.3a1 1 0 1 1-1.4-1.4l4-4a1 1 0 0 1 1.4 0l4 4a1 1 0 0 1 0 1.4Z" fill="currentColor"/></svg>';
		}

		return '<svg viewBox="0 0 20 20" focusable="false" aria-hidden="true"><path d="M5.3 7.7a1 1 0 0 1 1.4 0l3.3 3.3 3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z" fill="currentColor"/></svg>';
	}

	/**
	 * Render an Elementor library icon, with an inline fallback for shortcodes.
	 *
	 * @param mixed  $icon Icon control value.
	 * @param string $type Fallback icon type.
	 * @return string
	 */
	private function get_icon_html( $icon, $type ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) && class_exists( '\\Elementor\\Icons_Manager' ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon(
				$icon,
				array(
					'aria-hidden' => 'true',
					'focusable'   => 'false',
				)
			);
			$html = (string) ob_get_clean();
			if ( '' !== trim( $html ) ) {
				return $html;
			}
		}

		if ( 'clear' === $type ) {
			return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5.3 5.3a1 1 0 0 1 1.4 0L12 10.6l5.3-5.3a1 1 0 1 1 1.4 1.4L13.4 12l5.3 5.3a1 1 0 0 1-1.4 1.4L12 13.4l-5.3 5.3a1 1 0 0 1-1.4-1.4l5.3-5.3-5.3-5.3a1 1 0 0 1 0-1.4Z" fill="currentColor"/></svg>';
		}

		return '<svg viewBox="0 0 25 25" focusable="false" aria-hidden="true"><path d="M18.1045 16.9274C23.7678 10.4441 18.9663 -0.0745 10.2789 0.0014C4.6117 0.0013 0.0004 4.6122 0.0004 10.28C-0.0708 18.971 10.4399 23.7664 16.9265 18.1052L23.5712 24.7502C24.3394 25.5136 25.5198 24.3491 24.7492 23.5721L18.1045 16.9274ZM1.6666 10.28C1.6666 5.5312 5.5302 1.6675 10.279 1.6675C21.7044 2.1407 21.7015 18.4207 10.279 18.892C5.5302 18.892 1.6666 15.0288 1.6666 10.28Z" fill="currentColor"/></svg>';
	}
}

