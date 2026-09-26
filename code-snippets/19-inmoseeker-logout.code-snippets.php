<?php

/**
 * 19 - INMOSEEKER LOGOUT
 */
/**
 * ==========================================================
 * INMOSEEKER
 * LOGOUT
 *
 * Redirige al usuario al inicio después de cerrar sesión.
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


if (!function_exists('inmoseeker_logout_redirect')) {

    function inmoseeker_logout_redirect(
        $redirect_to,
        $requested_redirect_to,
        $user
    ) {

        return home_url('/');
    }
}


add_filter(
    'logout_redirect',
    'inmoseeker_logout_redirect',
    10,
    3
);
