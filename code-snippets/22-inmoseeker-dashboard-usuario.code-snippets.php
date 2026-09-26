<?php

/**
 * 22 - INMOSEEKER DASHBOARD USUARIO
 */
/**
 * Shortcode:
 * [inmoseeker_dashboard_usuario]
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'inmoseeker_dashboard_usuario',
    function () {

        if (!is_user_logged_in()) {
            return '<p>Debes iniciar sesión.</p>';
        }

        $usuario_id =
            get_current_user_id();

        $usuario =
            wp_get_current_user();

        $telefono =
            get_user_meta(
                $usuario_id,
                INMOSEEKER_META_TELEFONO,
                true
            );

        $solicitudes_aprobadas =
            inmoseeker_service_get_solicitudes_usuario(
                $usuario_id
            );

        $total_aprobadas =
            count($solicitudes_aprobadas);

        $total_pendientes =
            inmoseeker_service_count_pendientes_usuario(
                $usuario_id
            );

        $ofertas =
            inmoseeker_service_get_resumen_ofertas_usuario(
                $usuario_id
            );

        ob_start();
        ?>

        <div class="inmoseeker-dashboard-usuario">

            <section class="dashboard-perfil">

                <div class="dashboard-avatar">
                    <?php echo get_avatar(
                        $usuario_id,
                        72
                    ); ?>
                </div>

                <div class="dashboard-perfil-datos">

                    <span class="dashboard-tipo">
                        Usuario general
                    </span>

                    <h2>
                        <?php echo esc_html(
                            $usuario->display_name
                        ); ?>
                    </h2>

                    <div class="dashboard-contacto">

                        <a href="mailto:<?php echo esc_attr(
                            $usuario->user_email
                        ); ?>">
                            <?php echo esc_html(
                                $usuario->user_email
                            ); ?>
                        </a>

                        <span>
                            <?php echo esc_html(
                                $telefono
                                    ?: 'Teléfono no registrado'
                            ); ?>
                        </span>

                    </div>

                </div>

            </section>


            <section class="dashboard-estadisticas">

                <a
                    class="dashboard-card"
                    href="<?php echo esc_url(
                        home_url(
                            '/panel/mis-solicitudes/'
                        )
                    ); ?>"
                >
                    <span class="dashboard-numero">
                        <?php echo esc_html(
                            $total_aprobadas
                        ); ?>
                    </span>

                    <span class="dashboard-label">
                        Solicitudes aprobadas
                    </span>
                </a>


                <a
                    class="dashboard-card pendiente"
                    href="<?php echo esc_url(
                        home_url(
                            '/panel/mis-solicitudes/'
                        )
                    ); ?>"
                >
                    <span class="dashboard-numero">
                        <?php echo esc_html(
                            $total_pendientes
                        ); ?>
                    </span>

                    <span class="dashboard-label">
                        Solicitudes pendientes
                    </span>
                </a>


                <div class="dashboard-card">

                    <span class="dashboard-numero">
                        <?php echo esc_html(
                            $ofertas['total']
                        ); ?>
                    </span>

                    <span class="dashboard-label">
                        Ofertas realizadas
                    </span>

                </div>


                <div class="dashboard-card contactada">

                    <span class="dashboard-numero">
                        <?php echo esc_html(
                            $ofertas['contactadas']
                        ); ?>
                    </span>

                    <span class="dashboard-label">
                        Ofertas contactadas
                    </span>

                </div>


                <div class="dashboard-card seleccionada">

                    <span class="dashboard-numero">
                        <?php echo esc_html(
                            $ofertas['seleccionadas']
                        ); ?>
                    </span>

                    <span class="dashboard-label">
                        Ofertas seleccionadas
                    </span>

                </div>

            </section>


            <section class="dashboard-acciones">

                <h3>Acciones rápidas</h3>

                <div class="dashboard-acciones-grid">

                    <a
                        href="<?php echo esc_url(
                            home_url(
                                '/panel/crear-solicitud/'
                            )
                        ); ?>"
                    >
                        Crear solicitud
                    </a>

                    <a
                        href="<?php echo esc_url(
                            home_url(
                                '/panel/solicitudes/'
                            )
                        ); ?>"
                    >
                        Mis solicitudes
                    </a>

                    <a
                        href="<?php echo esc_url(
                            home_url(
                                '/panel/buscar-solicitudes/'
                            )
                        ); ?>"
                    >
                        Buscar solicitudes
                    </a>

                </div>

            </section>

        </div>


        <style>
            .inmoseeker-dashboard-usuario {
                max-width: 1100px;
                margin: 30px auto;
                font-family: inherit;
            }

            .dashboard-perfil {
                display: flex;
                align-items: center;
                gap: 18px;
                margin-bottom: 25px;
                padding: 22px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-left: 5px solid #12284c;
                border-radius: 10px;
            }

            .dashboard-avatar img {
                display: block;
                border-radius: 50%;
            }

            .dashboard-perfil-datos h2 {
                margin: 3px 0 8px;
                color: #12284c;
                font-size: 24px;
            }

            .dashboard-tipo {
                color: #f9423a;
                font-size: 12px;
                font-weight: 700;
                text-transform: uppercase;
            }

            .dashboard-contacto {
                display: flex;
                gap: 15px;
                flex-wrap: wrap;
                color: #666;
                font-size: 14px;
            }

            .dashboard-contacto a {
                color: #12284c;
            }

            .dashboard-estadisticas {
                display: grid;
                grid-template-columns:
                    repeat(5, minmax(0, 1fr));
                gap: 15px;
                margin-bottom: 25px;
            }

            .dashboard-card {
                display: flex;
                flex-direction: column;
                min-width: 0;
                padding: 20px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-top: 4px solid #12284c;
                border-radius: 9px;
                color: inherit;
                text-decoration: none;
            }

            .dashboard-card.pendiente {
                border-top-color: #f9423a;
            }

            .dashboard-card.contactada {
                border-top-color: #d89b00;
            }

            .dashboard-card.seleccionada {
                border-top-color: #219653;
            }

            .dashboard-numero {
                color: #12284c;
                font-size: 30px;
                font-weight: 800;
            }

            .dashboard-label {
                margin-top: 5px;
                color: #666;
                font-size: 13px;
            }

            .dashboard-acciones {
                padding: 22px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
            }

            .dashboard-acciones h3 {
                margin: 0 0 15px;
                color: #12284c;
            }

            .dashboard-acciones-grid {
                display: grid;
                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
                gap: 12px;
            }

            .dashboard-acciones-grid a {
                padding: 12px 16px;
                background: #12284c;
                border-radius: 6px;
                color: #fff;
                text-align: center;
                text-decoration: none;
                font-weight: 600;
            }

            .dashboard-acciones-grid a:hover {
                background: #f9423a;
                color: #12284c !important;
            }

            @media (max-width: 900px) {
                .dashboard-estadisticas {
                    grid-template-columns:
                        repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 600px) {
                .dashboard-perfil {
                    align-items: flex-start;
                }

                .dashboard-estadisticas,
                .dashboard-acciones-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>

        <?php
        return ob_get_clean();
    }
);
