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

		$compartir_enlace = false;
		$compartir_informacion = false;
		$compartir_fotos = false;

        if ($nuevo_estado === INMOSEEKER_ESTADO_SELECCIONADA) {

			$compartir_enlace =
    			!empty( $_POST['compartir_enlace_'.$oferta_id]);
            $compartir_informacion =
                !empty($_POST['compartir_informacion_' . $oferta_id]);
            $compartir_fotos =
                !empty($_POST['compartir_fotos_' . $oferta_id]);

            if (
                !$compartir_enlace
                &&
                !$compartir_informacion
                &&
                !$compartir_fotos
            ) {

                $redirect =
                    isset($_POST['redirect_to'])
                        ? esc_url_raw(
                            wp_unslash($_POST['redirect_to'])
                        )
                        : home_url('/');

                $redirect =
                    add_query_arg(
                        'oferta_actualizada',
                        'sin_seleccion',
                        $redirect
                    );

                wp_safe_redirect($redirect);
                exit;
            }
        }

$resultado =
            inmoseeker_service_update_estado_oferta(
                $oferta_id,
                $nuevo_estado
            );

        if (
            $resultado !== false
            &&
            $nuevo_estado === INMOSEEKER_ESTADO_SELECCIONADA
        ) {
            inmoseeker_service_notificar_oferta_seleccionada(
                $oferta_id,
                [
                    'enlace'  => $compartir_enlace,
                    'informacion' => $compartir_informacion,
                    'fotos' => $compartir_fotos
                ]
            );
        }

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
| EDITAR OFERTA DESDE ADMINISTRACIÓN
|--------------------------------------------------------------------------
*/

add_action(
    'admin_post_inmoseeker_editar_oferta_admin',
    'inmoseeker_procesar_editar_oferta_admin'
);

if (!function_exists(
    'inmoseeker_procesar_editar_oferta_admin'
)) {

    function inmoseeker_procesar_editar_oferta_admin() {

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
            'inmoseeker_editar_oferta_admin',
            'inmoseeker_editar_nonce'
        );

        $oferta_id =
            isset($_POST['oferta_id'])
                ? absint(
                    $_POST['oferta_id']
                )
                : 0;

        $informacion =
            isset($_POST['informacion_inmueble'])
                ? sanitize_textarea_field(
                    wp_unslash(
                        $_POST['informacion_inmueble']
                    )
                )
                : '';

        $imagenes_conservar =
            isset($_POST['imagenes_conservar'])
            &&
            is_array(
                $_POST['imagenes_conservar']
            )
                ? array_map(
                    'absint',
                    $_POST['imagenes_conservar']
                )
                : [];

        $resultado =
            inmoseeker_service_editar_oferta_admin(
                $oferta_id,
                $informacion,
                $imagenes_conservar
            );

        $redirect =
            isset($_POST['redirect_to'])
                ? esc_url_raw(
                    wp_unslash(
                        $_POST['redirect_to']
                    )
                )
                : home_url(
                    '/administrador/revisar-ofertas/'
                );

        $redirect =
            add_query_arg(
                'oferta_editada',
                is_wp_error($resultado)
                    ? '0'
                    : '1',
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
		

        /*
        |--------------------------------------------------------------------------
        | FILTROS ADMINISTRATIVOS
        |--------------------------------------------------------------------------
        */

        $ofertas_base =
            is_array($ofertas)
                ? $ofertas
                : [];

        $filtro_estado =
            isset($_GET['estado'])
                ? sanitize_key(
                    wp_unslash($_GET['estado'])
                )
                : '';

        $filtro_oferta =
            isset($_GET['oferta'])
                ? absint($_GET['oferta'])
                : 0;

        $filtro_ofertante =
            isset($_GET['ofertante'])
                ? sanitize_text_field(
                    wp_unslash($_GET['ofertante'])
                )
                : '';

        $filtro_solicitud =
            isset($_GET['solicitud'])
                ? absint($_GET['solicitud'])
                : 0;

        $filtro_solicitante =
            isset($_GET['solicitante'])
                ? absint($_GET['solicitante'])
                : 0;

        $estados_filtro_permitidos = [
            '',
            INMOSEEKER_ESTADO_PENDIENTE,
            INMOSEEKER_ESTADO_CONTACTADO
        ];

        if (
            !in_array(
                $filtro_estado,
                $estados_filtro_permitidos,
                true
            )
        ) {
            $filtro_estado = '';
        }

        $hay_filtros =
            $filtro_estado !== ''
            ||
            $filtro_oferta > 0
            ||
            $filtro_ofertante !== ''
            ||
            $filtro_solicitud > 0
            ||
            $filtro_solicitante > 0;


        /*
        |--------------------------------------------------------------------------
        | APLICAR FILTROS
        |--------------------------------------------------------------------------
        */

        $ofertas =
            array_values(
                array_filter(
                    $ofertas_base,
                    function ($oferta) use (
                        $filtro_estado,
                        $filtro_oferta,
                        $filtro_ofertante,
                        $filtro_solicitud,
                        $filtro_solicitante
                    ) {

                        if (!is_object($oferta)) {
                            return false;
                        }

                        /*
                         * Estado
                         */

                        $estado_oferta =
                            !empty($oferta->estado)
                                ? sanitize_key(
                                    $oferta->estado
                                )
                                : '';

                        if (
                            $filtro_estado !== ''
                            &&
                            $estado_oferta !== $filtro_estado
                        ) {
                            return false;
                        }


                        /*
                         * ID oferta
                         */

                        if (
                            $filtro_oferta > 0
                            &&
                            (
                                empty($oferta->id)
                                ||
                                (int) $oferta->id !== $filtro_oferta
                            )
                        ) {
                            return false;
                        }


                        /*
                         * ID solicitud
                         */

                        if (
                            $filtro_solicitud > 0
                            &&
                            (
                                empty($oferta->solicitud_id)
                                ||
                                (int) $oferta->solicitud_id !== $filtro_solicitud
                            )
                        ) {
                            return false;
                        }


                        /*
                         * Ofertante:
                         * ID, nombre o correo
                         */

                        if ($filtro_ofertante !== '') {

                            $usuario_ofertante =
                                !empty($oferta->usuario)
                                &&
                                is_array($oferta->usuario)
                                    ? $oferta->usuario
                                    : [];

                            $ofertante_id =
                                !empty($oferta->usuario_id)
                                    ? (int) $oferta->usuario_id
                                    : 0;

                            $nombre_ofertante =
                                isset($usuario_ofertante['nombre'])
                                    ? (string) $usuario_ofertante['nombre']
                                    : '';

                            $email_ofertante =
                                !empty($oferta->email)
                                    ? (string) $oferta->email
                                    : (
                                        isset($usuario_ofertante['email'])
                                            ? (string) $usuario_ofertante['email']
                                            : ''
                                    );

                            $busqueda =
                                trim($filtro_ofertante);

                            $coincide_id =
                                ctype_digit($busqueda)
                                &&
                                $ofertante_id === (int) $busqueda;

                            $coincide_nombre =
                                $nombre_ofertante !== ''
                                &&
                                stripos(
                                    $nombre_ofertante,
                                    $busqueda
                                ) !== false;

                            $coincide_email =
                                $email_ofertante !== ''
                                &&
                                stripos(
                                    $email_ofertante,
                                    $busqueda
                                ) !== false;

                            if (
                                !$coincide_id
                                &&
                                !$coincide_nombre
                                &&
                                !$coincide_email
                            ) {
                                return false;
                            }
                        }


                        /*
                         * ID solicitante
                         */

                        if ($filtro_solicitante > 0) {

                            $solicitante_id = 0;

                            if (
                                !empty($oferta->solicitud)
                                &&
                                is_object($oferta->solicitud)
                                &&
                                !empty(
                                    $oferta
                                        ->solicitud
                                        ->user_id
                                )
                            ) {
                                $solicitante_id =
                                    (int)
                                    $oferta
                                        ->solicitud
                                        ->user_id;
                            }

                            if (
                                $solicitante_id !==
                                $filtro_solicitante
                            ) {
                                return false;
                            }
                        }

                        return true;
                    }
                )
            );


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

            <!-- =====================================================
                 CABECERA GENERAL
            ====================================================== -->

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

            <?php if (
                $resultado_actualizacion === 'sin_seleccion'
            ) : ?>

                <div class="oferta-mensaje error">
                    Selecciona al menos una opción para compartir
                    antes de marcar la oferta como seleccionada.
                </div>

            <?php endif; ?>

			<?php

			$resultado_edicion =
				isset($_GET['oferta_editada'])
					? sanitize_text_field(
						wp_unslash(
							$_GET['oferta_editada']
						)
					)
					: '';

			?>

			<?php if (
				$resultado_edicion === '1'
			) : ?>

				<div class="oferta-mensaje ok">
					Oferta editada correctamente.
				</div>

			<?php endif; ?>

			<?php if (
				$resultado_edicion === '0'
			) : ?>

				<div class="oferta-mensaje error">
					No fue posible editar la oferta.
				</div>

			<?php endif; ?>

            <?php

				
				
				
				
				
				
            /*
            |--------------------------------------------------------------------------
            | CONTADORES GENERALES
            |--------------------------------------------------------------------------
            */

            $pendientes =
                array_filter(
                    $ofertas_base,
                    function ($oferta) {

                        return
                            is_object($oferta)
                            &&
                            !empty($oferta->estado)
                            &&
                            $oferta->estado
                            === INMOSEEKER_ESTADO_PENDIENTE;
                    }
                );

            $contactadas =
                array_filter(
                    $ofertas_base,
                    function ($oferta) {

                        return
                            is_object($oferta)
                            &&
                            !empty($oferta->estado)
                            &&
                            $oferta->estado
                            === INMOSEEKER_ESTADO_CONTACTADO;
                    }
                );

            ?>

            <div class="ofertas-resumen">

                <strong>
                    <?php echo esc_html(
                        count($ofertas_base)
                    ); ?>
                </strong>
                Ofertas a gestionar

                <span class="separador">·</span>

                <strong>
                    <?php echo esc_html(
                        count($pendientes)
                    ); ?>
                </strong>
                Pendientes

                <span class="separador">·</span>

                <strong>
                    <?php echo esc_html(
                        count($contactadas)
                    ); ?>
                </strong>
                Contactadas

                <?php if ($hay_filtros) : ?>

                    <span class="separador">·</span>

                    <strong>
                        <?php echo esc_html(
                            count($ofertas)
                        ); ?>
                    </strong>
                    Resultado<?php echo count($ofertas) === 1 ? '' : 's'; ?>

                <?php endif; ?>

            </div>


            <!-- =====================================================
                 FILTROS
            ====================================================== -->

            <form
                method="get"
                action="<?php echo esc_url(get_permalink()); ?>"
                class="ofertas-filtros"
            >

                <div class="filtro-grupo">

                    <label for="<?php echo esc_attr($uid); ?>-estado">
                        Estado
                    </label>

                    <select
                        id="<?php echo esc_attr($uid); ?>-estado"
                        name="estado"
                    >

                        <option value="">
                            Todos
                        </option>

                        <option
                            value="<?php echo esc_attr(
                                INMOSEEKER_ESTADO_PENDIENTE
                            ); ?>"
                            <?php selected(
                                $filtro_estado,
                                INMOSEEKER_ESTADO_PENDIENTE
                            ); ?>
                        >
                            Pendiente
                        </option>

                        <option
                            value="<?php echo esc_attr(
                                INMOSEEKER_ESTADO_CONTACTADO
                            ); ?>"
                            <?php selected(
                                $filtro_estado,
                                INMOSEEKER_ESTADO_CONTACTADO
                            ); ?>
                        >
                            Contactado
                        </option>

                    </select>

                </div>


                <div class="filtro-grupo">

                    <label for="<?php echo esc_attr($uid); ?>-oferta">
                        Oferta ID
                    </label>

                    <input
                        id="<?php echo esc_attr($uid); ?>-oferta"
                        type="number"
                        name="oferta"
                        min="1"
                        step="1"
                        value="<?php echo esc_attr(
                            $filtro_oferta ?: ''
                        ); ?>"
                        placeholder="Ej. 10"
                    >

                </div>


                <div class="filtro-grupo">

                    <label for="<?php echo esc_attr($uid); ?>-ofertante">
                        Ofertante
                    </label>

                    <input
                        id="<?php echo esc_attr($uid); ?>-ofertante"
                        type="text"
                        name="ofertante"
                        value="<?php echo esc_attr(
                            $filtro_ofertante
                        ); ?>"
                        placeholder="ID, nombre o correo"
                    >

                </div>


                <div class="filtro-grupo">

                    <label for="<?php echo esc_attr($uid); ?>-solicitud">
                        Solicitud ID
                    </label>

                    <input
                        id="<?php echo esc_attr($uid); ?>-solicitud"
                        type="number"
                        name="solicitud"
                        min="1"
                        step="1"
                        value="<?php echo esc_attr(
                            $filtro_solicitud ?: ''
                        ); ?>"
                        placeholder="Ej. 4"
                    >

                </div>


                <div class="filtro-grupo">

                    <label for="<?php echo esc_attr($uid); ?>-solicitante">
                        Solicitante ID
                    </label>

                    <input
                        id="<?php echo esc_attr($uid); ?>-solicitante"
                        type="number"
                        name="solicitante"
                        min="1"
                        step="1"
                        value="<?php echo esc_attr(
                            $filtro_solicitante ?: ''
                        ); ?>"
                        placeholder="Ej. 25"
                    >

                </div>


                <div class="filtro-acciones">

                    <button
                        type="submit"
                        class="btn-filtrar"
                    >
                        Filtrar
                    </button>

                    <a
                        href="<?php echo esc_url(
                            get_permalink()
                        ); ?>"
                        class="btn-limpiar"
                    >
                        Limpiar
                    </a>

                </div>

            </form>


            <?php if (empty($ofertas)) : ?>

                <div class="sin-ofertas">

                    <?php if ($hay_filtros) : ?>

                        No se encontraron ofertas con los filtros seleccionados.

                    <?php else : ?>

                        No existen ofertas pendientes de gestión.

                    <?php endif; ?>

                </div>

            <?php else : ?>

                <div class="lista-ofertas">

                    <?php foreach ($ofertas as $oferta) : ?>

                        <?php

                        /*
                        |--------------------------------------------------------------------------
                        | OFERTANTE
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
                        | ESTADO DE LA SOLICITUD
                        |--------------------------------------------------------------------------
                        |
                        | Intentamos obtenerlo de diferentes propiedades para
                        | mantener compatibilidad con la estructura actual.
                        |
                        */

                        $estado_solicitud = '';

                        if (!empty($oferta->solicitud)) {

                            if (
                                !empty(
                                    $oferta
                                        ->solicitud
                                        ->estado
                                )
                            ) {

                                $estado_solicitud =
                                    sanitize_key(
                                        $oferta
                                            ->solicitud
                                            ->estado
                                    );

                            } elseif (
                                !empty(
                                    $oferta
                                        ->solicitud
                                        ->status
                                )
                            ) {

                                $estado_solicitud =
                                    sanitize_key(
                                        $oferta
                                            ->solicitud
                                            ->status
                                    );
                            }
                        }

                        $estado_solicitud_visible =
                            $estado_solicitud
                                ? ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $estado_solicitud
                                    )
                                )
                                : 'Sin estado';

                        /*
                        |--------------------------------------------------------------------------
                        | SOLICITANTE
                        |--------------------------------------------------------------------------
                        */

                        $usuario_solicitud =
                            !empty(
                                $oferta
                                    ->solicitud
                                    ->usuario
                            )
                            &&
                            is_array(
                                $oferta
                                    ->solicitud
                                    ->usuario
                            )
                                ? $oferta
                                    ->solicitud
                                    ->usuario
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
                            !empty(
                                $oferta
                                    ->solicitud
                                    ->user_id
                            )
                                ? (int) $oferta
                                    ->solicitud
                                    ->user_id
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
                        | ESTADO OFERTA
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
                            <!-- =================================================
                                 1. CABECERA:
                                 OFERTA + OFERTANTE + ESTADOS
                            ================================================== -->

                            <header class="oferta-card-header">

                                <div class="oferta-header-principal">

                                    <div class="oferta-titulo-fila">

                                        <span class="oferta-id">

                                            OFERTA NUMERO <?php echo esc_html(
                                                $oferta->id
                                            ); ?>

                                        </span>

                                        <?php echo wp_kses_post(
                                            inmoseeker_badge_estado(
                                                $estado
                                            )
                                        ); ?>

                                        <span
                                            class="
                                                estado-solicitud
                                                estado-solicitud-<?php
                                                    echo esc_attr(
                                                        $estado_solicitud
                                                    );
                                                ?>
                                            "
                                        >

                                            Solicitud:
                                            <?php echo esc_html(
                                                $estado_solicitud_visible
                                            ); ?>

                                        </span>

                                    </div>

                                    <div class="ofertante-resumen">

                                        <span class="dato-ofertante usuario">

                                            <strong>OFERTANTE: 
                                                <?php echo esc_html(
                                                    $nombre_usuario
                                                ); ?>
                                            </strong>

                                        </span>

                                        <span class="dato-ofertante">

                                            ID
                                            #<?php echo esc_html(
                                                $oferta->usuario_id
                                            ); ?>

                                        </span>

                                        <?php if ($email) : ?>

                                            <span class="dato-ofertante">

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

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($telefono) : ?>

                                            <span class="dato-ofertante">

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

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>

                                <span class="oferta-fecha">

                                    <?php echo esc_html(
                                        inmoseeker_fecha(
                                            $oferta->created_at
                                        )
                                    ); ?>

                                </span>

                            </header>

                            <!-- =================================================
                                 2. INFORMACIÓN OFRECIDA
                            ================================================== -->

                            <section class="oferta-bloque informacion-ofertada">
                                <h3>Información ofrecida</h3>

                                <?php if (!empty($oferta->enlace_inmueble)) : ?>
                                    <div class="campo-oferta">
                                        <span class="campo-label">Enlace del inmueble</span>
                                        <a
                                            href="<?php echo esc_url($oferta->enlace_inmueble); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn-ver-inmueble"
                                        >
                                            Ver inmueble ↗
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($oferta->informacion_inmueble)) : ?>
                                    <div class="campo-oferta">
                                        <span class="campo-label">Información proporcionada</span>
                                        <div class="informacion-inmueble">
                                            <?php echo nl2br(
                                                esc_html($oferta->informacion_inmueble)
                                            ); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($oferta->imagenes)) : ?>
                                    <div class="campo-oferta campo-fotografias">
                                        <span class="campo-label">
                                            Fotografías
                                            <span class="contador-fotos">
                                                <?php echo esc_html(count($oferta->imagenes)); ?>
                                            </span>
                                        </span>

                                        <div class="oferta-galeria">
                                            <?php foreach ($oferta->imagenes as $imagen) : ?>
                                                <?php
                                                $url = wp_get_attachment_url(
                                                    $imagen->attachment_id
                                                );
                                                ?>
                                                <?php if ($url) : ?>
                                                    <a
                                                        href="<?php echo esc_url($url); ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="oferta-foto"
                                                    >
                                                        <?php
                                                        echo wp_get_attachment_image(
                                                            $imagen->attachment_id,
                                                            'medium',
                                                            false,
                                                            ['loading' => 'lazy']
                                                        );
                                                        ?>
                                                    </a>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (
                                    empty($oferta->enlace_inmueble)
                                    &&
                                    empty($oferta->informacion_inmueble)
                                    &&
                                    empty($oferta->imagenes)
                                ) : ?>
                                    <div class="sin-informacion">
                                        El ofertante no proporcionó información adicional.
                                    </div>
                                <?php endif; ?>

                                <div class="editar-oferta-barra">
                                    <button
                                        type="button"
                                        class="btn-editar-oferta"
                                        data-modal="modal-oferta-<?php echo esc_attr($oferta->id); ?>"
                                    >
                                        Editar oferta
                                    </button>
                                </div>
                            </section>

                            <!-- 									

									=================================================
                                 3. SOLICITUD RELACIONADA
                            ================================================== -->

                            <section
                                class="
                                    oferta-bloque
                                    solicitud-relacionada
                                "
                            >

                                <h3>
                                    Solicitud relacionada
                                </h3>

                                <div class="solicitud-admin-resumen">

                                    <strong class="solicitud-id">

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
                                                    (array) $tipos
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
                                                    (array) $ciudades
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
                                                    (array) $recamaras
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
                                                    (array) $banos
                                                )
                                            ); ?>

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </section>

                            <!-- 

=================================================
                                 4. SOLICITANTE
                            ================================================== -->

                            <section class="oferta-bloque">

                                <h3>
                                    Datos del solicitante
                                </h3>

                                <div class="solicitante-resumen">

                                    <div class="solicitante-dato">

                                        <span class="campo-label">
                                            Usuario
                                        </span>

                                        <strong>
                                            <?php echo esc_html(
                                                $nombre_solicitante
                                            ); ?>
                                        </strong>

                                    </div>

                                    <div class="solicitante-dato">

                                        <span class="campo-label">
                                            ID usuario
                                        </span>

                                        <strong>
                                            #<?php echo esc_html(
                                                $id_solicitante
                                            ); ?>
                                        </strong>

                                    </div>

                                    <div class="solicitante-dato">

                                        <span class="campo-label">
                                            Email
                                        </span>

                                        <?php if (
                                            $email_solicitante
                                        ) : ?>

                                            <a
                                                href="mailto:<?php
                                                    echo esc_attr(
                                                        $email_solicitante
                                                    );
                                                ?>"
                                            >
                                                <?php echo esc_html(
                                                    $email_solicitante
                                                ); ?>
                                            </a>

                                        <?php else : ?>

                                            <span>
                                                No registrado
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <div class="solicitante-dato">

                                        <span class="campo-label">
                                            Teléfono
                                        </span>

                                        <?php if (
                                            $telefono_solicitante
                                        ) : ?>

                                            <a
                                                href="tel:<?php
                                                    echo esc_attr(
                                                        preg_replace(
                                                            '/[^0-9+]/',
                                                            '',
                                                            $telefono_solicitante
                                                        )
                                                    );
                                                ?>"
                                            >
                                                <?php echo esc_html(
                                                    $telefono_solicitante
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

                            <!-- =================================================
                                 5. INFORMACIÓN A COMPARTIR
                            ================================================== -->

                            <?php
                            $tiene_enlace =
                                !empty($oferta->enlace_inmueble);

                            $tiene_informacion =
                                !empty($oferta->informacion_inmueble);

                            $tiene_fotos =
                                !empty($oferta->imagenes);
                            ?>

                            <?php if (
                                $tiene_enlace
                                ||
                                $tiene_informacion
                                ||
                                $tiene_fotos
                            ) : ?>

                                <section class="oferta-bloque compartir-oferta">

                                    <div class="compartir-cabecera">
                                        <div>
                                            <h3>Compartir con el solicitante</h3>
                                            <p>
                                                Elige qué recibirá por correo cuando pulses
                                                <strong>Seleccionar</strong>.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="compartir-opciones">

                                        <?php if ($tiene_informacion) : ?>

                                            <label class="compartir-opcion">
                                                <input
                                                    type="checkbox"
                                                    name="compartir_informacion_<?php echo esc_attr($oferta->id); ?>"
                                                    value="1"
                                                    form="form-seleccionar-<?php echo esc_attr($oferta->id); ?>"
                                                    checked
                                                >
                                                <span>
                                                    <strong>Descripción</strong>
                                                    <small>
                                                        Enviar la descripción revisada por el administrador.
                                                    </small>
                                                </span>
                                            </label>

                                        <?php endif; ?>

                                        <?php if ($tiene_fotos) : ?>

                                            <label class="compartir-opcion">
                                                <input
                                                    type="checkbox"
                                                    name="compartir_fotos_<?php echo esc_attr($oferta->id); ?>"
                                                    value="1"
                                                    form="form-seleccionar-<?php echo esc_attr($oferta->id); ?>"
                                                    checked
                                                >
                                                <span>
                                                    <strong>Fotografías</strong>
                                                    <small>
                                                        Enviar las <?php echo esc_html(count($oferta->imagenes)); ?>
                                                        fotos que permanecen en la oferta.
                                                    </small>
                                                </span>
                                            </label>

                                        <?php endif; ?>
											
										<?php if (!empty($oferta->enlace_inmueble)) : ?>

											<label class="compartir-opcion">

												<input
													type="checkbox"
													name="compartir_enlace_<?php echo esc_attr($oferta->id); ?>"
													value="1"
													form="form-seleccionar-<?php echo esc_attr($oferta->id); ?>"
													
												>

												<span>

													<strong>
														Enlace del inmueble
													</strong>

													<small>
														Enviar el enlace del inmueble al solicitante.
													</small>

												</span>

											</label>

										<?php endif; ?>


                                    </div>

                                    <div class="compartir-nota">
                                        Solo se enviarán al solicitante las opciones que permanezcan seleccionadas.
                                    </div>

                                </section>

                            <?php endif; ?>

                            <!-- =================================================
                                 6. ACCIONES
                            ================================================== -->

                            <section class="oferta-acciones">

                                <?php

                                /*
                                 * En Revisar ofertas solo aparecen:
                                 *
                                 * pendiente
                                 * contactado
                                 *
                                 * Seleccionar o descartar mueve la
                                 * oferta hacia Gestionadas.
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
                                        <?php if (
                                            $nuevo_estado ===
                                            INMOSEEKER_ESTADO_SELECCIONADA
                                        ) : ?>
                                            id="form-seleccionar-<?php
                                                echo esc_attr($oferta->id);
                                            ?>"
                                        <?php endif; ?>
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

<div
    id="modal-oferta-<?php echo esc_attr(
        $oferta->id
    ); ?>"
    class="inmoseeker-modal"
    aria-hidden="true"
    hidden
>

    <div class="inmoseeker-modal-fondo"></div>

    <div
        class="inmoseeker-modal-contenido"
        role="dialog"
        aria-modal="true"
    >

        <div class="modal-header">

            <div>

                <h3>
                    Editar oferta
                    #<?php echo esc_html(
                        $oferta->id
                    ); ?>
                </h3>

                <p>
                    Puedes corregir la descripción
                    y retirar fotografías antes de
                    seleccionar la oferta.
                </p>

            </div>

            <button
                type="button"
                class="cerrar-modal"
                aria-label="Cerrar"
            >
                ×
            </button>

        </div>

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
                value="inmoseeker_editar_oferta_admin"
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
                name="redirect_to"
                value="<?php echo esc_url(
                    remove_query_arg(
                        [
                            'oferta_actualizada',
                            'oferta_editada'
                        ]
                    )
                ); ?>"
            >

            <?php

            wp_nonce_field(
                'inmoseeker_editar_oferta_admin',
                'inmoseeker_editar_nonce'
            );

            ?>

            <div class="modal-campo">

                <label>
                    Información proporcionada
                </label>

                <textarea
                    name="informacion_inmueble"
                    rows="7"
                    placeholder="Información del inmueble..."
                ><?php
                    echo esc_textarea(
                        $oferta
                            ->informacion_inmueble
                            ?? ''
                    );
                ?></textarea>

                <small>
                    Puedes modificar el texto o
                    dejarlo completamente vacío.
                </small>

            </div>

            <?php if (
                !empty(
                    $oferta->imagenes
                )
            ) : ?>

                <div class="modal-campo">

                    <label>
                        Fotografías
                    </label>

                    <p class="modal-ayuda">
                        Desmarca las fotografías que
                        deseas retirar de esta oferta.
                    </p>

                    <div class="modal-fotos">

                        <?php foreach (
                            $oferta->imagenes
                            as $imagen
                        ) : ?>

                            <?php

                            $url_imagen =
                                wp_get_attachment_url(
                                    $imagen
                                        ->attachment_id
                                );

                            ?>

                            <?php if (
                                $url_imagen
                            ) : ?>

                                <label
                                    class="modal-foto-item"
                                >

                                    <input
                                        type="checkbox"
                                        name="imagenes_conservar[]"
                                        value="<?php echo esc_attr(
                                            $imagen
                                                ->attachment_id
                                        ); ?>"
                                        checked
                                    >

                                    <span
                                        class="modal-foto-preview"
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

                                    </span>

                                    <span
                                        class="modal-foto-estado"
                                    >
                                        Conservar
                                    </span>

                                </label>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php else : ?>

                <div class="modal-sin-fotos">
                    Esta oferta no tiene fotografías.
                </div>

            <?php endif; ?>

            <div class="modal-nota">

                El enlace del inmueble no se modifica
                y permanecerá disponible únicamente
                como referencia administrativa.

            </div>

            <div class="modal-acciones">

                <button
                    type="button"
                    class="btn-modal-cancelar cerrar-modal"
                >
                    Cancelar
                </button>

                <button
                    type="submit"
                    class="btn-modal-guardar"
                >
                    Guardar cambios
                </button>

            </div>

        </form>

    </div>

</div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

        <style>

        /* ==========================================================
           CONTENEDOR GENERAL
        ========================================================== */

        #<?php echo esc_html($uid); ?> {
            width: 100%;
            font-family: inherit;
        }

        /* ==========================================================
           CABECERA
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header {
            margin-bottom: 14px;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header h2 {
            margin: 0 0 4px;
            color: #12284C;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-admin-header p {
            margin: 0;
            color: #777;
            font-size: 14px;
        }

        /* ==========================================================
           RESUMEN
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .ofertas-resumen {
            margin-bottom: 14px;
            padding: 9px 12px;
            background: #f6f7f9;
            border-radius: 6px;
            color: #555;
            font-size: 13px;
        }

        #<?php echo esc_html($uid); ?>
        .ofertas-resumen .separador {
            margin: 0 6px;
            color: #aaa;
        }

        /* ==========================================================
           MENSAJES
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .oferta-mensaje {
            padding: 10px 13px;
            margin-bottom: 14px;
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

        /* ==========================================================
           TARJETA
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .oferta-admin-card {
            background: #fff;
            border: 1px solid #e2e5e9;
            border-left: 4px solid #F9423A;
            border-radius: 8px;
            margin-bottom: 14px;
            padding: 14px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,.035);
        }

        #<?php echo esc_html($uid); ?>
        .oferta-admin-card.estado-contactado {
            border-left-color: #d39e00;
        }

        /* ==========================================================
           CABECERA DE OFERTA
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .oferta-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            padding-bottom: 11px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-header-principal {
            min-width: 0;
            flex: 1;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-titulo-fila {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-id {
            color: #12284C;
            font-size: 16px;
            font-weight: 700;
        }

        #<?php echo esc_html($uid); ?>
        .estado-solicitud {
            display: inline-block;
            padding: 4px 7px;
            border-radius: 4px;
            background: #edf8f0;
            color: #176b32;
            font-size: 11px;
            font-weight: 600;
        }

        #<?php echo esc_html($uid); ?>
        .ofertante-resumen {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 13px;
            margin-top: 7px;
            color: #666;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .ofertante-resumen a {
            color: #F9423A;
            text-decoration: none;
        }

        #<?php echo esc_html($uid); ?>
        .ofertante-resumen a:hover {
            text-decoration: underline;
        }

        #<?php echo esc_html($uid); ?>
        .dato-ofertante.usuario {
            color: #12284C;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-fecha {
            flex: 0 0 auto;
            color: #999;
            font-size: 11px;
            white-space: nowrap;
        }

        /* ==========================================================
           BLOQUES
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .oferta-bloque {
            padding: 11px 0;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-bloque h3 {
            margin: 0 0 8px;
            color: #12284C;
            font-size: 13px;
            font-weight: 700;
        }

        /* ==========================================================
           INFORMACIÓN DEL OFERTANTE
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .campo-oferta {
            margin-bottom: 9px;
        }

        #<?php echo esc_html($uid); ?>
        .campo-oferta:last-child {
            margin-bottom: 0;
        }

        #<?php echo esc_html($uid); ?>
        .campo-label {
            display: block;
            margin-bottom: 3px;
            color: #888;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .2px;
        }

        #<?php echo esc_html($uid); ?>
        .informacion-inmueble {
            padding: 9px 11px;
            background: #f7f8fa;
            border-radius: 5px;
            color: #444;
            line-height: 1.45;
            font-size: 13px;
        }

        #<?php echo esc_html($uid); ?>
        .btn-ver-inmueble {
            display: inline-block;
            background: #12284C;
            color: #fff;
            padding: 6px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        #<?php echo esc_html($uid); ?>
        .btn-ver-inmueble:hover {
            background: #F9423A;
            color: #fff;
        }

        /* ==========================================================
           FOTOGRAFÍAS
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .campo-fotografias {
            margin-top: 10px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-galeria {
            display: grid;
            grid-template-columns:
                repeat(6,minmax(0,1fr));
            gap: 7px;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-foto {
            display: block;
            aspect-ratio: 4 / 3;
            border-radius: 5px;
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
            display: inline-block;
            margin-left: 4px;
            padding: 1px 6px;
            background: #12284C;
            color: #fff;
            border-radius: 10px;
            font-size: 10px;
        }

        /* ==========================================================
           SOLICITUD
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .solicitud-admin-resumen {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-id {
            color: #12284C;
            font-size: 12px;
            margin-right: 2px;
        }

        #<?php echo esc_html($uid); ?>
        .solicitud-admin-resumen span {
            padding: 4px 7px;
            background: #f6f7f9;
            border-radius: 4px;
            font-size: 11px;
            color: #555;
        }

        /* ==========================================================
           SOLICITANTE
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .solicitante-resumen {
            display: grid;
            grid-template-columns:
                1.1fr
                90px
                1.3fr
                1fr;
            gap: 10px 14px;
            align-items: start;
        }

        #<?php echo esc_html($uid); ?>
        .solicitante-dato {
            min-width: 0;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?>
        .solicitante-dato strong {
            color: #12284C;
        }

        #<?php echo esc_html($uid); ?>
        .solicitante-dato a {
            color: #F9423A;
            word-break: break-word;
        }

        /* ==========================================================
           ACCIONES
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .oferta-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            padding-top: 11px;
            border-top: 1px solid #eee;
        }

        #<?php echo esc_html($uid); ?>
        .oferta-acciones form {
            margin: 0;
        }

        #<?php echo esc_html($uid); ?>
        .accion-oferta {
            border: 1px solid #d9dde2;
            background: #fff;
            color: #12284C;
            padding: 7px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 11px;
            transition: .15s ease;
        }

        #<?php echo esc_html($uid); ?>
        .accion-contactado:hover {
            border-color: #d39e00;
            color: #9b7100;
        }

        #<?php echo esc_html($uid); ?>
        .accion-pendiente:hover {
            border-color: #12284C;
            color: #12284C;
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

        /* ==========================================================
           VACÍOS
        ========================================================== */

        #<?php echo esc_html($uid); ?>
        .sin-ofertas,
        #<?php echo esc_html($uid); ?>
        .sin-informacion {
            padding: 14px;
            text-align: center;
            color: #888;
            border: 1px dashed #ddd;
            border-radius: 6px;
            font-size: 12px;
        }

        /* ==========================================================
           TABLET
        ========================================================== */

        @media (max-width: 850px) {

            #<?php echo esc_html($uid); ?>
            .solicitante-resumen {
                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }

            #<?php echo esc_html($uid); ?>
            .oferta-galeria {
                grid-template-columns:
                    repeat(3,minmax(0,1fr));
            }

        }

        /* ==========================================================
           MÓVIL
        ========================================================== */

        @media (max-width: 550px) {

            #<?php echo esc_html($uid); ?>
            .oferta-admin-card {
                padding: 12px;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-card-header {
                display: block;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-fecha {
                display: block;
                margin-top: 7px;
            }

            #<?php echo esc_html($uid); ?>
            .ofertante-resumen {
                display: grid;
                gap: 4px;
            }

            #<?php echo esc_html($uid); ?>
            .solicitante-resumen {
                grid-template-columns: 1fr;
            }

            #<?php echo esc_html($uid); ?>
            .oferta-galeria {
                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }

            #<?php echo esc_html($uid); ?>
            .oferta-acciones {
                display: grid;
                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }

            #<?php echo esc_html($uid); ?>
            .oferta-acciones form,
            #<?php echo esc_html($uid); ?>
            .accion-oferta {
                width: 100%;
            }

        }

		#<?php echo esc_html($uid); ?> .compartir-oferta {
            background: #fbfcfd;
        }

        #<?php echo esc_html($uid); ?> .compartir-cabecera {
            margin-bottom: 9px;
        }

        #<?php echo esc_html($uid); ?> .compartir-cabecera h3 {
            margin-bottom: 3px;
        }

        #<?php echo esc_html($uid); ?> .compartir-cabecera p {
            margin: 0;
            color: #777;
            font-size: 11px;
            line-height: 1.4;
        }

        #<?php echo esc_html($uid); ?> .compartir-opciones {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        #<?php echo esc_html($uid); ?> .compartir-opcion {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            min-width: 210px;
            padding: 9px 11px;
            border: 1px solid #dfe3e8;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
        }

        #<?php echo esc_html($uid); ?> .compartir-opcion input {
            width: 16px;
            height: 16px;
            margin: 1px 0 0;
            flex: 0 0 auto;
            accent-color: #12284C;
        }

        #<?php echo esc_html($uid); ?> .compartir-opcion span {
            display: block;
            min-width: 0;
        }

        #<?php echo esc_html($uid); ?> .compartir-opcion strong {
            display: block;
            color: #12284C;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?> .compartir-opcion small {
            display: block;
            margin-top: 3px;
            color: #777;
            font-size: 10px;
            line-height: 1.35;
        }

        #<?php echo esc_html($uid); ?> .compartir-nota {
            margin-top: 8px;
            color: #8a8f96;
            font-size: 10px;
        }

        #<?php echo esc_html($uid); ?> .editar-oferta-barra {
            margin-top: 10px;
            padding-top: 9px;
            border-top: 1px solid #eceff2;
        }

        #<?php echo esc_html($uid); ?> .btn-editar-oferta {
            border: 1px solid #12284C;
            background: #fff;
            color: #12284C;
            padding: 7px 11px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
        }

        #<?php echo esc_html($uid); ?> .btn-editar-oferta:hover {
            background: #12284C;
            color: #fff;
        }

        /* MODAL */

        #<?php echo esc_html($uid); ?> .inmoseeker-modal[hidden] {
            display: none !important;
        }

        #<?php echo esc_html($uid); ?> .inmoseeker-modal {
            position: fixed;
            inset: 0;
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }

        #<?php echo esc_html($uid); ?> .inmoseeker-modal-fondo {
            position: absolute;
            inset: 0;
            background: rgba(12, 24, 44, .72);
            backdrop-filter: blur(2px);
        }

        #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 760px;
            max-height: 88vh;
            overflow-y: auto;
            box-sizing: border-box;
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 22px 60px rgba(0,0,0,.28);
        }

        #<?php echo esc_html($uid); ?> .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e8ebef;
        }

        #<?php echo esc_html($uid); ?> .modal-header > div {
            flex: 1;
            min-width: 0;
        }

        #<?php echo esc_html($uid); ?> .modal-header h3 {
            margin: 0 0 6px;
            color: #12284C;
            font-size: 22px;
            line-height: 1.2;
        }

        #<?php echo esc_html($uid); ?> .modal-header p {
            margin: 0;
            color: #707780;
            font-size: 13px;
            line-height: 1.45;
        }

        #<?php echo esc_html($uid); ?> .modal-header .cerrar-modal {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            padding: 0;
            border: 0;
            border-radius: 6px;
            background: #f1f3f5;
            color: #444;
            cursor: pointer;
            font-size: 22px;
            line-height: 1;
        }

        #<?php echo esc_html($uid); ?> .modal-header .cerrar-modal:hover {
            background: #F9423A;
            color: #fff;
        }

        #<?php echo esc_html($uid); ?> .modal-campo {
            margin: 0 0 22px;
        }

        #<?php echo esc_html($uid); ?> .modal-campo > label {
            display: block;
            margin: 0 0 7px;
            color: #12284C;
            font-size: 13px;
            font-weight: 700;
        }

        #<?php echo esc_html($uid); ?> .modal-campo textarea {
            display: block;
            width: 100%;
            min-height: 130px;
            box-sizing: border-box;
            margin: 0;
            padding: 12px 14px;
            border: 1px solid #d5dae0;
            border-radius: 7px;
            background: #fff;
            color: #333;
            resize: vertical;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.5;
        }

        #<?php echo esc_html($uid); ?> .modal-campo textarea:focus {
            outline: none;
            border-color: #12284C;
            box-shadow: 0 0 0 2px rgba(18,40,76,.10);
        }

        #<?php echo esc_html($uid); ?> .modal-campo small {
            display: block;
            margin-top: 6px;
            color: #888;
            font-size: 11px;
            line-height: 1.4;
        }

        #<?php echo esc_html($uid); ?> .modal-ayuda {
            margin: -2px 0 10px;
            color: #777;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?> .modal-fotos {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-item {
            position: relative;
            display: block;
            overflow: hidden;
            padding: 0;
            border: 1px solid #dfe3e8;
            border-radius: 8px;
            background: #f7f8fa;
            cursor: pointer;
            transition: border-color .15s ease, opacity .15s ease;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-preview {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            background: #eee;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-preview img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-item input[type="checkbox"] {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 4;
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
            accent-color: #12284C;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-estado {
            display: block;
            padding: 8px 9px;
            background: #fff;
            color: #4f5660;
            text-align: center;
            font-size: 11px;
            font-weight: 600;
        }

        #<?php echo esc_html($uid); ?> .modal-foto-item:has(input:not(:checked)) {
            opacity: .48;
            border-color: #F9423A;
        }

        #<?php echo esc_html($uid); ?>
        .modal-foto-item:has(input:not(:checked)) .modal-foto-preview {
            filter: grayscale(.8);
        }

        #<?php echo esc_html($uid); ?>
        .modal-foto-item:has(input:not(:checked)) .modal-foto-estado {
            color: #F9423A;
            font-size: 0;
        }

        #<?php echo esc_html($uid); ?>
        .modal-foto-item:has(input:not(:checked)) .modal-foto-estado::after {
            content: "Retirar fotografía";
            font-size: 11px;
        }

        #<?php echo esc_html($uid); ?> .modal-nota {
            margin: 4px 0 0;
            padding: 11px 13px;
            border-left: 3px solid #12284C;
            background: #f4f6f8;
            border-radius: 0 6px 6px 0;
            color: #656b73;
            font-size: 11px;
            line-height: 1.45;
        }

        #<?php echo esc_html($uid); ?> .modal-sin-fotos {
            margin-bottom: 18px;
            padding: 12px;
            background: #f7f8fa;
            border-radius: 6px;
            color: #888;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?> .modal-acciones {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #e8ebef;
        }

        #<?php echo esc_html($uid); ?> .btn-modal-cancelar,
        #<?php echo esc_html($uid); ?> .btn-modal-guardar {
            min-height: 38px;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
        }

        #<?php echo esc_html($uid); ?> .btn-modal-cancelar {
            border: 1px solid #d6dae0;
            background: #fff;
            color: #555;
        }

        #<?php echo esc_html($uid); ?> .btn-modal-cancelar:hover {
            background: #f4f5f6;
        }

        #<?php echo esc_html($uid); ?> .btn-modal-guardar {
            border: 1px solid #12284C;
            background: #12284C;
            color: #fff;
        }

        #<?php echo esc_html($uid); ?> .btn-modal-guardar:hover {
            border-color: #F9423A;
            background: #F9423A;
        }

        @media (max-width: 700px) {

            #<?php echo esc_html($uid); ?> .inmoseeker-modal {
                padding: 14px;
            }

            #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido {
                padding: 18px;
            }

            #<?php echo esc_html($uid); ?> .modal-fotos {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            #<?php echo esc_html($uid); ?> .compartir-opciones {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }
        }
		
		
        /* ==========================================================
           FILTROS
        ========================================================== */

        #<?php echo esc_html($uid); ?> .ofertas-filtros {
            display: grid;
            grid-template-columns:
                repeat(5, minmax(130px, 1fr));
            gap: 12px;
            margin: 0 0 18px;
            padding: 16px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-sizing: border-box;
        }

        #<?php echo esc_html($uid); ?> .filtro-grupo {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        #<?php echo esc_html($uid); ?> .filtro-grupo label {
            margin: 0;
            color: #12284C;
            font-size: 11px;
            font-weight: 700;
        }

        #<?php echo esc_html($uid); ?> .filtro-grupo input,
        #<?php echo esc_html($uid); ?> .filtro-grupo select {
            display: block;
            width: 100%;
            height: 40px;
            margin: 0;
            padding: 7px 9px;
            border: 1px solid #d0d5dd;
            border-radius: 6px;
            background: #fff;
            color: #333;
            box-sizing: border-box;
            font-family: inherit;
            font-size: 12px;
        }

        #<?php echo esc_html($uid); ?> .filtro-grupo input:focus,
        #<?php echo esc_html($uid); ?> .filtro-grupo select:focus {
            outline: none;
            border-color: #12284C;
            box-shadow: 0 0 0 2px rgba(18,40,76,.08);
        }

        #<?php echo esc_html($uid); ?> .filtro-acciones {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        #<?php echo esc_html($uid); ?> .btn-filtrar,
        #<?php echo esc_html($uid); ?> .btn-limpiar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 8px 14px;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        #<?php echo esc_html($uid); ?> .btn-filtrar {
            border: 1px solid #12284C;
            color: #fff;
            background: #12284C;
            cursor: pointer;
        }

        #<?php echo esc_html($uid); ?> .btn-filtrar:hover {
            border-color: #F9423A;
            background: #F9423A;
        }

        #<?php echo esc_html($uid); ?> .btn-limpiar {
            border: 1px solid #dfe3e8;
            color: #12284C;
            background: #eef2f6;
        }

        #<?php echo esc_html($uid); ?> .btn-limpiar:hover {
            background: #e3e8ee;
        }

        @media (max-width: 950px) {

            #<?php echo esc_html($uid); ?> .ofertas-filtros {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {

            #<?php echo esc_html($uid); ?> .ofertas-filtros {
                grid-template-columns: 1fr;
            }

            #<?php echo esc_html($uid); ?> .filtro-acciones {
                flex-direction: column;
            }

            #<?php echo esc_html($uid); ?> .btn-filtrar,
            #<?php echo esc_html($uid); ?> .btn-limpiar {
                width: 100%;
            }
        }

		

        @media (max-width: 480px) {

            #<?php echo esc_html($uid); ?> .inmoseeker-modal {
                align-items: flex-start;
                padding: 8px;
            }

            #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido {
                max-height: 95vh;
                padding: 15px;
                border-radius: 8px;
            }

            #<?php echo esc_html($uid); ?> .modal-header h3 {
                font-size: 18px;
            }

            #<?php echo esc_html($uid); ?> .modal-fotos,
            #<?php echo esc_html($uid); ?> .compartir-opciones {
                grid-template-columns: 1fr;
            }

            #<?php echo esc_html($uid); ?> .modal-acciones {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }

            #<?php echo esc_html($uid); ?> .btn-modal-cancelar,
            #<?php echo esc_html($uid); ?> .btn-modal-guardar {
                width: 100%;
            }
        }

        </style>

<script>
(function () {

    const contenedor = document.getElementById(
        <?php echo wp_json_encode($uid); ?>
    );

    if (!contenedor) {
        return;
    }

    function abrirModal(modal) {
        if (!modal) {
            return;
        }

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function cerrarModal(modal) {
        if (!modal) {
            return;
        }

        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    contenedor
        .querySelectorAll('.btn-editar-oferta')
        .forEach(function (boton) {

            boton.addEventListener('click', function () {
                const idModal = boton.getAttribute('data-modal');
                const modal = document.getElementById(idModal);
                abrirModal(modal);
            });

        });

    contenedor
        .querySelectorAll('.inmoseeker-modal')
        .forEach(function (modal) {

            modal
                .querySelectorAll('.cerrar-modal')
                .forEach(function (boton) {
                    boton.addEventListener('click', function () {
                        cerrarModal(modal);
                    });
                });

            const fondo =
                modal.querySelector('.inmoseeker-modal-fondo');

            if (fondo) {
                fondo.addEventListener('click', function () {
                    cerrarModal(modal);
                });
            }

        });

    document.addEventListener('keydown', function (evento) {

        if (evento.key !== 'Escape') {
            return;
        }

        const modalAbierto =
            contenedor.querySelector(
                '.inmoseeker-modal:not([hidden])'
            );

        if (modalAbierto) {
            cerrarModal(modalAbierto);
        }

    });

})();
</script>

        <?php

        return ob_get_clean();
    }
);
