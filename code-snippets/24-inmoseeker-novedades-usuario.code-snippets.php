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

		/*
		|--------------------------------------------------------------------------
		| MARCAR TODAS LAS NOTIFICACIONES COMO LEÍDAS
		|--------------------------------------------------------------------------
		*/

		if (
			isset($_POST['inmoseeker_accion'])
			&&
			$_POST['inmoseeker_accion'] === 'marcar_todas_leidas'
		) {

			if (
				!isset($_POST['_wpnonce'])
				||
				!wp_verify_nonce(
					sanitize_text_field(
						wp_unslash($_POST['_wpnonce'])
					),
					'inmoseeker_marcar_todas_leidas'
				)
			) {
				return '<p>No se pudo validar la solicitud.</p>';
			}

			inmoseeker_marcar_todas_notificaciones_leidas(
				get_current_user_id()
			);

			wp_safe_redirect(
				home_url('/panel/novedades/')
			);

			exit;
		}
		
        $user_id =
            get_current_user_id();

        $notificaciones =
            inmoseeker_get_notificaciones_usuario(
                $user_id,
                50
            );

        $no_leidas =
            inmoseeker_contar_notificaciones_no_leidas(
                $user_id
            );

        ob_start();

        ?>

        <div class="inmoseeker-novedades">

            <header class="novedades-header">

                <div>
                    <h2>Novedades</h2>

                    <p>
                        Revisa las actualizaciones de tus
                        solicitudes y ofertas.
                    </p>
                </div>

                <?php if ($no_leidas > 0) : ?>

                    <span class="novedades-contador">
                        <?php echo esc_html($no_leidas); ?>
                    </span>

                <?php endif; ?>

            </header>


            <?php if ($no_leidas > 0) : ?>

			<form
				method="post"
				action=""
				class="novedades-leer-todas"
			>

				<input
					type="hidden"
					name="inmoseeker_accion"
					value="marcar_todas_leidas"
				>

				<?php
				wp_nonce_field(
					'inmoseeker_marcar_todas_leidas'
				);
				?>

				<button type="submit">
					Marcar todas como leídas
				</button>

			</form>

            <?php endif; ?>


            <?php if (!$notificaciones) : ?>

                <div class="novedades-vacio">

                    <strong>
                        No tienes novedades.
                    </strong>

                    <span>
                        Aquí aparecerán las actualizaciones
                        de tus solicitudes y ofertas.
                    </span>

                </div>

            <?php else : ?>

                <div class="novedades-lista">

                    <?php foreach ($notificaciones as $notificacion) : ?>

                        <?php

                        $es_leida =
                            (int) $notificacion->leida === 1;

                        $es_aprobada =
                            $notificacion->tipo
                            === 'solicitud_aprobada';

                        $es_rechazada =
                            $notificacion->tipo
                            === 'solicitud_rechazada';

                        $clase_tipo =
                            $es_aprobada
                                ? 'aprobada'
                                : (
                                    $es_rechazada
                                        ? 'rechazada'
                                        : 'general'
                                );

                        ?>

                        <article
                            class="novedad-card <?php
                                echo esc_attr($clase_tipo);

                                echo $es_leida
                                    ? ' leida'
                                    : ' no-leida';
                            ?>"
                        >

                            <div class="novedad-principal">

                                <div class="novedad-icono">

                                    <?php if ($es_aprobada) : ?>
                                        ✓
                                    <?php elseif ($es_rechazada) : ?>
                                        !
                                    <?php else : ?>
                                        i
                                    <?php endif; ?>

                                </div>


                                <div class="novedad-contenido">

                                    <div class="novedad-encabezado">

                                        <h3>
                                            <?php echo esc_html(
                                                $notificacion->titulo
                                            ); ?>
                                        </h3>

                                        <?php if (!$es_leida) : ?>

                                            <span class="etiqueta-nueva">
                                                Nueva
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <p>
                                        <?php echo nl2br(
                                            esc_html(
                                                $notificacion->mensaje
                                            )
                                        ); ?>
                                    </p>


                                    <span class="novedad-fecha">

                                        <?php echo esc_html(
                                            inmoseeker_fecha(
                                                $notificacion->created_at
                                            )
                                        ); ?>

                                    </span>
											
									<?php if (
										$es_rechazada
										&&
										!empty($notificacion->entidad_id)
									) : ?>

										<?php
										$url_corregir =
											add_query_arg(
												'id',
												absint($notificacion->entidad_id),
												home_url(
													'/panel/editar-solicitud-2/'
												)
											);
										?>

										<div class="novedad-acciones">

											<a
												href="<?php echo esc_url($url_corregir); ?>"
												class="novedad-boton"
											>
												Corregir solicitud
											</a>

										</div>

									<?php endif; ?>											
											
                                </div>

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

            .novedades-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 20px;
                margin-bottom: 18px;
            }

            .novedades-header h2 {
                margin: 0 0 6px;
                color: #12284c;
            }

            .novedades-header p {
                margin: 0;
                color: #667085;
            }

            .novedades-contador {
                display: grid;
                place-items: center;
                min-width: 42px;
                height: 42px;
                padding: 0 10px;
                color: #fff;
                background: #f9423a;
                border-radius: 50%;
                font-weight: 700;
                box-sizing: border-box;
            }

            .novedades-leer-todas {
                display: flex;
                justify-content: flex-end;
                margin: 0 0 18px;
            }

            .novedades-leer-todas button {
                border: 0;
                padding: 9px 14px;
                color: #12284c;
                background: #eef2f6;
                border-radius: 6px;
                font-weight: 700;
                cursor: pointer;
            }

            .novedades-lista {
                display: grid;
                gap: 14px;
            }

            .novedad-card {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 22px;
                padding: 20px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-left: 5px solid #94a3b8;
                border-radius: 10px;
            }

            .novedad-card.no-leida {
                box-shadow: 0 5px 18px rgba(18, 40, 76, .09);
            }

            .novedad-card.leida {
                opacity: .76;
                background: #fafafa;
            }

            .novedad-card.aprobada {
                border-left-color: #16a34a;
            }

            .novedad-card.rechazada {
                border-left-color: #b91c1c;
            }

            .novedad-principal {
                display: flex;
                align-items: flex-start;
                gap: 15px;
                min-width: 0;
            }

            .novedad-icono {
                display: grid;
                place-items: center;
                flex: 0 0 38px;
                width: 38px;
                height: 38px;
                color: #fff;
                background: #64748b;
                border-radius: 50%;
                font-weight: 800;
            }

            .aprobada .novedad-icono {
                background: #16a34a;
            }

            .rechazada .novedad-icono {
                background: #b91c1c;
            }

            .novedad-contenido {
                min-width: 0;
            }

            .novedad-encabezado {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 9px;
            }

            .novedad-encabezado h3 {
                margin: 0;
                color: #12284c;
                font-size: 17px;
            }

            .etiqueta-nueva {
                padding: 3px 7px;
                color: #fff;
                background: #f9423a;
                border-radius: 10px;
                font-size: 11px;
                font-weight: 700;
            }

            .novedad-contenido p {
                margin: 8px 0;
                color: #4b5563;
                line-height: 1.55;
            }

            .novedad-fecha {
                color: #7b8493;
                font-size: 12px;
            }

            .novedad-boton {
                flex: 0 0 auto;
                padding: 11px 16px;
                color: #fff;
                background: #12284c;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 700;
                text-align: center;
            }

            .rechazada .novedad-boton {
                background: #f9423a;
            }

            .novedades-vacio {
                padding: 45px 25px;
                text-align: center;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
            }

            .novedades-vacio strong,
            .novedades-vacio span {
                display: block;
            }

            .novedades-vacio strong {
                margin-bottom: 8px;
                color: #12284c;
            }

            .novedades-vacio span {
                color: #777;
            }
		
			.novedad-acciones {
				margin-top: 12px;
			}

			.novedad-boton {
				display: inline-block;
				padding: 9px 14px;
				color: #fff !important;
				background: #12284c;
				border-radius: 6px;
				text-decoration: none;
				font-size: 12px;
				font-weight: 700;
			}

			.rechazada .novedad-boton {
				background: #f9423a;
			}

			.novedad-boton:hover {
				opacity: .9;
			}

            @media (max-width: 650px) {
                .novedad-card {
                    align-items: stretch;
                    flex-direction: column;
                }

                .novedad-boton {
                    width: 100%;
                    box-sizing: border-box;
                }

                .novedades-leer-todas button {
                    width: 100%;
                }
            }
        </style>

        <?php

        return ob_get_clean();
    }
);
