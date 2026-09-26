<?php

/**
 * 12 - INMOSEEKER MIS SOLICITUDES
 */
/**
 * ==========================================================
 * INMOSEEKER
 * MIS SOLICITUDES
 * Shortcode: [mis_solicitudes_inmobiliarias]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'mis_solicitudes_inmobiliarias',
    'inmoseeker_render_mis_solicitudes'
);

function inmoseeker_render_mis_solicitudes() {

    if (!is_user_logged_in()) {
        return '<p>Debes iniciar sesión para ver tus solicitudes.</p>';
    }

    $user_id = get_current_user_id();

    /*
    |--------------------------------------------------------------------------
    | OBTENER SOLICITUDES DESDE EL SERVICE
    |--------------------------------------------------------------------------
    */

	$solicitudes =
		inmoseeker_service_get_solicitudes_usuario(
			$user_id
		);

	$pendientes =
		inmoseeker_service_count_pendientes_usuario(
			$user_id
		);

	ob_start();

    ?>
		
		
		<div class="resumen-solicitudes">

			<strong>
				<?php echo esc_html($pendientes); ?>
			</strong>

			<?php echo $pendientes === 1
				? 'solicitud en espera de aprobación'
				: 'solicitudes en espera de aprobación'; ?>

		</div>

		<?php if (empty($solicitudes)) : ?>

			<p class="no-solicitudes">
				No tienes solicitudes aprobadas.
			</p>

		<?php else : ?>
		

    <div class="solicitudes-lista">

        <?php foreach ($solicitudes as $solicitud) : ?>

            <?php

            $datos =
                $solicitud->datos ?? [];


            $operacion =
                $datos['operacion'] ?? 'SOLICITUD';


            $tipos =
                $datos['tipo_propiedad'] ?? [];


            $ciudades =
                $datos['ciudad'] ?? [];


            $precio_min =
                $datos['precio_min'] ?? 0;


            $precio_max =
                $datos['precio_max'] ?? 0;


            $moneda =
                $datos['moneda'] ?? 'MXN';


            $recamaras =
                $datos['recamaras'] ?? [];


            $banos =
                $datos['banos'] ?? [];


            $superficie_min =
                $datos['superficie_min'] ?? 0;


            $superficie_max =
                $datos['superficie_max'] ?? 0;


            $mas_info =
                $datos['descripcion'] ?? '';


            $fecha =
                inmoseeker_fecha(
                    $solicitud->created_at
                );


            /*
            |--------------------------------------------------------------------------
            | TEXTOS
            |--------------------------------------------------------------------------
            */

            $tipo_propiedad =
                implode(
                    ' / ',
                    $tipos
                );


            $ciudad =
                implode(
                    ' / ',
                    $ciudades
                );


            $recamaras_texto =
                implode(
                    ' / ',
                    $recamaras
                );


            $banos_texto =
                implode(
                    ' / ',
                    $banos
                );


            /*
            |--------------------------------------------------------------------------
            | PRECIO
            |--------------------------------------------------------------------------
            */

            $precio_texto = '';

            if (
                $precio_min
                ||
                $precio_max
            ) {

                if ($moneda) {
                    $precio_texto .=
                        $moneda . ' ';
                }

                if ($precio_min) {

                    $precio_texto .=
                        number_format(
                            (float) $precio_min,
                            0,
                            '.',
                            ','
                        );
                }

                if (
                    $precio_min
                    &&
                    $precio_max
                ) {

                    $precio_texto .=
                        ' - ';
                }

                if ($precio_max) {

                    $precio_texto .=
                        number_format(
                            (float) $precio_max,
                            0,
                            '.',
                            ','
                        );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | SUPERFICIE
            |--------------------------------------------------------------------------
            */

            $superficie_texto = '';

            if (
                $superficie_min
                ||
                $superficie_max
            ) {

                if ($superficie_min) {

                    $superficie_texto .=
                        number_format(
                            (float) $superficie_min,
                            0
                        );
                }

                if (
                    $superficie_min
                    &&
                    $superficie_max
                ) {

                    $superficie_texto .=
                        ' - ';
                }

                if ($superficie_max) {

                    $superficie_texto .=
                        number_format(
                            (float) $superficie_max,
                            0
                        );
                }

                $superficie_texto .=
                    ' m²';
            }


            /*
            |--------------------------------------------------------------------------
            | URL DETALLE
            |--------------------------------------------------------------------------
            */

            $ver_url =
                add_query_arg(
                    'id',
                    (int) $solicitud->id,
                    site_url('/panel/mi-solicitud/')
                );

            ?>


            <div class="solicitud-card">


                <div class="solicitud-header">


                    <div class="solicitud-header-left">


                        <span class="badge-operacion">

                            <?php echo esc_html(
                                strtoupper(
                                    $operacion
                                )
                            ); ?>

                        </span>


                        <?php if ($tipo_propiedad) : ?>

                            <span class="tipo-propiedad">

                                <?php echo esc_html(
                                    $tipo_propiedad
                                ); ?>

                            </span>

                        <?php endif; ?>


                        <?php if ($ciudad) : ?>

                            <span class="ubicacion">

                                📍

                                <?php echo esc_html(
                                    $ciudad
                                ); ?>

                            </span>

                        <?php endif; ?>


                    </div>


                    <?php if ($precio_texto) : ?>

                        <div class="solicitud-header-right">

                            <span class="precio">

                                <?php echo esc_html(
                                    $precio_texto
                                ); ?>

                            </span>

                        </div>

                    <?php endif; ?>


                </div>


                <div class="solicitud-footer">


                    <div class="detalles">


                        <?php if ($recamaras_texto) : ?>

                            <span>

                                🛏

                                <?php echo esc_html(
                                    $recamaras_texto
                                ); ?>

                                rec.

                            </span>

                        <?php endif; ?>


                        <?php if ($banos_texto) : ?>

                            <span>

                                🚿

                                <?php echo esc_html(
                                    $banos_texto
                                ); ?>

                                baños

                            </span>

                        <?php endif; ?>


                        <?php if ($superficie_texto) : ?>

                            <span>

                                📐

                                <?php echo esc_html(
                                    $superficie_texto
                                ); ?>

                            </span>

                        <?php endif; ?>


                        <?php if ($mas_info) : ?>

                            <span>

                                📝

                                <?php echo esc_html(
                                    $mas_info
                                ); ?>

                            </span>

                        <?php endif; ?>


                    </div>


                    <div class="fecha-solicitud">

                        📅 Solicitud:

                        <?php echo esc_html(
                            $fecha
                        ); ?>

                    </div>


                </div>


                <div class="solicitud-acciones">

                    <a
                        class="btn-ver-solicitud"
                        href="<?php echo esc_url(
                            $ver_url
                        ); ?>"
                    >
                        Ver
                    </a>

                </div>


            </div>


        <?php endforeach; ?>


    </div>

<?php endif; ?>

<style>

        .solicitudes-lista {

            display: flex;

            flex-direction: column;

            gap: 15px;
        }


        .solicitud-card {

            background: #fff;

            border: 1px solid #e5e5e5;

            border-left: 4px solid #F9423A;

            border-radius: 8px;

            padding: 18px;

            box-shadow:
                0 3px 12px rgba(0,0,0,.04);
        }


        .solicitud-header {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            flex-wrap: wrap;

            margin-bottom: 15px;
        }


        .solicitud-header-left {

            display: flex;

            align-items: center;

            gap: 10px;

            flex-wrap: wrap;
        }


        .badge-operacion {

            display: inline-block;

            background: #F9423A;

            color: #fff;

            border-radius: 4px;

            padding: 4px 8px;

            font-size: 12px;

            font-weight: 700;
        }


        .tipo-propiedad {

            color: #12284C;

            font-weight: 700;
        }


        .ubicacion {

            color: #666;
        }


        .precio {

            color: #F9423A;

            font-weight: 700;
        }


        .solicitud-footer {

            display: flex;

            justify-content: space-between;

            align-items: flex-end;

            gap: 20px;

            padding-top: 12px;

            border-top: 1px solid #eee;
        }


        .detalles {

            display: flex;

            gap: 12px;

            flex-wrap: wrap;

            color: #666;

            font-size: 13px;
        }


        .fecha-solicitud {

            color: #999;

            font-size: 12px;

            white-space: nowrap;
        }


        .solicitud-acciones {

            display: flex;

            justify-content: flex-end;

            margin-top: 15px;
        }


        .btn-ver-solicitud {

            display: inline-block;

            background: #12284C;

            color: #fff;

            padding: 8px 15px;

            border-radius: 5px;

            text-decoration: none;

            font-weight: 600;

            font-size: 13px;
        }


        .btn-ver-solicitud:hover {

            background: #F9423A;

            color: #fff;
        }
	
		.resumen-solicitudes{
			color: #F9423A;
			font_size: 20px !important;
			padding-bottom:10px;
			text-align:center;
		}


        @media (max-width: 700px) {

            .solicitud-footer {

                flex-direction: column;

                align-items: flex-start;
            }

            .fecha-solicitud {

                white-space: normal;
            }

            .solicitud-acciones {

                justify-content: stretch;
            }

            .btn-ver-solicitud {

                width: 100%;

                text-align: center;
            }
        }

    </style>

    <?php

    return ob_get_clean();
}
