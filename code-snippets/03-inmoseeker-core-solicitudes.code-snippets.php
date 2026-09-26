<?php

/**
 * 03 - INMOSEEKER CORE SOLICITUDES
 */
/**
 * ==========================================================
 * INMOSEEKER CORE
 * SOLICITUDES
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| Obtener solicitud
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_obtener_solicitud')) {

    function inmoseeker_obtener_solicitud($id) {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE id = %d
                LIMIT 1
                ",
                $id
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| Normalizar arrays
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_normalizar_array')) {

    function inmoseeker_normalizar_array($valor) {

        if (empty($valor)) {
            return [];
        }

        if (!is_array($valor)) {
            $valor = [$valor];
        }

        return array_values(
            array_filter(
                array_map(
                    'trim',
                    $valor
                )
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| Normalizar números
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_normalizar_numero')) {

    function inmoseeker_normalizar_numero($valor) {

        if (is_array($valor)) {
            $valor = reset($valor);
        }

        if ($valor === '' || $valor === null) {
            return 0;
        }

        $valor = str_replace(
            ',',
            '',
            (string) $valor
        );

        $valor = preg_replace(
            '/[^\d.\-]/',
            '',
            $valor
        );

        return is_numeric($valor)
            ? (float) $valor
            : 0;
    }
}


/*
|--------------------------------------------------------------------------
| Leer solicitud Fluent Forms
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_leer_solicitud')) {

    function inmoseeker_leer_solicitud($response) {

        if (is_string($response)) {
            $response = json_decode(
                $response,
                true
            );
        }

        if (!is_array($response)) {
            return [];
        }


        /*
        |--------------------------------------------------------------------------
        | COMPATIBILIDAD PRECIOS
        |--------------------------------------------------------------------------
        |
        | ANTIGUO:
        | dropdown_5 = precio mínimo
        | dropdown_4 = precio máximo
        |
        | NUEVO:
        | numeric_field_4 = precio mínimo
        | numeric_field_5 = precio máximo
        |
        */

        $precio_min_raw =
            $response['numeric_field_4']
            ?? $response['dropdown_5']
            ?? '';

        $precio_max_raw =
            $response['numeric_field_5']
            ?? $response['dropdown_4']
            ?? '';


        return [

            'operacion' =>
                trim(
                    (string) (
                        $response['dropdown']
                        ?? ''
                    )
                ),


            'tipo_propiedad' =>
                inmoseeker_normalizar_array(
                    $response['checkbox']
                    ?? []
                ),


            'ciudad' =>
                inmoseeker_normalizar_array(
                    $response['multi_select']
                    ?? []
                ),


            /*
             * Según la estructura actual
             * de Fluent Forms:
             *
             * input_text_2 = zona
             * input_text_1 = colonia
             */

            'zona' =>
                trim(
                    (string) (
                        $response['input_text_2']
                        ?? ''
                    )
                ),


            'colonia' =>
                trim(
                    (string) (
                        $response['input_text_1']
                        ?? ''
                    )
                ),


            'codigo_postal' =>
                trim(
                    (string) (
                        $response['numeric_field']
                        ?? ''
                    )
                ),


            'precio_min' =>
                inmoseeker_normalizar_numero(
                    $precio_min_raw
                ),


            'precio_max' =>
                inmoseeker_normalizar_numero(
                    $precio_max_raw
                ),


            'moneda' =>
                trim(
                    (string) (
                        $response['dropdown_1']
                        ?? ''
                    )
                ),


            'amueblado' =>
                inmoseeker_normalizar_array(
                    $response['checkbox_1']
                    ?? []
                ),


            'recamaras' =>
                inmoseeker_normalizar_array(
                    $response['checkbox_2']
                    ?? []
                ),


            'banos' =>
                inmoseeker_normalizar_array(
                    $response['checkbox_3']
                    ?? []
                ),


            'superficie_min' =>
                inmoseeker_normalizar_numero(
                    $response['numeric_field_2']
                    ?? ''
                ),


            'superficie_max' =>
                inmoseeker_normalizar_numero(
                    $response['numeric_field_3']
                    ?? ''
                ),


            'descripcion' =>
                trim(
                    (string) (
                        $response['description']
                        ?? ''
                    )
                )

        ];
    }
}


/*
|--------------------------------------------------------------------------
| Obtener solicitud lista para usar
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_solicitud')) {

    function inmoseeker_get_solicitud($id) {

        $registro =
            inmoseeker_obtener_solicitud(
                $id
            );

        if (!$registro) {
            return false;
        }

        $registro->datos =
            inmoseeker_leer_solicitud(
                $registro->response
            );

        return $registro;
    }
}


/*
|--------------------------------------------------------------------------
| Obtener definición del formulario Fluent Forms
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_formulario_solicitudes')) {

    function inmoseeker_get_formulario_solicitudes() {

        if (!function_exists('fluentFormApi')) {
            return false;
        }

        $form_api = fluentFormApi('forms');

        if (!$form_api) {
            return false;
        }

        return $form_api->find(
            INMOSEEKER_FORM_SOLICITUD
        );
    }
}


/*
|--------------------------------------------------------------------------
| Buscar un campo dentro de Fluent Forms
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_buscar_campo_fluent')) {

    function inmoseeker_buscar_campo_fluent(
        $campos,
        $nombre
    ) {

        if (!is_array($campos)) {
            return false;
        }


        foreach ($campos as $campo) {

            if (!is_array($campo)) {
                continue;
            }


            /*
             * Campo normal
             */

            $attributes =
                $campo['attributes']
                ?? [];


            if (
                isset($attributes['name'])
                &&
                $attributes['name'] === $nombre
            ) {

                return $campo;
            }


            /*
             * Contenedores / columnas
             */

            $children =
                $campo['fields']
                ??
                $campo['columns']
                ??
                $campo['children']
                ??
                [];


            if (is_array($children)) {

                /*
                 * Algunas estructuras contienen
                 * arrays dentro de arrays.
                 */

                foreach ($children as $child) {

                    if (
                        isset($child[0])
                        &&
                        is_array($child[0])
                    ) {

                        $resultado =
                            inmoseeker_buscar_campo_fluent(
                                $child,
                                $nombre
                            );

                    } else {

                        $resultado =
                            inmoseeker_buscar_campo_fluent(
                                [$child],
                                $nombre
                            );
                    }


                    if ($resultado) {
                        return $resultado;
                    }
                }
            }
        }


        return false;
    }
}


/*
|--------------------------------------------------------------------------
| Obtener opciones reales de un campo
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_opciones_fluent')) {

    function inmoseeker_get_opciones_fluent(
        $nombre
    ) {

        $form =
            inmoseeker_get_formulario_solicitudes();


        if (!$form) {
            return [];
        }


        $form_fields =
            $form->form_fields
            ?? [];


        if (is_string($form_fields)) {

            $form_fields =
                json_decode(
                    $form_fields,
                    true
                );
        }


        if (!is_array($form_fields)) {
            return [];
        }


        /*
         * Fluent puede envolver los campos
         * dentro de "fields".
         */

        $campos =
            $form_fields['fields']
            ?? $form_fields;


        $campo =
            inmoseeker_buscar_campo_fluent(
                $campos,
                $nombre
            );


        if (!$campo) {
            return [];
        }


        $settings =
            $campo['settings']
            ?? [];


        $opciones_raw =
            $settings['advanced_options']
            ??
            $settings['options']
            ??
            [];


        if (!is_array($opciones_raw)) {
            return [];
        }


        $opciones = [];


        foreach ($opciones_raw as $opcion) {

            if (!is_array($opcion)) {
                continue;
            }


            $valor =
                isset($opcion['value'])
                    ? (string) $opcion['value']
                    : '';


            $label =
                isset($opcion['label'])
                    ? (string) $opcion['label']
                    : $valor;


            if ($valor === '') {
                continue;
            }


            $opciones[$valor] =
                $label;
        }


        return $opciones;
    }
}
