<?php
/**
 * Elementor Loop Grid clear filters widget.
 *
 * @package LoopGridFilterSuite
 */

namespace ILGS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Clear_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'instant-loop-grid-clear';
	}

	public function get_title() {
		return esc_html__( 'Loop Grid Clear Filters', 'instant-loop-grid-search' );
	}

	public function get_icon() {
		return 'eicon-close-circle';
	}

	public function get_categories() {
		return array( 'ilgs-widgets' );
	}

	public function get_keywords() {
		return array( 'clear', 'reset', 'filters', 'search', 'taxonomy', 'loop', 'grid' );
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
			'clear_content_section',
			array( 'label' => esc_html__( 'Clear Filters', 'instant-loop-grid-search' ) )
		);

		$this->add_responsive_control(
			'clear_text',
			array(
				'label'       => esc_html__( 'Button text', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Clear filters', 'instant-loop-grid-search' ),
				'placeholder' => esc_html__( 'Clear filters', 'instant-loop-grid-search' ),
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
					esc_html__( 'Detected on this Elementor document: %d. Select the same Loop Grid used by the search and filter widgets.', 'instant-loop-grid-search' ),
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

		$this->add_responsive_control(
			'show_icon',
			array(
				'label'   => esc_html__( 'Show icon', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'yes'  => array( 'title' => esc_html__( 'Show', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--show' ),
					'none' => array( 'title' => esc_html__( 'Hide', 'instant-loop-grid-search' ), 'icon' => 'ilgs-choice-icon ilgs-choice-icon--hide' ),
				),
				'default' => 'yes',
				'toggle'  => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-clear__icon' => 'display: {{VALUE}};' ),
				'selectors_dictionary' => array(
					'yes'  => 'inline-flex',
					'none' => 'none',
				),
			)
		);

		$this->add_control(
			'clear_icon',
			array(
				'label'       => esc_html__( 'Icon', 'instant-loop-grid-search' ),
				'type'        => \Elementor\Controls_Manager::ICONS,
				'default'     => array(),
				'description' => esc_html__( 'Leave empty to use the default reset icon.', 'instant-loop-grid-search' ),
			)
		);

		$this->add_responsive_control(
			'icon_position',
			array(
				'label'   => esc_html__( 'Icon position', 'instant-loop-grid-search' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'row'         => array( 'title' => esc_html__( 'Left', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-left' ),
					'row-reverse' => array( 'title' => esc_html__( 'Right', 'instant-loop-grid-search' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'   => 'row',
				'toggle'    => false,
				'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'clear_style_section',
			array(
				'label' => esc_html__( 'Button', 'instant-loop-grid-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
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
				'selectors' => array( '{{WRAPPER}} .ilgs-clear' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array( 'name' => 'typography', 'selector' => '{{WRAPPER}} .ilgs-clear__button' )
		);

		$this->add_responsive_control( 'padding', array( 'label' => esc_html__( 'Padding', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 12, 'right' => 18, 'bottom' => 12, 'left' => 18, 'unit' => 'px', 'isLinked' => false ), 'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'margin', array( 'label' => esc_html__( 'Margin', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem', '%' ), 'placeholder' => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'icon_gap', array( 'label' => esc_html__( 'Icon gap', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ), 'default' => array( 'size' => 8, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'gap: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'icon_size', array( 'label' => esc_html__( 'Icon size', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 8, 'max' => 80 ) ), 'default' => array( 'size' => 18, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .ilgs-clear__icon' => 'font-size: {{SIZE}}{{UNIT}};' ) ) );

		$this->add_responsive_control(
			'border_type',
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
				'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'border-style: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control( 'border_width', array( 'label' => esc_html__( 'Border width', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', 'rem' ), 'placeholder' => array( 'top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .ilgs-clear__button' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ), 'condition' => array( 'border_type!' => 'none' ) ) );

		$this->start_controls_tabs( 'clear_state_tabs' );
		foreach ( array( 'normal' => esc_html__( 'Normal', 'instant-loop-grid-search' ), 'hover' => esc_html__( 'Hover', 'instant-loop-grid-search' ), 'focus' => esc_html__( 'Focus', 'instant-loop-grid-search' ) ) as $state => $label ) {
			$this->start_controls_tab( 'clear_' . $state . '_tab', array( 'label' => $label ) );
			$suffix          = 'normal' === $state ? '' : ':' . $state;
			$defaults        = 'normal' === $state;
			$button_selector = '{{WRAPPER}} .ilgs-clear__button' . $suffix;
			$icon_selector   = $button_selector . ' .ilgs-clear__icon';
			$this->add_responsive_control( $state . '_text_color', array( 'label' => esc_html__( 'Text color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $button_selector => 'color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_icon_color', array( 'label' => esc_html__( 'Icon color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $icon_selector => 'color: {{VALUE}};', $icon_selector . ' .e-font-icon-svg, ' . $icon_selector . ' .e-font-icon-svg path' => 'fill: {{VALUE}};', $icon_selector . ' > svg:not(.e-font-icon-svg) path' => 'stroke: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_background', array( 'label' => esc_html__( 'Background', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#FFFFFF' : '', 'selectors' => array( $button_selector => 'background-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_border_color', array( 'label' => esc_html__( 'Border color', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::COLOR, 'default' => $defaults ? '#0E2147' : '', 'selectors' => array( $button_selector => 'border-color: {{VALUE}};' ) ) );
			$this->add_responsive_control( $state . '_border_radius', array( 'label' => esc_html__( 'Border radius', 'instant-loop-grid-search' ), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'placeholder' => $defaults ? array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ) : array(), 'selectors' => array( $button_selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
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
		$this->add_control( 'author_card', array( 'type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => Plugin::instance()->get_elementor_branding_html(), 'content_classes' => 'ilgs-author-control' ) );
		$this->end_controls_section();
	}

	private function responsive_enabled( $settings, $key, $default = 'yes' ) {
		$desktop = array_key_exists( $key, $settings ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
		$tablet  = ! empty( $settings[ $key . '_tablet' ] ) ? $settings[ $key . '_tablet' ] : $desktop;
		$mobile  = ! empty( $settings[ $key . '_mobile' ] ) ? $settings[ $key . '_mobile' ] : $tablet;
		return in_array( 'yes', array( $desktop, $tablet, $mobile ), true );
	}

	private function icon_html( $icon ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return (string) ob_get_clean();
		}

		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4v6h6M5.6 15a7 7 0 1 0 .5-7.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	protected function render() {
		$settings        = $this->get_settings_for_display();
		$target          = Plugin::instance()->resolve_loop_grid_target( $settings, 'instant_loop_clear' );
		$target_selector = $target['selector'];
		$text            = sanitize_text_field( $settings['clear_text'] ?? __( 'Clear filters', 'instant-loop-grid-search' ) );
		$text_tablet     = sanitize_text_field( $settings['clear_text_tablet'] ?? '' );
		$text_mobile     = sanitize_text_field( $settings['clear_text_mobile'] ?? '' );
		$show_icon       = $this->responsive_enabled( $settings, 'show_icon' );
		$icon            = $show_icon ? $this->icon_html( $settings['clear_icon'] ?? array() ) : '';
		$config          = array(
			'targetSelector' => $target_selector,
			'labels'         => array(
				'desktop' => $text,
				'tablet'  => $text_tablet,
				'mobile'  => $text_mobile,
			),
		);
		?>
		<div class="ilgs-clear" data-ilgs-clear data-ilgs-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<button class="ilgs-clear__button" type="button">
				<?php if ( $icon ) : ?><span class="ilgs-clear__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
				<span class="ilgs-clear__text" data-ilgs-clear-text><?php echo esc_html( $text ); ?></span>
			</button>
			<div class="ilgs-clear__status" role="status" aria-live="polite" aria-atomic="true"></div>
		</div>
		<?php
	}

	protected function content_template() {
		// Server-side rendering keeps the editor preview identical to the frontend.
	}
}
