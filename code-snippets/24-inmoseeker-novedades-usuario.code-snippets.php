<?php

/**
 * 24 – INMOSEEKER NOVEDADES USUARIO
 */
/**
 * ==========================================================
 * INMOSEEKER
 * NOVEDADES DEL USUARIO
 *
 * Shortcode:
 * [inmoseeker_novedades]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'inmoseeker_novedades',
    function () {

        if (!is_user_logged_in()) {
            return '<p>Debes iniciar sesión.</p>';
        }

        $solicitudes =
            inmoseeker_service_get_rechazadas_usuario(
                get_current_user_id()
            );

        ob_start();

        ?>

        <div class="inmoseeker-novedades">

            <header class="inmoseeker-novedades-header">

                <div>
                    <h2>Novedades</h2>

                    <p>
                        Revisa las solicitudes que requieren
                        tu atención.
                    </p>
                </div>

                <?php if ($solicitudes) : ?>

                    <span class="inmoseeker-novedades-count">
                        <?php echo esc_html(
                            count($solicitudes)
                        ); ?>
                    </span>

                <?php endif; ?>

            </header>


            <?php if (!$solicitudes) : ?>

                <div class="inmoseeker-novedades-empty">

                    <strong>
                        No tienes novedades pendientes.
                    </strong>

                    <span>
                        Te informaremos aquí cuando una solicitud
                        requiera correcciones.
                    </span>

                </div>

            <?php else : ?>

                <div class="inmoseeker-novedades-list">

                    <?php foreach ($solicitudes as $solicitud) : ?>

                        <?php

                        $datos =
                            $solicitud->datos ?? [];

                        $operacion =
                            $datos['operacion']
                            ?? 'Solicitud';

                        $tipos =
                            $datos['tipo_propiedad']
                            ?? [];

                        $motivo =
                            $solicitud->motivo_rechazo
                            ?? '';

                        $detalle_url =
                            add_query_arg(
                                'id',
                                (int) $solicitud->id,
                                home_url(
                                    '/panel/mi-solicitud/'
                                )
                            );

                        $editar_url =
                            add_query_arg(
                                'id',
                                (int) $solicitud->id,
                                home_url(
                                    '/panel/editar-solicitud/'
                                )
                            );

                        ?>

                        <article class="inmoseeker-novedad-card">

                            <div class="inmoseeker-novedad-top">

                                <div>

                                    <span class="inmoseeker-novedad-status">
                                        Requiere correcciones
                                    </span>

                                    <h3>
                                        Solicitud #
                                        <?php echo esc_html(
                                            $solicitud->id
                                        ); ?>
                                    </h3>

                                </div>

                                <span class="inmoseeker-novedad-fecha">

                                    <?php echo esc_html(
                                        inmoseeker_fecha(
                                            $solicitud->updated_at
                                            ?: $solicitud->created_at
                                        )
                                    ); ?>

                                </span>

                            </div>


                            <p class="inmoseeker-novedad-resumen">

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

                            </p>


                            <div class="inmoseeker-novedad-motivo">

                                <strong>
                                    Observación del administrador
                                </strong>

                                <p>
                                    <?php echo nl2br(
                                        esc_html(
                                            $motivo
                                            ?: 'No se especificó un motivo.'
                                        )
                                    ); ?>
                                </p>

                            </div>


                            <div class="inmoseeker-novedad-actions">

                                <a
                                    href="<?php echo esc_url(
                                        $detalle_url
                                    ); ?>"
                                    class="inmoseeker-btn-detalle"
                                >
                                    Ver solicitud
                                </a>

                                <a
                                    href="<?php echo esc_url(
                                        $editar_url
                                    ); ?>"
                                    class="inmoseeker-btn-corregir"
                                >
                                    Corregir solicitud
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>


        <style>
            .inmoseeker-novedades {
                max-width: 1000px;
                margin: 30px auto;
            }

            .inmoseeker-novedades-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 20px;
                margin-bottom: 24px;
            }

            .inmoseeker-novedades-header h2 {
                margin: 0 0 6px;
                color: #12284c;
            }

            .inmoseeker-novedades-header p {
                margin: 0;
                color: #666;
            }

            .inmoseeker-novedades-count {
                display: grid;
                place-items: center;
                min-width: 42px;
                height: 42px;
                padding: 0 10px;
                color: #fff;
                background: #f9423a;
                border-radius: 50%;
                font-weight: 700;
            }

            .inmoseeker-novedades-list {
                display: grid;
                gap: 18px;
            }

            .inmoseeker-novedad-card {
                padding: 22px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-left: 5px solid #b91c1c;
                border-radius: 10px;
            }

            .inmoseeker-novedad-top {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 20px;
            }

            .inmoseeker-novedad-top h3 {
                margin: 8px 0 0;
                color: #12284c;
            }

            .inmoseeker-novedad-status {
                display: inline-block;
                padding: 5px 9px;
                color: #9b1c1c;
                background: #fdecec;
                border-radius: 5px;
                font-size: 12px;
                font-weight: 700;
            }

            .inmoseeker-novedad-fecha {
                color: #777;
                font-size: 13px;
            }

            .inmoseeker-novedad-resumen {
                margin: 14px 0;
                color: #4b5563;
            }

            .inmoseeker-novedad-motivo {
                padding: 16px;
                background: #fff5f5;
                border-radius: 7px;
            }

            .inmoseeker-novedad-motivo strong {
                color: #9b1c1c;
            }

            .inmoseeker-novedad-motivo p {
                margin: 8px 0 0;
                line-height: 1.6;
            }

            .inmoseeker-novedad-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 18px;
            }

            .inmoseeker-novedad-actions a {
                padding: 11px 16px;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 700;
            }

            .inmoseeker-btn-detalle {
                color: #12284c;
                background: #f1f2f4;
            }

            .inmoseeker-btn-corregir {
                color: white !important;
                background: #f9423a;
            }
		
		    .inmoseeker-btn-corregir:hover {
                color: #f9423a  !important;
                background: #12284c;
            }

            .inmoseeker-novedades-empty {
                padding: 45px 25px;
                text-align: center;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
            }

            .inmoseeker-novedades-empty strong,
            .inmoseeker-novedades-empty span {
                display: block;
            }

            .inmoseeker-novedades-empty strong {
                color: #12284c;
                margin-bottom: 8px;
            }

            .inmoseeker-novedades-empty span {
                color: #777;
            }

            @media (max-width: 600px) {
                .inmoseeker-novedad-top {
                    flex-direction: column;
                }

                .inmoseeker-novedad-actions {
                    flex-direction: column;
                }

                .inmoseeker-novedad-actions a {
                    text-align: center;
                }
            }
        </style>

        <?php

        return ob_get_clean();
    }
);
