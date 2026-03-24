<?php
    /**
     * Plugin Name: Simple Notice Board
     * Description: A simple notice board plugin with a custom post type and shortcode [notice_board].
     * Version: 1.0.9
     * Author: Inu Etc
     * Author URI: https://inuetc.com
     * License: GPL2
     * Text Domain: simple-notice-board
     */
    if ( ! defined( 'ABSPATH' ) ) {
        exit;
    }

    define( 'SNB_VERSION', '1.0.2' );
    define( 'SNB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
    define( 'SNB_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

    // Register Custom Post Type: notice
    function snb_register_notice_cpt() {
        $labels = array(
            'name'               => __( 'Notices', 'simple-notice-board' ),
            'singular_name'      => __( 'Notice', 'simple-notice-board' ),
            'menu_name'          => __( 'Notices', 'simple-notice-board' ),
            'name_admin_bar'     => __( 'Notice', 'simple-notice-board' ),
            'add_new'            => __( 'Add New', 'simple-notice-board' ),
            'add_new_item'       => __( 'Add New Notice', 'simple-notice-board' ),
            'new_item'           => __( 'New Notice', 'simple-notice-board' ),
            'edit_item'          => __( 'Edit Notice', 'simple-notice-board' ),
            'view_item'          => __( 'View Notice', 'simple-notice-board' ),
            'all_items'          => __( 'All Notices', 'simple-notice-board' ),
            'search_items'       => __( 'Search Notices', 'simple-notice-board' ),
            'not_found'          => __( 'No notices found.', 'simple-notice-board' ),
            'not_found_in_trash' => __( 'No notices found in Trash.', 'simple-notice-board' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_admin_bar'  => true,
            'show_in_nav_menus'  => false,
            'supports'           => array('title', 'editor'), // Removed 'title'
            'menu_icon'          => 'dashicons-megaphone',
            'capability_type'    => 'post',
        );

        register_post_type( 'notice', $args );
    }
    add_action( 'init', 'snb_register_notice_cpt' );

    // Enqueue CSS & JS (frontend only)
    function snb_enqueue_assets() {
        wp_enqueue_style( 'snb-style', SNB_PLUGIN_URL . 'style.css', array(), SNB_VERSION, 'all' );
        wp_enqueue_script( 'snb-script', SNB_PLUGIN_URL . 'js/notice-board.js', array( 'jquery' ), SNB_VERSION, true );
    }
    add_action( 'wp_enqueue_scripts', 'snb_enqueue_assets' );

    // Shortcode: [notice_board]
    function snb_notice_board_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'type' => 'vertical',
        ), $atts, 'notice_board' );

        $query = new WP_Query( array(
            'post_type'      => 'notice',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        ob_start();
        echo '<div class="snb-container">';

        if ( $query->have_posts() ) {
            echo '<div class="snb-board" aria-live="polite">';
            echo '<ul class="snb-list">';
            while ( $query->have_posts() ) {
                $query->the_post();
                $date = esc_html( get_the_date() );
                $content = wp_kses_post( apply_filters( 'the_content', get_the_content() ) );
                echo '<li class="snb-item">';
                echo '<div class="snb-date">📅 ' . esc_html( $date ) . '</div>';
                echo '<div class="snb-content">' . wp_kses_post( $content ) . '</div>';
                echo '</li>';
            }
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<div class="snb-no-notices">';
            echo esc_html__( '📭 No notices available right now. Please check back later!', 'simple-notice-board' );
            echo '</div>';
        }
        echo '</div>';
        wp_reset_postdata();

        return ob_get_clean();
    }
    add_shortcode( 'notice_board', 'snb_notice_board_shortcode' );

    // Metabox: Show shortcode + Buy Me a Coffee link
    function snb_add_shortcode_metabox() {
        add_meta_box(
            'snb_shortcode_metabox',
            __( '📋 Notice Board Shortcode', 'simple-notice-board' ),
            'snb_shortcode_metabox_callback',
            'notice',
            'side',
            'default'
        );
    }
    add_action( 'add_meta_boxes', 'snb_add_shortcode_metabox' );

    function snb_shortcode_metabox_callback( $post ) {
        echo '<p>' . esc_html__( 'Use this shortcode to display the notice board:', 'simple-notice-board' ) . '</p>';
        echo '<code>[notice_board]</code>';
        echo '<p style="margin-top:10px;">' . esc_html__( '☕ Support me on ', 'simple-notice-board' );
        echo '<a href="https://buymeacoffee.com/inuetc" target="_blank" rel="noopener noreferrer">Buy Me a Coffee</a></p>';
    }

    // Dashboard widget: Buy Me a Coffee
    function snb_dashboard_widget_render() {
        $url = esc_url( 'https://buymeacoffee.com/inuetc' );
        echo '<p><strong>' . esc_html__( 'Simple Notice Board Plugin', 'simple-notice-board' ) . ':</strong> ';
        echo esc_html__( 'Thank you for using this plugin! If you find it helpful, please consider supporting the developer: ', 'simple-notice-board' );
        echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">☕ Buy Me a Coffee</a></p>';
    }
    function snb_register_dashboard_widget() {
        wp_add_dashboard_widget( 'snb_dashboard_widget', __( 'Simple Notice Board', 'simple-notice-board' ), 'snb_dashboard_widget_render' );
    }
    add_action( 'wp_dashboard_setup', 'snb_register_dashboard_widget' );
