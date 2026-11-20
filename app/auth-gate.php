<?php

/**
 * Bramka logowania B2B – użytkownicy niezalogowani widzą wyłącznie ekran logowania.
 */

namespace App;

/**
 * Sprawdza, czy bieżące żądanie powinno zostać przepuszczone bez logowania.
 */
function auth_gate_is_exempt(): bool
{
    if (is_user_logged_in()) {
        return true;
    }

    // Admin, AJAX, cron, REST, CLI, XML-RPC, wp-login.php
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || defined('WP_CLI') || defined('XMLRPC_REQUEST')) {
        return true;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return true;
    }

    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (in_array($script, ['wp-login.php', 'wp-register.php', 'wp-signup.php'], true)) {
        return true;
    }

    // Reset hasła z WooCommerce (Moje konto → lost-password)
    if (function_exists('is_lost_password_page') && is_lost_password_page()) {
        return true;
    }

    return (bool) apply_filters('app/auth_gate_exempt', false);
}

/**
 * Obsługa formularza logowania (POST z ekranu bramki).
 */
add_action('init', function () {
    if (empty($_POST['app_login_nonce'])) {
        return;
    }

    if (! wp_verify_nonce($_POST['app_login_nonce'], 'app_login')) {
        set_transient('app_login_error_' . md5($_SERVER['REMOTE_ADDR'] ?? ''), 'Sesja wygasła. Spróbuj ponownie.', 60);
        return;
    }

    $user = wp_signon([
        'user_login'    => sanitize_text_field(wp_unslash($_POST['log'] ?? '')),
        'user_password' => $_POST['pwd'] ?? '',
        'remember'      => ! empty($_POST['rememberme']),
    ], is_ssl());

    if (is_wp_error($user)) {
        set_transient('app_login_error_' . md5($_SERVER['REMOTE_ADDR'] ?? ''), 'Nieprawidłowy login lub hasło.', 60);
        return;
    }

    wp_set_current_user($user->ID);

    $redirect = ! empty($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : home_url('/');
    wp_safe_redirect($redirect);
    exit;
});

/**
 * Wyświetlenie ekranu logowania zamiast dowolnej strony frontu.
 */
add_action('template_redirect', function () {
    if (auth_gate_is_exempt()) {
        return;
    }

    $errorKey = 'app_login_error_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $error    = get_transient($errorKey);
    if ($error) {
        delete_transient($errorKey);
    }

    status_header(200);
    nocache_headers();

    echo view('login', [
        'error'       => $error ?: null,
        'redirectTo'  => (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'),
        'lostPassUrl' => wp_lostpassword_url(),
        'contactMail' => get_option('admin_email'),
        'logoFile'    => get_theme_file_uri('resources/images/logo-idp.svg'),
    ])->render();

    exit;
}, 1);
