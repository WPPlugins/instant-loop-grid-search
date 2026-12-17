<?php
/**
 * Elementor taxonomy filter widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Filter_Widget extends \Elementor\Widget_Base {
	/** @var array<string,string>|null */
	private static $parent_term_options_cache = null;

	public function get_name() {
		return 'instant-loop-grid-filter';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Taxonomy Filter', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-filter';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'filter', 'taxonomy', 'category', 'tag', 'product', 'loop', 'grid', 'ajax' );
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
			'filter_content_section',
			array( 'label' => esc_html__( 'Filter', 'instant-loop-grid-search' ) )
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'       => esc_html__( 'Taxonomy', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => $this->get_taxonomy_options(),
				'default'     => 'category',
				'description' => esc_html__( 'Choose Categories, Tags, Product categories, Product tags, or another public taxonomy.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'selection_mode',
			array(
				'label'       => esc_html__( 'Selection mode', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'single',
				'options'     => array(
					'single'   => esc_html__( 'Single', 'instant-loop-grid-search' ),
					'multiple' => esc_html__( 'Multiple', 'instant-loop-grid-search' ),
				),
				'description' => esc_html__( 'Multiple selection combines selected terms from this widget with OR. Separate taxonomy filter widgets continue to work together with AND.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'term_scope',
			array(
				'label'   => esc_html__( 'Terms source', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'      => esc_html__( 'All taxonomy terms', 'instant-loop-grid-search' ),
					'children' => esc_html__( 'Selected category and children', 'instant-loop-grid-search' ),
				),
			)
		);

		$this->add_control(
			'show_child_terms',
			array(
				'label'        => esc_html__( 'Show child terms', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Turn this off to show only top-level terms when the source is All taxonomy terms.', 'instant-loop-grid-search' ),
				'condition'    => array( 'term_scope' => 'all' ),
			)
		);

		$this->add_control(
			'parent_term',
			array(
				'label'       => esc_html__( 'Parent category', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'options'     => $this->get_parent_term_options(),
				'label_block' => true,
				'description' => esc_html__( 'Choose a category or product category. Its taxonomy is detected automatically.', 'instant-loop-grid-search' ),
				'condition'   => array( 'term_scope' => 'children' ),
			)
		);

		$this->add_control(
			'children_depth',
			array(
				'label'   => esc_html__( 'Children depth', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'direct',
				'options' => array(
					'direct' => esc_html__( 'Direct children only', 'instant-loop-grid-search' ),
					'all'    => esc_html__( 'All descendants', 'instant-loop-grid-search' ),
				),
				'condition' => array( 'term_scope' => 'children' ),
			)
		);

		$this->add_control(
			'children_collapsible',
			array(
				'label'        => esc_html__( 'Collapsible children', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'term_scope' => 'children' ),
			)
		);

		$this->add_control(
			'children_expanded',
			array(
				'label'        => esc_html__( 'Open by default', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => '',
				'conditions'   => array(
					'terms' => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'children' ),
						array( 'name' => 'children_collapsible', 'operator' => '===', 'value' => 'yes' ),
					),
				),
			)
		);

		$this->add_control(
			'closed_toggle_icon',
			array(
				'label'       => esc_html__( 'Closed icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'description' => esc_html__( 'Leave empty to use the default downward arrow.', 'instant-loop-grid-search' ),
				'conditions'  => array(
					'terms' => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'children' ),
						array( 'name' => 'children_collapsible', 'operator' => '===', 'value' => 'yes' ),
					),
				),
			)
		);

		$this->add_control(
			'open_toggle_icon',
			array(
				'label'       => esc_html__( 'Open icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'description' => esc_html__( 'Leave empty to use the default upward arrow.', 'instant-loop-grid-search' ),
				'conditions'  => array(
					'terms' => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'children' ),
						array( 'name' => 'children_collapsible', 'operator' => '===', 'value' => 'yes' ),
					),
				),
			)
		);

		$this->add_control(
			'show_all',
			array(
				'label'        => esc_html__( 'Show “All” item', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'term_scope' => 'all' ),
			)
		);

		$this->add_responsive_control(
			'all_label',
			array(
				'label'       => esc_html__( '“All” label', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'All', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'All', 'instant-loop-grid-search' ),
				'conditions'  => array(
					'terms' => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'all' ),
						array( 'name' => 'show_all', 'operator' => '===', 'value' => 'yes' ),
					),
				),
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => esc_html__( 'Hide empty terms', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'include_children',
			array(
				'label'        => esc_html__( 'Include child terms', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'terms_limit',
			array(
				'label'   => esc_html__( 'Maximum terms', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 200,
				'default' => 100,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => esc_html__( 'Accessible label', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Filter content', 'instant-loop-grid-search' ),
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
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__empty' => 'display: {{VALUE}};' ),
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
				'description' => esc_html__( 'Use the same selector as the search widget when both controls filter one Loop Grid.', 'instant-loop-grid-search' ),
				'condition'   => array( 'target_grid' => '' ),
			)
		);

		$this->add_control(
			'query_id',
			array(
				'label'       => esc_html__( 'Internal query key', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'instant_loop_filter',
				'description' => esc_html__( 'Used internally. The Loop Grid Query ID field can stay empty.', 'instant-loop-grid-search' ),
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
				'description' => esc_html__( 'Leave 0 for automatic detection.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'update_url',
			array(
				'label'        => esc_html__( 'Store filter in URL', 'instant-loop-grid-search' ),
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
				'default'   => 'loop_filter',
				'condition' => array( 'update_url' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'filter_layout_section',
			array(
				'label' => esc_html__( 'Layout', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'filter_width',
			array(
				'label'      => esc_html__( 'Width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 1600 ) ),
				'default'    => array( 'unit' => '%', 'size' => 100 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'   => esc_html__( 'Direction', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'row'    => array( 'title' => esc_html__( 'Row', 'instant-loop-grid-search' ), 'icon' => 'eicon-arrow-right' ),
					'column' => array( 'title' => esc_html__( 'Column', 'instant-loop-grid-search' ), 'icon' => 'eicon-arrow-down' ),
				),
				'default'   => 'row',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__items' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'wrap',
			array(
				'label'   => esc_html__( 'Wrap', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'wrap',
				'options' => array(
					'wrap'   => esc_html__( 'Wrap', 'instant-loop-grid-search' ),
					'nowrap' => esc_html__( 'No wrap', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__items' => 'flex-wrap: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'items_gap',
			array(
				'label'      => esc_html__( 'Gap', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__items' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'alignment',
			array(
				'label'   => esc_html__( 'Alignment', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'flex-start' => array( 'title' => esc_html__( 'Start', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'End', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-right' ),
					'space-between' => array( 'title' => esc_html__( 'Stretch', 'instant-loop-grid-search' ), 'icon' => 'eicon-justify-space-between-h' ),
				),
				'default'   => 'flex-start',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__items' => 'justify-content: {{VALUE}};' ),
				'selectors_dictionary' => array(
					'flex-start'    => 'flex-start; align-items: flex-start; --ilgs-filter-item-grow: 0',
					'center'        => 'center; align-items: center; --ilgs-filter-item-grow: 0',
					'flex-end'      => 'flex-end; align-items: flex-end; --ilgs-filter-item-grow: 0',
					'space-between' => 'flex-start; align-items: stretch; --ilgs-filter-item-grow: 1',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'filter_items_section',
			array(
				'label' => esc_html__( 'Items', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typography',
				'selector' => '{{WRAPPER}} .ilgs-filter__button',
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => esc_html__( 'Padding', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'placeholder'    => array( 'top' => 10, 'right' => 18, 'bottom' => 10, 'left' => 18, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'item_border_type',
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
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__button' => 'border-style: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'item_border_width',
			array(
				'label'      => esc_html__( 'Border width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'placeholder'    => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__button' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'filter_item_state_tabs' );

		$states = array(
			'normal' => array( esc_html__( 'Normal', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__button', '#0E2147', '#FFFFFF', 'rgba(14,33,71,0.24)', 20 ),
			'hover'  => array( esc_html__( 'Hover', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__button:hover', '#0E2147', '#F3F6FB', '#0E2147', 20 ),
			'active' => array( esc_html__( 'Active', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__button.is-active', '#FFFFFF', '#0E2147', '#0E2147', 20 ),
			'focus'  => array( esc_html__( 'Focus', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__button:focus-visible', '#0E2147', '#FFFFFF', '#0E2147', 20 ),
		);

		foreach ( $states as $key => $state ) {
			$this->start_controls_tab( 'filter_' . $key . '_tab', array( 'label' => $state[0] ) );

			$this->add_responsive_control(
				'filter_' . $key . '_text_color',
				array(
					'label'     => esc_html__( 'Text color', 'instant-loop-grid-search' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'default'   => $state[2],
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_responsive_control(
				'filter_' . $key . '_background_color',
				array(
					'label'     => esc_html__( 'Background', 'instant-loop-grid-search' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'default'   => $state[3],
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_responsive_control(
				'filter_' . $key . '_border_color',
				array(
					'label'     => esc_html__( 'Border color', 'instant-loop-grid-search' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'default'   => $state[4],
					'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->add_responsive_control(
				'filter_' . $key . '_border_radius',
				array(
					'label'      => esc_html__( 'Border radius', 'instant-loop-grid-search' ),
					'type'       => \Elementor\Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', '%' ),
					'placeholder'    => array( 'top' => $state[5], 'right' => $state[5], 'bottom' => $state[5], 'left' => $state[5], 'unit' => 'px', 'isLinked' => true ),
					'selectors'  => array( $state[1] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'filter_animation_duration_seconds',
			array(
				'label'       => esc_html__( 'Animation duration (s)', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 5,
				'step'        => 0.01,
				'default'     => 0.18,
				'selectors'   => array( '{{WRAPPER}} .ilgs-filter' => '--ilgs-filter-duration: {{VALUE}}s;' ),
				'description' => esc_html__( 'Use 0 for instant state changes.', 'instant-loop-grid-search' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'children_container_section',
			array(
				'label'     => esc_html__( 'Children Container', 'instant-loop-grid-search' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array( 'term_scope' => 'children' ),
			)
		);

		$this->add_responsive_control(
			'children_position',
			array(
				'label'   => esc_html__( 'Position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'static',
				'options' => array(
					'static'   => esc_html__( 'Tabs / normal flow', 'instant-loop-grid-search' ),
					'absolute' => esc_html__( 'Dropdown', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'position: {{VALUE}}; top: 100%; inset-inline-start: 0;' ),
			)
		);

		$this->add_responsive_control(
			'children_width',
			array(
				'label'      => esc_html__( 'Width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 1200 ) ),
				'default'    => array( 'unit' => '%', 'size' => 100 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'children_direction',
			array(
				'label'   => esc_html__( 'Direction', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'row'    => array( 'title' => esc_html__( 'Row', 'instant-loop-grid-search' ), 'icon' => 'eicon-arrow-right' ),
					'column' => array( 'title' => esc_html__( 'Column', 'instant-loop-grid-search' ), 'icon' => 'eicon-arrow-down' ),
				),
				'default'   => 'row',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'children_wrap',
			array(
				'label'   => esc_html__( 'Wrap', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'wrap',
				'options' => array(
					'wrap'   => esc_html__( 'Wrap', 'instant-loop-grid-search' ),
					'nowrap' => esc_html__( 'No wrap', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'flex-wrap: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'children_gap',
			array(
				'label'      => esc_html__( 'Gap', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'children_padding',
			array(
				'label'      => esc_html__( 'Padding', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'placeholder'    => array( 'top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'children_spacing',
			array(
				'label'      => esc_html__( 'Top spacing', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => -30, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'children_background',
			array(
				'label'     => esc_html__( 'Background', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#F7F9FC',
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'children_border_type',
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
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'border-style: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'children_border_width',
			array(
				'label'      => esc_html__( 'Border width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'placeholder'    => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'children_border_color',
			array(
				'label'     => esc_html__( 'Border color', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => 'rgba(14,33,71,0.12)',
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__children' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'children_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'placeholder'    => array( 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__children' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'children_items_section',
			array(
				'label'      => esc_html__( 'Child Items', 'instant-loop-grid-search' ),
				'tab'        => \Elementor\Controls_Manager::TAB_STYLE,
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'children' ),
						array(
							'relation' => 'and',
							'terms'    => array(
								array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'all' ),
								array( 'name' => 'show_child_terms', 'operator' => '===', 'value' => 'yes' ),
							),
						),
					),
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'           => 'child_typography',
				'selector'       => '{{WRAPPER}} .ilgs-filter__child',
				'fields_options' => array(
					'font_size' => array(
						'default' => array(
							'unit' => 'px',
							'size' => 14,
						),
					),
				),
			)
		);

		$this->add_responsive_control(
			'child_padding',
			array(
				'label'      => esc_html__( 'Padding', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'placeholder'    => array( 'top' => 8, 'right' => 14, 'bottom' => 8, 'left' => 14, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__child' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'child_indent',
			array(
				'label'      => esc_html__( 'Nested level indent', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter' => '--ilgs-child-indent: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'child_border_type',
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
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__child' => 'border-style: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'child_border_width',
			array(
				'label'      => esc_html__( 'Border width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'placeholder'    => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-filter__child' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'child_item_state_tabs' );
		$child_states = array(
			'normal' => array( esc_html__( 'Normal', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__child', '#0E2147', '#FFFFFF', 'rgba(14,33,71,0.18)', 14 ),
			'hover'  => array( esc_html__( 'Hover', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__child:hover', '#0E2147', '#EDF2F9', '#0E2147', 14 ),
			'active' => array( esc_html__( 'Active', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__child.is-active', '#FFFFFF', '#0E2147', '#0E2147', 14 ),
			'focus'  => array( esc_html__( 'Focus', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__child:focus-visible', '#0E2147', '#FFFFFF', '#0E2147', 14 ),
		);

		foreach ( $child_states as $key => $state ) {
			$this->start_controls_tab( 'child_' . $key . '_tab', array( 'label' => $state[0] ) );
			$this->add_responsive_control( 'child_' . $key . '_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[2], 'selectors' => array( $state[1] => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'child_' . $key . '_background_color', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[3], 'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'child_' . $key . '_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[4], 'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'child_' . $key . '_border_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => $state[5], 'right' => $state[5], 'bottom' => $state[5], 'left' => $state[5], 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( $state[1] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'filter_empty_message_section',
			array(
				'label' => esc_html__( 'Empty Message', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control( 'empty_message_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#606060', 'selectors' => array( '{{WRAPPER}} .ilgs-filter__empty' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'empty_message_typography', 'selector' => '{{WRAPPER}} .ilgs-filter__empty' ) );
		$this->add_responsive_control( 'empty_message_spacing', array( 'label' => esc_html__( 'Spacing', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', 'em', 'rem' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 100 ) ), 'default' => array( 'unit' => 'px', 'size' => 10 ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__empty' => 'margin-top: {{SIZE}}{{UNIT}};' ) ) );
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
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__empty' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'filter_toggle_section',
			array(
				'label'     => esc_html__( 'Dropdown Toggle', 'instant-loop-grid-search' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'conditions' => array(
					'terms' => array(
						array( 'name' => 'term_scope', 'operator' => '===', 'value' => 'children' ),
						array( 'name' => 'children_collapsible', 'operator' => '===', 'value' => 'yes' ),
					),
				),
			)
		);

		$this->add_responsive_control( 'toggle_padding', array( 'label' => esc_html__( 'Padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', '%' ), 'placeholder' => array( 'top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'toggle_icon_size', array( 'label' => esc_html__( 'Icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', 'em', 'rem' ), 'range' => array( 'px' => array( 'min' => 6, 'max' => 60 ) ), 'default' => array( 'unit' => 'px', 'size' => 18 ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__toggle' => 'font-size: {{SIZE}}{{UNIT}};', '{{WRAPPER}} .ilgs-filter__toggle svg' => 'font-size: inherit;' ) ) );
		$this->add_responsive_control( 'toggle_gap', array( 'label' => esc_html__( 'Gap after category', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px', 'em', 'rem' ), 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'default' => array( 'unit' => 'px', 'size' => 6 ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__parent-row' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control(
			'toggle_position',
			array(
				'label'   => esc_html__( 'Icon position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left'    => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-left' ),
					'right'   => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-right' ),
					'between' => array( 'title' => esc_html__( 'Space Between', 'instant-loop-grid-search' ), 'icon' => 'eicon-justify-space-between-h' ),
				),
				'default' => 'right',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-filter__branch' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'left'    => '--ilgs-toggle-order: -1; --ilgs-toggle-branch-width: auto; --ilgs-toggle-row-width: fit-content; --ilgs-toggle-justify: flex-start;',
					'right'   => '--ilgs-toggle-order: 1; --ilgs-toggle-branch-width: auto; --ilgs-toggle-row-width: fit-content; --ilgs-toggle-justify: flex-start;',
					'between' => '--ilgs-toggle-order: 1; --ilgs-toggle-branch-width: 100%; --ilgs-toggle-row-width: 100%; --ilgs-toggle-justify: space-between;',
				),
			)
		);
		$this->add_responsive_control( 'toggle_border_type', array( 'label' => esc_html__( 'Border type', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'solid', 'options' => array( 'none' => esc_html__( 'None', 'instant-loop-grid-search' ), 'solid' => esc_html__( 'Solid', 'instant-loop-grid-search' ), 'double' => esc_html__( 'Double', 'instant-loop-grid-search' ), 'dotted' => esc_html__( 'Dotted', 'instant-loop-grid-search' ), 'dashed' => esc_html__( 'Dashed', 'instant-loop-grid-search' ) ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__toggle' => 'border-style: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'toggle_border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-filter__toggle' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );

		$this->start_controls_tabs( 'toggle_state_tabs' );
		$toggle_states = array(
			'normal' => array( esc_html__( 'Normal', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__toggle', '#0E2147', '#FFFFFF', 'rgba(14,33,71,0.24)', 20 ),
			'hover'  => array( esc_html__( 'Hover', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__toggle:hover', '#0E2147', '#F3F6FB', '#0E2147', 20 ),
			'active' => array( esc_html__( 'Active', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__branch.is-open .ilgs-filter__toggle', '#FFFFFF', '#0E2147', '#0E2147', 20 ),
			'focus'  => array( esc_html__( 'Focus', 'instant-loop-grid-search' ), '{{WRAPPER}} .ilgs-filter__toggle:focus-visible', '#0E2147', '#F3F6FB', '#0E2147', 20 ),
		);
		$toggle_control_names = array(
			'normal' => array( 'toggle_color', 'toggle_background', 'toggle_border_color', 'toggle_border_radius' ),
			'hover'  => array( 'toggle_hover_color', 'toggle_hover_background', 'toggle_hover_border_color', 'toggle_hover_border_radius' ),
			'active' => array( 'toggle_active_color', 'toggle_active_background', 'toggle_active_border_color', 'toggle_active_border_radius' ),
			'focus'  => array( 'toggle_focus_color', 'toggle_focus_background', 'toggle_focus_border_color', 'toggle_focus_border_radius' ),
		);

		foreach ( $toggle_states as $key => $state ) {
			$control_names = $toggle_control_names[ $key ];
			$this->start_controls_tab( 'toggle_' . $key . '_tab', array( 'label' => $state[0] ) );
			$this->add_responsive_control( $control_names[0], array( 'label' => esc_html__( 'Icon color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[2], 'selectors' => array( $state[1] => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $control_names[1], array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[3], 'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $control_names[2], array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $state[4], 'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $control_names[3], array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => $state[5], 'right' => $state[5], 'bottom' => $state[5], 'left' => $state[5], 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( $state[1] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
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

	/**
	 * Return all public taxonomies available on the site.
	 *
	 * @return array<string,string>
	 */
	private function get_taxonomy_options() {
		$options    = array();
		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			$label = isset( $taxonomy->labels->singular_name ) ? $taxonomy->labels->singular_name : $taxonomy->label;
			$options[ $taxonomy->name ] = sprintf( '%s (%s)', $label, $taxonomy->name );
		}

		natcasesort( $options );
		return $options;
	}

	/**
	 * Return hierarchical public terms grouped by taxonomy in one selector.
	 *
	 * @return array<string,string>
	 */
	private function get_parent_term_options() {
		if ( is_array( self::$parent_term_options_cache ) ) {
			return self::$parent_term_options_cache;
		}

		$cached = get_transient( 'ilgs_parent_term_options' );
		if ( is_array( $cached ) ) {
			self::$parent_term_options_cache = $cached;
			return self::$parent_term_options_cache;
		}

		$options    = array();
		$taxonomies = get_taxonomies(
			array(
				'public'       => true,
				'hierarchical' => true,
			),
			'objects'
		);

		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy->name,
					'hide_empty' => false,
					'orderby'    => 'name',
					'order'      => 'ASC',
					'number'     => 500,
				)
			);
			if ( is_wp_error( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				$ancestors = array_reverse( get_ancestors( $term->term_id, $taxonomy->name, 'taxonomy' ) );
				$prefix    = $ancestors ? str_repeat( '— ', count( $ancestors ) ) : '';
				$options[ $taxonomy->name . ':' . $term->term_id ] = sprintf(
					'%s — %s%s',
					$taxonomy->label,
					$prefix,
					$term->name
				);
			}
		}

		set_transient( 'ilgs_parent_term_options', $options, 12 * HOUR_IN_SECONDS );
		self::$parent_term_options_cache = $options;
		return self::$parent_term_options_cache;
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
		echo Plugin::instance()->render_filter( $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	protected function content_template() {
		// Server-side rendering keeps the editor preview identical to the frontend.
	}
}
