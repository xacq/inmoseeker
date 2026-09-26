<?php

/**
 * 05 - INMOSEEKER CORE ADMIN
 */
/**
 * ==========================================================
 * INMOSEEKER CORE
 * ADMIN
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Verificar administrador
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_admin')) {

    function inmoseeker_admin() {

        if (
            !is_user_logged_in() ||
            !current_user_can('manage_options')
        ) {

            wp_die(
                'No tiene permisos para acceder.'
            );

        }

    }

}


/*
|--------------------------------------------------------------------------
| Mensaje OK
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_ok')) {

    function inmoseeker_ok($texto) {

        return sprintf(

            '<div class="inmoseeker-msg ok">%s</div>',

            esc_html($texto)

        );

    }

}


/*
|--------------------------------------------------------------------------
| Mensaje Error
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_error')) {

    function inmoseeker_error($texto) {

        return sprintf(

            '<div class="inmoseeker-msg error">%s</div>',

            esc_html($texto)

        );

    }

}


/*
|--------------------------------------------------------------------------
| Redirect
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_redirect')) {

    function inmoseeker_redirect($url,$param=[]){

        wp_safe_redirect(

            add_query_arg(
                $param,
                $url
            )

        );

        exit;

    }

}


/*
|--------------------------------------------------------------------------
| Obtener parámetro GET
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get')) {

    function inmoseeker_get(
        $key,
        $default=''
    ){

        return isset($_GET[$key])

            ? sanitize_text_field(
                wp_unslash($_GET[$key])
            )

            : $default;

    }

}


/*
|--------------------------------------------------------------------------
| Obtener parámetro POST
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_post')) {

    function inmoseeker_post(
        $key,
        $default=''
    ){

        return isset($_POST[$key])

            ? sanitize_text_field(
                wp_unslash($_POST[$key])
            )

            : $default;

    }

}


/*
|--------------------------------------------------------------------------
| Nonce
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_nonce')) {

    function inmoseeker_nonce($accion){

        wp_nonce_field(

            $accion,

            'inmoseeker_nonce'

        );

    }

}


/*
|--------------------------------------------------------------------------
| Verificar Nonce
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_check_nonce')) {

    function inmoseeker_check_nonce($accion){

        check_admin_referer(

            $accion,

            'inmoseeker_nonce'

        );

    }

}
