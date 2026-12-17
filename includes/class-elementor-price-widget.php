<?php
/**
 * Elementor WooCommerce price range widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Price_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'instant-loop-grid-price';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Price Range', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-price-list';
	}

	public function get_categories() {
		return array( 'ilgs-woocommerce' );
	}

	public function get_keywords() {
		return array( 'woocommerce', 'price', 'range', 'slider', 'products', 'filter', 'loop', 'grid' );
	}

	public function get_style_depends() {
		return array( 'ilgs-search' );
	}

	public function get_script_depends() {
		return array( 'ilgs-search' );
	}

	protected function register_controls() {
		$loop_grid_options = Plugin::instance()->get_loop_grid_options();
		$default_loop_grid = Plugin::instance()->get_default_loop_grid_id( $loop_grid_options );
		$loop_grid_count   = max( 0, count( $loop_grid_options ) - 1 );

		$this->start_controls_section(
			'price_content_section',
			array( 'label' => esc_html__( 'Price Range', 'instant-loop-grid-search' ) )
		);

		if ( ! $this->woocommerce_available() ) {
			$this->add_control(
				'woocommerce_notice',
				array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => esc_html__( 'WooCommerce is not active. This widget remains editable, and the rest of Filter Loop Grid continues to work normally. Price filtering will start after WooCommerce is activated.', 'instant-loop-grid-search' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				)
			);
		}

		$this->add_control(
			'range_source',
			array(
				'label'   => esc_html__( 'Price limits', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'catalog',
				'options' => array(
					'catalog' => esc_html__( 'Automatic catalog range', 'instant-loop-grid-search' ),
					'manual'  => esc_html__( 'Manual range', 'instant-loop-grid-search' ),
				),
				'description' => esc_html__( 'Automatic mode reads the minimum and maximum product prices from the WooCommerce lookup table.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'minimum_price',
			array(
				'label'     => esc_html__( 'Minimum price', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'step'      => 0.01,
				'default'   => 0,
				'condition' => array( 'range_source' => 'manual' ),
			)
		);

		$this->add_control(
			'maximum_price',
			array(
				'label'     => esc_html__( 'Maximum price', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.01,
				'step'      => 0.01,
				'default'   => 1000,
				'condition' => array( 'range_source' => 'manual' ),
			)
		);

		$this->add_control(
			'price_step',
			array(
				'label'   => esc_html__( 'Price step', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0.01,
				'step'    => 0.01,
				'default' => 1,
			)
		);

		$this->add_responsive_control(
			'value_display',
			array(
				'label'   => esc_html__( 'Price text position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'follow',
				'options' => array(
					'follow' => esc_html__( 'Follow handles', 'instant-loop-grid-search' ),
					'edges'  => esc_html__( 'Left and right edges', 'instant-loop-grid-search' ),
					'hidden' => esc_html__( 'Hidden', 'instant-loop-grid-search' ),
				),
			)
		);

		$this->add_control(
			'currency_symbol',
			array(
				'label'       => esc_html__( 'Currency symbol', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => $this->default_currency_symbol(),
				'placeholder' => '$',
			)
		);

		$this->add_control(
			'currency_position',
			array(
				'label'   => esc_html__( 'Currency position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'woocommerce',
				'options' => array(
					'woocommerce' => esc_html__( 'WooCommerce setting', 'instant-loop-grid-search' ),
					'before'       => esc_html__( 'Before value', 'instant-loop-grid-search' ),
					'after'        => esc_html__( 'After value', 'instant-loop-grid-search' ),
				),
			)
		);

		$this->add_control(
			'currency_spacing',
			array(
				'label'        => esc_html__( 'Space beside currency', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'decimals',
			array(
				'label'   => esc_html__( 'Decimal places', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 6,
				'default' => $this->default_decimals(),
			)
		);

		$this->add_control(
			'debounce',
			array(
				'label'       => esc_html__( 'Filter delay (ms)', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 1500,
				'step'        => 10,
				'default'     => 180,
				'description' => esc_html__( 'A short delay keeps live dragging smooth and avoids unnecessary requests.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'accessible_label',
			array(
				'label'   => esc_html__( 'Accessible label', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Filter products by price', 'instant-loop-grid-search' ),
			)
		);

		$this->add_responsive_control(
			'show_empty_message',
			array(
				'label'   => esc_html__( 'Show empty message', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes'  => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-price__empty' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array( 'yes' => 'block', 'none' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'empty_message',
			array(
				'label'       => esc_html__( 'Empty message text', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Nothing found.', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'Nothing found.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'target_grid',
			array(
				'label'       => esc_html__( 'Target Loop Grid', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => $loop_grid_options,
				'default'     => $default_loop_grid,
				'label_block' => true,
				'description' => sprintf(
					/* translators: %d: Number of Loop Grid widgets detected in the current document. */
					esc_html__( 'Detected on this Elementor document: %d. Choose a Loop Grid whose source is Products.', 'instant-loop-grid-search' ),
					$loop_grid_count
				),
			)
		);

		$this->add_control(
			'target_selector',
			array(
				'label'       => esc_html__( 'Loop Grid CSS selector', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '#instant-loop-grid',
				'condition'   => array( 'target_grid' => '' ),
			)
		);

		$this->add_control(
			'update_url',
			array(
				'label'        => esc_html__( 'Update URL', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'min_url_param',
			array(
				'label'     => esc_html__( 'Minimum URL parameter', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => 'min_price',
				'condition' => array( 'update_url' => 'yes' ),
			)
		);

		$this->add_control(
			'max_url_param',
			array(
				'label'     => esc_html__( 'Maximum URL parameter', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => 'max_price',
				'condition' => array( 'update_url' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'price_layout_section',
			array( 'label' => esc_html__( 'Layout', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);
		$this->add_responsive_control( 'widget_padding', array( 'label' => esc_html__( 'Padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 12, 'right' => 8, 'bottom' => 12, 'left' => 8, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'widget_width', array( 'label' => esc_html__( 'Width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', '%' ), 'range' => array( 'px' => array( 'min' => 160, 'max' => 1200 ), '%' => array( 'min' => 10, 'max' => 100 ) ), 'default' => array( 'size' => 100, 'unit' => '%' ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => 'width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'value_gap', array( 'label' => esc_html__( 'Value spacing', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'default' => array( 'size' => 14, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-value-gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'price_track_section',
			array( 'label' => esc_html__( 'Track', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);
		$this->add_responsive_control( 'track_height', array( 'label' => esc_html__( 'Line thickness', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 1, 'max' => 30 ) ), 'default' => array( 'size' => 6, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-track-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'track_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 999, 'right' => 999, 'bottom' => 999, 'left' => 999, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-price__rail, {{WRAPPER}} .ilgs-price__fill' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'animation_duration', array( 'label' => esc_html__( 'Follow animation (seconds)', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'max' => 2, 'step' => 0.05, 'default' => 0.18, 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-duration: {{VALUE}}s;' ) ) );
		$this->start_controls_tabs( 'track_state_tabs' );
		foreach ( array( 'normal' => array( esc_html__( 'Normal', 'instant-loop-grid-search' ), '' ), 'hover' => array( esc_html__( 'Hover', 'instant-loop-grid-search' ), ':hover' ) ) as $key => $state ) {
			$this->start_controls_tab( 'track_' . $key . '_tab', array( 'label' => $state[0] ) );
			$this->add_responsive_control( 'track_' . $key . '_color', array( 'label' => esc_html__( 'Track color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'normal' === $key ? '#D7DEEA' : '', 'selectors' => array( '{{WRAPPER}} .ilgs-price' . $state[1] . ' .ilgs-price__rail' => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'fill_' . $key . '_color', array( 'label' => esc_html__( 'Selected color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'normal' === $key ? '#0E2147' : '', 'selectors' => array( '{{WRAPPER}} .ilgs-price' . $state[1] . ' .ilgs-price__fill' => 'background-color: {{VALUE}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'price_handle_section',
			array( 'label' => esc_html__( 'Handles', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);
		$this->add_responsive_control( 'handle_size', array( 'label' => esc_html__( 'Handle size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 60 ) ), 'default' => array( 'size' => 22, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-handle-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'handle_border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 12 ) ), 'default' => array( 'size' => 0, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-handle-border: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'handle_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 50, 'right' => 50, 'bottom' => 50, 'left' => 50, 'unit' => '%', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-price' => '--ilgs-price-handle-radius: {{TOP}}{{UNIT}};' ) ) );
		$this->start_controls_tabs( 'handle_state_tabs' );
		$handle_states = array(
			'normal' => array( esc_html__( 'Normal', 'instant-loop-grid-search' ), '', '#0E2147', '#0E2147', 1 ),
			'hover'  => array( esc_html__( 'Hover', 'instant-loop-grid-search' ), ':hover', '#2E68D3', '#2E68D3', 1.12 ),
			'focus'  => array( esc_html__( 'Focus', 'instant-loop-grid-search' ), ':focus-visible', '#2E68D3', '#2E68D3', 1.12 ),
		);
		foreach ( $handle_states as $key => $state ) {
			$this->start_controls_tab( 'handle_' . $key . '_tab', array( 'label' => $state[0] ) );
			$this->add_responsive_control( 'handle_' . $key . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[2], 'selectors' => array( '{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-webkit-slider-thumb' => 'background-color: {{VALUE}};', '{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-moz-range-thumb' => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'handle_' . $key . '_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[3], 'selectors' => array( '{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-webkit-slider-thumb' => 'border-color: {{VALUE}};', '{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-moz-range-thumb' => 'border-color: {{VALUE}};' ) ) );
			$scale_selectors = array(
				'{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-webkit-slider-thumb' => 'transform: scale({{VALUE}});',
				'{{WRAPPER}} .ilgs-price__input' . $state[1] . '::-moz-range-thumb'    => 'transform: scale({{VALUE}});',
			);
			if ( 'hover' === $key ) {
				$scale_selectors['{{WRAPPER}} .ilgs-price'] = '--ilgs-price-handle-hover-scale: {{VALUE}};';
			} elseif ( 'focus' === $key ) {
				$scale_selectors['{{WRAPPER}} .ilgs-price'] = '--ilgs-price-handle-focus-scale: {{VALUE}};';
			}
			$this->add_responsive_control( 'handle_' . $key . '_scale', array( 'label' => esc_html__( 'Scale', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0.5, 'max' => 2, 'step' => 0.01, 'default' => $state[4], 'selectors' => $scale_selectors ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'price_values_section',
			array( 'label' => esc_html__( 'Price Text', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'value_typography', 'selector' => '{{WRAPPER}} .ilgs-price__value' ) );
		$this->add_responsive_control( 'value_color', array( 'label' => esc_html__( 'Edge text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#0E2147', 'selectors' => array( '{{WRAPPER}} .ilgs-price__edges .ilgs-price__value' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'tooltip_color', array( 'label' => esc_html__( 'Following text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .ilgs-price__tooltip' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'tooltip_background', array( 'label' => esc_html__( 'Following background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#0E2147', 'selectors' => array( '{{WRAPPER}} .ilgs-price__tooltip' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'tooltip_padding', array( 'label' => esc_html__( 'Following padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 5, 'right' => 8, 'bottom' => 5, 'left' => 8, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-price__tooltip' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'tooltip_radius', array( 'label' => esc_html__( 'Following border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-price__tooltip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'price_empty_message_section', array( 'label' => esc_html__( 'Empty Message', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'empty_message_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#606060', 'selectors' => array( '{{WRAPPER}} .ilgs-price__empty' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'empty_message_typography', 'selector' => '{{WRAPPER}} .ilgs-price__empty' ) );
		$this->add_responsive_control( 'empty_message_spacing', array( 'label' => esc_html__( 'Spacing', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', 'em', 'rem' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 100 ) ), 'default' => array( 'unit' => 'px', 'size' => 10 ), 'selectors' => array( '{{WRAPPER}} .ilgs-price__empty' => 'margin-top: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control(
			'empty_message_alignment',
			array(
				'label' => esc_html__( 'Alignment', 'instant-loop-grid-search' ),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left' => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-center' ),
					'right' => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default' => 'left',
				'toggle' => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-price__empty' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'ilgs_about_section', array( 'label' => esc_html__( 'About', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT ) );
		$this->add_control( 'author_card', array( 'type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => Plugin::instance()->get_elementor_branding_html(), 'content_classes' => 'ilgs-author-control' ) );
		$this->end_controls_section();
	}

	private function woocommerce_available() {
		return class_exists( '\WooCommerce' ) && post_type_exists( 'product' );
	}

	private function default_currency_symbol() {
		return function_exists( 'get_woocommerce_currency_symbol' ) ? (string) get_woocommerce_currency_symbol() : '$';
	}

	private function default_decimals() {
		return function_exists( 'wc_get_price_decimals' ) ? min( 6, max( 0, (int) wc_get_price_decimals() ) ) : 2;
	}

	private function catalog_bounds() {
		$fallback = array( 0.0, 1000.0 );
		if ( ! $this->woocommerce_available() ) {
			return $fallback;
		}

		$cached = get_transient( 'ilgs_catalog_price_bounds' );
		if ( is_array( $cached ) && 2 === count( $cached ) ) {
			return array( (float) $cached[0], (float) $cached[1] );
		}

		global $wpdb;
		$table = ! empty( $wpdb->wc_product_meta_lookup ) ? $wpdb->wc_product_meta_lookup : $wpdb->prefix . 'wc_product_meta_lookup';
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The complete result is cached in ilgs_catalog_price_bounds below.
		if ( $found !== $table ) {
			return $fallback;
		}

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's lookup table is the authoritative source and the complete result is cached below.
			$wpdb->prepare(
				'SELECT MIN(min_price) AS minimum_price, MAX(max_price) AS maximum_price FROM %i WHERE min_price IS NOT NULL AND max_price IS NOT NULL',
				$table
			)
		);
		if ( ! $row || null === $row->minimum_price || null === $row->maximum_price ) {
			return $fallback;
		}

		$bounds = array( max( 0, (float) $row->minimum_price ), max( 0, (float) $row->maximum_price ) );
		set_transient( 'ilgs_catalog_price_bounds', $bounds, 10 * MINUTE_IN_SECONDS );
		return $bounds;
	}

	private function currency_settings( $settings ) {
		$position = sanitize_key( $settings['currency_position'] ?? 'woocommerce' );
		$space    = 'yes' === ( $settings['currency_spacing'] ?? '' );
		if ( 'woocommerce' === $position ) {
			$woocommerce_position = (string) get_option( 'woocommerce_currency_pos', 'left' );
			$position = 0 === strpos( $woocommerce_position, 'right' ) ? 'after' : 'before';
			$space    = false !== strpos( $woocommerce_position, '_space' );
		}

		return array(
			'symbol'            => sanitize_text_field( $settings['currency_symbol'] ?? $this->default_currency_symbol() ),
			'position'          => 'after' === $position ? 'after' : 'before',
			'space'             => $space,
			'decimals'          => min( 6, max( 0, absint( $settings['decimals'] ?? $this->default_decimals() ) ) ),
			'decimalSeparator'  => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
			'thousandSeparator' => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
		);
	}

	private function format_price( $value, $currency ) {
		$formatted = number_format( (float) $value, (int) $currency['decimals'], $currency['decimalSeparator'], $currency['thousandSeparator'] );
		$space     = $currency['space'] ? ' ' : '';
		return 'after' === $currency['position'] ? $formatted . $space . $currency['symbol'] : $currency['symbol'] . $space . $formatted;
	}

	protected function render() {
		$settings          = $this->get_settings_for_display();
		$available         = $this->woocommerce_available();
		$step              = max( 0.01, (float) ( $settings['price_step'] ?? 1 ) );
		$bounds            = 'manual' === ( $settings['range_source'] ?? 'catalog' )
			? array( max( 0, (float) ( $settings['minimum_price'] ?? 0 ) ), max( 0, (float) ( $settings['maximum_price'] ?? 1000 ) ) )
			: $this->catalog_bounds();
		$minimum           = min( $bounds[0], $bounds[1] );
		$maximum           = max( $bounds[0], $bounds[1] );
		if ( $maximum <= $minimum ) {
			$maximum = $minimum + $step;
		}
		$target            = Plugin::instance()->resolve_loop_grid_target( $settings, 'instant_loop_price' );
		$currency          = $this->currency_settings( $settings );
		$display_desktop   = sanitize_key( $settings['value_display'] ?? 'follow' );
		$display_tablet    = sanitize_key( $settings['value_display_tablet'] ?? '' );
		$display_mobile    = sanitize_key( $settings['value_display_mobile'] ?? '' );
		$empty_message     = sanitize_text_field( $settings['empty_message'] ?? __( 'Nothing found.', 'instant-loop-grid-search' ) );
		$empty_message_tablet = sanitize_text_field( $settings['empty_message_tablet'] ?? '' );
		$empty_message_mobile = sanitize_text_field( $settings['empty_message_mobile'] ?? '' );
		$instance_id       = wp_unique_id( 'ilgs-price-' );
		$min_input_id      = $instance_id . '-minimum';
		$max_input_id      = $instance_id . '-maximum';
		$status_id         = $instance_id . '-status';
		$config            = array(
			'action'          => 'ilgs_search',
			'available'       => $available,
			'targetSelector'  => $target['selector'],
			'queryId'         => $target['query_id'] ?: 'instant_loop_price',
			'documentId'      => absint( $settings['document_id'] ?? get_the_ID() ),
			'minimum'         => $minimum,
			'maximum'         => $maximum,
			'step'            => $step,
			'debounce'        => min( 1500, max( 0, absint( $settings['debounce'] ?? 180 ) ) ),
			'updateUrl'       => 'yes' === ( $settings['update_url'] ?? '' ),
			'minUrlParam'     => sanitize_key( $settings['min_url_param'] ?? 'min_price' ) ?: 'min_price',
			'maxUrlParam'     => sanitize_key( $settings['max_url_param'] ?? 'max_price' ) ?: 'max_price',
			'displayModes'    => array( 'desktop' => $display_desktop, 'tablet' => $display_tablet, 'mobile' => $display_mobile ),
			'emptyMessages'   => array( 'desktop' => $empty_message, 'tablet' => $empty_message_tablet, 'mobile' => $empty_message_mobile ),
			'currency'        => $currency,
			'messages'        => array(
				'loading' => __( 'Filtering prices…', 'instant-loop-grid-search' ),
				'updated' => __( 'Price results updated.', 'instant-loop-grid-search' ),
				'error'   => __( 'Price filtering is temporarily unavailable. Please try again.', 'instant-loop-grid-search' ),
				'missing' => __( 'Product Loop Grid was not found. Check the target selector.', 'instant-loop-grid-search' ),
			),
		);
		$label = sanitize_text_field( $settings['accessible_label'] ?? __( 'Filter products by price', 'instant-loop-grid-search' ) );
		?>
		<div class="ilgs-price<?php echo $available ? '' : ' is-unavailable'; ?>" data-ilgs-price data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" role="group" aria-label="<?php echo esc_attr( $label ); ?>">
			<?php if ( ! $available ) : ?><div class="ilgs-price__notice"><?php echo esc_html__( 'WooCommerce is not active. The price filter is disabled; other plugin widgets are unaffected.', 'instant-loop-grid-search' ); ?></div><?php endif; ?>
			<div class="ilgs-price__control">
				<div class="ilgs-price__edges" aria-hidden="true">
					<output class="ilgs-price__value" data-ilgs-price-edge-min><?php echo esc_html( $this->format_price( $minimum, $currency ) ); ?></output>
					<output class="ilgs-price__value" data-ilgs-price-edge-max><?php echo esc_html( $this->format_price( $maximum, $currency ) ); ?></output>
				</div>
				<div class="ilgs-price__slider">
					<div class="ilgs-price__rail"><div class="ilgs-price__fill"></div></div>
					<output class="ilgs-price__value ilgs-price__tooltip ilgs-price__tooltip--min" data-ilgs-price-tooltip-min><?php echo esc_html( $this->format_price( $minimum, $currency ) ); ?></output>
					<output class="ilgs-price__value ilgs-price__tooltip ilgs-price__tooltip--max" data-ilgs-price-tooltip-max><?php echo esc_html( $this->format_price( $maximum, $currency ) ); ?></output>
					<label class="ilgs-price__sr-only" for="<?php echo esc_attr( $min_input_id ); ?>"><?php echo esc_html__( 'Minimum price', 'instant-loop-grid-search' ); ?></label>
					<input class="ilgs-price__input ilgs-price__input--min" id="<?php echo esc_attr( $min_input_id ); ?>" type="range" min="<?php echo esc_attr( (string) $minimum ); ?>" max="<?php echo esc_attr( (string) $maximum ); ?>" step="<?php echo esc_attr( (string) $step ); ?>" value="<?php echo esc_attr( (string) $minimum ); ?>" aria-describedby="<?php echo esc_attr( $status_id ); ?>">
					<label class="ilgs-price__sr-only" for="<?php echo esc_attr( $max_input_id ); ?>"><?php echo esc_html__( 'Maximum price', 'instant-loop-grid-search' ); ?></label>
					<input class="ilgs-price__input ilgs-price__input--max" id="<?php echo esc_attr( $max_input_id ); ?>" type="range" min="<?php echo esc_attr( (string) $minimum ); ?>" max="<?php echo esc_attr( (string) $maximum ); ?>" step="<?php echo esc_attr( (string) $step ); ?>" value="<?php echo esc_attr( (string) $maximum ); ?>" aria-describedby="<?php echo esc_attr( $status_id ); ?>">
				</div>
			</div>
			<div class="ilgs-price__status" id="<?php echo esc_attr( $status_id ); ?>" role="status" aria-live="polite" aria-atomic="true"></div>
			<div class="ilgs-price__empty" hidden><?php echo esc_html( $empty_message ); ?></div>
		</div>
		<?php
	}

	protected function content_template() {
		// Server-side rendering keeps catalog limits and WooCommerce formatting exact.
	}
}
