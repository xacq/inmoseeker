<?php

/**
 * 16 - INMOSEEKER OFERTAS GESTIONADAS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * OFERTAS GESTIONADAS
 *
 * Shortcode:
 * [ofertas_gestionadas]
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


add_shortcode(
    'ofertas_gestionadas',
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
                    No tienes permisos para acceder a esta página.
                </div>
            ';
        }


        /*
        |--------------------------------------------------------------------------
        | OFERTAS
        |--------------------------------------------------------------------------
        */

        $ofertas =
            inmoseeker_service_get_ofertas_gestionadas();


        $uid =
            function_exists('wp_unique_id')
                ? wp_unique_id(
                    'inmoseeker-ofertas-gestionadas-'
                )
                : 'inmoseeker-ofertas-gestionadas-'
                    . uniqid();


        /*
        |--------------------------------------------------------------------------
        | MENSAJE
        |--------------------------------------------------------------------------
        */

        $resultado =
            isset($_GET['oferta_actualizada'])
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET['oferta_actualizada']
                    )
                )
                : '';


        ob_start();

        ?>


        <div
            id="<?php echo esc_attr($uid); ?>"
            class="inmoseeker-ofertas-gestionadas"
        >


            <div class="gestionadas-header">

                <h2>
                    Ofertas gestionadas
                </h2>

                <p>
                    Historial de ofertas seleccionadas y descartadas.
                </p>

            </div>


            <?php if ($resultado === '1') : ?>

                <div class="gestionadas-msg ok">
                    Oferta actualizada correctamente.
                </div>

            <?php endif; ?>


            <?php if ($resultado === '0') : ?>

                <div class="gestionadas-msg error">
                    No fue posible actualizar la oferta.
                </div>

            <?php endif; ?>


            <?php

            $seleccionadas =
                array_filter(
                    $ofertas,
                    function ($oferta) {

                        return
                            $oferta->estado
                            === INMOSEEKER_ESTADO_SELECCIONADA;
                    }
                );


            $descartadas =
                array_filter(
                    $ofertas,
                    function ($oferta) {

                        return
                            $oferta->estado
                            === INMOSEEKER_ESTADO_DESCARTADA;
                    }
                );

            ?>


            <div class="gestionadas-resumen">

                <strong>
                    <?php echo esc_html(
                        count($ofertas)
                    ); ?>
                </strong>

                gestionadas

                ·

                <strong>
                    <?php echo esc_html(
                        count($seleccionadas)
                    ); ?>
                </strong>

                seleccionadas

                ·

                <strong>
                    <?php echo esc_html(
                        count($descartadas)
                    ); ?>
                </strong>

                descartadas

            </div>


            <?php if (empty($ofertas)) : ?>

                <div class="sin-gestionadas">

                    No existen ofertas gestionadas actualmente.

                </div>

            <?php else : ?>


                <div class="lista-gestionadas">


                    <?php foreach ($ofertas as $oferta) : ?>


                        <?php

                        /*
                        |--------------------------------------------------------------------------
                        | ESTADO
                        |--------------------------------------------------------------------------
                        */

                        $estado =
                            sanitize_key(
                                $oferta->estado
                            );


                        /*
                        |--------------------------------------------------------------------------
                        | USUARIO
                        |--------------------------------------------------------------------------
                        */

                        $usuario =
                            $oferta->usuario ?: [];


                        $nombre =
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
                                $oferta->solicitud->datos
                            )
                        ) {

                            $datos =
                                $oferta->solicitud->datos;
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

                        ?>


                        <article
                            class="
                                gestionada-card
                                estado-<?php
                                    echo esc_attr($estado);
                                ?>
                            "
                        >


                            <div class="gestionada-header-card">


                                <div>

                                    <strong class="oferta-id">

                                        Oferta
                                        #<?php echo esc_html(
                                            $oferta->id
                                        ); ?>

                                    </strong>


                                    <?php echo wp_kses_post(
                                        inmoseeker_badge_estado(
                                            $estado
                                        )
                                    ); ?>

                                </div>


                                <span class="fecha">

                                    <?php echo esc_html(
                                        inmoseeker_fecha(
                                            $oferta->updated_at
                                        )
                                    ); ?>

                                </span>


                            </div>


                            <!-- SOLICITUD -->

                            <section class="gestionada-bloque">

                                <h3>
                                    Solicitud relacionada
                                </h3>


                                <div class="solicitud-resumen">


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


                                </div>

                            </section>


                            <!-- USUARIO -->

                            <section class="gestionada-bloque">

                                <h3>
                                    Usuario que ofreció
                                </h3>


                                <div class="usuario-grid">


                                    <div>

                                        <span class="campo-label">
                                            Usuario
                                        </span>

                                        <strong>
                                            <?php echo esc_html(
                                                $nombre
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

                            <section class="gestionada-bloque">


                                <h3>
                                    Inmueble ofrecido
                                </h3>


                                <?php if (
                                    $oferta->enlace_inmueble
                                ) : ?>

                                    <p>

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

                                    </p>

                                <?php endif; ?>


                                <?php if (
                                    $oferta->informacion_inmueble
                                ) : ?>

                                    <div class="informacion-inmueble">

                                        <?php echo nl2br(
                                            esc_html(
                                                $oferta
                                                    ->informacion_inmueble
                                            )
                                        ); ?>

                                    </div>

                                <?php endif; ?>


                            </section>


                            <!-- FOTOGRAFÍAS -->

                            <?php if (
                                !empty($oferta->imagenes)
                            ) : ?>


                                <section class="gestionada-bloque">


                                    <h3>
                                        Fotografías
                                    </h3>


                                    <div class="gestionada-galeria">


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
                                                >

                                                    <?php echo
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

                            <?php if (
                                $estado ===
                                INMOSEEKER_ESTADO_DESCARTADA
                            ) : ?>


                                <section class="gestionada-acciones">


                                    <span class="reactivar-texto">
                                        Reactivar oferta:
                                    </span>


                                    <?php

                                    $reactivar = [

                                        INMOSEEKER_ESTADO_PENDIENTE
                                            => 'Volver a pendiente',

                                        INMOSEEKER_ESTADO_CONTACTADO
                                            => 'Volver a contactado'

                                    ];

                                    ?>


                                    <?php foreach (
                                        $reactivar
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
                                                value="<?php
                                                    echo esc_attr(
                                                        $oferta->id
                                                    );
                                                ?>"
                                            >


                                            <input
                                                type="hidden"
                                                name="nuevo_estado"
                                                value="<?php
                                                    echo esc_attr(
                                                        $nuevo_estado
                                                    );
                                                ?>"
                                            >


                                            <input
                                                type="hidden"
                                                name="redirect_to"
                                                value="<?php
                                                    echo esc_url(
                                                        remove_query_arg(
                                                            'oferta_actualizada'
                                                        )
                                                    );
                                                ?>"
                                            >


                                            <?php

                                            wp_nonce_field(
                                                'inmoseeker_actualizar_oferta',
                                                'inmoseeker_nonce'
                                            );

                                            ?>


                                            <button
                                                type="submit"
                                                class="btn-reactivar"
                                            >
                                                <?php echo esc_html(
                                                    $texto
                                                ); ?>
                                            </button>


                                        </form>


                                    <?php endforeach; ?>


                                </section>


                            <?php else : ?>


                                <div class="seleccionada-info">

                                    Oferta seleccionada.
                                    Registro conservado como historial.

                                </div>


                            <?php endif; ?>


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
        .gestionadas-header {
            margin-bottom: 20px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-header h2 {
            color: #12284C;
            margin: 0 0 5px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-header p {
            margin: 0;
            color: #777;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-resumen {
            padding: 10px 14px;
            margin-bottom: 20px;
            background: #f6f7f9;
            border-radius: 6px;
            color: #555;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-msg {
            margin-bottom: 15px;
            padding: 12px 15px;
            border-radius: 6px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-msg.ok {
            background: #edf8f0;
            color: #176b32;
        }

        #<?php echo esc_html($uid); ?>
        .gestionadas-msg.error {
            background: #fff0f0;
            color: #a02020;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-card {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-left: 5px solid #999;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-card.estado-seleccionada {
            border-left-color: #218838;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-header-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-id {
            margin-right: 10px;
            color: #12284C;
        }

        #<?php echo esc_html($uid); ?>
        .fecha {
            color: #999;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-bloque {
            padding: 16px 0;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-bloque h3 {
            margin: 0 0 12px;
            color: #12284C;
            font-size: 15px;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-resumen {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-resumen span {
            padding: 5px 8px;
            background: #f6f7f9;
            border-radius: 4px;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .usuario-grid {
            display: grid;
            grid-template-columns:
                repeat(3,minmax(0,1fr));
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
        .informacion-inmueble {
            padding: 12px;
            background: #f7f8fa;
            border-radius: 6px;
            line-height: 1.55;
        }

        #<?php echo esc_html($uid); ?>
        .btn-ver-inmueble {
            display: inline-block;
            padding: 8px 12px;
            background: #12284C;
            color: #fff;
            border-radius: 5px;
            text-decoration: none;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-galeria {
            display: grid;
            grid-template-columns:
                repeat(5,minmax(0,1fr));
            gap: 8px;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-galeria a {
            display: block;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            border-radius: 6px;
            background: #eee;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-galeria img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-acciones {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 18px;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .gestionada-acciones form {
            margin: 0;
        }

        #<?php echo esc_html($uid); ?>
        .reactivar-texto {
            margin-right: 5px;
            color: #777;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .btn-reactivar {
            padding: 8px 12px;
            border: 1px solid #12284C;
            background: #fff;
            color: #12284C;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        #<?php echo esc_html($uid); ?>
        .btn-reactivar:hover {
            background: #12284C;
            color: #fff;
        }

        #<?php echo esc_html($uid); ?>
        .seleccionada-info {
            margin-top: 16px;
            padding: 12px;
            background: #edf8f0;
            color: #176b32;
            border-radius: 6px;
        }

        #<?php echo esc_html($uid); ?>
        .sin-gestionadas {
            padding: 35px;
            text-align: center;
            border: 1px dashed #ddd;
            border-radius: 7px;
            color: #777;
        }

        @media (max-width: 750px) {

            #<?php echo esc_html($uid); ?>
            .usuario-grid {
                grid-template-columns: 1fr;
            }

            #<?php echo esc_html($uid); ?>
            .gestionada-galeria {
                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }

            #<?php echo esc_html($uid); ?>
            .gestionada-header-card {
                display: block;
            }

            #<?php echo esc_html($uid); ?>
            .fecha {
                display: block;
                margin-top: 8px;
            }
        }

        </style>

        <?php

        return ob_get_clean();
    }
);
