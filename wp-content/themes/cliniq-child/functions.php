<?php
function cliniq_enqueue_styles() {

    $parent_style = 'cliniq-style';

    // wp_enqueue_style( $parent_style, get_parent_theme_file_uri( 'style.css' ), array(), '1.26' );
    wp_enqueue_style(
        'child-style',
        get_theme_file_uri('style.css'),
        array($parent_style),
        filemtime(get_theme_file_path('style.css'))
    );
    wp_enqueue_style(
        'custom-style',
        get_stylesheet_directory_uri() . '/custom-v67.css',
        array( 'child-style' ),
        wp_get_theme()->get('Version')
    );
	wp_enqueue_script( 'child-script',
        get_stylesheet_directory_uri( ). "/script.js",
        array( 'jquery' ),
        wp_get_theme()->get('Version'),
		true
    );
}
add_action( 'wp_enqueue_scripts', 'cliniq_enqueue_styles' );

add_action( 'template_redirect', 'redirect_cpt_singular_posts' );
    function redirect_cpt_singular_posts() {
      if ( is_singular('logosliderwp') ) {
        wp_redirect( home_url(), 302 );
        exit;
      }
    }

add_action( 'template_redirect', 'redirect_cpt_singular_team' );
    function redirect_cpt_singular_team() {
      if ( is_singular('team') ) {
        wp_redirect( home_url(), 302 );
        exit;
      }
    }
    
    //
    add_filter('use_block_editor_for_post', '__return_false', 10);
    
    
    
    // elementor form phone field validation++++++++++++++++++++++++++++++++++++++++++++++++++
    
    function elementor_form_tel_field_validation( $field, $record, $ajax_handler ) {
        // Remove native validation
	$forms_module = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'forms' );
	remove_action( 'elementor_pro/forms/validation/tel', [ $forms_module->field_types['tel'], 'validation' ] );


	// exact 10 digits
	if ( preg_match( '/^[6-9][0-9]{9}$/', $field['value'] ) !== 1 ) {
		$ajax_handler->add_error( $field['id'], esc_html__( 'Please make sure your phone number has 10 digits. eg: 9876543210', 'zealver' ) );
	}
}
add_action( 'elementor_pro/forms/validation/tel', 'elementor_form_tel_field_validation', 10, 3 );



// Elementor Custom Widgets
add_action('elementor/widgets/register', function($widgets_manager) {
     require_once get_stylesheet_directory() . '/elementor-widgets/inc.php';
	
	 $widgets_manager->register( new \Elementor_Pricing_table() );
	 $widgets_manager->register( new \Elementor_Pricing_table_2() );
	});


// Add GTM script in the <head>
function add_gtm_head_code() {
    ?>
    <!-- Google Tag Manager -->
    <script>
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-N258DQFT');
    </script>
    <!-- End Google Tag Manager -->
    <?php
}
add_action('wp_head', 'add_gtm_head_code', 0); // 0 = as high as possible in <head>


// Add GTM noscript immediately after <body>
function add_gtm_body_code() {
    ?>
    <!-- Google Tag Manager (noscript) -->
    <noscript>
      <iframe src="https://www.googletagmanager.com/ns.html?id=GTM-N258DQFT"
      height="0" width="0" style="display:none;visibility:hidden"></iframe>
    </noscript>
    <!-- End Google Tag Manager (noscript) -->
    <?php
}
add_action('wp_body_open', 'add_gtm_body_code');




// Slick Slider CSS & JS
function add_slick_slider_assets() {

    // Slick CSS
    wp_enqueue_style(
        'slick-css',
        'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
        array(),
        '1.8.1'
    );

    wp_enqueue_style(
        'slick-theme-css',
        'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css',
        array('slick-css'),
        '1.8.1'
    );

    // Slick JS
    wp_enqueue_script(
        'slick-js',
        'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
        array('jquery'),
        '1.8.1',
        true
    );

    // Slick Init Script
    $slick_init_script = "
    jQuery(window).on('load', function () {
        if (jQuery('.top-banner-slider > .elementor-element-populated').length) {
            jQuery('.top-banner-slider > .elementor-element-populated').slick({
                slidesToShow: 1,
                slidesToScroll: 1,
                autoplay: true,
                autoplaySpeed: 6000,
                arrows: false,
                dots: true,
                pauseOnHover: false
            });
        }
        if (jQuery('.facility-sl > .elementor-container').length) {
            jQuery('.facility-sl > .elementor-container').slick({
                slidesToShow: 4,
                slidesToScroll: 1,
                autoplay: true,
                autoplaySpeed: 6000,
                arrows: true,
                dots: true,
                infinite: true,
                responsive: [
                    { breakpoint: 1024, settings: { slidesToShow: 3 } },
                    { breakpoint: 768, settings: { slidesToShow: 2 } },
                    { breakpoint: 480, settings: { slidesToShow: 1 } }
                ]
            });
        }
        
        // Care Team / Testimonial Slider (NEW)
        if (jQuery('.care-team-carousel > .elementor-container').length) {
            jQuery('.care-team-carousel > .elementor-container').slick({
                slidesToShow: 3,
                slidesToScroll: 1,
                autoplay: true,
                autoplaySpeed: 6000,
                arrows: true,
                dots: true,
                infinite: true,
                pauseOnHover: false,
                responsive: [
                    { breakpoint: 1024, settings: { slidesToShow: 2 } },
                    { breakpoint: 768, settings: { slidesToShow: 1 } }
                ]
            });
        }


        // Facility Features Slider
        if (jQuery('.facility-scroll > .elementor-container').length) {
            jQuery('.facility-scroll > .elementor-container').slick({
                slidesToShow: 4,
                slidesToScroll: 1,
                autoplay: false,
                autoplaySpeed: 4000,
                arrows: true,
                dots: false,
                infinite: true,
                swipe: true,
                draggable: true,
                pauseOnHover: true,
                responsive: [
                    {
                        breakpoint: 1200,
                        settings: {
                            slidesToShow: 3
                        }
                    },
                    {
                        breakpoint: 768,
                        settings: {
                            slidesToShow: 2
                        }
                    },
                    {
                        breakpoint: 480,
                        settings: {
                            slidesToShow: 1
                        }
                    }
                ]
            });
        }

        if (jQuery('.role-scroll > .elementor-container').length) {
            jQuery('.role-scroll > .elementor-container').slick({
                slidesToShow: 5,
                slidesToScroll: 1,
                autoplay: false,
                autoplaySpeed: 4000,
                arrows: true,
                dots: false,
                infinite: true,
                swipe: true,
                draggable: true,
                pauseOnHover: true,
                responsive: [
                    {
                        breakpoint: 1200,
                        settings: {
                            slidesToShow: 4
                        }
                    },
                    {
                        breakpoint: 991,
                        settings: {
                            slidesToShow: 3
                        }
                    },
                    {
                        breakpoint: 480,
                        settings: {
                            slidesToShow: 1
                        }
                    }
                ]
            });
        }
    });

    
    ";

    wp_add_inline_script('slick-js', $slick_init_script);
}
add_action('wp_enqueue_scripts', 'add_slick_slider_assets');



function wa_modal_script() {
    ?>
    <script>
    document.addEventListener("DOMContentLoaded", function () {

        const cta = document.querySelector(".wa-cta");
        const modal = document.querySelector(".wa-modal");
        const closeBtn = document.querySelector(".wa-close");

        if(cta){
            cta.addEventListener("click", function () {
                modal.classList.add("active");
            });
        }

        if(closeBtn){
            closeBtn.addEventListener("click", function (e) {
                e.preventDefault();
                modal.classList.remove("active");
            });
        }

        if(modal){
            modal.addEventListener("click", function(e){
                if(e.target === modal){
                    modal.classList.remove("active");
                }
            });
        }


    });

    document.addEventListener("click", function(e){

        if(e.target.closest(".parent-care")){
            e.preventDefault();
            const modal = document.querySelector(".parent-care-modal");
            if(modal){
                modal.classList.add("active");
                document.body.classList.add("modal-open"); 
            }
        }

        if(e.target.closest(".modal-close")){
            e.preventDefault();
            const modal = document.querySelector(".parent-care-modal");
            if(modal){
                modal.classList.remove("active");
                document.body.classList.remove("modal-open"); 
            }
        }

        const modal = document.querySelector(".parent-care-modal");
        if(modal && e.target === modal){
            modal.classList.remove("active");
            document.body.classList.remove("modal-open"); 
        }

    });


    document.addEventListener("click", function(e){

        const btnSection = e.target.closest(".addon-link");

        // =========================
        // TOGGLE CLICK
        // =========================
        if(btnSection){
            e.preventDefault();

            const parent = btnSection.parentElement;
            if(!parent) return;

            const more = parent.querySelector(".addon-more");

            if(more){
                const isActive = more.classList.contains("active");

                // 👉 Close all first (optional but better UX)
                document.querySelectorAll(".addon-more").forEach(el => {
                    el.classList.remove("active");
                });

                // 👉 Open current if it was closed
                if(!isActive){
                    more.classList.add("active");
                }

                // 👉 Reset all button texts
                document.querySelectorAll(".addon-link").forEach(btn => {
                    const text = btn.querySelector(".elementor-heading-title, .elementor-button-text");
                    if(text){
                        text.innerText = "View All Add-ons";
                    }
                });

                // 👉 Set current button text
                const textEl = btnSection.querySelector(".elementor-heading-title, .elementor-button-text");
                if(textEl && !isActive){
                    textEl.innerText = "Show Less";
                }
            }

            return;
        }

        // =========================
        // OUTSIDE CLICK CLOSE ALL
        // =========================
        if(!e.target.closest(".addon-more") && !e.target.closest(".addon-link")){

            document.querySelectorAll(".addon-more").forEach(el => {
                el.classList.remove("active");
            });

            document.querySelectorAll(".addon-link").forEach(btn => {
                const text = btn.querySelector(".elementor-heading-title, .elementor-button-text");
                if(text){
                    text.innerText = "View All Add-ons";
                }
            });
        }

    });



    // =========================
    // CUSTOM TABS (OHC / HEALTH)
    // =========================
    document.addEventListener("DOMContentLoaded", function () {

        const btnOHC = document.querySelector('.btn-ohc');
        const btnHealth = document.querySelector('.btn-health');

        const tabOHC = document.querySelector('.tab-ohc');
        const tabHealth = document.querySelector('.tab-health');

        // safety check (VERY IMPORTANT)
        if (!btnOHC || !btnHealth || !tabOHC || !tabHealth) return;

        // default state
        tabOHC.style.display = 'block';
        tabHealth.style.display = 'none';

        // click OHC
        btnOHC.addEventListener('click', function () {
            tabOHC.style.display = 'block';
            tabHealth.style.display = 'none';

            btnOHC.classList.add('active');
            btnHealth.classList.remove('active');
        });

        // click Health
        btnHealth.addEventListener('click', function () {
            tabOHC.style.display = 'none';
            tabHealth.style.display = 'block';

            btnHealth.classList.add('active');
            btnOHC.classList.remove('active');
        });

    });


    </script>
    <?php
}
add_action('wp_footer', 'wa_modal_script');



function custom_rotating_text_script() {
    ?>
    
    <style>
        .changing-word{
            display:inline-block;
            transition:opacity .4s ease;
        }
    </style>

    <script>
    document.addEventListener("DOMContentLoaded", function () {

        const words = [
            "Seniors.",
            "Elders.",
            "Parents.",
            "Children.",
            "Caregivers.",
            "Guardians.",
            "Families."
        ];

        let index = 0;

        const elements = document.querySelectorAll(".changing-word");

        elements.forEach((el) => {

            setInterval(() => {

                el.style.opacity = 0;

                setTimeout(() => {

                    index = (index + 1) % words.length;
                    el.textContent = words[index];

                    el.style.opacity = 1;

                }, 400);

            }, 2000);

        });

    });
    </script>

    <?php
}
add_action('wp_footer', 'custom_rotating_text_script');