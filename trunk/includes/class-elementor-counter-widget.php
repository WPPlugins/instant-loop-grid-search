<?php
/**
 * Elementor Loop Grid results counter widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Counter_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'instant-loop-grid-counter';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Results Counter', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'counter', 'results', 'showing', 'pagination', 'loop', 'grid' );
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
			'counter_content_section',
			array( 'label' => esc_html__( 'Counter', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'text_template',
			array(
				'label'       => esc_html__( 'Text template', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Showing {shown} of {total}', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'Showing {shown} of {total}', 'instant-loop-grid-search' ),
				'description' => esc_html__( 'Use {shown} for the cumulative number displayed and {total} for the total results.', 'instant-loop-grid-search' ),
				'label_block' => true,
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
				'description' => esc_html__( 'Use the same selector as the search and taxonomy filter widgets.', 'instant-loop-grid-search' ),
				'condition'   => array( 'target_grid' => '' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'counter_style_section',
			array(
				'label' => esc_html__( 'Counter', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'counter_typography',
				'selector' => '{{WRAPPER}} .ilgs-counter__value',
			)
		);

		$this->add_responsive_control(
			'alignment',
			array(
				'label'   => esc_html__( 'Alignment', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'flex-start',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-counter' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => esc_html__( 'Padding', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'placeholder'    => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-counter__value' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'margin',
			array(
				'label'      => esc_html__( 'Margin', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'placeholder'    => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-counter__value' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'border_type',
			array(
				'label'   => esc_html__( 'Border type', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'   => esc_html__( 'None', 'instant-loop-grid-search' ),
					'solid'  => esc_html__( 'Solid', 'instant-loop-grid-search' ),
					'double' => esc_html__( 'Double', 'instant-loop-grid-search' ),
					'dotted' => esc_html__( 'Dotted', 'instant-loop-grid-search' ),
					'dashed' => esc_html__( 'Dashed', 'instant-loop-grid-search' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilgs-counter__value' => 'border-style: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'border_width',
			array(
				'label'      => esc_html__( 'Border width', 'instant-loop-grid-search' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'placeholder'    => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( '{{WRAPPER}} .ilgs-counter__value' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => array( 'border_type!' => 'none' ),
			)
		);

		$this->start_controls_tabs( 'counter_state_tabs' );

		$this->start_controls_tab(
			'counter_normal_tab',
			array( 'label' => esc_html__( 'Normal', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control( 'normal_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#0E2147', 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'normal_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'rgba(255,255,255,0)', 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'normal_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => 'rgba(14,33,71,0.20)', 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value' => 'border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'normal_border_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );

		$this->end_controls_tab();

		$this->start_controls_tab(
			'counter_hover_tab',
			array( 'label' => esc_html__( 'Hover', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control( 'hover_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value:hover' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'hover_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value:hover' => 'background-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'hover_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value:hover' => 'border-color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'hover_border_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'selectors' => array( '{{WRAPPER}} .ilgs-counter__value:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );

		$this->end_controls_tab();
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

	protected function render() {
		$settings        = $this->get_settings_for_display();
		$target          = Plugin::instance()->resolve_loop_grid_target( $settings, 'instant_loop_counter' );
		$target_selector = $target['selector'];

		$template         = sanitize_text_field( $settings['text_template'] ?? __( 'Showing {shown} of {total}', 'instant-loop-grid-search' ) );
		$template_tablet  = sanitize_text_field( $settings['text_template_tablet'] ?? '' );
		$template_mobile  = sanitize_text_field( $settings['text_template_mobile'] ?? '' );
		$config           = array(
			'targetSelector' => $target_selector,
			'templates'      => array(
				'desktop' => $template,
				'tablet'  => $template_tablet,
				'mobile'  => $template_mobile,
			),
		);
		$is_edit_mode = \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$shown        = $is_edit_mode ? 6 : 0;
		$total        = $is_edit_mode ? 12 : 0;
		$initial_text = strtr( $template, array( '{shown}' => (string) $shown, '{total}' => (string) $total ) );
		?>
		<div class="ilgs-counter" data-ilgs-counter data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<span class="ilgs-counter__value" role="status" aria-live="polite" aria-atomic="true"><?php echo esc_html( $initial_text ); ?></span>
		</div>
		<?php
	}

	protected function content_template() {
		// Server-side rendering keeps the editor preview identical to the frontend.
	}
}
