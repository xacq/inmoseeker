<?php

/**
 * 20 - INMOSEEKER EDITAR SOLICITUD
 */
/**
 * ==========================================================
 * INMOSEEKER
 * EDITAR MI SOLICITUD
 *
 * Shortcode:
 * [editar_mi_solicitud]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| HELPERS INTERNOS
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_edicion_valor_permitido')) {

    function inmoseeker_edicion_valor_permitido(
        $valor,
        $opciones
    ) {

        if ($valor === '') {
            return '';
        }

        return array_key_exists(
            $valor,
            $opciones
        )
            ? $valor
            : '';
    }
}


if (!function_exists('inmoseeker_edicion_valores_permitidos')) {

    function inmoseeker_edicion_valores_permitidos(
        $valores,
        $opciones
    ) {

        if (!is_array($valores)) {
            $valores = [$valores];
        }

        $resultado = [];

        foreach ($valores as $valor) {

            $valor =
                sanitize_text_field(
                    wp_unslash($valor)
                );

            if (
                $valor !== ''
                &&
                array_key_exists(
                    $valor,
                    $opciones
                )
            ) {

                $resultado[] = $valor;
            }
        }

        return array_values(
            array_unique($resultado)
        );
    }
}


/*
|--------------------------------------------------------------------------
| PROCESAR ACTUALIZACIÓN
|--------------------------------------------------------------------------
*/

/*add_action(
    'admin_post_inmoseeker_editar_solicitud',
    'inmoseeker_procesar_edicion_solicitud'
);*/

add_action(
    'wp_ajax_inmoseeker_editar_solicitud',
    'inmoseeker_procesar_edicion_solicitud'
);


if (
    !function_exists(
        'inmoseeker_procesar_edicion_solicitud'
    )
) {

    function inmoseeker_procesar_edicion_solicitud() {

        /*
        |--------------------------------------------------------------------------
        | LOGIN
        |--------------------------------------------------------------------------
        */

        if (!is_user_logged_in()) {
            wp_die('Debes iniciar sesión.');
        }


        /*
        |--------------------------------------------------------------------------
        | NONCE
        |--------------------------------------------------------------------------
        */

        check_admin_referer(
            'inmoseeker_editar_solicitud',
            'inmoseeker_nonce'
        );


        /*
        |--------------------------------------------------------------------------
        | ID
        |--------------------------------------------------------------------------
        */

        $solicitud_id =
            isset($_POST['solicitud_id'])
                ? absint($_POST['solicitud_id'])
                : 0;


        if (!$solicitud_id) {
            wp_die('Solicitud no válida.');
        }


        /*
        |--------------------------------------------------------------------------
        | SOLICITUD
        |--------------------------------------------------------------------------
        */

        if (
            !function_exists(
                'inmoseeker_service_get_solicitud'
            )
        ) {

            wp_die(
                'El servicio de solicitudes no está disponible.'
            );
        }


        $solicitud =
            inmoseeker_service_get_solicitud(
                $solicitud_id
            );


        if (!$solicitud) {
            wp_die('Solicitud no encontrada.');
        }


        /*
        |--------------------------------------------------------------------------
        | FORMULARIO
        |--------------------------------------------------------------------------
        */

        if (
            (int) $solicitud->form_id
            !==
            (int) INMOSEEKER_FORM_SOLICITUD
        ) {

            wp_die('Solicitud no válida.');
        }


        /*
        |--------------------------------------------------------------------------
        | PROPIETARIO
        |--------------------------------------------------------------------------
        */

        $usuario_id =
            get_current_user_id();


        if (
            (int) $solicitud->user_id
            !==
            (int) $usuario_id
        ) {

            wp_die(
                'No tienes permisos para editar esta solicitud.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | OPCIONES REALES FLUENT FORMS
        |--------------------------------------------------------------------------
        */

        $op_operacion =
            inmoseeker_get_opciones_fluent(
                'dropdown'
            );

        $op_tipos =
            inmoseeker_get_opciones_fluent(
                'checkbox'
            );

        $op_ciudades =
            inmoseeker_get_opciones_fluent(
                'multi_select'
            );

        $op_moneda =
            inmoseeker_get_opciones_fluent(
                'dropdown_1'
            );

        $op_amueblado =
            inmoseeker_get_opciones_fluent(
                'checkbox_1'
            );

        $op_recamaras =
            inmoseeker_get_opciones_fluent(
                'checkbox_2'
            );

        $op_banos =
            inmoseeker_get_opciones_fluent(
                'checkbox_3'
            );


        /*
        |--------------------------------------------------------------------------
        | RESPONSE ORIGINAL
        |--------------------------------------------------------------------------
        */

        $response =
            json_decode(
                $solicitud->response,
                true
            );


        if (!is_array($response)) {
            $response = [];
        }


        /*
        |--------------------------------------------------------------------------
        | OPERACIÓN
        |--------------------------------------------------------------------------
        */

        $operacion =
            isset($_POST['operacion'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['operacion']
                    )
                )
                : '';


        $operacion =
            inmoseeker_edicion_valor_permitido(
                $operacion,
                $op_operacion
            );


        /*
        |--------------------------------------------------------------------------
        | TIPO DE PROPIEDAD - MÚLTIPLE
        |--------------------------------------------------------------------------
        */

        $tipo_propiedad =
            isset($_POST['tipo_propiedad'])
                ? inmoseeker_edicion_valores_permitidos(
                    (array) $_POST['tipo_propiedad'],
                    $op_tipos
                )
                : [];


        /*
        |--------------------------------------------------------------------------
        | CIUDAD - MÚLTIPLE
        |--------------------------------------------------------------------------
        */

        $ciudad =
            isset($_POST['ciudad'])
                ? inmoseeker_edicion_valores_permitidos(
                    (array) $_POST['ciudad'],
                    $op_ciudades
                )
                : [];


        /*
        |--------------------------------------------------------------------------
        | CAMPOS TEXTO
        |--------------------------------------------------------------------------
        */

        $zona =
            isset($_POST['zona'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['zona']
                    )
                )
                : '';


        $colonia =
            isset($_POST['colonia'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['colonia']
                    )
                )
                : '';


        $codigo_postal =
            isset($_POST['codigo_postal'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['codigo_postal']
                    )
                )
                : '';


        /*
        |--------------------------------------------------------------------------
        | PRECIOS
        |--------------------------------------------------------------------------
        */

        $precio_min =
            isset($_POST['precio_min'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['precio_min']
                    )
                )
                : '';


        $precio_max =
            isset($_POST['precio_max'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['precio_max']
                    )
                )
                : '';


        /*
        |--------------------------------------------------------------------------
        | MONEDA
        |--------------------------------------------------------------------------
        */

        $moneda =
            isset($_POST['moneda'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['moneda']
                    )
                )
                : '';


        $moneda =
            inmoseeker_edicion_valor_permitido(
                $moneda,
                $op_moneda
            );


        /*
        |--------------------------------------------------------------------------
        | AMUEBLADO - SOLO UNA OPCIÓN
        |--------------------------------------------------------------------------
        */

        $amueblado_valor =
            isset($_POST['amueblado'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['amueblado']
                    )
                )
                : '';


        $amueblado_valor =
            inmoseeker_edicion_valor_permitido(
                $amueblado_valor,
                $op_amueblado
            );


        $amueblado =
            $amueblado_valor !== ''
                ? [$amueblado_valor]
                : [];


        /*
        |--------------------------------------------------------------------------
        | RECÁMARAS - SOLO UNA OPCIÓN
        |--------------------------------------------------------------------------
        */

        $recamaras_valor =
            isset($_POST['recamaras'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['recamaras']
                    )
                )
                : '';


        $recamaras_valor =
            inmoseeker_edicion_valor_permitido(
                $recamaras_valor,
                $op_recamaras
            );


        $recamaras =
            $recamaras_valor !== ''
                ? [$recamaras_valor]
                : [];


        /*
        |--------------------------------------------------------------------------
        | BAÑOS - SOLO UNA OPCIÓN
        |--------------------------------------------------------------------------
        */

        $banos_valor =
            isset($_POST['banos'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['banos']
                    )
                )
                : '';


        $banos_valor =
            inmoseeker_edicion_valor_permitido(
                $banos_valor,
                $op_banos
            );


        $banos =
            $banos_valor !== ''
                ? [$banos_valor]
                : [];


        /*
        |--------------------------------------------------------------------------
        | SUPERFICIE
        |--------------------------------------------------------------------------
        */

        $superficie_min =
            isset($_POST['superficie_min'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['superficie_min']
                    )
                )
                : '';


        $superficie_max =
            isset($_POST['superficie_max'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_POST['superficie_max']
                    )
                )
                : '';


        /*
        |--------------------------------------------------------------------------
        | DESCRIPCIÓN
        |--------------------------------------------------------------------------
        */

        $descripcion =
            isset($_POST['descripcion'])
                ? sanitize_textarea_field(
                    wp_unslash(
                        $_POST['descripcion']
                    )
                )
                : '';


        /*
        |--------------------------------------------------------------------------
        | ACTUALIZAR RESPONSE FLUENT
        |--------------------------------------------------------------------------
        */

        $response['dropdown'] =
            $operacion;

        $response['checkbox'] =
            $tipo_propiedad;

        $response['multi_select'] =
            $ciudad;

        $response['input_text_2'] =
            $zona;

        $response['input_text_1'] =
            $colonia;

        $response['numeric_field'] =
            $codigo_postal;

        $response['numeric_field_4'] =
            $precio_min;

        $response['numeric_field_5'] =
            $precio_max;

        $response['dropdown_1'] =
            $moneda;

        $response['checkbox_1'] =
            $amueblado;

        $response['checkbox_2'] =
            $recamaras;

        $response['checkbox_3'] =
            $banos;

        $response['numeric_field_2'] =
            $superficie_min;

        $response['numeric_field_3'] =
            $superficie_max;

        $response['description'] =
            $descripcion;


        /*
        |--------------------------------------------------------------------------
        | GUARDAR
        |--------------------------------------------------------------------------
        |
        | Cualquier modificación devuelve la solicitud
        | a revisión administrativa.
        |
        */

        global $wpdb;


        $actualizado =
            $wpdb->update(
                INMOSEEKER_TABLE_SOLICITUDES,
                [
                    'response' =>
                        wp_json_encode(
                            $response
                        ),

                    'status' =>
                        'unread',

                    'updated_at' =>
                        current_time('mysql')
                ],
                [
                    'id' =>
                        $solicitud_id,

                    'user_id' =>
                        $usuario_id,

                    'form_id' =>
                        INMOSEEKER_FORM_SOLICITUD
                ],
                [
                    '%s',
                    '%s',
                    '%s'
                ],
                [
                    '%d',
                    '%d',
                    '%d'
                ]
            );


			/*
			|--------------------------------------------------------------------------
			| REDIRECCIÓN
			|--------------------------------------------------------------------------
			*/

			$redirect_url = add_query_arg(
				[
					'id'         => $solicitud_id,
					'actualizada' => $actualizado !== false ? '1' : '0',
				],
				home_url('/panel/mi-solicitud/')
			);

			/*wp_die(esc_html($redirect_url));*/
		
			wp_safe_redirect($redirect_url);
			exit;

			/*
			|--------------------------------------------------------------------------
			| REDIRECCIÓN
			|--------------------------------------------------------------------------
			*/

			$redirect_url = add_query_arg(
				[
					'id'          => $solicitud_id,
					'actualizada' => $actualizado !== false ? '1' : '0',
				],
				home_url('/panel/mi-solicitud/')
			);

			wp_safe_redirect($redirect_url);
		exit;
    }
}


/*
|--------------------------------------------------------------------------
| SHORTCODE
|--------------------------------------------------------------------------
*/

add_shortcode(
    'editar_mi_solicitud',
    function () {

        /*
        |--------------------------------------------------------------------------
        | LOGIN
        |--------------------------------------------------------------------------
        */

        if (!is_user_logged_in()) {
            return '<p>Debes iniciar sesión.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | ID
        |--------------------------------------------------------------------------
        */

        $solicitud_id =
            isset($_GET['id'])
                ? absint($_GET['id'])
                : 0;


        if (!$solicitud_id) {
            return '<p>Solicitud no válida.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | SOLICITUD
        |--------------------------------------------------------------------------
        */

        if (
            !function_exists(
                'inmoseeker_service_get_solicitud'
            )
        ) {

            return '<p>No fue posible cargar el sistema de solicitudes.</p>';
        }


        $solicitud =
            inmoseeker_service_get_solicitud(
                $solicitud_id
            );


        if (!$solicitud) {
            return '<p>Solicitud no encontrada.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | PROPIETARIO
        |--------------------------------------------------------------------------
        */

        if (
            (int) $solicitud->user_id
            !==
            (int) get_current_user_id()
        ) {

            return '<p>No tienes acceso a esta solicitud.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | DATOS
        |--------------------------------------------------------------------------
        */

        $datos =
            $solicitud->datos ?? [];


        if (!$datos) {
            return '<p>No se pudieron cargar los datos.</p>';
        }


        $operacion =
            $datos['operacion']
            ?? '';

        $tipos =
            $datos['tipo_propiedad']
            ?? [];

        $ciudades =
            $datos['ciudad']
            ?? [];

        $zona =
            $datos['zona']
            ?? '';

        $colonia =
            $datos['colonia']
            ?? '';

        $codigo_postal =
            $datos['codigo_postal']
            ?? '';

        $precio_min =
            $datos['precio_min']
            ?? '';

        $precio_max =
            $datos['precio_max']
            ?? '';

        $moneda =
            $datos['moneda']
            ?? '';

        $amueblado =
            $datos['amueblado']
            ?? [];

        $recamaras =
            $datos['recamaras']
            ?? [];

        $banos =
            $datos['banos']
            ?? [];

        $superficie_min =
            $datos['superficie_min']
            ?? '';

        $superficie_max =
            $datos['superficie_max']
            ?? '';

        $descripcion =
            $datos['descripcion']
            ?? '';


        /*
        |--------------------------------------------------------------------------
        | OPCIONES FLUENT FORMS
        |--------------------------------------------------------------------------
        */

        $op_operacion =
            inmoseeker_get_opciones_fluent(
                'dropdown'
            );

        $op_tipos =
            inmoseeker_get_opciones_fluent(
                'checkbox'
            );

        $op_ciudades =
            inmoseeker_get_opciones_fluent(
                'multi_select'
            );

        $op_moneda =
            inmoseeker_get_opciones_fluent(
                'dropdown_1'
            );

        $op_amueblado =
            inmoseeker_get_opciones_fluent(
                'checkbox_1'
            );

        $op_recamaras =
            inmoseeker_get_opciones_fluent(
                'checkbox_2'
            );

        $op_banos =
            inmoseeker_get_opciones_fluent(
                'checkbox_3'
            );


        ob_start();

        ?>

        <div class="inmoseeker-editar-solicitud">


            <h2>

                Editar solicitud
                #<?php echo esc_html(
                    $solicitud_id
                ); ?>

            </h2>


            <div class="editar-aviso">

                Al guardar los cambios, la solicitud volverá
                a revisión administrativa antes de publicarse
                nuevamente.

            </div>


			<form
				method="post"
				action="<?php echo esc_url(
					admin_url('admin-ajax.php')
				); ?>"
			>

				<input
					type="hidden"
					name="action"
					value="inmoseeker_editar_solicitud"
				>

				<input
					type="hidden"
					name="solicitud_id"
					value="<?php echo esc_attr(
						$solicitud_id
					); ?>"
				>

				<?php
				wp_nonce_field(
					'inmoseeker_editar_solicitud',
					'inmoseeker_nonce'
				);
				?>


                <div class="editar-grid">


                    <!-- OPERACIÓN -->

                    <div>

                        <label>
                            Operación
                        </label>


                        <select
                            name="operacion"
                            required
                        >

                            <?php foreach (
                                $op_operacion
                                as $valor => $label
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $valor
                                        );
                                    ?>"
                                    <?php selected(
                                        $operacion,
                                        $valor
                                    ); ?>
                                >

                                    <?php echo esc_html(
                                        $label
                                    ); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- TIPO DE INMUEBLE -->

                    <div>

                        <label>
                            Tipo de inmueble
                        </label>


                        <div class="editar-opciones">

                            <?php foreach (
                                $op_tipos
                                as $valor => $label
                            ) : ?>

                                <label class="editar-check">

                                    <input
                                        type="checkbox"
                                        name="tipo_propiedad[]"
                                        value="<?php
                                            echo esc_attr(
                                                $valor
                                            );
                                        ?>"
                                        <?php checked(
                                            in_array(
                                                $valor,
                                                $tipos,
                                                true
                                            )
                                        ); ?>
                                    >

                                    <span>
                                        <?php echo esc_html(
                                            $label
                                        ); ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>


                    <!-- CIUDAD -->

                    <div>

                        <label>
                            Ciudad
                        </label>


                        <select
                            name="ciudad[]"
                            multiple
                            size="6"
                            required
                        >

                            <?php foreach (
                                $op_ciudades
                                as $valor => $label
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $valor
                                        );
                                    ?>"
                                    <?php selected(
                                        in_array(
                                            $valor,
                                            $ciudades,
                                            true
                                        )
                                    ); ?>
                                >

                                    <?php echo esc_html(
                                        $label
                                    ); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- ZONA -->

                    <div>

                        <label>
                            Zona
                        </label>

                        <input
                            type="text"
                            name="zona"
                            value="<?php echo esc_attr(
                                $zona
                            ); ?>"
                        >

                    </div>


                    <!-- COLONIA -->

                    <div>

                        <label>
                            Colonia
                        </label>

                        <input
                            type="text"
                            name="colonia"
                            value="<?php echo esc_attr(
                                $colonia
                            ); ?>"
                        >

                    </div>


                    <!-- CÓDIGO POSTAL -->

                    <div>

                        <label>
                            Código postal
                        </label>

                        <input
                            type="text"
                            name="codigo_postal"
                            value="<?php echo esc_attr(
                                $codigo_postal
                            ); ?>"
                        >

                    </div>


                    <!-- PRECIO MÍNIMO -->

                    <div>

                        <label>
                            Precio mínimo
                        </label>

                        <input
                            type="number"
                            name="precio_min"
                            min="0"
                            value="<?php echo esc_attr(
                                $precio_min
                            ); ?>"
                        >

                    </div>


                    <!-- PRECIO MÁXIMO -->

                    <div>

                        <label>
                            Precio máximo
                        </label>

                        <input
                            type="number"
                            name="precio_max"
                            min="0"
                            value="<?php echo esc_attr(
                                $precio_max
                            ); ?>"
                        >

                    </div>


                    <!-- MONEDA -->

                    <div>

                        <label>
                            Moneda
                        </label>


                        <select
                            name="moneda"
                            required
                        >

                            <?php foreach (
                                $op_moneda
                                as $valor => $label
                            ) : ?>

                                <option
                                    value="<?php
                                        echo esc_attr(
                                            $valor
                                        );
                                    ?>"
                                    <?php selected(
                                        $moneda,
                                        $valor
                                    ); ?>
                                >

                                    <?php echo esc_html(
                                        $label
                                    ); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- AMUEBLADO -->

                    <div>

                        <label>
                            Amueblado
                        </label>


                        <div class="editar-opciones">

                            <?php foreach (
                                $op_amueblado
                                as $valor => $label
                            ) : ?>

                                <label class="editar-radio">

                                    <input
                                        type="radio"
                                        name="amueblado"
                                        value="<?php
                                            echo esc_attr(
                                                $valor
                                            );
                                        ?>"
                                        <?php checked(
                                            in_array(
                                                $valor,
                                                $amueblado,
                                                true
                                            )
                                        ); ?>
                                        required
                                    >

                                    <span>
                                        <?php echo esc_html(
                                            $label
                                        ); ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>


                    <!-- RECÁMARAS -->

                    <div>

                        <label>
                            Recámaras
                        </label>


                        <div class="editar-opciones">

                            <?php foreach (
                                $op_recamaras
                                as $valor => $label
                            ) : ?>

                                <label class="editar-radio">

                                    <input
                                        type="radio"
                                        name="recamaras"
                                        value="<?php
                                            echo esc_attr(
                                                $valor
                                            );
                                        ?>"
                                        <?php checked(
                                            in_array(
                                                $valor,
                                                $recamaras,
                                                true
                                            )
                                        ); ?>
                                        required
                                    >

                                    <span>
                                        <?php echo esc_html(
                                            $label
                                        ); ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>


                    <!-- BAÑOS -->

                    <div>

                        <label>
                            Baños
                        </label>


                        <div class="editar-opciones">

                            <?php foreach (
                                $op_banos
                                as $valor => $label
                            ) : ?>

                                <label class="editar-radio">

                                    <input
                                        type="radio"
                                        name="banos"
                                        value="<?php
                                            echo esc_attr(
                                                $valor
                                            );
                                        ?>"
                                        <?php checked(
                                            in_array(
                                                $valor,
                                                $banos,
                                                true
                                            )
                                        ); ?>
                                        required
                                    >

                                    <span>
                                        <?php echo esc_html(
                                            $label
                                        ); ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>


                    <!-- SUPERFICIE MÍNIMA -->

                    <div>

                        <label>
                            Superficie mínima
                        </label>

                        <input
                            type="number"
                            name="superficie_min"
                            min="0"
                            value="<?php echo esc_attr(
                                $superficie_min
                            ); ?>"
                        >

                    </div>


                    <!-- SUPERFICIE MÁXIMA -->

                    <div>

                        <label>
                            Superficie máxima
                        </label>

                        <input
                            type="number"
                            name="superficie_max"
                            min="0"
                            value="<?php echo esc_attr(
                                $superficie_max
                            ); ?>"
                        >

                    </div>


                    <!-- INFORMACIÓN ADICIONAL -->

                    <div class="full">

                        <label>
                            Información adicional
                        </label>

                        <textarea
                            name="descripcion"
                            rows="5"
                        ><?php echo esc_textarea(
                            $descripcion
                        ); ?></textarea>

                    </div>


                </div>


                <div class="editar-acciones">


                    <a
                        href="<?php echo esc_url(
                            add_query_arg(
                                'id',
                                $solicitud_id,
                                site_url(
                                    '/panel/mi-solicitud/'
                                )
                            )
                        ); ?>"
                        class="btn-cancelar"
                    >
                        Cancelar
                    </a>


                    <button
                        type="submit"
                        class="btn-guardar"
                    >
                        Guardar cambios
                    </button>


                </div>


            </form>

        </div>


        <style>

        .inmoseeker-editar-solicitud {

            max-width: 1000px;

            margin: 30px auto;

            padding: 25px;

            background: #fff;

            border: 1px solid #e5e5e5;

            border-radius: 10px;

            box-sizing: border-box;
        }


        .inmoseeker-editar-solicitud h2 {

            margin-top: 0;

            color: #12284C;
        }


        .editar-aviso {

            margin-bottom: 22px;

            padding: 12px 15px;

            background: #fff4d6;

            color: #7a5a00;

            border-radius: 6px;
        }


        .editar-grid {

            display: grid;

            grid-template-columns:
                repeat(
                    2,
                    minmax(0,1fr)
                );

            gap: 20px 24px;
        }


        .editar-grid .full {

            grid-column:
                1 / -1;
        }


        .editar-grid > div > label {

            display: block;

            margin-bottom: 7px;

            color: #12284C;

            font-weight: 600;
        }


        .editar-grid input[type="text"],
        .editar-grid input[type="number"],
        .editar-grid textarea,
        .editar-grid select {

            width: 100%;

            box-sizing: border-box;

            padding: 10px 12px;

            border: 1px solid #ddd;

            border-radius: 5px;

            background: #fff;

            color: #12284C;
        }


        .editar-grid select:not([multiple]) {

            min-height: 45px;
        }


        .editar-grid select[multiple] {

            min-height: 150px;
        }


        .editar-opciones {

            display: flex;

            flex-wrap: wrap;

            gap: 8px;
        }


        .editar-check,
        .editar-radio {

            display: inline-flex !important;

            align-items: center;

            gap: 6px;

            margin: 0 !important;

            padding: 8px 11px;

            border: 1px solid #ddd;

            border-radius: 5px;

            background: #f8f9fa;

            color: #12284C;

            cursor: pointer;

            font-weight: 400 !important;
        }


        .editar-check:hover,
        .editar-radio:hover {

            border-color: #12284C;
        }


        .editar-check input,
        .editar-radio input {

            width: auto !important;

            margin: 0 !important;

            padding: 0;
        }


        .editar-acciones {

            display: flex;

            justify-content: flex-end;

            flex-wrap: wrap;

            gap: 10px;

            margin-top: 28px;
        }


        .btn-cancelar,
        .btn-guardar {

            padding: 11px 18px;

            border-radius: 6px;

            font-weight: 700;

            text-decoration: none;

            font-size: 14px;
        }


        .btn-cancelar {

            background: #eee;

            color: #12284C;
        }


        .btn-guardar {

            border: none;

            background: #12284C;

            color: #fff;

            cursor: pointer;
        }


        .btn-guardar:hover {

            background: #F9423A;
        }


        @media (max-width:700px) {

            .inmoseeker-editar-solicitud {

                padding: 18px;
            }


            .editar-grid {

                grid-template-columns:
                    1fr;
            }


            .editar-grid .full {

                grid-column: auto;
            }


            .editar-acciones {

                flex-direction: column-reverse;
            }


            .btn-cancelar,
            .btn-guardar {

                width: 100%;

                box-sizing: border-box;

                text-align: center;
            }
        }

        </style>

        <?php

        return ob_get_clean();
    }
);
