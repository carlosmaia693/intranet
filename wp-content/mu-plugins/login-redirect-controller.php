<?php
/**
 * Plugin Name: Login Redirect Controller
 * Description: Controla redirecionamentos para a página de login, com exceção para acessos do servidor (loopback).
 * Version: 1.0
 * Author: Carlos
 */

add_action('template_redirect', function() {
    // Se for loopback ou cron, NÃO redireciona
    if (in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)
        || defined('DOING_CRON')
        || ( defined('DOING_AJAX') && DOING_AJAX )
    ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( wp_login_url() );
        exit;
    }
}, 0);

