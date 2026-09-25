<?php

/**
 * Codigo que permite al administrador aprovar una solicitud luego de revisarla
 */
add_shortcode('revisar_solicitudes', function () {

    // ---------------------------------------------------------
    // SEGURIDAD
    // ---------------------------------------------------------

    if (!is_user_logged_in()) {
        return '<div class="inmoseeker-admin-msg">
                    Debes iniciar sesión para acceder a esta página.
                </div>';
    }

    if (!current_user_can('manage_options')) {
        return '<div class="inmoseeker-admin-msg">
                    No tienes permisos para acceder a esta página.
                </div>';
    }


    global $wpdb;

    // ---------------------------------------------------------
    // CONFIGURACIÓN
    // ---------------------------------------------------------

    $form_id = 3;

    $tabla = $wpdb->prefix . 'fluentform_submissions';


    // ---------------------------------------------------------
    // CAMBIAR SOLICITUD A "READ"
    // ---------------------------------------------------------

    if (
        isset($_POST['inmoseeker_marcar_leida']) &&
        isset($_POST['solicitud_id'])
    ) {

        // Verificación de seguridad
        if (
            !isset($_POST['inmoseeker_nonce']) ||
            !wp_verify_nonce(
                $_POST['inmoseeker_nonce'],
                'inmoseeker_marcar_leida'
            )
        ) {
            return '<div class="inmoseeker-admin-msg error">
                        Error de seguridad. Intenta nuevamente.
                    </div>';
        }

        $solicitud_id = absint($_POST['solicitud_id']);

        if ($solicitud_id > 0) {

            $actualizado = $wpdb->update(
                $tabla,
                array(
                    'status' => 'read'
                ),
                array(
                    'id'      => $solicitud_id,
                    'form_id' => $form_id,
                    'status'  => 'unread'
                ),
                array('%s'),
                array('%d', '%d', '%s')
            );

            if ($actualizado !== false) {

                // Redirección para evitar reenvío del formulario
				$url_actual = get_permalink();

				$url_actual = add_query_arg(
					'solicitud_aprobada',
					'1',
					$url_actual
				);

				wp_safe_redirect($url_actual);
				exit;
            }
        }
    }


    // ---------------------------------------------------------
    // MENSAJE DE CONFIRMACIÓN
    // ---------------------------------------------------------

	$mensaje = '';

	if (
		isset($_GET['solicitud_aprobada']) &&
		$_GET['solicitud_aprobada'] === '1'
	) {
		$mensaje = '
				<div class="inmoseeker-admin-msg success">
					<strong>Solicitud aprobada correctamente.</strong>
					La solicitud ahora está disponible en el listado de solicitudes.
				</div>
			';
	}


    // ---------------------------------------------------------
    // OBTENER SOLICITUDES NO LEÍDAS
    // ---------------------------------------------------------

    $solicitudes = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT id, response, created_at
            FROM {$tabla}
            WHERE form_id = %d
            AND status = 'unread'
            ORDER BY created_at DESC
            ",
            $form_id
        )
    );


    // ---------------------------------------------------------
    // SI NO HAY SOLICITUDES
    // ---------------------------------------------------------

    if (!$solicitudes) {

        return '
            <div class="inmoseeker-revision">
                ' . $mensaje . '

                <div class="inmoseeker-empty">
                    <strong>No hay solicitudes pendientes de revisión.</strong>
                    <span>Todas las solicitudes han sido revisadas.</span>
                </div>
            </div>
        ';
    }


    // ---------------------------------------------------------
    // PROCESAR DATOS
    // ---------------------------------------------------------

    $registros = array();

    foreach ($solicitudes as $solicitud) {

        $datos = json_decode($solicitud->response, true);

        if (!is_array($datos)) {
            continue;
        }


        // ---------------------------------------------
        // CAMPOS DE FLUENT FORMS
        // ---------------------------------------------

        $operacion = isset($datos['dropdown'])
            ? $datos['dropdown']
            : '';

        $tipos = isset($datos['checkbox'])
            ? $datos['checkbox']
            : array();

        $ciudades = isset($datos['multi_select'])
            ? $datos['multi_select']
            : array();

        $zona = isset($datos['input_text_2'])
            ? $datos['input_text_2']
            : '';

        $colonia = isset($datos['input_text_1'])
            ? $datos['input_text_1']
            : '';

        $codigo_postal = isset($datos['numeric_field'])
            ? $datos['numeric_field']
            : '';

        $precio_min = isset($datos['dropdown_5'])
            ? $datos['dropdown_5']
            : '';

        $moneda = isset($datos['dropdown_1'])
            ? $datos['dropdown_1']
            : '';

        $precio_max = isset($datos['dropdown_4'])
            ? $datos['dropdown_4']
            : '';

        $amueblado = isset($datos['checkbox_1'])
            ? $datos['checkbox_1']
            : array();

        $recamaras = isset($datos['checkbox_2'])
            ? $datos['checkbox_2']
            : array();

        $banos = isset($datos['checkbox_3'])
            ? $datos['checkbox_3']
            : array();

        $sup_min = isset($datos['numeric_field_2'])
            ? $datos['numeric_field_2']
            : '';

        $sup_max = isset($datos['numeric_field_3'])
            ? $datos['numeric_field_3']
            : '';

        $mas_informacion = isset($datos['description'])
            ? $datos['description']
            : '';


        // ---------------------------------------------
        // GUARDAR REGISTRO
        // ---------------------------------------------

        $registros[] = array(

            'id'              => $solicitud->id,
            'operacion'       => $operacion,
            'tipos'           => $tipos,
            'ciudades'        => $ciudades,
            'zona'             => $zona,
            'colonia'          => $colonia,
            'codigo_postal'   => $codigo_postal,
            'precio_min'      => $precio_min,
            'precio_max'      => $precio_max,
            'moneda'          => $moneda,
            'amueblado'       => $amueblado,
            'recamaras'       => $recamaras,
            'banos'           => $banos,
            'sup_min'         => $sup_min,
            'sup_max'         => $sup_max,
            'mas_informacion' => $mas_informacion,
            'created_at'      => $solicitud->created_at
        );
    }


    // ---------------------------------------------------------
    // HTML
    // ---------------------------------------------------------

    ob_start();

    ?>

    <div class="inmoseeker-revision">

        <?php echo $mensaje; ?>

        <div class="inmoseeker-revision-header">

            <div>
                <h2>Revisar solicitudes</h2>

                <p>
                    Solicitudes pendientes de revisión:
                    <strong><?php echo count($registros); ?></strong>
                </p>
            </div>

        </div>


        <div class="inmoseeker-revision-list">

            <?php foreach ($registros as $registro): ?>

                <div class="inmoseeker-revision-card">

                    <div class="inmoseeker-card-header">

                        <div>

                            <span class="inmoseeker-status">
                                PENDIENTE
                            </span>

                            <span class="inmoseeker-id">
                                Solicitud #<?php
                                    echo esc_html($registro['id']);
                                ?>
                            </span>

                        </div>

                        <span class="inmoseeker-date">

                            <?php
                            echo esc_html(
                                date_i18n(
                                    'd/m/Y H:i',
                                    strtotime(
                                        $registro['created_at']
                                    )
                                )
                            );
                            ?>

                        </span>

                    </div>


                    <div class="inmoseeker-card-body">

                        <div class="inmoseeker-detail">

                            <strong>Operación</strong>

                            <span>
                                <?php
                                echo esc_html(
                                    is_array($registro['operacion'])
                                        ? implode(', ', $registro['operacion'])
                                        : $registro['operacion']
                                );
                                ?>
                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Tipo de inmueble</strong>

                            <span>

                                <?php
                                echo esc_html(
                                    is_array($registro['tipos'])
                                        ? implode(', ', $registro['tipos'])
                                        : $registro['tipos']
                                );
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Ciudad</strong>

                            <span>

                                <?php
                                echo esc_html(
                                    is_array($registro['ciudades'])
                                        ? implode(', ', $registro['ciudades'])
                                        : $registro['ciudades']
                                );
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Zona / Residencial</strong>

                            <span>
                                <?php
                                echo esc_html(
                                    $registro['zona']
                                );
                                ?>
                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Colonia</strong>

                            <span>
                                <?php
                                echo esc_html(
                                    $registro['colonia']
                                );
                                ?>
                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Código postal</strong>

                            <span>
                                <?php
                                echo esc_html(
                                    $registro['codigo_postal']
                                );
                                ?>
                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Presupuesto</strong>

                            <span>

                                <?php
                                $precio = '';

                                if ($registro['precio_min'] !== '') {
                                    $precio .=
                                        $registro['precio_min'];
                                }

                                if (
                                    $registro['precio_max'] !== ''
                                ) {

                                    $precio .=
                                        ' - ' .
                                        $registro['precio_max'];
                                }

                                if ($registro['moneda'] !== '') {

                                    $precio .=
                                        ' ' .
                                        $registro['moneda'];
                                }

                                echo esc_html($precio);
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Recámaras</strong>

                            <span>

                                <?php
                                echo esc_html(
                                    is_array($registro['recamaras'])
                                        ? implode(', ', $registro['recamaras'])
                                        : $registro['recamaras']
                                );
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Baños</strong>

                            <span>

                                <?php
                                echo esc_html(
                                    is_array($registro['banos'])
                                        ? implode(', ', $registro['banos'])
                                        : $registro['banos']
                                );
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Amueblado</strong>

                            <span>

                                <?php
                                echo esc_html(
                                    is_array($registro['amueblado'])
                                        ? implode(', ', $registro['amueblado'])
                                        : $registro['amueblado']
                                );
                                ?>

                            </span>

                        </div>


                        <div class="inmoseeker-detail">

                            <strong>Superficie</strong>

                            <span>

                                <?php

                                $superficie = '';

                                if ($registro['sup_min'] !== '') {
                                    $superficie .=
                                        $registro['sup_min'];
                                }

                                if ($registro['sup_max'] !== '') {

                                    $superficie .=
                                        ' - ' .
                                        $registro['sup_max'];
                                }

                                echo esc_html($superficie);

                                ?>

                            </span>

                        </div>


                        <?php if (
                            !empty($registro['mas_informacion'])
                        ): ?>

                            <div class="inmoseeker-detail full">

                                <strong>
                                    Información adicional
                                </strong>

                                <span>
                                    <?php
                                    echo nl2br(
                                        esc_html(
                                            $registro['mas_informacion']
                                        )
                                    );
                                    ?>
                                </span>

                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="inmoseeker-card-footer">

                        <form
                            method="post"
                            class="inmoseeker-read-form"
                        >

                            <?php
                            wp_nonce_field(
                                'inmoseeker_marcar_leida',
                                'inmoseeker_nonce'
                            );
                            ?>

                            <input
                                type="hidden"
                                name="solicitud_id"
                                value="<?php
                                    echo esc_attr(
                                        $registro['id']
                                    );
                                ?>"
                            >

                            <button
                                type="submit"
                                name="inmoseeker_marcar_leida"
                                value="1"
                                class="inmoseeker-read-button"
                            >
                               Aprobar solicitud
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>


    <style>

        .inmoseeker-revision {
            max-width: 1100px;
            margin: 30px auto;
            font-family: inherit;
        }

        .inmoseeker-revision-header {
            margin-bottom: 25px;
        }

        .inmoseeker-revision-header h2 {
            margin: 0 0 6px;
            color: #12284C;
            font-size: 30px;
        }

        .inmoseeker-revision-header p {
            margin: 0;
            color: #666;
        }

        .inmoseeker-revision-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .inmoseeker-revision-card {
            background: #fff;
            border: 1px solid #ddd;
            border-left: 5px solid #F9423A;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .inmoseeker-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 18px 22px;
            background: #f8f9fb;
            border-bottom: 1px solid #e5e5e5;
        }

        .inmoseeker-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            background: #F9423A;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            margin-right: 8px;
        }

        .inmoseeker-id {
            color: #12284C;
            font-weight: 700;
        }

        .inmoseeker-date {
            color: #777;
            font-size: 14px;
        }

        .inmoseeker-card-body {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0;
        }

        .inmoseeker-detail {
            padding: 15px 22px;
            border-bottom: 1px solid #eee;
        }

        .inmoseeker-detail.full {
            grid-column: 1 / -1;
        }

        .inmoseeker-detail strong {
            display: block;
            color: #12284C;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .inmoseeker-detail span {
            color: #333;
            font-size: 15px;
        }

        .inmoseeker-card-footer {
            display: flex;
            justify-content: flex-end;
            padding: 18px 22px;
            background: #fafafa;
        }

        .inmoseeker-read-button {
            border: none;
            border-radius: 6px;
            background: #12284C;
            color: #fff;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .inmoseeker-read-button:hover {
            opacity: .9;
        }

        .inmoseeker-admin-msg {
            padding: 15px 20px;
            border-radius: 7px;
            background: #f5f5f5;
            margin: 20px 0;
        }

        .inmoseeker-admin-msg.success {
            background: #e9f7ef;
            color: #176b3a;
            border: 1px solid #b8e0c8;
        }

        .inmoseeker-admin-msg.error {
            background: #fdecec;
            color: #9b1c1c;
            border: 1px solid #f3b4b4;
        }

        .inmoseeker-empty {
            padding: 45px 25px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 10px;
            background: #fff;
        }

        .inmoseeker-empty strong {
            display: block;
            color: #12284C;
            font-size: 18px;
            margin-bottom: 8px;
        }

        .inmoseeker-empty span {
            color: #777;
        }

        @media (max-width: 700px) {

            .inmoseeker-card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .inmoseeker-card-body {
                grid-template-columns: 1fr;
            }

            .inmoseeker-detail.full {
                grid-column: auto;
            }

            .inmoseeker-card-footer {
                justify-content: stretch;
            }

            .inmoseeker-read-button {
                width: 100%;
            }

        }

    </style>

    <?php

    return ob_get_clean();

});
