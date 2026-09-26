<?php

/**
 * 13 - INMOSEEKER DETALLE MI SOLICITUD
 */
/**
 * ==========================================================
 * INMOSEEKER
 * DETALLE MI SOLICITUD
 *
 * Shortcode:
 * [detalle_mi_solicitud]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'detalle_mi_solicitud',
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
        | ID SOLICITUD
        |--------------------------------------------------------------------------
        */

        $submission_id =
            isset($_GET['id'])
                ? absint($_GET['id'])
                : 0;


        if (!$submission_id) {
            return '<p>Solicitud no válida.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | OBTENER SOLICITUD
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
                $submission_id
            );


        if (!$solicitud) {
            return '<p>Solicitud no encontrada.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDAR FORMULARIO
        |--------------------------------------------------------------------------
        */

        if (
            (int) $solicitud->form_id
            !==
            (int) INMOSEEKER_FORM_SOLICITUD
        ) {

            return '<p>Solicitud no válida.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDAR PROPIETARIO
        |--------------------------------------------------------------------------
        */

        $user_id =
            get_current_user_id();


        if (
            (int) $solicitud->user_id
            !==
            (int) $user_id
        ) {

            return '<p>No tienes acceso a esta solicitud.</p>';
        }


        /*
        |--------------------------------------------------------------------------
        | DATOS NORMALIZADOS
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
            ?? 0;


        $precio_max =
            $datos['precio_max']
            ?? 0;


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
            ?? 0;


        $superficie_max =
            $datos['superficie_max']
            ?? 0;


        $descripcion =
            $datos['descripcion']
            ?? '';


        /*
        |--------------------------------------------------------------------------
        | ESTADO
        |--------------------------------------------------------------------------
        */

        $status =
            sanitize_key(
                $solicitud->status
            );


        $es_pendiente =
            $status === 'unread';


        $es_aprobada =
            $status === 'read';

		$es_rechazada =
			$status === INMOSEEKER_SOLICITUD_RECHAZADA;

		$motivo_rechazo =
			$solicitud->motivo_rechazo ?? '';

        /*
        |--------------------------------------------------------------------------
        | URL EDITAR
        |--------------------------------------------------------------------------
        |
        | Solo permitimos editar mientras está pendiente.
        |
        */

        $editar_url =
            add_query_arg(
                'id',
                $submission_id,
                site_url(
                    '/panel/editar-solicitud/'
                )
            );


        /*
        |--------------------------------------------------------------------------
        | FORMATOS
        |--------------------------------------------------------------------------
        */

        $precio_min_texto =
            $precio_min
                ? number_format(
                    (float) $precio_min,
                    0,
                    '.',
                    ','
                )
                : '';


        $precio_max_texto =
            $precio_max
                ? number_format(
                    (float) $precio_max,
                    0,
                    '.',
                    ','
                )
                : '';


        ob_start();

        ?>

        <div class="detalle-solicitud">


            <div class="detalle-cabecera">

                <div>

                    <h2>

                        <?php echo esc_html(
                            $operacion
                        ); ?>

                        <?php if ($tipos) : ?>

                            ·

                            <?php echo esc_html(
                                implode(
                                    ' / ',
                                    $tipos
                                )
                            ); ?>

                        <?php endif; ?>

                    </h2>


                    <span
                        class="
                            detalle-estado
                            estado-<?php echo esc_attr(
                                $status
                            ); ?>
                        "
                    >

                        <?php

                        if ($es_pendiente) {

                            echo 'Pendiente de revisión';

						} elseif ($es_aprobada) {

							echo 'Aprobada';

						} elseif ($es_rechazada) {

							echo 'Requiere correcciones';

						} else {

                            echo esc_html(
                                ucfirst($status)
                            );
                        }

                        ?>

                    </span>

                </div>


                <span class="detalle-fecha">

                    Solicitud #

                    <?php echo esc_html(
                        $solicitud->id
                    ); ?>

                    ·

                    <?php echo esc_html(
                        inmoseeker_fecha(
                            $solicitud->created_at
                        )
                    ); ?>

                </span>

            </div>


            <div class="detalle-grid">


                <div>

                    <strong>
                        Ciudad
                    </strong>

                    <p>
                        <?php echo esc_html(
                            implode(
                                ' / ',
                                $ciudades
                            )
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Zona o Residencial
                    </strong>

                    <p>
                        <?php echo esc_html(
                            $zona
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Colonia
                    </strong>

                    <p>
                        <?php echo esc_html(
                            $colonia
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Código Postal
                    </strong>

                    <p>
                        <?php echo esc_html(
                            $codigo_postal
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Precio mínimo
                    </strong>

                    <p>

                        <?php echo esc_html(
                            trim(
                                $moneda
                                . ' '
                                . $precio_min_texto
                            )
                        ); ?>

                    </p>

                </div>


                <div>

                    <strong>
                        Precio máximo
                    </strong>

                    <p>

                        <?php echo esc_html(
                            trim(
                                $moneda
                                . ' '
                                . $precio_max_texto
                            )
                        ); ?>

                    </p>

                </div>


                <div>

                    <strong>
                        Amueblado
                    </strong>

                    <p>
                        <?php echo esc_html(
                            implode(
                                ' / ',
                                $amueblado
                            )
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Recámaras
                    </strong>

                    <p>
                        <?php echo esc_html(
                            implode(
                                ' / ',
                                $recamaras
                            )
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Baños
                    </strong>

                    <p>
                        <?php echo esc_html(
                            implode(
                                ' / ',
                                $banos
                            )
                        ); ?>
                    </p>

                </div>


                <div>

                    <strong>
                        Superficie mínima
                    </strong>

                    <p>

                        <?php if (
                            $superficie_min
                        ) : ?>

                            <?php echo esc_html(
                                number_format(
                                    (float) $superficie_min,
                                    0
                                )
                            ); ?>

                            m²

                        <?php endif; ?>

                    </p>

                </div>


                <div>

                    <strong>
                        Superficie máxima
                    </strong>

                    <p>

                        <?php if (
                            $superficie_max
                        ) : ?>

                            <?php echo esc_html(
                                number_format(
                                    (float) $superficie_max,
                                    0
                                )
                            ); ?>

                            m²

                        <?php endif; ?>

                    </p>

                </div>


            </div>


            <?php if ($descripcion) : ?>

                <div class="detalle-info">

                    <strong>
                        Más información
                    </strong>

                    <p>

                        <?php echo nl2br(
                            esc_html(
                                $descripcion
                            )
                        ); ?>

                    </p>

                </div>

            <?php endif; ?>


			<?php if ($es_rechazada) : ?>

				<div class="detalle-rechazo">

					<strong>
						Correcciones solicitadas por el administrador
					</strong>

					<p>
						<?php echo nl2br(
							esc_html(
								$motivo_rechazo
								?: 'No se especificó un motivo.'
							)
						); ?>
					</p>

				</div>

			<?php endif; ?>
				
            <div class="acciones-solicitud">


                <a
                    href="<?php echo esc_url(
                        site_url(
                            '/solicitudes/'
                        )
                    ); ?>"
                    class="btn-volver-solicitudes"
                >
                    Volver a mis solicitudes
                </a>


			<a
				href="<?php echo esc_url(
					$editar_url
				); ?>"
				class="btn-editar-solicitud"
			>
			<?php echo $es_rechazada
				? 'Corregir solicitud'
				: 'Editar solicitud'; ?>
			</a>


            </div>


            <?php if ($es_aprobada) : ?>

                <div class="detalle-aviso">

        Esta solicitud está aprobada y publicada.
        Si la editas, volverá a revisión administrativa
        antes de publicarse nuevamente.

                </div>

            <?php endif; ?>


        </div>


        <style>

        .detalle-solicitud {

            max-width: 1000px;

            margin: 30px auto;

            padding: 25px;

            background: #fff;

            border: 1px solid #e6e6e6;

            border-radius: 10px;

            box-shadow:
                0 4px 16px
                rgba(0,0,0,.04);
        }


        .detalle-cabecera {

            display: flex;

            justify-content:
                space-between;

            align-items:
                flex-start;

            gap: 20px;

            margin-bottom: 25px;
        }


        .detalle-cabecera h2 {

            margin:
                0 0 10px;

            color: #12284C;
        }


        .detalle-estado {

            display:
                inline-block;

            padding:
                5px 9px;

            border-radius:
                5px;

            font-size:
                12px;

            font-weight:
                700;
        }


        .detalle-estado.estado-unread {

            background:
                #fff4d6;

            color:
                #8a6500;
        }


        .detalle-estado.estado-read {

            background:
                #e9f7ef;

            color:
                #176b3a;
        }


        .detalle-fecha {

            color:
                #888;

            font-size:
                13px;

            text-align:
                right;
        }


        .detalle-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    2,
                    minmax(
                        0,
                        1fr
                    )
                );

            border-top:
                1px solid #eee;

            border-left:
                1px solid #eee;
        }


        .detalle-grid > div {

            padding:
                15px 18px;

            border-right:
                1px solid #eee;

            border-bottom:
                1px solid #eee;
        }


        .detalle-grid strong {

            display:
                block;

            margin-bottom:
                5px;

            color:
                #12284C;

            font-size:
                13px;
        }


        .detalle-grid p {

            margin: 0;

            color:
                #444;
        }


        .detalle-info {

            margin-top:
                20px;

            padding:
                18px;

            background:
                #f7f8fa;

            border-radius:
                7px;
        }


        .detalle-info strong {

            color:
                #12284C;
        }


        .detalle-info p {

            margin:
                8px 0 0;

            line-height:
                1.6;
        }


        .acciones-solicitud {

            display:
                flex;

            flex-wrap:
                wrap;

            gap:
                10px;

            margin-top:
                25px;
        }


        .btn-volver-solicitudes,
        .btn-editar-solicitud {

            display:
                inline-block;

            padding:
                11px 16px;

            border-radius:
                6px;

            text-decoration:
                none;

            font-weight:
                700;

            font-size:
                14px;
        }


        .btn-volver-solicitudes {

            background:
                #f1f2f4;

            color:
                #12284C;
        }


        .btn-editar-solicitud {

            background:
                #12284C;

            color:
                #fff;
        }


        .btn-editar-solicitud:hover {

            background:
                #F9423A;

            color:
                #fff;
        }


        .detalle-aviso {

            margin-top:
                18px;

            padding:
                12px 15px;

            background:
                #edf8f0;

            color:
                #176b3a;

            border-radius:
                6px;
        }

		.detalle-estado.estado-rejected {
			background: #fdecec;
			color: #9b1c1c;
		}

		.detalle-rechazo {
			margin-top: 20px;
			padding: 18px;
			background: #fff5f5;
			border-left: 4px solid #b91c1c;
			border-radius: 7px;
		}

		.detalle-rechazo strong {
			color: #9b1c1c;
		}

		.detalle-rechazo p {
			margin: 8px 0 0;
			color: #4b5563;
			line-height: 1.6;
		}

        @media (
            max-width: 700px
        ) {

            .detalle-cabecera {

                display:
                    block;
            }


            .detalle-fecha {

                display:
                    block;

                margin-top:
                    10px;

                text-align:
                    left;
            }


            .detalle-grid {

                grid-template-columns:
                    1fr;
            }
        }

        </style>

        <?php

        return ob_get_clean();
    }
);
