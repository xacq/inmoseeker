<?php

/**
 * 01 - INMOSEEKER CORE CONFIG
 */
/**
 * ==========================================================
 * INMOSEEKER CORE
 * CONFIGURACIÓN GENERAL
 * Versión 1.0
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| VERSION
|--------------------------------------------------------------------------
*/

if (!defined('INMOSEEKER_VERSION')) {
    define('INMOSEEKER_VERSION', '1.0.0');
}

/*
|--------------------------------------------------------------------------
| TABLAS
|--------------------------------------------------------------------------
*/

global $wpdb;

if (!defined('INMOSEEKER_TABLE_SOLICITUDES')) {

    define(
        'INMOSEEKER_TABLE_SOLICITUDES',
        $wpdb->prefix . 'fluentform_submissions'
    );

}

if (!defined('INMOSEEKER_TABLE_OFERTAS')) {

    define(
        'INMOSEEKER_TABLE_OFERTAS',
        $wpdb->prefix . 'inmoseeker_ofertas'
    );

}

if (!defined('INMOSEEKER_TABLE_IMAGENES')) {

    define(
        'INMOSEEKER_TABLE_IMAGENES',
        $wpdb->prefix . 'inmoseeker_oferta_imagenes'
    );

}

/*
|--------------------------------------------------------------------------
| FORMULARIOS
|--------------------------------------------------------------------------
*/

if (!defined('INMOSEEKER_FORM_SOLICITUD')) {

    define(
        'INMOSEEKER_FORM_SOLICITUD',
        3
    );

}

/*
|--------------------------------------------------------------------------
| META USUARIO
|--------------------------------------------------------------------------
*/

if (!defined('INMOSEEKER_META_TELEFONO')) {

    define(
        'INMOSEEKER_META_TELEFONO',
        'user_registration_input_box_1788537044'
    );

}

/*
|--------------------------------------------------------------------------
| ESTADOS OFERTAS
|--------------------------------------------------------------------------
*/

if (!defined('INMOSEEKER_ESTADO_PENDIENTE')) {

    define(
        'INMOSEEKER_ESTADO_PENDIENTE',
        'pendiente'
    );

}

if (!defined('INMOSEEKER_ESTADO_CONTACTADO')) {

    define(
        'INMOSEEKER_ESTADO_CONTACTADO',
        'contactado'
    );

}

if (!defined('INMOSEEKER_ESTADO_SELECCIONADA')) {

    define(
        'INMOSEEKER_ESTADO_SELECCIONADA',
        'seleccionada'
    );

}

if (!defined('INMOSEEKER_ESTADO_DESCARTADA')) {

    define(
        'INMOSEEKER_ESTADO_DESCARTADA',
        'descartada'
    );

}
