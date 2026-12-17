<?php
/**
 * Elementor nested filter popup widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Popup_Widget extends \Elementor\Modules\NestedElements\Base\Widget_Nested_Base {
	protected function is_dynamic_content(): bool {
		return true;
	}

	public function show_in_panel(): bool {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' );
	}

	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	public function get_name() {
		return 'instant-loop-grid-popup';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Filter Popup', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-lightbox';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'popup', 'drawer', 'modal', 'filter', 'mobile', 'nested', 'loop', 'grid' );
	}

	public function get_style_depends() {
		return array( 'ilgs-search' );
	}

	public function get_script_depends() {
		return array( 'ilgs-search' );
	}

	public function get_default_children_elements() {
		return array(
			array(
				'elType'   => 'container',
				'settings' => array(
					'_title'         => esc_html__( 'Popup Content', 'instant-loop-grid-search' ),
					'content_width'  => 'full',
					'flex_direction' => 'column',
				),
			),
		);
	}

	public function get_default_repeater_title_setting_key() {
		return 'content_title';
	}

	public function get_default_children_title() {
		/* translators: %d: Popup content section index. */
		return esc_html__( 'Popup Section #%d', 'instant-loop-grid-search' );
	}

	public function get_default_children_placeholder_selector() {
		return '.ilgs-popup__content';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'popup_content_section',
			array( 'label' => esc_html__( 'Popup', 'instant-loop-grid-search' ) )
		);

		$content_repeater = new \Elementor\Repeater();
		$content_repeater->add_control(
			'content_title',
			array(
				'label'       => esc_html__( 'Section name', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Popup Content', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'Popup Content', 'instant-loop-grid-search' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'content_items',
			array(
				'label'       => esc_html__( 'Nested content', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Modules\NestedElements\Controls\Control_Nested_Repeater::CONTROL_TYPE,
				'fields'      => $content_repeater->get_controls(),
				'default'     => array(
					array( 'content_title' => esc_html__( 'Popup Content', 'instant-loop-grid-search' ) ),
				),
				'title_field' => '{{{ content_title }}}',
				'button_text' => esc_html__( 'Add Popup Section', 'instant-loop-grid-search' ),
				'description' => esc_html__( 'Expand the item in Navigator and drop any Elementor widgets or containers inside it.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'editor_preview_state',
			array(
				'label'       => esc_html__( 'Editor popup preview', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::CHOOSE,
				'options'     => array(
					'closed' => array(
						'title' => esc_html__( 'Closed', 'instant-loop-grid-search' ),
						'icon'  => 'ilgs-choice-icon ilgs-choice-icon--hide',
					),
					'open'   => array(
						'title' => esc_html__( 'Open', 'instant-loop-grid-search' ),
						'icon'  => 'ilgs-choice-icon ilgs-choice-icon--show',
					),
				),
				'default'     => 'closed',
				'toggle'      => false,
				'render_type' => 'template',
				'description' => esc_html__( 'Open the popup only while editing its nested content. This setting does not affect visitors.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_responsive_control(
			'trigger_text',
			array(
				'label'       => esc_html__( 'Button text', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Filters', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'Filters', 'instant-loop-grid-search' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'dialog_label',
			array(
				'label'       => esc_html__( 'Popup accessible label', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Filters', 'instant-loop-grid-search' ),
				'label_block' => true,
			)
		);

		$this->add_responsive_control(
			'show_trigger_icon',
			array(
				'label'   => esc_html__( 'Show button icon', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes'  => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-popup__trigger-icon' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array(
					'yes'  => 'inline-flex',
					'none' => 'none',
				),
			)
		);

		$this->add_control(
			'trigger_icon',
			array(
				'label'       => esc_html__( 'Button icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'render_type' => 'template',
				'description' => esc_html__( 'Leave empty to use the default filter icon.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'close_icon',
			array(
				'label'       => esc_html__( 'Close icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'render_type' => 'template',
				'description' => esc_html__( 'Leave empty to use the default close icon.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'close_label',
			array(
				'label'   => esc_html__( 'Close accessible label', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Close filters', 'instant-loop-grid-search' ),
			)
		);

		$this->add_control(
			'enable_overlay',
			array(
				'label'        => esc_html__( 'Use background overlay', 'instant-loop-grid-search' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
				'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'render_type'  => 'template',
				'description'  => esc_html__( 'With an overlay, the page is locked and a backdrop click closes the popup. Without an overlay, the page remains scrollable and interactive.', 'instant-loop-grid-search' ),
			)
		);

		foreach ( array(
			'close_on_escape' => esc_html__( 'Close with Escape key', 'instant-loop-grid-search' ),
		) as $name => $label ) {
			$this->add_control(
				$name,
				array(
					'label'        => $label,
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'label_on'     => esc_html__( 'Yes', 'instant-loop-grid-search' ),
					'label_off'    => esc_html__( 'No', 'instant-loop-grid-search' ),
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'popup_layout_section',
			array( 'label' => esc_html__( 'Layout', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'trigger_position',
			array(
				'label'   => esc_html__( 'Button position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'static' => array( 'title' => esc_html__( 'Static', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--static' ),
					'fixed'  => array( 'title' => esc_html__( 'Sticky in parent', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--fixed' ),
				),
				'default' => 'static',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'static' => '--ilgs-popup-sticky-enabled: 0;',
					'fixed'  => '--ilgs-popup-sticky-enabled: 1;',
				),
			)
		);

		$this->add_responsive_control(
			'fixed_vertical',
			array(
				'label'   => esc_html__( 'Sticky edge', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'top'    => array( 'title' => esc_html__( 'Top', 'instant-loop-grid-search' ), 'icon' => 'eicon-v-align-top' ),
					'bottom' => array( 'title' => esc_html__( 'Bottom', 'instant-loop-grid-search' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default' => 'top',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'top'    => '--ilgs-popup-sticky-edge: top;',
					'bottom' => '--ilgs-popup-sticky-edge: bottom;',
				),
				'condition' => array( 'trigger_position' => 'fixed' ),
			)
		);

		$this->add_responsive_control(
			'fixed_offset_y',
			array(
				'label'      => esc_html__( 'Sticky offset', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}}' => '--ilgs-popup-offset-y: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'trigger_position' => 'fixed' ),
			)
		);

		$this->add_responsive_control(
			'trigger_alignment',
			array(
				'label'   => esc_html__( 'Button alignment', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'flex-start',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-popup__trigger-wrap' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'panel_position',
			array(
				'label'   => esc_html__( 'Popup position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left'   => array( 'title' => esc_html__( 'Left drawer', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right drawer', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-right' ),
					'top'    => array( 'title' => esc_html__( 'Top sheet', 'instant-loop-grid-search' ), 'icon' => 'eicon-v-align-top' ),
					'bottom' => array( 'title' => esc_html__( 'Bottom sheet', 'instant-loop-grid-search' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'      => 'bottom',
				'toggle'       => false,
				'selectors'    => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'left'   => '--ilgs-panel-align: stretch; --ilgs-panel-justify: flex-start; --ilgs-panel-height: 100%; --ilgs-panel-max-height: 100%;',
					'center' => '--ilgs-panel-align: center; --ilgs-panel-justify: center; --ilgs-panel-height: auto; --ilgs-panel-max-height: 88vh;',
					'right'  => '--ilgs-panel-align: stretch; --ilgs-panel-justify: flex-end; --ilgs-panel-height: 100%; --ilgs-panel-max-height: 100%;',
					'top'    => '--ilgs-panel-align: flex-start; --ilgs-panel-justify: center; --ilgs-panel-height: auto; --ilgs-panel-max-height: 88vh;',
					'bottom' => '--ilgs-panel-align: flex-end; --ilgs-panel-justify: center; --ilgs-panel-height: auto; --ilgs-panel-max-height: 88vh;',
				),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => esc_html__( 'Popup width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw', '%' ),
				'range'      => array( 'px' => array( 'min' => 240, 'max' => 1400 ) ),
				'default'    => array( 'size' => 520, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-popup__panel' => '--ilgs-popup-panel-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'popup_animation',
			array(
				'label'   => esc_html__( 'Popup animation', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'none'        => esc_html__( 'None', 'instant-loop-grid-search' ),
					'fade'        => esc_html__( 'Fade', 'instant-loop-grid-search' ),
					'from-left'   => esc_html__( 'Slide In From Left', 'instant-loop-grid-search' ),
					'from-right'  => esc_html__( 'Slide In From Right', 'instant-loop-grid-search' ),
					'from-top'    => esc_html__( 'Slide In From Top', 'instant-loop-grid-search' ),
					'from-bottom' => esc_html__( 'Slide In From Bottom', 'instant-loop-grid-search' ),
					'soft-zoom'   => esc_html__( 'Soft Zoom', 'instant-loop-grid-search' ),
					'float-up'    => esc_html__( 'Float Up', 'instant-loop-grid-search' ),
					'blur-fade'   => esc_html__( 'Blur Fade', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-popup' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'none'        => '--ilgs-popup-effective-duration: 0s; --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'fade'        => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'from-left'   => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: -56px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'from-right'  => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 56px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'from-top'    => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: -48px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'from-bottom' => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 48px; --ilgs-popup-enter-scale: 1; --ilgs-popup-enter-blur: 0px;',
					'soft-zoom'   => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 0.92; --ilgs-popup-enter-blur: 0px;',
					'float-up'    => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 24px; --ilgs-popup-enter-scale: 0.98; --ilgs-popup-enter-blur: 0px;',
					'blur-fade'   => '--ilgs-popup-effective-duration: var(--ilgs-popup-animation-duration); --ilgs-popup-enter-x: 0px; --ilgs-popup-enter-y: 0px; --ilgs-popup-enter-scale: 0.98; --ilgs-popup-enter-blur: 10px;',
				),
			)
		);

		$this->add_responsive_control(
			'popup_animation_duration_seconds',
			array(
				'label'       => esc_html__( 'Animation duration (s)', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 5,
				'step'        => 0.01,
				'default'     => 0.28,
				'selectors'   => array( '{{WRAPPER}} .ilgs-popup' => '--ilgs-popup-animation-duration: {{VALUE}}s;' ),
				'description' => esc_html__( 'Use 0 for an instant transition.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_responsive_control(
			'popup_animation_easing',
			array(
				'label'   => esc_html__( 'Animation easing', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'smooth',
				'options' => array(
					'smooth'  => esc_html__( 'Smooth', 'instant-loop-grid-search' ),
					'ease'    => esc_html__( 'Ease', 'instant-loop-grid-search' ),
					'natural' => esc_html__( 'Natural', 'instant-loop-grid-search' ),
					'snappy'  => esc_html__( 'Snappy', 'instant-loop-grid-search' ),
					'bounce'  => esc_html__( 'Soft Bounce', 'instant-loop-grid-search' ),
					'linear'  => esc_html__( 'Linear', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-popup' => '{{VALUE}}' ),
				'selectors_dictionary' => array(
					'smooth'  => '--ilgs-popup-animation-easing: cubic-bezier(0.22, 1, 0.36, 1);',
					'ease'    => '--ilgs-popup-animation-easing: ease;',
					'natural' => '--ilgs-popup-animation-easing: cubic-bezier(0.4, 0, 0.2, 1);',
					'snappy'  => '--ilgs-popup-animation-easing: cubic-bezier(0.2, 0.8, 0.2, 1);',
					'bounce'  => '--ilgs-popup-animation-easing: cubic-bezier(0.34, 1.56, 0.64, 1);',
					'linear'  => '--ilgs-popup-animation-easing: linear;',
				),
			)
		);

		$this->add_responsive_control(
			'panel_max_height',
			array(
				'label'      => esc_html__( 'Popup max height', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px', '%' ),
				'range'      => array( 'vh' => array( 'min' => 20, 'max' => 100 ) ),
				'default'    => array( 'size' => 88, 'unit' => 'vh' ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-popup__panel' => 'max-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'overlay_padding',
			array(
				'label'      => esc_html__( 'Screen edge spacing', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'vw', '%' ),
				'placeholder'    => array( 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-popup' => '--ilgs-popup-edge-top: {{TOP}}{{UNIT}}; --ilgs-popup-edge-right: {{RIGHT}}{{UNIT}}; --ilgs-popup-edge-bottom: {{BOTTOM}}{{UNIT}}; --ilgs-popup-edge-left: {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'popup_z_index',
			array(
				'label'     => esc_html__( 'Z-index', 'instant-loop-grid-search' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 9999,
				'min'       => 1,
				'max'       => 999999,
				'selectors' => array( '{{WRAPPER}}' => '--ilgs-popup-z: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->register_trigger_style_controls();
		$this->register_panel_style_controls();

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

	private function register_trigger_style_controls() {
		$this->start_controls_section(
			'trigger_style_section',
			array(
				'label' => esc_html__( 'Button', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array( 'name' => 'trigger_typography', 'selector' => '{{WRAPPER}} button.ilgs-popup__trigger' )
		);
		$this->add_responsive_control( 'trigger_padding', array( 'label' => esc_html__( 'Padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 13, 'right' => 20, 'bottom' => 13, 'left' => 20, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} button.ilgs-popup__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'trigger_gap', array( 'label' => esc_html__( 'Icon gap', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ), 'default' => array( 'size' => 9, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__trigger' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'trigger_icon_size', array( 'label' => esc_html__( 'Icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 80 ) ), 'default' => array( 'size' => 20, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__trigger-icon' => 'font-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'trigger_border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__trigger' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );

		$this->start_controls_tabs( 'trigger_state_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'instant-loop-grid-search' ), 'hover' => esc_html__( 'Hover', 'instant-loop-grid-search' ), 'focus' => esc_html__( 'Focus', 'instant-loop-grid-search' ) ) as $state => $label ) {
			$this->start_controls_tab( 'trigger_' . $state . '_tab', array( 'label' => $label ) );
			$suffix = 'normal' === $state ? '' : ':' . $state;
			$defaults = 'normal' === $state;
			$trigger_selector = '{{WRAPPER}} button.ilgs-popup__trigger' . $suffix;
			$icon_selector    = $trigger_selector . ' .ilgs-popup__trigger-icon';
			$this->add_responsive_control( 'trigger_' . $state . '_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#FFFFFF' : '', 'selectors' => array( $trigger_selector => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'trigger_' . $state . '_icon_color', array( 'label' => esc_html__( 'Icon color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#FFFFFF' : '', 'selectors' => array( $icon_selector => 'color: {{VALUE}};', $icon_selector . ' .e-font-icon-svg, ' . $icon_selector . ' .e-font-icon-svg path' => 'fill: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'trigger_' . $state . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $trigger_selector => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'trigger_' . $state . '_border', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $trigger_selector => 'border-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'trigger_' . $state . '_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => $defaults ? array( 'top' => 14, 'right' => 14, 'bottom' => 14, 'left' => 14, 'unit' => 'px', 'isLinked' => true ) : array(), 'selectors' => array( $trigger_selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_panel_style_controls() {
		$this->start_controls_section(
			'overlay_style_section',
			array( 'label' => esc_html__( 'Overlay and Popup', 'instant-loop-grid-search' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);
		$this->add_responsive_control( 'overlay_background', array( 'label' => esc_html__( 'Overlay color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'rgba(8,18,39,0.64)', 'selectors' => array( '{{WRAPPER}} .ilgs-popup__overlay' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'panel_background', array( 'label' => esc_html__( 'Popup background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'panel_padding', array( 'label' => esc_html__( 'Popup padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 28, 'right' => 24, 'bottom' => 24, 'left' => 24, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'panel_radius', array( 'label' => esc_html__( 'Popup border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 24, 'right' => 24, 'bottom' => 24, 'left' => 24, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'panel_border_type', array( 'label' => esc_html__( 'Popup border type', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'solid', 'options' => array( 'none' => esc_html__( 'None', 'instant-loop-grid-search' ), 'solid' => esc_html__( 'Solid', 'instant-loop-grid-search' ), 'double' => esc_html__( 'Double', 'instant-loop-grid-search' ), 'dotted' => esc_html__( 'Dotted', 'instant-loop-grid-search' ), 'dashed' => esc_html__( 'Dashed', 'instant-loop-grid-search' ) ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'border-style: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'panel_border_width', array( 'label' => esc_html__( 'Popup border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'panel_border_color', array( 'label' => esc_html__( 'Popup border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'rgba(14,33,71,0.12)', 'selectors' => array( '{{WRAPPER}} .ilgs-popup__panel' => 'border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'close_padding', array( 'label' => esc_html__( 'Close button padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} button.ilgs-popup__close' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ) ) );
		$this->add_responsive_control( 'close_icon_size', array( 'label' => esc_html__( 'Close icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 60 ) ), 'default' => array( 'size' => 20, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} button.ilgs-popup__close' => 'font-size: {{SIZE}}{{UNIT}};', '{{WRAPPER}} button.ilgs-popup__close svg, {{WRAPPER}} button.ilgs-popup__close i' => 'width: 1em; height: 1em; font-size: inherit;' ) ) );
		$this->start_controls_tabs( 'close_state_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'instant-loop-grid-search' ), 'hover' => esc_html__( 'Hover', 'instant-loop-grid-search' ), 'focus' => esc_html__( 'Focus', 'instant-loop-grid-search' ) ) as $state => $label ) {
			$this->start_controls_tab( 'close_' . $state . '_tab', array( 'label' => $label ) );
			$suffix = 'normal' === $state ? '' : ':' . $state;
			$defaults = 'normal' === $state;
			$close_selector = '{{WRAPPER}} button.ilgs-popup__close' . $suffix;
			$this->add_responsive_control( 'close_' . $state . '_color', array( 'label' => esc_html__( 'Icon color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $close_selector => 'color: {{VALUE}};', $close_selector . ' .e-font-icon-svg, ' . $close_selector . ' .e-font-icon-svg path' => 'fill: {{VALUE}};', $close_selector . ' > svg:not(.e-font-icon-svg) path' => 'stroke: {{VALUE}};' ) ) );
			$this->add_responsive_control( 'close_' . $state . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#F1F4F8' : '', 'selectors' => array( $close_selector => 'background-color: {{VALUE}};' ) ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function responsive_enabled( $settings, $key, $default = 'yes' ) {
		$desktop = array_key_exists( $key, $settings ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
		$tablet  = ! empty( $settings[ $key . '_tablet' ] ) ? $settings[ $key . '_tablet' ] : $desktop;
		$mobile  = ! empty( $settings[ $key . '_mobile' ] ) ? $settings[ $key . '_mobile' ] : $tablet;
		return in_array( 'yes', array( $desktop, $tablet, $mobile ), true );
	}

	private function icon_html( $icon, $fallback ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return (string) ob_get_clean();
		}

		if ( 'close' === $fallback ) {
			return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		}

		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 5h16l-6.3 7.1v5.2l-3.4 1.7v-6.9L4 5z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>';
	}

	protected function render() {
		$settings    = $this->get_settings_for_display();
		$widget_id   = sanitize_key( $this->get_id() );
		$dialog_id   = 'ilgs-popup-dialog-' . $widget_id;
		$is_editor   = \Elementor\Plugin::$instance->editor->is_edit_mode();
		$editor_open = $is_editor && 'open' === ( $settings['editor_preview_state'] ?? 'closed' );
		$show_icon   = $this->responsive_enabled( $settings, 'show_trigger_icon' );
		$has_overlay = 'yes' === ( $settings['enable_overlay'] ?? 'yes' );
		$trigger_text = sanitize_text_field( $settings['trigger_text'] ?? __( 'Filters', 'instant-loop-grid-search' ) );
		$config      = array(
			'hasOverlay'      => $has_overlay,
			'closeOnBackdrop' => $has_overlay,
			'closeOnEscape'   => 'yes' === ( $settings['close_on_escape'] ?? 'yes' ),
			'lockScroll'      => $has_overlay,
			'triggerTexts'    => array(
				'desktop' => $trigger_text,
				'tablet'  => sanitize_text_field( $settings['trigger_text_tablet'] ?? '' ),
				'mobile'  => sanitize_text_field( $settings['trigger_text_mobile'] ?? '' ),
			),
		);
		?>
		<div class="ilgs-popup <?php echo $has_overlay ? 'is-with-overlay' : 'is-without-overlay'; ?><?php echo $is_editor ? ' is-editor-preview' : ''; ?><?php echo $editor_open ? ' is-editor-open' : ''; ?>" data-ilgs-popup data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="ilgs-popup__trigger-wrap">
				<button class="ilgs-popup__trigger" type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $dialog_id ); ?>" aria-expanded="false">
					<?php if ( $show_icon ) : ?><span class="ilgs-popup__trigger-icon" aria-hidden="true"><?php echo $this->icon_html( $settings['trigger_icon'] ?? array(), 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
					<span class="ilgs-popup__trigger-text" data-ilgs-popup-trigger-text><?php echo esc_html( $trigger_text ); ?></span>
				</button>
			</div>
			<div class="ilgs-popup__overlay" id="<?php echo esc_attr( $dialog_id ); ?>" role="dialog" aria-modal="<?php echo $has_overlay ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sanitize_text_field( $settings['dialog_label'] ?? __( 'Filters', 'instant-loop-grid-search' ) ) ); ?>"<?php echo $editor_open ? '' : ' hidden'; ?>>
				<div class="ilgs-popup__panel" tabindex="-1">
					<button class="ilgs-popup__close" type="button" aria-label="<?php echo esc_attr( sanitize_text_field( $settings['close_label'] ?? __( 'Close filters', 'instant-loop-grid-search' ) ) ); ?>">
						<?php echo $this->icon_html( $settings['close_icon'] ?? array(), 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<div class="ilgs-popup__content">
						<?php foreach ( array_keys( $this->get_children() ) as $child_index ) : ?>
							<?php $this->print_child( $child_index ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	protected function content_template() {
		?>
		<#
		var triggerIcon = elementor.helpers.renderIcon( view, settings.trigger_icon || {}, { 'aria-hidden': true }, 'i', 'object' );
		var closeIcon = elementor.helpers.renderIcon( view, settings.close_icon || {}, { 'aria-hidden': true }, 'i', 'object' );
		#>
		<div class="ilgs-popup is-editor-preview <# if ( 'yes' === settings.enable_overlay || ! settings.enable_overlay ) { #>is-with-overlay<# } else { #>is-without-overlay<# } #> <# if ( 'open' === settings.editor_preview_state ) { #>is-editor-open<# } #>" data-ilgs-popup data-ilgs-config="{}">
			<div class="ilgs-popup__trigger-wrap">
				<button class="ilgs-popup__trigger" type="button" aria-expanded="false">
					<span class="ilgs-popup__trigger-icon" aria-hidden="true"><# if ( triggerIcon && triggerIcon.value ) { #>{{{ triggerIcon.value }}}<# } else { #><svg viewBox="0 0 24 24"><path d="M4 5h16l-6.3 7.1v5.2l-3.4 1.7v-6.9L4 5z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg><# } #></span>
					<span class="ilgs-popup__trigger-text" data-ilgs-popup-trigger-text>{{{ settings.trigger_text || '<?php echo esc_js( __( 'Filters', 'instant-loop-grid-search' ) ); ?>' }}}</span>
				</button>
			</div>
			<div class="ilgs-popup__overlay" role="dialog" aria-modal="<# if ( 'yes' === settings.enable_overlay || ! settings.enable_overlay ) { #>true<# } else { #>false<# } #>" <# if ( 'open' !== settings.editor_preview_state ) { #>hidden<# } #>>
				<div class="ilgs-popup__panel">
					<button class="ilgs-popup__close" type="button" aria-label="<?php echo esc_attr__( 'Close filters', 'instant-loop-grid-search' ); ?>"><# if ( closeIcon && closeIcon.value ) { #>{{{ closeIcon.value }}}<# } else { #><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><# } #></button>
					<div class="ilgs-popup__content"></div>
				</div>
			</div>
		</div>
		<?php
	}
}
