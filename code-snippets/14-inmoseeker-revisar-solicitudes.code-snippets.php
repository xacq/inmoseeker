<?php

/**
 * 14 - INMOSEEKER REVISAR SOLICITUDES
 */
/**
 * ==========================================================
 * INMOSEEKER
 * REVISAR SOLICITUDES
 *
 * Shortcode:
 * [revisar_solicitudes]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


add_shortcode(
    'revisar_solicitudes',
    function () {

        /*
        |--------------------------------------------------------------------------
        | SEGURIDAD
        |--------------------------------------------------------------------------
        */

        if (!is_user_logged_in()) {

            return '
                <div class="inmoseeker-admin-msg">
                    Debes iniciar sesión para acceder a esta página.
                </div>
            ';
        }


        if (!current_user_can('manage_options')) {

            return '
                <div class="inmoseeker-admin-msg">
                    No tienes permisos para acceder a esta página.
                </div>
            ';
        }


        /*
        |--------------------------------------------------------------------------
        | PROCESAR APROBACIÓN
        |--------------------------------------------------------------------------
        */

        if (
            isset($_POST['inmoseeker_marcar_leida'])
            &&
            isset($_POST['solicitud_id'])
        ) {

            /*
             * Nonce
             */

            if (
                !isset($_POST['inmoseeker_nonce'])
                ||
                !wp_verify_nonce(
                    sanitize_text_field(
                        wp_unslash(
                            $_POST['inmoseeker_nonce']
                        )
                    ),
                    'inmoseeker_marcar_leida'
                )
            ) {

                return '
                    <div class="inmoseeker-admin-msg error">
                        Error de seguridad. Intenta nuevamente.
                    </div>
                ';
            }


            /*
             * ID
             */

            $solicitud_id =
                absint(
                    $_POST['solicitud_id']
                );


            if ($solicitud_id > 0) {

                $resultado =
                    inmoseeker_service_aprobar_solicitud(
                        $solicitud_id
                    );


                /*
                 * $wpdb->update puede devolver:
                 *
                 * false = error
                 * 0     = nada actualizado
                 * 1     = actualizado
                 */

                if ($resultado !== false) {

                    $url_actual =
                        get_permalink();


                    $url_actual =
                        add_query_arg(
                            'solicitud_aprobada',
                            '1',
                            $url_actual
                        );


                    wp_safe_redirect(
                        $url_actual
                    );

                    exit;
                }


                return '
                    <div class="inmoseeker-admin-msg error">
                        No fue posible aprobar la solicitud.
                    </div>
                ';
            }
        }

		/*
		|--------------------------------------------------------------------------
		| PROCESAR RECHAZO
		|--------------------------------------------------------------------------
		*/

		if (
			isset($_POST['inmoseeker_rechazar'])
			&&
			isset($_POST['solicitud_id'])
		) {

			if (
				!isset($_POST['inmoseeker_rechazo_nonce'])
				||
				!wp_verify_nonce(
					sanitize_text_field(
						wp_unslash(
							$_POST['inmoseeker_rechazo_nonce']
						)
					),
					'inmoseeker_rechazar_solicitud'
				)
			) {

				return '
					<div class="inmoseeker-admin-msg error">
						Error de seguridad. Intenta nuevamente.
					</div>
				';
			}

			$solicitud_id =
				absint($_POST['solicitud_id']);

			$motivo =
				$_POST['motivo_rechazo'] ?? '';

			$resultado =
				inmoseeker_service_rechazar_solicitud(
					$solicitud_id,
					$motivo
				);

			if (is_wp_error($resultado)) {

				return '
					<div class="inmoseeker-admin-msg error">'
						. esc_html(
							$resultado->get_error_message()
						)
					. '</div>
				';
			}

			$url_actual =
				add_query_arg(
					'solicitud_rechazada',
					'1',
					get_permalink()
				);

			wp_safe_redirect($url_actual);

			exit;
		}
		
		
        /*
        |--------------------------------------------------------------------------
        | MENSAJE
        |--------------------------------------------------------------------------
        */

        $mensaje = '';


        if (
            isset($_GET['solicitud_aprobada'])
            &&
            sanitize_text_field(
                wp_unslash(
                    $_GET['solicitud_aprobada']
                )
            ) === '1'
        ) {

            $mensaje = '
                <div class="inmoseeker-admin-msg success">

                    <strong>
                        Solicitud aprobada correctamente.
                    </strong>

                    La solicitud ahora está disponible
                    en el listado público.

                </div>
            ';
        }
		if (
			isset($_GET['solicitud_rechazada'])
			&&
			sanitize_text_field(
				wp_unslash(
					$_GET['solicitud_rechazada']
				)
			) === '1'
		) {

			$mensaje = '
				<div class="inmoseeker-admin-msg success">

					<strong>
						Solicitud rechazada correctamente.
					</strong>

					El usuario fue notificado por correo electrónico.

				</div>
			';
		}


        /*
        |--------------------------------------------------------------------------
        | SOLICITUDES PENDIENTES
        |--------------------------------------------------------------------------
        */

        $solicitudes =
            inmoseeker_service_get_pendientes();


        /*
        |--------------------------------------------------------------------------
        | SIN SOLICITUDES
        |--------------------------------------------------------------------------
        */

        if (empty($solicitudes)) {

            return '

                <div class="inmoseeker-revision">

                    ' . $mensaje . '

                    <div class="inmoseeker-empty">

                        <strong>
                            No hay solicitudes pendientes de revisión.
                        </strong>

                        <span>
                            Todas las solicitudes han sido revisadas.
                        </span>

                    </div>

                </div>
            ';
        }


        /*
        |--------------------------------------------------------------------------
        | HTML
        |--------------------------------------------------------------------------
        */

        ob_start();

        ?>

        <div class="inmoseeker-revision">


            <?php echo wp_kses_post($mensaje); ?>


            <div class="inmoseeker-revision-header">

                <div>

                    <h2>
                        Revisar solicitudes
                    </h2>

                    <p>

                        Solicitudes pendientes de revisión:

                        <strong>
                            <?php echo esc_html(
                                count($solicitudes)
                            ); ?>
                        </strong>

                    </p>

                </div>

            </div>


            <div class="inmoseeker-revision-list">


                <?php foreach ($solicitudes as $solicitud) : ?>


                    <?php

                    /*
                    |--------------------------------------------------------------------------
                    | DATOS NORMALIZADOS
                    |--------------------------------------------------------------------------
                    */

                    $datos =
                        $solicitud->datos ?? [];

					$usuario =
						$solicitud->usuario ?? [];

					$usuario_nombre =
						$usuario['nombre'] ?? '';

					$usuario_email =
						$usuario['email'] ?? '';

					$usuario_telefono =
						$usuario['telefono'] ?? '';		

                    $operacion =
                        $datos['operacion'] ?? '';


                    $tipos =
                        $datos['tipo_propiedad'] ?? [];


                    $ciudades =
                        $datos['ciudad'] ?? [];


                    $zona =
                        $datos['zona'] ?? '';


                    $colonia =
                        $datos['colonia'] ?? '';


                    $codigo_postal =
                        $datos['codigo_postal'] ?? '';


                    $precio_min =
                        $datos['precio_min'] ?? 0;


                    $precio_max =
                        $datos['precio_max'] ?? 0;


                    $moneda =
                        $datos['moneda'] ?? '';


                    $amueblado =
                        $datos['amueblado'] ?? [];


                    $recamaras =
                        $datos['recamaras'] ?? [];


                    $banos =
                        $datos['banos'] ?? [];


                    $sup_min =
                        $datos['superficie_min'] ?? 0;


                    $sup_max =
                        $datos['superficie_max'] ?? 0;


                    $mas_informacion =
                        $datos['descripcion'] ?? '';


                    /*
                    |--------------------------------------------------------------------------
                    | TEXTOS
                    |--------------------------------------------------------------------------
                    */

                    $tipos_texto =
                        implode(
                            ', ',
                            $tipos
                        );


                    $ciudades_texto =
                        implode(
                            ', ',
                            $ciudades
                        );


                    $amueblado_texto =
                        implode(
                            ', ',
                            $amueblado
                        );


                    $recamaras_texto =
                        implode(
                            ', ',
                            $recamaras
                        );


                    $banos_texto =
                        implode(
                            ', ',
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
                        $sup_min
                        ||
                        $sup_max
                    ) {

                        if ($sup_min) {

                            $superficie_texto .=
                                number_format(
                                    (float) $sup_min,
                                    0
                                );
                        }


                        if (
                            $sup_min
                            &&
                            $sup_max
                        ) {

                            $superficie_texto .=
                                ' - ';
                        }


                        if ($sup_max) {

                            $superficie_texto .=
                                number_format(
                                    (float) $sup_max,
                                    0
                                );
                        }


                        $superficie_texto .=
                            ' m²';
                    }

                    ?>


                    <article class="inmoseeker-revision-card">


                        <!-- CABECERA -->

                        <div class="inmoseeker-card-header">


                            <div>

                                <span class="inmoseeker-status">
                                    PENDIENTE
                                </span>


                                <span class="inmoseeker-id">

                                    Solicitud #

                                    <?php echo esc_html(
                                        $solicitud->id
                                    ); ?>

                                </span>

                            </div>


                            <span class="inmoseeker-date">

                                <?php echo esc_html(
                                    inmoseeker_fecha(
                                        $solicitud->created_at
                                    )
                                ); ?>

                            </span>


                        </div>


                        <!-- DATOS -->

                        <div class="inmoseeker-card-body">

						
							<div class="inmoseeker-contacto-row">

								<div class="inmoseeker-contacto-item">

									<strong>Usuario</strong>

									<span>
										<?php echo esc_html(
											$usuario_nombre ?: 'No disponible'
										); ?>
									</span>

								</div>


								<div class="inmoseeker-contacto-item">

									<strong>Correo electrónico</strong>

									<span>

										<?php if ($usuario_email) : ?>

											<a href="mailto:<?php echo esc_attr(
												$usuario_email
											); ?>">
												<?php echo esc_html(
													$usuario_email
												); ?>
											</a>

										<?php else : ?>

											No disponible

										<?php endif; ?>

									</span>

								</div>


								<div class="inmoseeker-contacto-item">

									<strong>Teléfono de contacto</strong>

									<span>

										<?php if ($usuario_telefono) : ?>

											<a href="tel:<?php echo esc_attr(
												preg_replace(
													'/[^0-9+]/',
													'',
													$usuario_telefono
												)
											); ?>">
												<?php echo esc_html(
													$usuario_telefono
												); ?>
											</a>

										<?php else : ?>

											No registrado

										<?php endif; ?>

									</span>

								</div>

							</div>						
						

                            <div class="inmoseeker-detail">

                                <strong>
                                    Operación
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $operacion
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Tipo de inmueble
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $tipos_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Ciudad
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $ciudades_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Zona / Residencial
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $zona
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Colonia
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $colonia
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Código postal
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $codigo_postal
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Presupuesto
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $precio_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Recámaras
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $recamaras_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Baños
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $banos_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Amueblado
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $amueblado_texto
                                    ); ?>
                                </span>

                            </div>


                            <div class="inmoseeker-detail">

                                <strong>
                                    Superficie
                                </strong>

                                <span>
                                    <?php echo esc_html(
                                        $superficie_texto
                                    ); ?>
                                </span>

                            </div>


                            <?php if ($mas_informacion) : ?>

                                <div class="inmoseeker-detail full">

                                    <strong>
                                        Información adicional
                                    </strong>

                                    <span>

                                        <?php echo nl2br(
                                            esc_html(
                                                $mas_informacion
                                            )
                                        ); ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                        </div>


						<!-- ACCIONES -->

						<div class="inmoseeker-card-footer">

							<form
								method="post"
								class="inmoseeker-aprobar-form"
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
									value="<?php echo esc_attr(
										$solicitud->id
									); ?>"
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


							<form
								method="post"
								class="inmoseeker-rechazo-form"
								onsubmit="return confirm(
									'¿Confirmas el rechazo de esta solicitud?'
								);"
							>

								<?php

								wp_nonce_field(
									'inmoseeker_rechazar_solicitud',
									'inmoseeker_rechazo_nonce'
								);

								?>

								<input
									type="hidden"
									name="solicitud_id"
									value="<?php echo esc_attr(
										$solicitud->id
									); ?>"
								>

								<textarea
									name="motivo_rechazo"
									rows="3"
									minlength="5"
									maxlength="1000"
									required
									placeholder="Indica el motivo del rechazo o las correcciones necesarias..."
								></textarea>

								<button
									type="submit"
									name="inmoseeker_rechazar"
									value="1"
									class="inmoseeker-reject-button"
								>
									Rechazar solicitud
								</button>

							</form>

						</div>


                    </article>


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

                box-shadow:
                    0 3px 12px rgba(0,0,0,.05);
            }


            .inmoseeker-card-header {

                display: flex;

                justify-content: space-between;

                align-items: center;

                gap: 20px;

                padding: 18px 22px;

                background: #f8f9fb;

                border-bottom:
                    1px solid #e5e5e5;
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

                grid-template-columns:
                    repeat(
                        2,
                        minmax(0, 1fr)
                    );
            }


            .inmoseeker-detail {

                padding: 15px 22px;

                border-bottom:
                    1px solid #eee;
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
				display: grid;
				grid-template-columns:
					minmax(180px, auto)
					minmax(300px, 1fr);
				align-items: end;
				gap: 18px;
				padding: 18px 22px;
				background: #fafafa;
			}

			.inmoseeker-aprobar-form,
			.inmoseeker-rechazo-form {
				margin: 0;
			}

			.inmoseeker-rechazo-form {
				display: grid;
				gap: 10px;
			}

			.inmoseeker-rechazo-form textarea {
				width: 100%;
				min-height: 85px;
				padding: 11px 13px;
				border: 1px solid #d1d5db;
				border-radius: 6px;
				resize: vertical;
				box-sizing: border-box;
				font-family: inherit;
			}

			.inmoseeker-reject-button {
				justify-self: end;
				border: none;
				border-radius: 6px;
				background: #b91c1c;
				color: #fff;
				padding: 12px 20px;
				font-size: 14px;
				font-weight: 700;
				cursor: pointer;
			}

			.inmoseeker-reject-button:hover {
				background: #7f1d1d;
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

                background: #F9423A;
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

                border:
                    1px solid #b8e0c8;
            }


            .inmoseeker-admin-msg.error {

                background: #fdecec;

                color: #9b1c1c;

                border:
                    1px solid #f3b4b4;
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

			.inmoseeker-contacto-row {
				grid-column: 1 / -1;
				display: grid;
				grid-template-columns: repeat(3, minmax(0, 1fr));
				background: #f8f9fb;
				border-bottom: 1px solid #e5e7eb;
			}

			.inmoseeker-contacto-item {
				min-width: 0;
				padding: 15px 22px;
				border-right: 1px solid #e5e7eb;
			}

			.inmoseeker-contacto-item:last-child {
				border-right: none;
			}

			.inmoseeker-contacto-item strong {
				display: block;
				margin-bottom: 5px;
				color: #12284c;
				font-size: 13px;
			}

			.inmoseeker-contacto-item span,
			.inmoseeker-contacto-item a {
				color: #333;
				font-size: 15px;
				overflow-wrap: anywhere;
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
					grid-template-columns: 1fr;
					align-items: stretch;
				}

				.inmoseeker-card-footer form,
				.inmoseeker-read-button,
				.inmoseeker-reject-button {
					width: 100%;
				}

				.inmoseeker-reject-button {
					justify-self: stretch;
				}


                .inmoseeker-read-button {

                    width: 100%;
                }
				.inmoseeker-contacto-row {
					grid-template-columns: 1fr;
				}

				.inmoseeker-contacto-item {
					border-right: none;
					border-bottom: 1px solid #e5e7eb;
				}

				.inmoseeker-contacto-item:last-child {
					border-bottom: none;
				}

            }

        </style>

        <?php

        return ob_get_clean();
    }
);
