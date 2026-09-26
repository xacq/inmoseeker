<?php

/**
 * 23 – INMOSEEKER DASHBOARD ADMINISTRADOR
 */
/**
 * ==========================================================
 * INMOSEEKER
 * DASHBOARD ADMINISTRADOR
 * Shortcode: [inmoseeker_dashboard_administrador]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'inmoseeker_dashboard_administrador',
    function () {

        if (
            !is_user_logged_in()
            ||
            !current_user_can('manage_options')
        ) {
            return '<p>No tienes permisos para acceder.</p>';
        }

        $usuario = wp_get_current_user();

        $solicitudes =
            inmoseeker_service_get_resumen_solicitudes();

        $ofertas =
            inmoseeker_service_get_resumen_ofertas();

        $telefono = get_user_meta(
            $usuario->ID,
            INMOSEEKER_META_TELEFONO,
            true
        );

        ob_start();
        ?>

        <div class="inmoseeker-admin-dashboard">

            <section class="inmoseeker-admin-perfil">

                <?php echo get_avatar(
                    $usuario->ID,
                    90,
                    '',
                    $usuario->display_name
                ); ?>

                <div>
                    <span>Administrador</span>

                    <h2>
                        <?php echo esc_html(
                            $usuario->display_name
                        ); ?>
                    </h2>

                    <p>
                        <?php echo esc_html(
                            $usuario->user_email
                        ); ?>
                    </p>

                    <?php if ($telefono) : ?>
                        <p>
                            <?php echo esc_html($telefono); ?>
                        </p>
                    <?php endif; ?>
                </div>

            </section>


            <h3>Resumen de solicitudes</h3>

            <section class="inmoseeker-admin-resumen">

                <article>
                    <strong>
                        <?php echo esc_html(
                            $solicitudes['total']
                        ); ?>
                    </strong>
                    <span>Total</span>
                </article>

                <article class="pendiente">
                    <strong>
                        <?php echo esc_html(
                            $solicitudes['pendientes']
                        ); ?>
                    </strong>
                    <span>Pendientes</span>
                </article>

                <article class="aprobada">
                    <strong>
                        <?php echo esc_html(
                            $solicitudes['aprobadas']
                        ); ?>
                    </strong>
                    <span>Aprobadas</span>
                </article>

            </section>


            <h3>Resumen de ofertas</h3>

            <section class="inmoseeker-admin-resumen ofertas">

                <article>
                    <strong>
                        <?php echo esc_html(
                            $ofertas['total']
                        ); ?>
                    </strong>
                    <span>Total</span>
                </article>

                <article class="pendiente">
                    <strong>
                        <?php echo esc_html(
                            $ofertas['pendientes']
                        ); ?>
                    </strong>
                    <span>Pendientes</span>
                </article>

                <article class="contactada">
                    <strong>
                        <?php echo esc_html(
                            $ofertas['contactadas']
                        ); ?>
                    </strong>
                    <span>Contactadas</span>
                </article>

                <article class="aprobada">
                    <strong>
                        <?php echo esc_html(
                            $ofertas['seleccionadas']
                        ); ?>
                    </strong>
                    <span>Seleccionadas</span>
                </article>

                <article class="descartada">
                    <strong>
                        <?php echo esc_html(
                            $ofertas['descartadas']
                        ); ?>
                    </strong>
                    <span>Descartadas</span>
                </article>

            </section>


            <section class="inmoseeker-admin-acciones">

                <a href="<?php echo esc_url(
                    home_url(
                        '/administrador/revisar-solicitudes/'
                    )
                ); ?>">
                    Revisar solicitudes
                </a>

                <a href="<?php echo esc_url(
                    home_url(
                        '/administrador/revisar-ofertas/'
                    )
                ); ?>">
                    Revisar ofertas
                </a>

                <a href="<?php echo esc_url(
                    home_url(
                        '/administrador/ofertas-gestionadas/'
                    )
                ); ?>">
                    Ofertas gestionadas
                </a>

            </section>

        </div>


        <style>
            .inmoseeker-admin-dashboard {
                display: grid;
                gap: 24px;
            }

            .inmoseeker-admin-dashboard h3 {
                margin: 0;
                color: #12284c;
            }

            .inmoseeker-admin-perfil {
                display: flex;
                align-items: center;
                gap: 20px;
                padding: 24px;
                color: #fff;
                background: #12284c;
                border-radius: 12px;
            }

            .inmoseeker-admin-perfil img {
				background: white;
                border-radius: 50%;
                border: 3px solid #fff;
            }

            .inmoseeker-admin-perfil h2,
            .inmoseeker-admin-perfil p {
                margin: 4px 0;
                color: #fff;
            }

            .inmoseeker-admin-perfil span {
                color: #f9423a;
                font-weight: 700;
            }

            .inmoseeker-admin-resumen {
                display: grid;
                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
                gap: 15px;
            }

            .inmoseeker-admin-resumen.ofertas {
                grid-template-columns:
                    repeat(5, minmax(0, 1fr));
            }

            .inmoseeker-admin-resumen article {
                padding: 22px;
                text-align: center;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-top: 4px solid #12284c;
                border-radius: 10px;
            }

            .inmoseeker-admin-resumen strong {
                display: block;
                color: #12284c;
                font-size: 30px;
            }

            .inmoseeker-admin-resumen span {
                color: #555;
                font-size: 14px;
            }

            .inmoseeker-admin-resumen .pendiente {
                border-top-color: #f59e0b;
            }

            .inmoseeker-admin-resumen .contactada {
                border-top-color: #2563eb;
            }

            .inmoseeker-admin-resumen .aprobada {
                border-top-color: #16a34a;
            }

            .inmoseeker-admin-resumen .descartada {
                border-top-color: #dc2626;
            }

            .inmoseeker-admin-acciones {
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
            }

            .inmoseeker-admin-acciones a {
                padding: 12px 18px;
                color: #fff;
                background: #f9423a;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 700;
            }

            .inmoseeker-admin-acciones a:hover {
                color: #fff;
                background: #12284c;
            }

            @media (max-width: 900px) {
                .inmoseeker-admin-resumen,
                .inmoseeker-admin-resumen.ofertas {
                    grid-template-columns:
                        repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 520px) {
                .inmoseeker-admin-perfil {
                    align-items: flex-start;
                    flex-direction: column;
                }

                .inmoseeker-admin-resumen,
                .inmoseeker-admin-resumen.ofertas {
                    grid-template-columns: 1fr;
                }

                .inmoseeker-admin-acciones {
                    flex-direction: column;
                }

                .inmoseeker-admin-acciones a {
                    text-align: center;
                }
            }
        </style>

        <?php

        return ob_get_clean();
    }
);
