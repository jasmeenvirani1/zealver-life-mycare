<?php
if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;

class Elementor_Pricing_Table_2 extends Widget_Base {

    public function get_name() {
        return 'pricing_table_2';
    }

    public function get_title() {
        return __( 'Pricing Table 2', 'cliniq' );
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
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __( 'Content', 'cliniq' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control( 'title', [
            'label' => __( 'Title', 'cliniq' ),
            'type' => Controls_Manager::TEXT,
            'default' => 'Premium',
        ] );
        $this->add_control( 'description', [
            'label' => __( 'Description', 'cliniq' ),
            'type' => Controls_Manager::TEXTAREA,
            'default' => 'This is a short description of the service being offered.',
        ] );
		
		$this->add_control(
			'source',
			[
				'label' => __( 'Source', 'cliniq' ),
				'type' => Controls_Manager::TEXT,
				'default' => 'Basic',
			]
        );
		
        $this->add_control( 'btn_text', [
            'label' => __( 'Button Text', 'cliniq' ),
            'type' => Controls_Manager::TEXT,
            'default' => 'Get Started',
        ] );
        $this->add_control( 'btn_url', [
            'label' => __( 'Button URL', 'cliniq' ),
            'type' => Controls_Manager::URL,
            'placeholder' => __( 'https://your-link.com', 'cliniq' ),
            'default' => [
                'url' => '#',
                'is_external' => false,
                'nofollow' => false,
            ],
            'show_external' => true,
        ] );
        $this->end_controls_section();

        // Main Features Repeater
        $features = new Repeater();
        $features->add_control( 'text', [
            'label' => __( 'Feature Text', 'cliniq' ),
            'type' => Controls_Manager::TEXT,
            'default' => __( 'Feature One', 'cliniq' ),
            'label_block' => true,
        ] );
        $features->add_control( 'icon', [
            'label' => __( 'Icon', 'cliniq' ),
            'type' => Controls_Manager::ICONS,
            'default' => [
                'value' => 'fas fa-check',
                'library' => 'fa-solid',
            ],
        ] );

        $this->start_controls_section(
            'features_section',
            [
                'label' => __( "What's Included", 'cliniq' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );
        $this->add_control( 'features_list', [
            'label' => __( 'Features', 'cliniq' ),
            'type' => Controls_Manager::REPEATER,
            'fields' => $features->get_controls(),
            'default' => [
                [ 'text' => 'Feature One' ],
                [ 'text' => 'Feature Two' ],
            ],
            'title_field' => '{{{ text }}}',
        ] );
        $this->end_controls_section();

        // Addons Repeater
        $addons = new Repeater();
        $addons->add_control( 'text', [
            'label' => __( 'Addon Text', 'cliniq' ),
            'type' => Controls_Manager::TEXT,
            'default' => __( 'Addon One', 'cliniq' ),
            'label_block' => true,
        ] );
        $addons->add_control( 'icon', [
            'label' => __( 'Icon', 'cliniq' ),
            'type' => Controls_Manager::ICONS,
            'default' => [
                'value' => 'fas fa-plus',
                'library' => 'fa-solid',
            ],
        ] );

        $this->start_controls_section(
            'addons_section',
            [
                'label' => __( 'Addons', 'cliniq' ),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );
        $this->add_control( 'addons_list', [
            'label' => __( 'Addons', 'cliniq' ),
            'type' => Controls_Manager::REPEATER,
            'fields' => $addons->get_controls(),
            'default' => [
                [ 'text' => 'Addon One' ],
                [ 'text' => 'Addon Two' ],
            ],
            'title_field' => '{{{ text }}}',
        ] );
        $this->end_controls_section();

        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => __( 'Style', 'cliniq' ),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );
        $this->add_control( 'header_bg_color', [
            'label' => __( 'Header Background', 'cliniq' ),
            'type' => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .pricing-header' => 'background-color: {{VALUE}};',
            ],
        ] );
        $this->end_controls_section();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <div class="table-2">
            <div class="pricing-header">
                <h3 class="plan"><?= wp_kses_post( $s['title'] ) ?></h3>
                <p class="read-more"><?= esc_html( $s['description'] ) ?></p>
            </div>

            <div class="pricing-body">
                <h3 class="key-f">Benefits overview</h3>
                <ul class="feature-list">
                <?php foreach ( $s['features_list'] as $item ): ?>
                    <li class="feature">
                        <?php if ( ! empty( $item['icon']['value'] ) ) {
                            Icons_Manager::render_icon( $item['icon'], ['aria-hidden' => 'true'] );
                        } ?>
                        <span class="feature-text"><?= wp_kses_post( $item['text'] ) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>

                <?php if ( ! empty( $s['addons_list'] ) ): ?>
                <h4 class="addons-title key-f"><?= __( 'Add-ons', 'cliniq' ) ?></h4>
                <ul class="feature-list">
                    <?php foreach ( $s['addons_list'] as $item ): ?>
                    <li class="feature">
                        <?php if ( ! empty( $item['icon']['value'] ) ) {
                            Icons_Manager::render_icon( $item['icon'], ['aria-hidden' => 'true'] );
                        } ?>
                        <span class="feature-text"><?= wp_kses_post( $item['text'] ) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
			                <?php if ( $s['btn_text'] ): ?>
                <div class="btn-wrapper">
                    <a href="<?= esc_url( $s['btn_url']['url'] ) ?>"
                       class="pricing-btn request-details" 
					   data-source="<?php echo esc_html( $s['source'] ); ?>"
                       <?php if ( $s['btn_url']['is_external'] ): ?>target="_blank"<?php endif; ?>
                       <?php if ( $s['btn_url']['nofollow'] ): ?>rel="nofollow"<?php endif; ?>>
                        <?= esc_html( $s['btn_text'] ) ?>
                    </a>
                </div>
                <?php endif; ?>
        </div>
        <?php
    }
}
