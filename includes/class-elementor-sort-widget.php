<?php
/**
 * Elementor Loop Grid sorting widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Sort_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'instant-loop-grid-sort';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Sort', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-sort-amount-desc';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'sort', 'order', 'date', 'price', 'sales', 'rating', 'woocommerce', 'posts', 'loop', 'grid' );
	}

	public function get_style_depends() {
		return array( 'ilgs-search' );
	}

	public function get_script_depends() {
		return array( 'ilgs-search' );
	}

	private function sort_choices() {
		return array(
			'default'       => esc_html__( 'Default Loop Grid order', 'instant-loop-grid-search' ),
			'date_desc'     => esc_html__( 'Newest first', 'instant-loop-grid-search' ),
			'date_asc'      => esc_html__( 'Oldest first', 'instant-loop-grid-search' ),
			'modified_desc' => esc_html__( 'Recently updated', 'instant-loop-grid-search' ),
			'modified_asc'  => esc_html__( 'Least recently updated', 'instant-loop-grid-search' ),
			'title_asc'     => esc_html__( 'Title: A to Z', 'instant-loop-grid-search' ),
			'title_desc'    => esc_html__( 'Title: Z to A', 'instant-loop-grid-search' ),
			'comments_desc' => esc_html__( 'Most commented', 'instant-loop-grid-search' ),
			'comments_asc'  => esc_html__( 'Least commented', 'instant-loop-grid-search' ),
			'menu_order'    => esc_html__( 'Manual menu order', 'instant-loop-grid-search' ),
			'price_asc'     => esc_html__( 'Price: low to high (WooCommerce)', 'instant-loop-grid-search' ),
			'price_desc'    => esc_html__( 'Price: high to low (WooCommerce)', 'instant-loop-grid-search' ),
			'sales_desc'    => esc_html__( 'Best selling (WooCommerce)', 'instant-loop-grid-search' ),
			'rating_desc'   => esc_html__( 'Top rated (WooCommerce)', 'instant-loop-grid-search' ),
			'reviews_desc'  => esc_html__( 'Most reviewed (WooCommerce)', 'instant-loop-grid-search' ),
			'sale_first'    => esc_html__( 'On sale first (WooCommerce)', 'instant-loop-grid-search' ),
			'stock_first'   => esc_html__( 'In stock first (WooCommerce)', 'instant-loop-grid-search' ),
			'sku_asc'       => esc_html__( 'SKU: A to Z (WooCommerce)', 'instant-loop-grid-search' ),
		);
	}

	private function default_options() {
		$defaults = array( 'default', 'date_desc', 'date_asc', 'modified_desc', 'title_asc', 'title_desc', 'comments_desc', 'price_asc', 'price_desc', 'sales_desc', 'rating_desc', 'sale_first', 'stock_first' );
		$choices  = $this->sort_choices();
		$options  = array();
		foreach ( $defaults as $sort_key ) {
			$options[] = array(
				'sort_key'     => $sort_key,
				'option_label' => $choices[ $sort_key ],
				'option_icon'  => array(),
			);
		}
		return $options;
	}

	protected function register_controls() {
		$loop_grid_options = Plugin::instance()->get_loop_grid_options();
		$default_loop_grid = Plugin::instance()->get_default_loop_grid_id( $loop_grid_options );
		$loop_grid_count   = max( 0, count( $loop_grid_options ) - 1 );

		$this->start_controls_section( 'sort_content_section', array( 'label' => esc_html__( 'Sorting', 'instant-loop-grid-search' ) ) );
		$this->add_responsive_control( 'label_text', array( 'label' => esc_html__( 'Label', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => esc_html__( 'Sort by', 'instant-loop-grid-search' ), 'label_block' => true ) );
		$this->add_responsive_control(
			'show_label',
			array(
				'label' => esc_html__( 'Show label', 'instant-loop-grid-search' ),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes' => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle' => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-sort__label-text' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array( 'yes' => 'block', 'none' => 'none' ),
			)
		);

		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'sort_key', array( 'label' => esc_html__( 'Sort rule', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $this->sort_choices(), 'default' => 'date_desc' ) );
		$repeater->add_control( 'option_label', array( 'label' => esc_html__( 'Visible text', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => esc_html__( 'Newest first', 'instant-loop-grid-search' ), 'label_block' => true ) );
		$repeater->add_control( 'option_icon', array( 'label' => esc_html__( 'Option icon', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::ICONS, 'default' => array() ) );
		$this->add_control(
			'sort_options',
			array(
				'label' => esc_html__( 'Sort options', 'instant-loop-grid-search' ),
				'type' => \Elementor\Controls_Manager::REPEATER,
				'fields' => $repeater->get_controls(),
				'default' => $this->default_options(),
				'title_field' => '{{{ option_label }}}',
				'description' => esc_html__( 'Reorder, rename, add, or remove choices. WooCommerce choices safely fall back to the Loop Grid order on non-product grids.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_responsive_control(
			'show_icon',
			array(
				'label' => esc_html__( 'Show icon', 'instant-loop-grid-search' ),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes' => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle' => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-sort__icon' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array( 'yes' => 'inline-flex', 'none' => 'none' ),
			)
		);
		$this->add_control( 'sort_icon', array( 'label' => esc_html__( 'Icon', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::ICONS, 'default' => array(), 'description' => esc_html__( 'Leave empty to use the default sorting icon.', 'instant-loop-grid-search' ) ) );

		$this->add_control(
			'target_grid',
			array(
				'label' => esc_html__( 'Target Loop Grid', 'instant-loop-grid-search' ),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => $loop_grid_options,
				'default' => $default_loop_grid,
				'label_block' => true,
				'description' => sprintf(
					/* translators: %d: Number of Loop Grid widgets detected in the current document. */
					esc_html__( 'Detected on this Elementor document: %d. Select the Loop Grid to sort.', 'instant-loop-grid-search' ),
					$loop_grid_count
				),
			)
		);
		$this->add_control( 'target_selector', array( 'label' => esc_html__( 'Loop Grid CSS selector', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '#instant-loop-grid', 'condition' => array( 'target_grid' => '' ) ) );
		$this->add_control( 'update_url', array( 'label' => esc_html__( 'Update URL', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SWITCHER, 'label_on' => esc_html__( 'Yes', 'instant-loop-grid-search' ), 'label_off' => esc_html__( 'No', 'instant-loop-grid-search' ), 'return_value' => 'yes', 'default' => '' ) );
		$this->add_control( 'url_param', array( 'label' => esc_html__( 'URL parameter', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'loop_sort', 'condition' => array( 'update_url' => 'yes' ) ) );
		$this->add_responsive_control( 'show_empty_message', array( 'label' => esc_html__( 'Show empty message', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::CHOOSE, 'options' => array( 'yes' => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ), 'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ) ), 'default' => 'yes', 'toggle' => false, 'selectors' => array( '{{WRAPPER}} .ilgs-sort__empty' => 'display: {{VALUE}};' ), 'selectors_dictionary' => array( 'yes' => 'block', 'none' => 'none' ) ) );
		$this->add_responsive_control( 'empty_message', array( 'label' => esc_html__( 'Empty message text', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => esc_html__( 'Nothing found.', 'instant-loop-grid-search' ), 'label_block' => true ) );
		$this->end_controls_section();

		$this->start_controls_section( 'sort_layout_section', array( 'label' => esc_html__( 'Layout', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'alignment', array( 'label' => esc_html__( 'Alignment', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-right' ) ), 'default' => 'flex-start', 'toggle' => false, 'selectors' => array( '{{WRAPPER}} .ilgs-sort' => 'align-items: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'field_width', array( 'label' => esc_html__( 'Width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', '%', 'em', 'rem' ), 'range' => array( 'px' => array( 'min' => 100, 'max' => 1200 ), '%' => array( 'min' => 10, 'max' => 100 ) ), 'default' => array( 'size' => 320, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__control' => 'width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'label_gap', array( 'label' => esc_html__( 'Label gap', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'default' => array( 'size' => 8, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__label-text' => 'margin-bottom: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'label_typography', 'label' => esc_html__( 'Label typography', 'instant-loop-grid-search' ), 'selector' => '{{WRAPPER}} .ilgs-sort__label-text' ) );
		$this->add_responsive_control( 'label_color', array( 'label' => esc_html__( 'Label color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#0E2147', 'selectors' => array( '{{WRAPPER}} .ilgs-sort__label-text' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'sort_field_section', array( 'label' => esc_html__( 'Field', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'field_typography', 'selector' => '{{WRAPPER}} .ilgs-sort__trigger' ) );
		$this->add_responsive_control( 'field_padding', array( 'label' => esc_html__( 'Padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 12, 'right' => 16, 'bottom' => 12, 'left' => 16, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'field_gap', array( 'label' => esc_html__( 'Elements gap', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'default' => array( 'size' => 10, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__trigger' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'icon_size', array( 'label' => esc_html__( 'Icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 80 ) ), 'default' => array( 'size' => 20, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__icon' => 'font-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'icon_padding', array( 'label' => esc_html__( 'Icon padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__icon' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'arrow_size', array( 'label' => esc_html__( 'Arrow size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 6, 'max' => 60 ) ), 'default' => array( 'size' => 14, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__arrow' => 'font-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'arrow_padding', array( 'label' => esc_html__( 'Arrow padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__arrow' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'spinner_size', array( 'label' => esc_html__( 'Loading icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 60 ) ), 'default' => array( 'size' => 18, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__spinner' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'border_type', array( 'label' => esc_html__( 'Border type', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'solid', 'options' => array( 'none' => esc_html__( 'None', 'instant-loop-grid-search' ), 'solid' => esc_html__( 'Solid', 'instant-loop-grid-search' ), 'double' => esc_html__( 'Double', 'instant-loop-grid-search' ), 'dotted' => esc_html__( 'Dotted', 'instant-loop-grid-search' ), 'dashed' => esc_html__( 'Dashed', 'instant-loop-grid-search' ) ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__trigger' => 'border-style: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__trigger' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ), 'condition' => array( 'border_type!' => 'none' ) ) );

		$this->start_controls_tabs( 'sort_state_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'instant-loop-grid-search' ), 'hover' => esc_html__( 'Hover', 'instant-loop-grid-search' ), 'focus' => esc_html__( 'Focus', 'instant-loop-grid-search' ) ) as $state => $state_label ) {
			$this->start_controls_tab( 'sort_' . $state . '_tab', array( 'label' => $state_label ) );
			$selector = '{{WRAPPER}} .ilgs-sort__trigger';
			if ( 'hover' === $state ) {
				$selector .= ':hover';
			} elseif ( 'focus' === $state ) {
				$selector .= ':focus-visible';
			}
			$defaults = 'normal' === $state;
			$this->add_responsive_control( $state . '_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $selector => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#FFFFFF' : '', 'selectors' => array( $selector => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $selector => 'border-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_border_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => $defaults ? array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ) : array(), 'selectors' => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'sort_dropdown_section', array( 'label' => esc_html__( 'Dropdown', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'dropdown_offset', array( 'label' => esc_html__( 'Dropdown offset', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => -20, 'max' => 80 ) ), 'default' => array( 'size' => 8, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort' => '--ilgs-sort-dropdown-offset: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'dropdown_animation', array( 'label' => esc_html__( 'Animation', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'slide', 'options' => array( 'none' => esc_html__( 'None', 'instant-loop-grid-search' ), 'fade' => esc_html__( 'Fade', 'instant-loop-grid-search' ), 'slide' => esc_html__( 'Slide', 'instant-loop-grid-search' ), 'scale' => esc_html__( 'Scale', 'instant-loop-grid-search' ), 'blur' => esc_html__( 'Blur Fade', 'instant-loop-grid-search' ) ) ) );
		$this->add_responsive_control( 'dropdown_animation_duration', array( 'label' => esc_html__( 'Animation duration (s)', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'max' => 3, 'step' => 0.05, 'default' => 0.2, 'selectors' => array( '{{WRAPPER}} .ilgs-sort' => '--ilgs-sort-animation-duration: {{VALUE}}s;' ) ) );
		$this->add_control( 'dropdown_animation_easing', array( 'label' => esc_html__( 'Animation easing', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'ease', 'options' => array( 'ease' => esc_html__( 'Ease', 'instant-loop-grid-search' ), 'ease-in' => esc_html__( 'Ease in', 'instant-loop-grid-search' ), 'ease-out' => esc_html__( 'Ease out', 'instant-loop-grid-search' ), 'ease-in-out' => esc_html__( 'Ease in out', 'instant-loop-grid-search' ), 'linear' => esc_html__( 'Linear', 'instant-loop-grid-search' ) ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort' => '--ilgs-sort-animation-easing: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'dropdown_padding', array( 'label' => esc_html__( 'Dropdown padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__menu' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'dropdown_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .ilgs-sort__menu' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'dropdown_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#D8DEE9', 'selectors' => array( '{{WRAPPER}} .ilgs-sort__menu' => 'border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'dropdown_border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__menu' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'dropdown_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__menu' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array( 'name' => 'dropdown_shadow', 'selector' => '{{WRAPPER}} .ilgs-sort__menu' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'sort_options_style_section', array( 'label' => esc_html__( 'Dropdown Options', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'option_typography', 'selector' => '{{WRAPPER}} .ilgs-sort__option' ) );
		$this->add_responsive_control( 'option_padding', array( 'label' => esc_html__( 'Option padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 10, 'right' => 12, 'bottom' => 10, 'left' => 12, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'option_gap', array( 'label' => esc_html__( 'Option gap', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'default' => array( 'size' => 10, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__option' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'option_icon_size', array( 'label' => esc_html__( 'Option icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 60 ) ), 'default' => array( 'size' => 18, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-sort__option-icon' => 'font-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->start_controls_tabs( 'sort_option_state_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'instant-loop-grid-search' ), 'hover' => esc_html__( 'Hover', 'instant-loop-grid-search' ), 'selected' => esc_html__( 'Selected', 'instant-loop-grid-search' ), 'focus' => esc_html__( 'Focus', 'instant-loop-grid-search' ) ) as $state => $state_label ) {
			$this->start_controls_tab( 'sort_option_' . $state . '_tab', array( 'label' => $state_label ) );
			$selector = '{{WRAPPER}} .ilgs-sort__option';
			if ( 'hover' === $state ) {
				$selector .= ':hover';
			} elseif ( 'selected' === $state ) {
				$selector .= '.is-selected';
			} elseif ( 'focus' === $state ) {
				$selector .= ':focus-visible';
			}
			$defaults = 'normal' === $state;
			$this->add_responsive_control( 'option_' . $state . '_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $selector => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'option_' . $state . '_icon_color', array( 'label' => esc_html__( 'Icon color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $selector . ' .ilgs-sort__option-icon' => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'option_' . $state . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'selected' === $state ? '#EEF3FF' : '', 'selectors' => array( $selector => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'option_' . $state . '_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section( 'ilgs_about_section', array( 'label' => esc_html__( 'About', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'author_card', array( 'type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => Plugin::instance()->get_elementor_branding_html(), 'content_classes' => 'ilgs-author-control' ) );
		$this->end_controls_section();
	}

	private function responsive_enabled( $settings, $key, $default = 'yes' ) {
		$desktop = array_key_exists( $key, $settings ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
		$tablet  = ! empty( $settings[ $key . '_tablet' ] ) ? $settings[ $key . '_tablet' ] : $desktop;
		$mobile  = ! empty( $settings[ $key . '_mobile' ] ) ? $settings[ $key . '_mobile' ] : $tablet;
		return in_array( 'yes', array( $desktop, $tablet, $mobile ), true );
	}

	private function icon_html( $icon, $use_fallback = true ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return (string) ob_get_clean();
		}
		return $use_fallback ? '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 4v14m0 0-3-3m3 3 3-3M17 20V6m0 0-3 3m3-3 3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>' : '';
	}

	protected function render() {
		$settings        = $this->get_settings_for_display();
		$target          = Plugin::instance()->resolve_loop_grid_target( $settings, 'instant_loop_sort' );
		$target_selector = $target['selector'];
		$options         = array();
		$allowed         = array_keys( $this->sort_choices() );
		foreach ( (array) ( $settings['sort_options'] ?? array() ) as $option ) {
			$key   = sanitize_key( $option['sort_key'] ?? '' );
			$label = sanitize_text_field( $option['option_label'] ?? '' );
			if ( in_array( $key, $allowed, true ) && '' !== $label && ! isset( $options[ $key ] ) ) {
				$options[ $key ] = array(
					'label' => $label,
					'icon'  => $this->icon_html( $option['option_icon'] ?? array(), false ),
				);
			}
		}
		if ( ! $options ) {
			foreach ( $this->sort_choices() as $key => $option_label ) {
				$options[ $key ] = array( 'label' => $option_label, 'icon' => '' );
			}
		} elseif ( ! isset( $options['default'] ) ) {
			$options = array( 'default' => array( 'label' => __( 'Default Loop Grid order', 'instant-loop-grid-search' ), 'icon' => '' ) ) + $options;
		}
		$label         = sanitize_text_field( $settings['label_text'] ?? __( 'Sort by', 'instant-loop-grid-search' ) );
		$label_tablet  = sanitize_text_field( $settings['label_text_tablet'] ?? '' );
		$label_mobile  = sanitize_text_field( $settings['label_text_mobile'] ?? '' );
		$empty         = sanitize_text_field( $settings['empty_message'] ?? __( 'Nothing found.', 'instant-loop-grid-search' ) );
		$empty_tablet  = sanitize_text_field( $settings['empty_message_tablet'] ?? '' );
		$empty_mobile  = sanitize_text_field( $settings['empty_message_mobile'] ?? '' );
		$show_icon     = $this->responsive_enabled( $settings, 'show_icon' );
		$icon          = $show_icon ? $this->icon_html( $settings['sort_icon'] ?? array() ) : '';
		$animation     = sanitize_key( $settings['dropdown_animation'] ?? 'slide' );
		if ( ! in_array( $animation, array( 'none', 'fade', 'slide', 'scale', 'blur' ), true ) ) {
			$animation = 'slide';
		}
		$instance_id   = wp_unique_id( 'ilgs-sort-' );
		$label_id      = $instance_id . '-label';
		$menu_id       = $instance_id . '-menu';
		$config        = array(
			'targetSelector' => $target_selector,
			'queryId' => $target['query_id'],
			'documentId' => get_the_ID(),
			'updateUrl' => 'yes' === ( $settings['update_url'] ?? '' ),
			'urlParam' => sanitize_key( $settings['url_param'] ?? 'loop_sort' ) ?: 'loop_sort',
			'values' => array_keys( $options ),
			'labels' => array( 'desktop' => $label, 'tablet' => $label_tablet, 'mobile' => $label_mobile ),
			'emptyMessages' => array( 'desktop' => $empty, 'tablet' => $empty_tablet, 'mobile' => $empty_mobile ),
			'messages' => array(
				'loading' => __( 'Sorting…', 'instant-loop-grid-search' ),
				'updated' => __( 'Sort order updated.', 'instant-loop-grid-search' ),
				'error' => __( 'Sorting failed.', 'instant-loop-grid-search' ),
				'missing' => __( 'Loop Grid was not found.', 'instant-loop-grid-search' ),
			),
		);
		?>
		<div class="ilgs-sort ilgs-sort--animation-<?php echo esc_attr( $animation ); ?>" data-ilgs-sort data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="ilgs-sort__control">
				<span class="ilgs-sort__label-text" id="<?php echo esc_attr( $label_id ); ?>" data-ilgs-sort-label><?php echo esc_html( $label ); ?></span>
				<div class="ilgs-sort__field">
					<button class="ilgs-sort__trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="<?php echo esc_attr( $menu_id ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
						<?php if ( $icon ) : ?><span class="ilgs-sort__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
						<span class="ilgs-sort__value" data-ilgs-sort-value><?php echo esc_html( $options['default']['label'] ); ?></span>
						<span class="ilgs-sort__spinner" aria-hidden="true"></span>
						<span class="ilgs-sort__arrow" aria-hidden="true"><svg viewBox="0 0 12 8"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
					</button>
					<div class="ilgs-sort__menu" id="<?php echo esc_attr( $menu_id ); ?>" role="listbox" aria-labelledby="<?php echo esc_attr( $label_id ); ?>" hidden>
						<?php foreach ( $options as $value => $option ) : ?>
							<button class="ilgs-sort__option<?php echo 'default' === $value ? ' is-selected' : ''; ?>" type="button" role="option" aria-selected="<?php echo 'default' === $value ? 'true' : 'false'; ?>" data-ilgs-sort-option="<?php echo esc_attr( $value ); ?>">
								<?php if ( $option['icon'] ) : ?><span class="ilgs-sort__option-icon" aria-hidden="true"><?php echo $option['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
								<span class="ilgs-sort__option-text"><?php echo esc_html( $option['label'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="ilgs-sort__status" role="status" aria-live="polite" aria-atomic="true"></div>
			<?php if ( $this->responsive_enabled( $settings, 'show_empty_message' ) ) : ?><div class="ilgs-sort__empty" hidden><?php echo esc_html( $empty ); ?></div><?php endif; ?>
		</div>
		<?php
	}

	protected function content_template() {
		// Server-side rendering keeps the editor preview identical to the frontend.
	}
}
