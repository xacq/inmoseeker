<?php

/**
 * 15 - INMOSEEKER REVISAR OFERTAS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * REVISAR OFERTAS
 *
 * Shortcode:
 * [revisar_ofertas]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| CAMBIO DE ESTADO
|--------------------------------------------------------------------------
*/

add_action(
    'admin_post_inmoseeker_actualizar_oferta',
    'inmoseeker_procesar_estado_oferta'
);


if (!function_exists('inmoseeker_procesar_estado_oferta')) {

    function inmoseeker_procesar_estado_oferta() {

        if (
            !is_user_logged_in()
            ||
            !current_user_can('manage_options')
        ) {
            wp_die(
                'No tienes permisos para realizar esta acción.'
            );
        }


        check_admin_referer(
            'inmoseeker_actualizar_oferta',
            'inmoseeker_nonce'
        );


        $oferta_id =
            isset($_POST['oferta_id'])
                ? absint($_POST['oferta_id'])
                : 0;


        $nuevo_estado =
            isset($_POST['nuevo_estado'])
                ? sanitize_key(
                    wp_unslash(
                        $_POST['nuevo_estado']
                    )
                )
                : '';


        $resultado =
            inmoseeker_service_update_estado_oferta(
                $oferta_id,
                $nuevo_estado
            );


        $redirect =
            isset($_POST['redirect_to'])
                ? esc_url_raw(
                    wp_unslash(
                        $_POST['redirect_to']
                    )
                )
                : home_url('/');


        $redirect =
            add_query_arg(
                'oferta_actualizada',
                $resultado !== false
                    ? '1'
                    : '0',
                $redirect
            );


        wp_safe_redirect($redirect);

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| SHORTCODE
|--------------------------------------------------------------------------
*/

add_shortcode(
    'revisar_ofertas',
    function () {

        /*
        |--------------------------------------------------------------------------
        | SEGURIDAD
        |--------------------------------------------------------------------------
        */

        if (
            !is_user_logged_in()
            ||
            !current_user_can('manage_options')
        ) {

            return '
                <div class="inmoseeker-admin-error">
                    No tienes permisos para revisar ofertas.
                </div>
            ';
        }


        /*
        |--------------------------------------------------------------------------
        | OBTENER OFERTAS
        |--------------------------------------------------------------------------
        */

        $ofertas =
            inmoseeker_service_get_ofertas_revision();


        $uid =
            function_exists('wp_unique_id')
                ? wp_unique_id(
                    'inmoseeker-admin-ofertas-'
                )
                : 'inmoseeker-admin-ofertas-'
                    . uniqid();


        ob_start();

        ?>


        <div
            id="<?php echo esc_attr($uid); ?>"
            class="inmoseeker-admin-ofertas"
        >


            <div class="ofertas-admin-header">

                <h2>
                    Revisar ofertas de inmuebles
                </h2>

                <p>
                    Ofertas pendientes de gestión por parte del administrador.
                </p>

            </div>


            <?php

            $resultado_actualizacion =
                isset($_GET['oferta_actualizada'])
                    ? sanitize_text_field(
                        wp_unslash(
                            $_GET['oferta_actualizada']
                        )
                    )
                    : '';

            ?>


            <?php if (
                $resultado_actualizacion === '1'
            ) : ?>

                <div class="oferta-mensaje ok">

                    Oferta actualizada correctamente.

                </div>

            <?php endif; ?>


            <?php if (
                $resultado_actualizacion === '0'
            ) : ?>

                <div class="oferta-mensaje error">

                    No fue posible actualizar la oferta.

                </div>

            <?php endif; ?>


            <?php

            $pendientes =
                array_filter(
                    $ofertas,
                    function ($oferta) {

                        return
                            $oferta->estado
                            === INMOSEEKER_ESTADO_PENDIENTE;
                    }
                );


            $contactadas =
                array_filter(
                    $ofertas,
                    function ($oferta) {

                        return
                            $oferta->estado
                            === INMOSEEKER_ESTADO_CONTACTADO;
                    }
                );

            ?>


            <div class="ofertas-resumen">

                <strong>
                    <?php echo esc_html(
                        count($ofertas)
                    ); ?>
                </strong>

                ofertas por gestionar

                ·

                <strong>
                    <?php echo esc_html(
                        count($pendientes)
                    ); ?>
                </strong>

                pendientes

                ·

                <strong>
                    <?php echo esc_html(
                        count($contactadas)
                    ); ?>
                </strong>

                contactadas

            </div>


            <?php if (empty($ofertas)) : ?>

                <div class="sin-ofertas">

                    No existen ofertas pendientes de gestión.

                </div>

            <?php else : ?>


                <div class="lista-ofertas">


                    <?php foreach ($ofertas as $oferta) : ?>


                        <?php

                        /*
                        |--------------------------------------------------------------------------
                        | USUARIO
                        |--------------------------------------------------------------------------
                        */

                        $usuario =
                            $oferta->usuario ?: [];


                        $nombre_usuario =
                            $usuario['nombre']
                            ?? 'Usuario';


                        $telefono =
                            $usuario['telefono']
                            ?? '';


                        $email =
                            !empty($oferta->email)
                                ? $oferta->email
                                : (
                                    $usuario['email']
                                    ?? ''
                                );


                        /*
                        |--------------------------------------------------------------------------
                        | SOLICITUD
                        |--------------------------------------------------------------------------
                        */

                        $datos = [];


                        if (
                            !empty($oferta->solicitud)
                            &&
                            !empty(
                                $oferta
                                    ->solicitud
                                    ->datos
                            )
                        ) {

                            $datos =
                                $oferta
                                    ->solicitud
                                    ->datos;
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


                        $precio_min =
                            $datos['precio_min']
                            ?? 0;


                        $precio_max =
                            $datos['precio_max']
                            ?? 0;


                        $moneda =
                            $datos['moneda']
                            ?? '';


                        $recamaras =
                            $datos['recamaras']
                            ?? [];


                        $banos =
                            $datos['banos']
                            ?? [];


						/*
						|--------------------------------------------------------------------------
						| USUARIO QUE CREÓ LA SOLICITUD
						|--------------------------------------------------------------------------
						*/

						$usuario_solicitud =
							!empty($oferta->solicitud->usuario)
							&&
							is_array($oferta->solicitud->usuario)
								? $oferta->solicitud->usuario
								: [];

						$nombre_solicitante =
							$usuario_solicitud['nombre']
							?? 'Usuario';

						$email_solicitante =
							$usuario_solicitud['email']
							?? '';

						$telefono_solicitante =
							$usuario_solicitud['telefono']
							?? '';

						$id_solicitante =
							!empty($oferta->solicitud->user_id)
								? (int) $oferta->solicitud->user_id
								: 0;
		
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
                        | ESTADO
                        |--------------------------------------------------------------------------
                        */

                        $estado =
                            sanitize_key(
                                $oferta->estado
                            );


                        $estado_visible =
                            inmoseeker_estado_texto(
                                $estado
                            );

                        ?>


                        <article
                            class="
                                oferta-admin-card
                                estado-<?php
                                    echo esc_attr(
                                        $estado
                                    );
                                ?>
                            "
                        >


                            <div class="oferta-card-header">


                                <div>

                                    <span class="oferta-id">

                                        Oferta
                                        #<?php echo esc_html(
                                            $oferta->id
                                        ); ?>

                                    </span>


                                    <?php echo wp_kses_post(
                                        inmoseeker_badge_estado(
                                            $estado
                                        )
                                    ); ?>

                                </div>


                                <span class="oferta-fecha">

                                    <?php echo esc_html(
                                        inmoseeker_fecha(
                                            $oferta->created_at
                                        )
                                    ); ?>

                                </span>


                            </div>


                            <!-- SOLICITUD -->

                            <section
                                class="oferta-bloque solicitud-relacionada"
                            >


                                <h3>
                                    Solicitud relacionada
                                </h3>


                                <div class="solicitud-admin-resumen">


                                    <strong>

                                        Solicitud
                                        #<?php echo esc_html(
                                            $oferta->solicitud_id
                                        ); ?>

                                    </strong>


                                    <?php if ($operacion) : ?>

                                        <span>

                                            <?php echo esc_html(
                                                $operacion
                                            ); ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php if ($tipos) : ?>

                                        <span>

                                            <?php echo esc_html(
                                                implode(
                                                    ' / ',
                                                    $tipos
                                                )
                                            ); ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php if ($ciudades) : ?>

                                        <span>

                                            📍

                                            <?php echo esc_html(
                                                implode(
                                                    ' / ',
                                                    $ciudades
                                                )
                                            ); ?>


                                            <?php if ($zona) : ?>

                                                ·

                                                <?php echo esc_html(
                                                    $zona
                                                ); ?>

                                            <?php endif; ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php if ($precio_texto) : ?>

                                        <span>

                                            Presupuesto:

                                            <strong>
                                                <?php echo esc_html(
                                                    $precio_texto
                                                ); ?>
                                            </strong>

                                        </span>

                                    <?php endif; ?>


                                    <?php if ($recamaras) : ?>

                                        <span>

                                            🛏

                                            <?php echo esc_html(
                                                implode(
                                                    ', ',
                                                    $recamaras
                                                )
                                            ); ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php if ($banos) : ?>

                                        <span>

                                            🚿

                                            <?php echo esc_html(
                                                implode(
                                                    ', ',
                                                    $banos
                                                )
                                            ); ?>

                                        </span>

                                    <?php endif; ?>


                                </div>


                            </section>

										
							<!-- USUARIO QUE CREÓ LA SOLICITUD -->

							<section class="oferta-bloque">

								<h3>
									Usuario que creó la solicitud
								</h3>

								<div class="oferente-grid">

									<div>

										<span class="campo-label">
											Usuario
										</span>

										<strong>
											<?php echo esc_html(
												$nombre_solicitante
											); ?>
										</strong>

									</div>


									<div>

										<span class="campo-label">
											ID usuario
										</span>

										<strong>
											#<?php echo esc_html(
												$id_solicitante
											); ?>
										</strong>

									</div>


									<div>

										<span class="campo-label">
											Email
										</span>

										<?php if ($email_solicitante) : ?>

											<a href="mailto:<?php echo esc_attr(
												$email_solicitante
											); ?>">
												<?php echo esc_html(
													$email_solicitante
												); ?>
											</a>

										<?php else : ?>

											<span>No registrado</span>

										<?php endif; ?>

									</div>


									<div>

										<span class="campo-label">
											Teléfono
										</span>

										<?php if ($telefono_solicitante) : ?>

											<a href="tel:<?php echo esc_attr(
												preg_replace(
													'/[^0-9+]/',
													'',
													$telefono_solicitante
												)
											); ?>">
												<?php echo esc_html(
													$telefono_solicitante
												); ?>
											</a>

										<?php else : ?>

											<span>No registrado</span>

										<?php endif; ?>

									</div>

								</div>

							</section>
										

                            <!-- USUARIO -->

                            <section class="oferta-bloque">


                                <h3>
                                    Usuario que ofrece una solución inmobiliaria
                                </h3>


                                <div class="oferente-grid">


                                    <div>

                                        <span class="campo-label">
                                            Usuario
                                        </span>

                                        <strong>
                                            <?php echo esc_html(
                                                $nombre_usuario
                                            ); ?>
                                        </strong>

                                    </div>


                                    <div>

                                        <span class="campo-label">
                                            ID usuario
                                        </span>

                                        <strong>

                                            #<?php echo esc_html(
                                                $oferta->usuario_id
                                            ); ?>

                                        </strong>

                                    </div>


                                    <div>

                                        <span class="campo-label">
                                            Email
                                        </span>


                                        <?php if ($email) : ?>

                                            <a
                                                href="mailto:<?php
                                                    echo esc_attr(
                                                        $email
                                                    );
                                                ?>"
                                            >

                                                <?php echo esc_html(
                                                    $email
                                                ); ?>

                                            </a>

                                        <?php else : ?>

                                            <span>
                                                No registrado
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <div>

                                        <span class="campo-label">
                                            Teléfono
                                        </span>


                                        <?php if ($telefono) : ?>

                                            <a
                                                href="tel:<?php
                                                    echo esc_attr(
                                                        preg_replace(
                                                            '/[^0-9+]/',
                                                            '',
                                                            $telefono
                                                        )
                                                    );
                                                ?>"
                                            >

                                                <?php echo esc_html(
                                                    $telefono
                                                ); ?>

                                            </a>

                                        <?php else : ?>

                                            <span>
                                                No registrado
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                </div>


                            </section>


                            <!-- INMUEBLE -->

                            <section class="oferta-bloque">


                                <h3>
                                    Información del inmueble ofrecido
                                </h3>


                                <?php if (
                                    !empty(
                                        $oferta->enlace_inmueble
                                    )
                                ) : ?>


                                    <div class="campo-oferta">

                                        <span class="campo-label">
                                            Enlace del inmueble
                                        </span>


                                        <a
                                            href="<?php echo esc_url(
                                                $oferta->enlace_inmueble
                                            ); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn-ver-inmueble"
                                        >
                                            Ver inmueble ↗
                                        </a>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    !empty(
                                        $oferta
                                            ->informacion_inmueble
                                    )
                                ) : ?>


                                    <div class="campo-oferta">

                                        <span class="campo-label">
                                            Información proporcionada
                                        </span>


                                        <div class="informacion-inmueble">

                                            <?php echo nl2br(
                                                esc_html(
                                                    $oferta
                                                        ->informacion_inmueble
                                                )
                                            ); ?>

                                        </div>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    empty($oferta->enlace_inmueble)
                                    &&
                                    empty(
                                        $oferta
                                            ->informacion_inmueble
                                    )
                                ) : ?>

                                    <div class="sin-informacion">

                                        El usuario no proporcionó
                                        información textual adicional.

                                    </div>

                                <?php endif; ?>


                            </section>


                            <!-- FOTOS -->

                            <?php if (
                                !empty($oferta->imagenes)
                            ) : ?>


                                <section class="oferta-bloque">


                                    <h3>

                                        Fotografías

                                        <span class="contador-fotos">

                                            <?php echo esc_html(
                                                count(
                                                    $oferta->imagenes
                                                )
                                            ); ?>

                                        </span>

                                    </h3>


                                    <div class="oferta-galeria">


                                        <?php foreach (
                                            $oferta->imagenes
                                            as $imagen
                                        ) : ?>


                                            <?php

                                            $url =
                                                wp_get_attachment_url(
                                                    $imagen
                                                        ->attachment_id
                                                );

                                            ?>


                                            <?php if ($url) : ?>

                                                <a
                                                    href="<?php
                                                        echo esc_url(
                                                            $url
                                                        );
                                                    ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="oferta-foto"
                                                >

                                                    <?php

                                                    echo
                                                        wp_get_attachment_image(
                                                            $imagen
                                                                ->attachment_id,
                                                            'medium',
                                                            false,
                                                            [
                                                                'loading'
                                                                    => 'lazy'
                                                            ]
                                                        );

                                                    ?>

                                                </a>

                                            <?php endif; ?>


                                        <?php endforeach; ?>


                                    </div>


                                </section>


                            <?php endif; ?>


                            <!-- ACCIONES -->

                            <section class="oferta-acciones">


                                <?php

                                /*
                                 * En esta pantalla solo existen
                                 * pendiente/contactado.
                                 *
                                 * Seleccionar o descartar mueve
                                 * la oferta a Gestionadas.
                                 */

                                $acciones = [];


                                if (
                                    $estado ===
                                    INMOSEEKER_ESTADO_PENDIENTE
                                ) {

                                    $acciones[
                                        INMOSEEKER_ESTADO_CONTACTADO
                                    ] =
                                        'Marcar contactado';
                                }


                                if (
                                    $estado ===
                                    INMOSEEKER_ESTADO_CONTACTADO
                                ) {

                                    $acciones[
                                        INMOSEEKER_ESTADO_PENDIENTE
                                    ] =
                                        'Volver a pendiente';
                                }


                                $acciones[
                                    INMOSEEKER_ESTADO_SELECCIONADA
                                ] =
                                    'Seleccionar';


                                $acciones[
                                    INMOSEEKER_ESTADO_DESCARTADA
                                ] =
                                    'Descartar';

                                ?>


                                <?php foreach (
                                    $acciones
                                    as $nuevo_estado =>
                                    $texto
                                ) : ?>


                                    <form
                                        method="post"
                                        action="<?php echo esc_url(
                                            admin_url(
                                                'admin-post.php'
                                            )
                                        ); ?>"
                                    >


                                        <input
                                            type="hidden"
                                            name="action"
                                            value="inmoseeker_actualizar_oferta"
                                        >


                                        <input
                                            type="hidden"
                                            name="oferta_id"
                                            value="<?php echo esc_attr(
                                                $oferta->id
                                            ); ?>"
                                        >


                                        <input
                                            type="hidden"
                                            name="nuevo_estado"
                                            value="<?php echo esc_attr(
                                                $nuevo_estado
                                            ); ?>"
                                        >


                                        <input
                                            type="hidden"
                                            name="redirect_to"
                                            value="<?php echo esc_url(
                                                remove_query_arg(
                                                    'oferta_actualizada'
                                                )
                                            ); ?>"
                                        >


                                        <?php

                                        wp_nonce_field(
                                            'inmoseeker_actualizar_oferta',
                                            'inmoseeker_nonce'
                                        );

                                        ?>


                                        <button
                                            type="submit"
                                            class="
                                                accion-oferta
                                                accion-<?php
                                                    echo esc_attr(
                                                        $nuevo_estado
                                                    );
                                                ?>
                                            "
                                        >

                                            <?php echo esc_html(
                                                $texto
                                            ); ?>

                                        </button>


                                    </form>


                                <?php endforeach; ?>


                            </section>


                        </article>


                    <?php endforeach; ?>


                </div>


            <?php endif; ?>


        </div>


        <style>

        #<?php echo esc_html($uid); ?> {
            width: 100%;
            font-family: inherit;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header {
            margin-bottom: 20px;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header h2 {
            margin: 0 0 5px;
            color: #12284C;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header p {
            margin: 0;
            color: #777;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-resumen {
            margin-bottom: 15px;
            padding: 10px 14px;
            background: #f6f7f9;
            border-radius: 6px;
            color: #555;
            font-size: 14px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-mensaje {
            padding: 12px 15px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-mensaje.ok {
            background: #edf8f0;
            color: #176b32;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-mensaje.error {
            background: #fff0f0;
            color: #a02020;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-admin-card {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-left: 4px solid #F9423A;
            border-radius: 8px;
            margin-bottom: 20px;
            padding: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        #<?php echo esc_html($uid); ?>
        .oferta-admin-card.estado-contactado {
            border-left-color: #d39e00;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-id {
            color: #12284C;
            font-size: 17px;
            font-weight: 700;
            margin-right: 8px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-fecha {
            color: #999;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-bloque {
            padding: 16px 0;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-bloque h3 {
            margin: 0 0 12px;
            color: #12284C;
            font-size: 15px;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-admin-resumen {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-admin-resumen span {
            padding: 5px 8px;
            background: #f6f7f9;
            border-radius: 4px;
            font-size: 12px;
            color: #555;
        }

        #<?php echo esc_html($uid); ?>
        .oferente-grid {
            display: grid;
            grid-template-columns:
                1.2fr
                100px
                1.2fr
                1fr;
            gap: 15px;
        }

        #<?php echo esc_html($uid); ?>
        .campo-label {
            display: block;
            margin-bottom: 4px;
            color: #999;
            font-size: 11px;
            text-transform: uppercase;
        }

        #<?php echo esc_html($uid); ?>
        .campo-oferta {
            margin-bottom: 15px;
        }

        #<?php echo esc_html($uid); ?>
        .informacion-inmueble {
            padding: 12px;
            background: #f7f8fa;
            border-radius: 6px;
            color: #444;
            line-height: 1.55;
        }

        #<?php echo esc_html($uid); ?>
        .btn-ver-inmueble {
            display: inline-block;
            background: #12284C;
            color: #fff;
            padding: 8px 12px;
            border-radius: 5px;
            text-decoration: none;
        }

        #<?php echo esc_html($uid); ?>
        .btn-ver-inmueble:hover {
            background: #F9423A;
            color: #fff;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-galeria {
            display: grid;
            grid-template-columns:
                repeat(5,minmax(0,1fr));
            gap: 8px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-foto {
            display: block;
            aspect-ratio: 4 / 3;
            border-radius: 6px;
            overflow: hidden;
            background: #eee;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-foto img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        #<?php echo esc_html($uid); ?>
        .contador-fotos {
            margin-left: 5px;
            font-size: 11px;
            background: #12284C;
            color: #fff;
            padding: 2px 6px;
            border-radius: 10px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 16px;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-acciones form {
            margin: 0;
        }

        #<?php echo esc_html($uid); ?>
        .accion-oferta {
            border: 1px solid #ddd;
            background: #fff;
            color: #12284C;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .accion-contactado:hover {
            border-color: #d39e00;
            color: #9b7100;
        }

        #<?php echo esc_html($uid); ?>
        .accion-seleccionada:hover {
            border-color: #218838;
            color: #176b32;
        }

        #<?php echo esc_html($uid); ?>
        .accion-descartada:hover {
            border-color: #F9423A;
            color: #F9423A;
        }

        #<?php echo esc_html($uid); ?>
        .sin-ofertas,
        #<?php echo esc_html($uid); ?>
        .sin-informacion {
            padding: 20px;
            text-align: center;
            color: #888;
            border: 1px dashed #ddd;
            border-radius: 6px;
        }

        @media (max-width: 850px) {

            #<?php echo esc_html($uid); ?>
            .oferente-grid {
                grid-template-columns: 1fr;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-galeria {
                grid-template-columns:
                    repeat(3,minmax(0,1fr));
            }
        }

        @media (max-width: 550px) {

            #<?php echo esc_html($uid); ?>
            .oferta-card-header {
                display: block;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-fecha {
                display: block;
                margin-top: 8px;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-galeria {
                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }
        }

        </style>

        <?php

        return ob_get_clean();
    }
);
