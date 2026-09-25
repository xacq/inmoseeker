<?php

/**
 * Codigo que permite al admin revisar las ofertas
 */
/**
 * ============================================================
 * INMOSEEKER
 * ADMINISTRACIÓN DE OFERTAS
 * Shortcode: [revisar_ofertas]
 * ============================================================
 */


/*
|--------------------------------------------------------------------------
| PROCESAR CAMBIO DE ESTADO
|--------------------------------------------------------------------------
|
| Utilizamos admin-post.php para procesar la acción antes de que
| WordPress imprima la página.
|
*/

add_action(
    'admin_post_inmoseeker_actualizar_oferta',
    'inmoseeker_admin_actualizar_oferta'
);


function inmoseeker_admin_actualizar_oferta() {

    /*
     * Solo administradores
     */
    if (
        !is_user_logged_in()
        ||
        !current_user_can('manage_options')
    ) {

        wp_die(
            'No tienes permisos para realizar esta acción.'
        );
    }


    /*
     * Validar nonce
     */
    check_admin_referer(
        'inmoseeker_actualizar_oferta',
        'inmoseeker_nonce'
    );


    global $wpdb;


    /*
     * Datos recibidos
     */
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


    /*	
     * Estados permitidos
     */
    $estados_permitidos = [

        'pendiente',
        'contactado',
        'seleccionada',
        'descartada'

    ];


    if (
        !$oferta_id
        ||
        !in_array(
            $nuevo_estado,
            $estados_permitidos,
            true
        )
    ) {

        wp_die(
            'Datos de oferta no válidos.'
        );
    }


    /*
     * Tabla
     */
    $tabla_ofertas =
        $wpdb->prefix
        . 'inmoseeker_ofertas';


    /*
     * Actualizar
     */
    $actualizado =
        $wpdb->update(

            $tabla_ofertas,

            [
                'estado' =>
                    $nuevo_estado,

                'updated_at' =>
                    current_time('mysql')
            ],

            [
                'id' =>
                    $oferta_id
            ],

            [
                '%s',
                '%s'
            ],

            [
                '%d'
            ]
        );


    /*
     * URL de retorno
     */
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

            [
                'oferta_actualizada' =>
                    $actualizado !== false
                        ? '1'
                        : '0'
            ],

            $redirect
        );


    wp_safe_redirect(
        $redirect
    );

    exit;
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
         * Acceso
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


        global $wpdb;


        /*
         * Tablas
         */
        $tabla_ofertas =
            $wpdb->prefix
            . 'inmoseeker_ofertas';


        $tabla_imagenes =
            $wpdb->prefix
            . 'inmoseeker_oferta_imagenes';


        $tabla_fluent =
            $wpdb->prefix
            . 'fluentform_submissions';


        /*
        |--------------------------------------------------------------------------
        | CONSULTAR OFERTAS
        |--------------------------------------------------------------------------
        |
        | solicitud_id actualmente corresponde al ID
        | de fluentform_submissions.
        |
        */

        $ofertas =
            $wpdb->get_results(
                "
                SELECT
                    o.id,
                    o.solicitud_id,
                    o.usuario_id,
                    o.email,
                    o.enlace_inmueble,
                    o.informacion_inmueble,
                    o.estado,
                    o.created_at,
                    o.updated_at,

                    f.response AS solicitud_response,
                    f.created_at AS solicitud_created_at

                FROM {$tabla_ofertas} o
                
				LEFT JOIN {$tabla_fluent} f
                    ON f.id = o.solicitud_id

                ORDER BY

                    CASE o.estado
                        WHEN 'pendiente' THEN 1
                        WHEN 'contactado' THEN 2
                        WHEN 'seleccionada' THEN 3
                        WHEN 'descartada' THEN 4
                        ELSE 5
                    END,

                    o.created_at DESC
                "
            );


        /*
        |--------------------------------------------------------------------------
        | ID ÚNICO
        |--------------------------------------------------------------------------
        */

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


            <!-- ======================================================
            CABECERA
            ======================================================= -->

            <div class="ofertas-admin-header">

                <h2>
                    Revisar ofertas de inmuebles
                </h2>

                <p>
                    Revisa los inmuebles ofrecidos para las solicitudes
                    publicadas en Inmoseeker.
                </p>

            </div>


            <!-- ======================================================
            CONFIRMACIÓN
            ======================================================= -->

            <?php if (
                isset($_GET['oferta_actualizada'])
                &&
                $_GET['oferta_actualizada'] === '1'
            ) : ?>

                <div class="oferta-mensaje ok">

                    Oferta actualizada correctamente.

                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['oferta_actualizada'])
                &&
                $_GET['oferta_actualizada'] === '0'
            ) : ?>

                <div class="oferta-mensaje error">

                    No fue posible actualizar la oferta.

                </div>

            <?php endif; ?>


            <!-- ======================================================
            CONTADOR
            ======================================================= -->

            <div class="ofertas-resumen">

                <?php

                $total_ofertas =
                    count($ofertas);


                $pendientes =
                    array_filter(
                        $ofertas,
                        function ($oferta) {

                            return
                                $oferta->estado
                                === 'pendiente';
                        }
                    );

                ?>

                <strong>
                    <?php echo esc_html(
                        $total_ofertas
                    ); ?>
                </strong>

                ofertas registradas

                ·

                <strong>
                    <?php echo esc_html(
                        count($pendientes)
                    ); ?>
                </strong>

                pendientes

            </div>


            <?php if (!$ofertas) : ?>

                <div class="sin-ofertas">

                    No existen ofertas registradas actualmente.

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
                            get_userdata(
                                $oferta->usuario_id
                            );


                        $nombre_usuario =
                            $usuario
                                ? $usuario->display_name
                                : 'Usuario';


						$telefono = get_user_meta(
							$oferta->usuario_id,
							'user_registration_input_box_1788537044',
							true
						);

						$telefono = is_string($telefono)
							? trim($telefono)
							: '';
                        /*
                        |--------------------------------------------------------------------------
                        | SOLICITUD FLUENT
                        |--------------------------------------------------------------------------
                        */

                        $solicitud =
                            json_decode(
                                $oferta->solicitud_response,
                                true
                            );


                        if (
                            !is_array($solicitud)
                        ) {

                            $solicitud = [];
                        }


                        /*
                         * Campos actuales del Form 3
                         */

                        $operacion =
                            trim(
                                $solicitud['dropdown']
                                ?? ''
                            );


                        $tipos =
                            $solicitud['checkbox']
                            ?? [];


                        if (
                            !is_array($tipos)
                        ) {

                            $tipos =
                                [$tipos];
                        }


                        $ciudades =
                            $solicitud['multi_select']
                            ?? [];


                        if (
                            !is_array($ciudades)
                        ) {

                            $ciudades =
                                [$ciudades];
                        }


                        $zona =
                            trim(
                                $solicitud['input_text_2']
                                ?? ''
                            );


                        $precio_min =
                            trim(
                                $solicitud['dropdown_5']
                                ?? ''
                            );


                        $moneda =
                            trim(
                                $solicitud['dropdown_1']
                                ?? ''
                            );


                        $precio_max =
                            trim(
                                $solicitud['dropdown_4']
                                ?? ''
                            );


                        $recamaras =
                            $solicitud['checkbox_2']
                            ?? [];


                        if (
                            !is_array($recamaras)
                        ) {

                            $recamaras =
                                [$recamaras];
                        }


                        $banos =
                            $solicitud['checkbox_3']
                            ?? [];


                        if (
                            !is_array($banos)
                        ) {

                            $banos =
                                [$banos];
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | IMÁGENES
                        |--------------------------------------------------------------------------
                        */

                        $imagenes =
                            $wpdb->get_results(
                                $wpdb->prepare(
                                    "
                                    SELECT
                                        attachment_id,
                                        orden
                                    FROM {$tabla_imagenes}
                                    WHERE oferta_id = %d
                                    ORDER BY orden ASC
                                    LIMIT 5
                                    ",
                                    $oferta->id
                                )
                            );


                        /*
                         * Estado
                         */

                        $estado =
                            sanitize_key(
                                $oferta->estado
                            );


                        $estado_texto = [

                            'pendiente' =>
                                'Pendiente',

                            'contactado' =>
                                'Contactado',

                            'seleccionada' =>
                                'Seleccionada',

                            'descartada' =>
                                'Descartada'

                        ];


                        $estado_visible =
                            $estado_texto[$estado]
                            ?? ucfirst($estado);

                        ?>


                        <article
                            class="
                                oferta-admin-card
                                estado-<?php echo esc_attr(
                                    $estado
                                ); ?>
                            "
                        >


                            <!-- ==========================================
                            CABECERA OFERTA
                            =========================================== -->

                            <div class="oferta-card-header">


                                <div>

                                    <span class="oferta-id">

                                        Oferta
                                        #<?php echo esc_html(
                                            $oferta->id
                                        ); ?>

                                    </span>


                                    <span
                                        class="
                                            oferta-estado
                                            estado-<?php echo esc_attr(
                                                $estado
                                            ); ?>
                                        "
                                    >

                                        <?php echo esc_html(
                                            $estado_visible
                                        ); ?>

                                    </span>

                                </div>


                                <span class="oferta-fecha">

                                    <?php echo esc_html(
                                        date_i18n(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $oferta->created_at
                                            )
                                        )
                                    ); ?>

                                </span>


                            </div>


                            <!-- ==========================================
                            SOLICITUD
                            =========================================== -->

                            <section class="oferta-bloque solicitud-relacionada">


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


                                    <?php if (
                                        $precio_min
                                        ||
                                        $precio_max
                                    ) : ?>

                                        <span>

                                            Presupuesto:

                                            <strong>

                                                <?php

                                                echo esc_html(
                                                    trim(
                                                        $moneda
                                                        . ' '
                                                        . $precio_min
                                                        . (
                                                            $precio_min
                                                            &&
                                                            $precio_max
                                                                ? ' - '
                                                                : ''
                                                        )
                                                        . $precio_max
                                                    )
                                                );

                                                ?>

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


                            <!-- ==========================================
                            OFERENTE
                            =========================================== -->

                            <section class="oferta-bloque">


                                <h3>
                                    Usuario que ofrece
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


                                        <a
                                            href="mailto:<?php echo esc_attr(
                                                $oferta->email
                                            ); ?>"
                                        >

                                            <?php echo esc_html(
                                                $oferta->email
                                            ); ?>

                                        </a>

                                    </div>
												
												
									<div>

										<span class="campo-label">
											Teléfono
										</span>

										<?php if ($telefono) : ?>

											<a
												href="tel:<?php echo esc_attr(
													preg_replace(
														'/[^0-9+]/',
														'',
														$telefono
													)
												); ?>"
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


                            <!-- ==========================================
                            INMUEBLE OFRECIDO
                            =========================================== -->

                            <section class="oferta-bloque">


                                <h3>
                                    Información del inmueble ofrecido
                                </h3>


                                <?php if (
                                    $oferta->enlace_inmueble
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
                                    $oferta->informacion_inmueble
                                ) : ?>


                                    <div class="campo-oferta">

                                        <span class="campo-label">
                                            Información proporcionada
                                        </span>


                                        <div class="informacion-inmueble">

                                            <?php echo nl2br(
                                                esc_html(
                                                    $oferta->informacion_inmueble
                                                )
                                            ); ?>

                                        </div>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    !$oferta->enlace_inmueble
                                    &&
                                    !$oferta->informacion_inmueble
                                ) : ?>


                                    <div class="sin-informacion">

                                        El usuario no proporcionó
                                        información textual adicional.

                                    </div>


                                <?php endif; ?>


                            </section>


                            <!-- ==========================================
                            FOTOGRAFÍAS
                            =========================================== -->

                            <?php if ($imagenes) : ?>


                                <section class="oferta-bloque">


                                    <h3>

                                        Fotografías

                                        <span class="contador-fotos">

                                            <?php echo esc_html(
                                                count($imagenes)
                                            ); ?>

                                        </span>

                                    </h3>


                                    <div class="oferta-galeria">


                                        <?php foreach (
                                            $imagenes
                                            as $imagen
                                        ) : ?>


                                            <?php

                                            $url_completa =
                                                wp_get_attachment_url(
                                                    $imagen->attachment_id
                                                );

                                            ?>


                                            <?php if (
                                                $url_completa
                                            ) : ?>


                                                <a
                                                    href="<?php echo esc_url(
                                                        $url_completa
                                                    ); ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="oferta-foto"
                                                >

                                                    <?php

                                                    echo wp_get_attachment_image(

                                                        $imagen->attachment_id,

                                                        'medium',

                                                        false,

                                                        [
                                                            'loading' =>
                                                                'lazy'
                                                        ]
                                                    );

                                                    ?>

                                                </a>


                                            <?php endif; ?>


                                        <?php endforeach; ?>


                                    </div>


                                </section>


                            <?php endif; ?>


                            <!-- ==========================================
                            ACCIONES
                            =========================================== -->

                            <section class="oferta-acciones">


                                <?php

                                $estados_botones = [

                                    'pendiente' => [
                                        'texto' =>
                                            'Pendiente'
                                    ],

                                    'contactado' => [
                                        'texto' =>
                                            'Marcar contactado'
                                    ],

                                    'seleccionada' => [
                                        'texto' =>
                                            'Seleccionar'
                                    ],

                                    'descartada' => [
                                        'texto' =>
                                            'Descartar'
                                    ]

                                ];

                                ?>


                                <?php foreach (
                                    $estados_botones
                                    as $nuevo_estado =>
                                    $config
                                ) : ?>


                                    <?php

                                    if (
                                        $nuevo_estado
                                        === $estado
                                    ) {

                                        continue;
                                    }

                                    ?>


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
                                                accion-<?php echo esc_attr(
                                                    $nuevo_estado
                                                ); ?>
                                            "
                                        >

                                            <?php echo esc_html(
                                                $config['texto']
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


        <!-- ==========================================================
        CSS
        =========================================================== -->

        <style>

        #<?php echo esc_html($uid); ?> {

            width: 100%;

            font-family: inherit;
        }


        #<?php echo esc_html($uid); ?> .ofertas-admin-header {

            margin-bottom: 20px;
        }


        #<?php echo esc_html($uid); ?> .ofertas-admin-header h2 {

            margin: 0 0 5px;

            color: #12284C;
        }


        #<?php echo esc_html($uid); ?> .ofertas-admin-header p {

            margin: 0;

            color: #777;
        }


        #<?php echo esc_html($uid); ?> .ofertas-resumen {

            margin-bottom: 15px;

            padding: 10px 14px;

            background: #f6f7f9;

            border-radius: 6px;

            color: #555;

            font-size: 14px;
        }


        #<?php echo esc_html($uid); ?> .oferta-mensaje {

            padding: 12px 15px;

            margin-bottom: 15px;

            border-radius: 6px;
        }


        #<?php echo esc_html($uid); ?> .oferta-mensaje.ok {

            background: #edf8f0;

            color: #176b32;
        }


        #<?php echo esc_html($uid); ?> .oferta-mensaje.error {

            background: #fff0f0;

            color: #a02020;
        }


        #<?php echo esc_html($uid); ?> .oferta-admin-card {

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
        .oferta-admin-card.estado-seleccionada {

            border-left-color: #218838;
        }


        #<?php echo esc_html($uid); ?>
        .oferta-admin-card.estado-descartada {

            border-left-color: #999;

            opacity: .72;
        }


        #<?php echo esc_html($uid); ?> .oferta-card-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            margin-bottom: 18px;
        }


        #<?php echo esc_html($uid); ?> .oferta-id {

            color: #12284C;

            font-size: 17px;

            font-weight: 700;

            margin-right: 8px;
        }


        #<?php echo esc_html($uid); ?> .oferta-estado {

            display: inline-block;

            padding: 4px 8px;

            border-radius: 4px;

            background: #f1f1f1;

            font-size: 11px;

            text-transform: uppercase;

            font-weight: 700;
        }


        #<?php echo esc_html($uid); ?>
        .oferta-estado.estado-pendiente {

            background: #fff0ed;

            color: #F9423A;
        }


        #<?php echo esc_html($uid); ?>
        .oferta-estado.estado-contactado {

            background: #fff8df;

            color: #9b7100;
        }


        #<?php echo esc_html($uid); ?>
        .oferta-estado.estado-seleccionada {

            background: #edf8f0;

            color: #176b32;
        }


        #<?php echo esc_html($uid); ?>
        .oferta-estado.estado-descartada {

            background: #eee;

            color: #666;
        }


        #<?php echo esc_html($uid); ?> .oferta-fecha {

            color: #999;

            font-size: 12px;
        }


        #<?php echo esc_html($uid); ?> .oferta-bloque {

            padding: 16px 0;

            border-top: 1px solid #eee;
        }


        #<?php echo esc_html($uid); ?> .oferta-bloque h3 {

            margin: 0 0 12px;

            color: #12284C;

            font-size: 15px;
        }


        #<?php echo esc_html($uid); ?> .solicitud-admin-resumen {

            display: flex;

            gap: 10px;

            align-items: center;

            flex-wrap: wrap;
        }


        #<?php echo esc_html($uid); ?> .solicitud-admin-resumen span {

            padding: 5px 8px;

            background: #f6f7f9;

            border-radius: 4px;

            font-size: 12px;

            color: #555;
        }


        #<?php echo esc_html($uid); ?> .oferente-grid {

            display: grid;

			grid-template-columns:
				1.2fr
				100px
				1.2fr
				1fr;

            gap: 15px;
        }


        #<?php echo esc_html($uid); ?> .campo-label {

            display: block;

            margin-bottom: 4px;

            color: #999;

            font-size: 11px;

            text-transform: uppercase;
        }


        #<?php echo esc_html($uid); ?> .campo-oferta {

            margin-bottom: 15px;
        }


        #<?php echo esc_html($uid); ?> .informacion-inmueble {

            padding: 12px;

            background: #f7f8fa;

            border-radius: 6px;

            color: #444;

            line-height: 1.55;
        }


        #<?php echo esc_html($uid); ?> .btn-ver-inmueble {

            display: inline-block;

            background: #12284C;

            color: #fff;

            padding: 8px 12px;

            border-radius: 5px;

            text-decoration: none;
        }


        #<?php echo esc_html($uid); ?> .btn-ver-inmueble:hover {

            background: #F9423A;

            color: #fff;
        }


        /*
        |--------------------------------------------------------------------------
        | GALERÍA
        |--------------------------------------------------------------------------
        */

        #<?php echo esc_html($uid); ?> .oferta-galeria {

            display: grid;

            grid-template-columns:
                repeat(5, minmax(0,1fr));

            gap: 8px;
        }


        #<?php echo esc_html($uid); ?> .oferta-foto {

            display: block;

            aspect-ratio: 4 / 3;

            border-radius: 6px;

            overflow: hidden;

            background: #eee;
        }


        #<?php echo esc_html($uid); ?> .oferta-foto img {

            width: 100%;

            height: 100%;

            object-fit: cover;

            display: block;
        }


        #<?php echo esc_html($uid); ?> .contador-fotos {

            margin-left: 5px;

            font-size: 11px;

            background: #12284C;

            color: #fff;

            padding: 2px 6px;

            border-radius: 10px;
        }


        /*
        |--------------------------------------------------------------------------
        | ACCIONES
        |--------------------------------------------------------------------------
        */

        #<?php echo esc_html($uid); ?> .oferta-acciones {

            display: flex;

            flex-wrap: wrap;

            gap: 8px;

            padding-top: 16px;

            border-top: 1px solid #eee;
        }


        #<?php echo esc_html($uid); ?> .oferta-acciones form {

            margin: 0;
        }


        #<?php echo esc_html($uid); ?> .accion-oferta {

            border: 1px solid #ddd;

            background: #fff;

            color: #12284C;

            padding: 8px 12px;

            border-radius: 5px;

            cursor: pointer;

            font-weight: 600;

            font-size: 12px;
        }


        #<?php echo esc_html($uid); ?> .accion-contactado:hover {

            border-color: #d39e00;

            color: #9b7100;
        }


        #<?php echo esc_html($uid); ?> .accion-seleccionada:hover {

            border-color: #218838;

            color: #176b32;
        }


        #<?php echo esc_html($uid); ?> .accion-descartada:hover {

            border-color: #F9423A;

            color: #F9423A;
        }


        #<?php echo esc_html($uid); ?> .sin-ofertas,
        #<?php echo esc_html($uid); ?> .sin-informacion {

            padding: 20px;

            text-align: center;

            color: #888;

            border: 1px dashed #ddd;

            border-radius: 6px;
        }


        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 850px) {

            #<?php echo esc_html($uid); ?> .oferente-grid {

                grid-template-columns: 1fr;
            }


            #<?php echo esc_html($uid); ?> .oferta-galeria {

                grid-template-columns:
                    repeat(3, minmax(0,1fr));
            }
        }


        @media (max-width: 550px) {

            #<?php echo esc_html($uid); ?> .oferta-card-header {

                display: block;
            }


            #<?php echo esc_html($uid); ?> .oferta-fecha {

                display: block;

                margin-top: 8px;
            }


            #<?php echo esc_html($uid); ?> .oferta-galeria {

                grid-template-columns:
                    repeat(2, minmax(0,1fr));
            }
        }

        </style>


        <?php

        return ob_get_clean();

    }
);
