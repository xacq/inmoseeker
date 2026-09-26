<?php

/**
 * 03C - INMOSEEKER NUEVA SOLICITUD PENDIENTE
 */
/**
 * ==========================================================
 * INMOSEEKER
 * NUEVAS SOLICITUDES -> PENDIENTE DE REVISIÓN
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action(
    'fluentform/submission_inserted',
    'inmoseeker_nueva_solicitud_pendiente',
    20,
    3
);

function inmoseeker_nueva_solicitud_pendiente(
    $submission_id,
    $form_data,
    $form
) {

    /*
    |--------------------------------------------------------------------------
    | SOLO FORMULARIO DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    if (
        empty($form->id)
        ||
        (int) $form->id !== INMOSEEKER_FORM_SOLICITUD
    ) {
        return;
    }


    /*
    |--------------------------------------------------------------------------
    | FORZAR ESTADO UNREAD
    |--------------------------------------------------------------------------
    */

    global $wpdb;

    $wpdb->update(
        INMOSEEKER_TABLE_SOLICITUDES,
        [
            'status' => 'unread'
        ],
        [
            'id'      => (int) $submission_id,
            'form_id' => INMOSEEKER_FORM_SOLICITUD
        ],
        [
            '%s'
        ],
        [
            '%d',
            '%d'
        ]
    );
}
