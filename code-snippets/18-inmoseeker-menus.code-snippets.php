<?php

/**
 * 18 - INMOSEEKER MENÚS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * MENÚS SEGÚN TIPO DE USUARIO
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter(
    'wp_nav_menu_args',
    function ($args) {

        /*
        |--------------------------------------------------------------------------
        | SOLO MENÚ PRINCIPAL
        |--------------------------------------------------------------------------
        */

        if (
            !isset($args['theme_location'])
            ||
            $args['theme_location'] !== 'primary'
        ) {
            return $args;
        }


        /*
        |--------------------------------------------------------------------------
        | VISITANTE
        |--------------------------------------------------------------------------
        */

        if (!is_user_logged_in()) {

            /*
             * Mantiene el menú público configurado
             * actualmente en WordPress.
             */

            return $args;
        }


        /*
        |--------------------------------------------------------------------------
        | ADMINISTRADOR
        |--------------------------------------------------------------------------
        */

        if (
            current_user_can(
                'manage_options'
            )
        ) {

            $args['menu'] =
                'Menú Administrador';

            return $args;
        }


        /*
        |--------------------------------------------------------------------------
        | USUARIO REGISTRADO
        |--------------------------------------------------------------------------
        */

        $args['menu'] =
            'Menú Usuario Loggeado';


        return $args;
    }
);

/*
|--------------------------------------------------------------------------
| REDIRECCIÓN DESPUÉS DEL LOGIN
|--------------------------------------------------------------------------
*/

add_filter(
    'login_redirect',
    function (
        $redirect_to,
        $requested_redirect_to,
        $user
    ) {

        if (
            is_wp_error($user)
            ||
            !($user instanceof WP_User)
        ) {
            return $redirect_to;
        }

        if (user_can($user, 'manage_options')) {
            return home_url('/administrador/');
        }

        return home_url('/panel/');
    },
    20,
    3
);

/*
|--------------------------------------------------------------------------
| REDIRECCIÓN LOGIN USER REGISTRATION
|--------------------------------------------------------------------------
*/

add_filter(
    'user_registration_login_redirect',
    function ($redirect, $user) {

        if (
            is_wp_error($user)
            ||
            !($user instanceof WP_User)
        ) {
            return $redirect;
        }

        if (user_can($user, 'manage_options')) {
            return home_url('/administrador/');
        }

        return home_url('/panel/');
    },
    99,
    2
);
