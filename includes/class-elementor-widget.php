<?php
/**
 * Elementor search widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'instant-loop-grid-search';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Live Search', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'search', 'ajax', 'loop', 'grid', 'filter' );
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
			'content_section',
			array( 'label' => esc_html__( 'Search', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'placeholder',
			array(
				'label'       => esc_html__( 'Placeholder', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'Search...',
				'placeholder' => 'Search...',
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => esc_html__( 'Accessible label', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Search posts', 'instant-loop-grid-search' ),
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
					esc_html__( 'Detected on this Elementor document: %d. Select Manual selector only for another document or an advanced setup.', 'instant-loop-grid-search' ),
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
				'description' => esc_html__( 'Set the Loop Grid Advanced > CSS ID to instant-loop-grid, or enter another simple ID/class here.', 'instant-loop-grid-search' ),
				'condition'   => array( 'target_grid' => '' ),
			)
		);

		$this->add_control(
			'query_id',
			array(
				'label'       => esc_html__( 'Internal query key', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'instant_loop_search',
				'description' => esc_html__( 'Used internally by the AJAX request. The Loop Grid Query ID field can stay empty.', 'instant-loop-grid-search' ),
				'condition'   => array( 'target_grid' => '' ),
			)
		);

		$this->add_control(
			'document_id',
			array(
				'label'       => esc_html__( 'Elementor document ID', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => esc_html__( 'Leave 0 for automatic detection. Use the template/page ID only if the grid is rendered from another Elementor document.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'debounce',
			array(
				'label'   => esc_html__( 'Delay (ms)', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 100,
				'max'     => 1500,
				'step'    => 50,
				'default' => 250,
			)
		);

		$this->add_control(
			'min_chars',
			array(
				'label'   => esc_html__( 'Minimum characters', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 10,
				'default' => 1,
			)
		);

		$this->add_control(
			'update_url',
			array(
				'label'        => esc_html__( 'Store search in URL', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'url_param',
			array(
				'label'     => esc_html__( 'URL parameter', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => 'loop_search',
				'condition' => array( 'update_url' => 'yes' ),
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
				'selectors'    => array( '{{WRAPPER}} .ilgs-search__empty' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array(
					'yes' => 'block',
					'none' => 'none',
				),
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

		$this->start_controls_tabs( 'icon_content_tabs' );

		$this->start_controls_tab(
			'search_icon_content_tab',
			array( 'label' => esc_html__( 'Search Icon', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'show_search_icon',
			array(
				'label'   => esc_html__( 'Show icon', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes'  => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle'  => false,
				'selectors'    => array( '{{WRAPPER}} .ilgs-search__search-icon' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array(
					'yes' => 'inline-flex',
					'none' => 'none',
				),
			)
		);

		$this->add_control(
			'search_icon',
			array(
				'label'       => esc_html__( 'Choose icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'description' => esc_html__( 'Leave empty to use the original search icon.', 'instant-loop-grid-search' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'clear_icon_content_tab',
			array( 'label' => esc_html__( 'Clear Icon', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'show_clear_icon',
			array(
				'label'   => esc_html__( 'Show icon', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes'  => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle'  => false,
				'selectors'    => array(
					'{{WRAPPER}} .ilgs-search__clear'   => 'display: {{VALUE}};',
					'{{WRAPPER}} .ilgs-search__actions' => 'display: {{VALUE}};',
				),
				'selectors_dictionary' => array(
					'yes' => 'inline-flex',
					'none' => 'none',
				),
			)
		);

		$this->add_control(
			'clear_icon',
			array(
				'label'       => esc_html__( 'Choose icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'description' => esc_html__( 'Leave empty to use the default cross.', 'instant-loop-grid-search' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section(
			'style_section',
			array(
				'label' => esc_html__( 'Field', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'field_width',
			array(
				'label'      => esc_html__( 'Width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 160, 'max' => 1200 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 384 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'field_padding',
			array(
				'label'      => esc_html__( 'Inner padding', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'placeholder'    => array( 'top' => 12, 'right' => 18, 'bottom' => 12, 'left' => 19, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .ilgs-search__input',
			)
		);

		$this->start_controls_tabs( 'field_style_tabs' );

		$this->start_controls_tab(
			'field_normal_tab',
			array( 'label' => esc_html__( 'Normal', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#000000',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-text: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'placeholder_color',
			array(
				'label'     => esc_html__( 'Placeholder color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#000000',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-placeholder-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'background_color',
			array(
				'label'     => esc_html__( 'Background', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search__form' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'border_border',
			array(
				'label'   => esc_html__( 'Border type', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'solid',
				'options' => array(
					'none'   => esc_html__( 'None', 'instant-loop-grid-search' ),
					'solid'  => esc_html__( 'Solid', 'instant-loop-grid-search' ),
					'double' => esc_html__( 'Double', 'instant-loop-grid-search' ),
					'dotted' => esc_html__( 'Dotted', 'instant-loop-grid-search' ),
					'dashed' => esc_html__( 'Dashed', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-search__form' => 'border-style: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'border_width',
			array(
				'label'      => esc_html__( 'Border width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'placeholder'    => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__form' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'border_color',
			array(
				'label'     => esc_html__( 'Border color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.2)',
				'selectors' => array( '{{WRAPPER}} .ilgs-search__form' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'placeholder'    => array( 'top' => 25, 'right' => 25, 'bottom' => 25, 'left' => 25, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__form' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'field_hover_tab',
			array( 'label' => esc_html__( 'Hover', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'hover_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-hover-text-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'hover_placeholder_color',
			array(
				'label'     => esc_html__( 'Placeholder color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-hover-placeholder-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'hover_background_color',
			array(
				'label'     => esc_html__( 'Background', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'hover_border_color',
			array(
				'label'     => esc_html__( 'Border color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:hover' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'hover_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'field_focus_tab',
			array( 'label' => esc_html__( 'Focus', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'focus_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-focus-text-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'focus_placeholder_color',
			array(
				'label'     => esc_html__( 'Placeholder color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-focus-placeholder-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'focus_background_color',
			array(
				'label'     => esc_html__( 'Background', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:focus-within' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'focus_border_color',
			array(
				'label'     => esc_html__( 'Border color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:focus-within' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'focus_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search .ilgs-search__form:focus-within' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'animation_duration_seconds',
			array(
				'label'       => esc_html__( 'Animation duration (s)', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 5,
				'step'        => 0.01,
				'default'     => 0.18,
				'selectors'   => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-animation-duration: {{VALUE}}s;' ),
				'description' => esc_html__( 'Use 0 for instant state changes.', 'instant-loop-grid-search' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'search_icon_style_section',
			array(
				'label' => esc_html__( 'Search Icon', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0E2147',
				'selectors' => array( '{{WRAPPER}} .ilgs-search__search-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'search_icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 6, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 25 ),
				'selectors'  => array(
					'{{WRAPPER}} .ilgs-search__search-icon' => 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; flex-basis: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => esc_html__( 'Space after icon', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__search-icon' => 'margin-right: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'search_icon_hover_scale',
			array(
				'label'     => esc_html__( 'Hover scale', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.5,
				'max'       => 2,
				'step'      => 0.01,
				'default'   => 1,
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-search-icon-hover-scale: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'clear_icon_style_section',
			array(
				'label' => esc_html__( 'Clear Icon', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'clear_icon_color',
			array(
				'label'     => esc_html__( 'Color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0E2147',
				'selectors' => array( '{{WRAPPER}} .ilgs-search__clear' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'clear_icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 6, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 16 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__clear-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'clear_button_size',
			array(
				'label'      => esc_html__( 'Button size', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 24 ),
				'selectors'  => array(
					'{{WRAPPER}} .ilgs-search__actions' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; flex-basis: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'clear_icon_gap',
			array(
				'label'      => esc_html__( 'Space before icon', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__actions' => 'margin-left: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'clear_icon_hover_scale',
			array(
				'label'     => esc_html__( 'Hover scale', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.5,
				'max'       => 2,
				'step'      => 0.01,
				'default'   => 1,
				'selectors' => array( '{{WRAPPER}} .ilgs-search' => '--ilgs-clear-icon-hover-scale: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'empty_message_style_section',
			array(
				'label' => esc_html__( 'Empty Message', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'empty_message_color',
			array(
				'label'     => esc_html__( 'Text color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#606060',
				'selectors' => array( '{{WRAPPER}} .ilgs-search__empty' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'empty_message_typography',
				'selector' => '{{WRAPPER}} .ilgs-search__empty',
			)
		);

		$this->add_responsive_control(
			'empty_message_spacing',
			array(
				'label'      => esc_html__( 'Spacing', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-search__empty' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'empty_message_alignment',
			array(
				'label'   => esc_html__( 'Alignment', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-search__empty' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'ilgs_about_section',
			array(
				'label' => esc_html__( 'About', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'author_card',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => Plugin::instance()->get_elementor_branding_html(),
				'content_classes' => 'ilgs-author-control',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings    = $this->get_settings_for_display();
		$document_id = absint( $settings['document_id'] ?? 0 );

		if ( ! $document_id && method_exists( $this, 'get_document' ) ) {
			$document = $this->get_document();
			if ( $document && method_exists( $document, 'get_main_id' ) ) {
				$document_id = absint( $document->get_main_id() );
			}
		}

		if ( ! $document_id ) {
			$document_id = get_the_ID();
		}

		$settings['document_id'] = $document_id;
		echo Plugin::instance()->render_search( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	protected function content_template() {
		// Server-side rendering keeps the editor preview identical to the frontend.
	}
}

