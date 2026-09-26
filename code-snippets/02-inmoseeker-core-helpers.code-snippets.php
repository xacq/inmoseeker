<?php

/**
 * 02 - INMOSEEKER CORE HELPERS
 */
/**
 * ==========================================================
 * INMOSEEKER CORE
 * HELPERS
 * Versión 1.0
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| ¿Es administrador?
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_is_admin')) {

    function inmoseeker_is_admin() {

        return current_user_can('manage_options');

    }

}


/*
|--------------------------------------------------------------------------
| Obtener usuario completo
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_usuario')) {

    function inmoseeker_get_usuario($user_id) {

        $usuario = get_userdata($user_id);

        if (!$usuario) {
            return false;
        }

        return [

            'id'        => (int) $usuario->ID,

            'nombre'    => $usuario->display_name,

            'email'     => $usuario->user_email,

            'telefono'  => get_user_meta(
                $usuario->ID,
                INMOSEEKER_META_TELEFONO,
                true
            )

        ];

    }

}


/*
|--------------------------------------------------------------------------
| Nombre usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_nombre')) {

    function inmoseeker_get_nombre($user_id) {

        $usuario = inmoseeker_get_usuario($user_id);

        return $usuario
            ? $usuario['nombre']
            : '';

    }

}


/*
|--------------------------------------------------------------------------
| Email usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_email')) {

    function inmoseeker_get_email($user_id) {

        $usuario = inmoseeker_get_usuario($user_id);

        return $usuario
            ? $usuario['email']
            : '';

    }

}


/*
|--------------------------------------------------------------------------
| Teléfono usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_telefono')) {

    function inmoseeker_get_telefono($user_id) {

        $usuario = inmoseeker_get_usuario($user_id);

        return $usuario
            ? $usuario['telefono']
            : '';

    }

}


/*
|--------------------------------------------------------------------------
| Formatear precio
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_precio')) {

    function inmoseeker_precio(
        $precio,
        $moneda = ''
    ) {

        if ($precio === '') {
            return '';
        }

        return trim(
            $moneda . ' ' .
            number_format(
                (float) $precio,
                0,
                '.',
                ','
            )
        );

    }

}


/*
|--------------------------------------------------------------------------
| Texto estado oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_estado_texto')) {

    function inmoseeker_estado_texto($estado) {

        $estados = [

            INMOSEEKER_ESTADO_PENDIENTE =>
                'Pendiente',

            INMOSEEKER_ESTADO_CONTACTADO =>
                'Contactado',

            INMOSEEKER_ESTADO_SELECCIONADA =>
                'Seleccionada',

            INMOSEEKER_ESTADO_DESCARTADA =>
                'Descartada'

        ];

        return $estados[$estado]
            ?? ucfirst($estado);

    }

}


/*
|--------------------------------------------------------------------------
| Color estado
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_estado_color')) {

    function inmoseeker_estado_color($estado) {

        $colores = [

            INMOSEEKER_ESTADO_PENDIENTE =>
                '#F9423A',

            INMOSEEKER_ESTADO_CONTACTADO =>
                '#F5B300',

            INMOSEEKER_ESTADO_SELECCIONADA =>
                '#2E8B57',

            INMOSEEKER_ESTADO_DESCARTADA =>
                '#888888'

        ];

        return $colores[$estado]
            ?? '#666';

    }

}


/*
|--------------------------------------------------------------------------
| Badge HTML
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_badge_estado')) {

    function inmoseeker_badge_estado($estado) {

        $texto = inmoseeker_estado_texto($estado);

        $color = inmoseeker_estado_color($estado);

        return sprintf(

            '<span style="
                display:inline-block;
                padding:4px 10px;
                border-radius:4px;
                background:%s;
                color:#fff;
                font-size:12px;
                font-weight:600;
            ">%s</span>',

            esc_attr($color),

            esc_html($texto)

        );

    }

}


/*
|--------------------------------------------------------------------------
| Fecha amigable
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_fecha')) {

    function inmoseeker_fecha($fecha) {

        if (!$fecha) {
            return '';
        }

        return date_i18n(

            'd/m/Y H:i',

            strtotime($fecha)

        );

    }

}


/*
|--------------------------------------------------------------------------
| Valor seguro de un array
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_array')) {

    function inmoseeker_array(
        $array,
        $key,
        $default = ''
    ) {

        return isset($array[$key])
            ? $array[$key]
            : $default;

    }

}
