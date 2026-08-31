<?php

if ( ! defined( 'ABSPATH' ) )	exit; 

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;

class Elementor_Pricing_Table extends Widget_Base {

    public function get_name() {
        return 'pricing_table';
    }

    public function get_title() {
        return __( 'Pricing Table', 'cliniq' );
    }

    public function get_icon() {
        return 'eicon-price-table';
    }

    public function get_categories() {
        return [ 'basic' ];
    }

    public function has_widget_inner_wrapper(): bool {
        return false;
    }

    public function is_reload_preview_required() {
        return true;
    }

    protected function register_controls() {

        // --- Content Section ---
        $this->start_controls_section(
            'content_section',
            [
                'label' => __( 'Content', 'cliniq' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'title',
            [
                'label' => __( 'Title', 'cliniq' ),
                'type' => Controls_Manager::TEXT,
                'default' => 'Premium',
            ]
        );

        $this->add_control(
            'description',
            [
                'label' => __( 'Description', 'cliniq' ),
                'type' => Controls_Manager::TEXTAREA,
                'default' => 'This is a short description of the service being offered.',
            ]
        );

        $this->add_control(
            'price',
            [
                'label' => __( 'Price', 'cliniq' ),
                'type' => Controls_Manager::TEXT,
                'default' => '₹ 10,000 /-',
            ]
        );
		
         $this->add_control(
            'source',
            [
                'label' => __( 'Source', 'cliniq' ),
                'type' => Controls_Manager::TEXT,
                'default' => 'Basic',
            ]
        );

        $this->add_control(
            'btn_text',
            [
                'label' => __( 'Button Text', 'cliniq' ),
                'type' => Controls_Manager::TEXT,
                'default' => 'Get Started',
            ]
        );

        $this->add_control(
            'btn_url',
            [
                'label' => __( 'Button URL', 'cliniq' ),
                'type' => Controls_Manager::URL,
                'placeholder' => __( 'https://your-link.com', 'cliniq' ),
                'default' => [
                    'url' => '#',
                    'is_external' => false,
                    'nofollow' => false,
                ],
                'show_external' => true,
            ]
        );

        $this->end_controls_section();

        // --- Features Repeater Section ---
        $repeater = new Repeater();

        $repeater->add_control(
            'list_item_text',
            [
                'label' => __( 'Item Text', 'cliniq' ),
                'type' => Controls_Manager::TEXT,
                'default' => __( 'List Item', 'cliniq' ),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'list_item_icon',
            [
                'label' => __( 'Icon', 'cliniq' ),
                'type' => Controls_Manager::ICONS,
                'default' => [
                    'value' => 'fas fa-check',
                    'library' => 'fa-solid',
                ],
            ]
        );

        $this->start_controls_section(
            'section_list',
            [
                'label' => __( 'Pricing Features', 'cliniq' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'list_items',
            [
                'label' => __( 'Features', 'cliniq' ),
                'type' => Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [ 'list_item_text' => 'Feature One' ],
                    [ 'list_item_text' => 'Feature Two' ],
                ],
                'title_field' => '{{{ list_item_text }}}',
            ]
        );

        $this->end_controls_section();

        // --- Style Section ---
        $this->start_controls_section(
            'section_style',
            [
                'label' => __( 'Style', 'cliniq' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'list_background_color',
            [
                'label' => __( 'Background Color', 'cliniq' ),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .pricing-header' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        ?>

        <div class="custom-pricing-table">
			<div class="pricing-header">							
            <h3 class="plan"><?php echo esc_html( $settings['title'] ); ?></h3>
				<p><?php echo esc_html( $settings['description'] ); ?></p>
            <h2 class="price"><?php echo esc_html( $settings['price'] ); ?></h2>
				
				
			<?php if ( ! empty( $settings['btn_text'] ) ) { ?>
                <div class="btn-wrapper">
                    <a href="<?php echo esc_url( $settings['btn_url']['url'] ); ?>" 
                       class="pricing-btn request-details"
					   data-source="<?php echo esc_html( $settings['source'] ); ?>"
                       target="<?php echo $settings['btn_url']['is_external'] ? '_blank' : '_self'; ?>" 
                       rel="<?php echo $settings['btn_url']['nofollow'] ? 'nofollow' : ''; ?>"
                       >
                        <?php echo esc_html( $settings['btn_text'] ); ?>
                    </a>
                </div>
            <?php } ?>
			</div>
            <div class="pricing-body">
			<h3 class="key-f">Benefits overview</h3>
            <ul class="feature-list">
                <?php
                if ( ! empty( $settings['list_items'] ) ) {
                    foreach ( $settings['list_items'] as $item ) {
						?>
                        <li class="feature">
							<?php
                        if ( ! empty( $item['list_item_icon']['value'] ) ) {
                            Icons_Manager::render_icon( $item['list_item_icon'], [ 'aria-hidden' => 'true'] );
                        }
						?><span class="feature-text">
					<?php
                        echo wp_kses_post( $item['list_item_text'] );
						?>
				</span>
				</li>
				<?php
                    }
                }
                ?>
            </ul>
            </div>
        </div>
        <?php
    }
}