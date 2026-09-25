<?php

/**
 * Codigo para buscar solicitudes por el user
 */
add_shortcode('buscar_solicitudes', function () {

    if (!is_user_logged_in()) {
        return '
            <div class="inmoseeker-login-required">
                Debes iniciar sesión para buscar solicitudes.
            </div>
        ';
    }

    global $wpdb;

    $form_id          = 3;
    $limite_registros = 100;
    $por_pagina       = 12;

    $tabla = $wpdb->prefix . 'fluentform_submissions';

    /*
    |--------------------------------------------------------------------------
    | SOLICITUDES APROBADAS
    |--------------------------------------------------------------------------
    */

    $solicitudes = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT id, response, created_at
            FROM {$tabla}
            WHERE form_id = %d
            AND status = 'read'
            ORDER BY created_at DESC
            LIMIT %d
            ",
            $form_id,
            $limite_registros
        )
    );


    /*
    |--------------------------------------------------------------------------
    | FUNCIONES AUXILIARES
    |--------------------------------------------------------------------------
    */

    $array_valores = function ($valor) {

        if (empty($valor)) {
            return [];
        }

        if (!is_array($valor)) {
            $valor = [$valor];
        }

        return array_values(
            array_filter(
                array_map('trim', $valor)
            )
        );
    };


    $numero = function ($valor) {

        if (is_array($valor)) {
            $valor = reset($valor);
        }

        if ($valor === '' || $valor === null) {
            return 0;
        }

        $valor = str_replace(',', '', (string) $valor);
        $valor = preg_replace('/[^\d.\-]/', '', $valor);

        return is_numeric($valor)
            ? (float) $valor
            : 0;
    };


    /*
    |--------------------------------------------------------------------------
    | PREPARAR REGISTROS
    |--------------------------------------------------------------------------
    */

    $registros = [];

    $operaciones_disponibles = [];
    $tipos_disponibles       = [];
    $ciudades_disponibles    = [];
    $recamaras_disponibles   = [];
    $banos_disponibles       = [];


    foreach ($solicitudes as $solicitud) {

        $datos = json_decode(
            $solicitud->response,
            true
        );

        if (!$datos) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | CAMPOS FLUENT FORMS
        |--------------------------------------------------------------------------
        */

        $operacion = trim(
            $datos['dropdown'] ?? ''
        );

        $tipos = $array_valores(
            $datos['checkbox'] ?? []
        );

        $ciudades = $array_valores(
            $datos['multi_select'] ?? []
        );

        $zona = trim(
            $datos['input_text_2'] ?? ''
        );

        $colonia = trim(
            $datos['input_text_1'] ?? ''
        );

        $codigo_postal = trim(
            $datos['numeric_field'] ?? ''
        );

        $precio_min = $numero(
            $datos['dropdown_5'] ?? ''
        );

        $moneda = trim(
            $datos['dropdown_1'] ?? ''
        );

        $precio_max = $numero(
            $datos['dropdown_4'] ?? ''
        );

        $amueblado = $array_valores(
            $datos['checkbox_1'] ?? []
        );

        $recamaras = $array_valores(
            $datos['checkbox_2'] ?? []
        );

        $banos = $array_valores(
            $datos['checkbox_3'] ?? []
        );

        $sup_min = $numero(
            $datos['numeric_field_2'] ?? ''
        );

        $sup_max = $numero(
            $datos['numeric_field_3'] ?? ''
        );

        $mas_informacion = trim(
            $datos['description'] ?? ''
        );


        /*
        |--------------------------------------------------------------------------
        | FILTROS DISPONIBLES
        |--------------------------------------------------------------------------
        */

        if ($operacion) {
            $operaciones_disponibles[$operacion] = $operacion;
        }

        foreach ($tipos as $tipo) {
            $tipos_disponibles[$tipo] = $tipo;
        }

        foreach ($ciudades as $ciudad) {
            $ciudades_disponibles[$ciudad] = $ciudad;
        }

        foreach ($recamaras as $recamara) {
            $recamaras_disponibles[$recamara] = $recamara;
        }

        foreach ($banos as $bano) {
            $banos_disponibles[$bano] = $bano;
        }


        /*
        |--------------------------------------------------------------------------
        | REGISTRO
        |--------------------------------------------------------------------------
        */

        $registros[] = [

            'id' => (int) $solicitud->id,

            'operacion' => $operacion,

            'tipos' => $tipos,

            'ciudades' => $ciudades,

            'zona' => $zona,

            'colonia' => $colonia,

            'codigo_postal' => $codigo_postal,

            'precio_min' => $precio_min,

            'precio_max' => $precio_max,

            'moneda' => $moneda,

            'amueblado' => $amueblado,

            'recamaras' => $recamaras,

            'banos' => $banos,

            'sup_min' => $sup_min,

            'sup_max' => $sup_max,

            'mas_informacion' => $mas_informacion,

            'created_at' => $solicitud->created_at
        ];
    }


    if (!$registros) {

        return '
            <div class="inmoseeker-no-solicitudes">
                No hay solicitudes aprobadas disponibles actualmente.
            </div>
        ';
    }


    /*
    |--------------------------------------------------------------------------
    | ORDENAR FILTROS
    |--------------------------------------------------------------------------
    */

    natcasesort($operaciones_disponibles);
    natcasesort($tipos_disponibles);
    natcasesort($ciudades_disponibles);
    natcasesort($recamaras_disponibles);
    natcasesort($banos_disponibles);


    /*
    |--------------------------------------------------------------------------
    | ID ÚNICO
    |--------------------------------------------------------------------------
    */

    $uid = function_exists('wp_unique_id')
        ? wp_unique_id('buscar-solicitudes-')
        : 'buscar-solicitudes-' . uniqid();


    ob_start();

    ?>

    <div
        id="<?php echo esc_attr($uid); ?>"
        class="buscar-solicitudes-wrapper"
        data-per-page="<?php echo esc_attr($por_pagina); ?>"
        data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-oferta-nonce="<?php echo esc_attr(
            wp_create_nonce('inmoseeker_enviar_oferta')
        ); ?>"
    >


        <!-- ==========================================================
        HEADER
        =========================================================== -->

        <div class="buscar-solicitudes-header">

            <h2>
                Buscar solicitudes
            </h2>

            <p>
                Encuentra personas que están buscando una propiedad.
            </p>

        </div>


        <!-- ==========================================================
        FILTROS
        =========================================================== -->

        <div class="solicitudes-filtros">


            <div class="filtro-busqueda">

                <input
                    type="search"
                    class="filtro-texto"
                    placeholder="Buscar ciudad, zona, tipo..."
                    aria-label="Buscar solicitudes"
                >

            </div>


            <select class="filtro-operacion">

                <option value="">
                    Operación
                </option>

                <?php foreach ($operaciones_disponibles as $valor) : ?>

                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select class="filtro-tipo">

                <option value="">
                    Tipo de inmueble
                </option>

                <?php foreach ($tipos_disponibles as $valor) : ?>

                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select class="filtro-ciudad">

                <option value="">
                    Ciudad
                </option>

                <?php foreach ($ciudades_disponibles as $valor) : ?>

                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <input
                type="number"
                class="filtro-precio-min"
                placeholder="Precio mín."
                min="0"
            >


            <input
                type="number"
                class="filtro-precio-max"
                placeholder="Precio máx."
                min="0"
            >


            <select class="filtro-recamaras">

                <option value="">
                    Recámaras
                </option>

                <?php foreach ($recamaras_disponibles as $valor) : ?>

                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?> rec.
                    </option>

                <?php endforeach; ?>

            </select>


            <select class="filtro-banos">

                <option value="">
                    Baños
                </option>

                <?php foreach ($banos_disponibles as $valor) : ?>

                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?> baños
                    </option>

                <?php endforeach; ?>

            </select>


            <input
                type="number"
                class="filtro-superficie-min"
                placeholder="m² mín."
                min="0"
            >


            <input
                type="number"
                class="filtro-superficie-max"
                placeholder="m² máx."
                min="0"
            >


            <button
                type="button"
                class="limpiar-filtros"
            >
                Limpiar
            </button>

        </div>


        <!-- ==========================================================
        RESUMEN
        =========================================================== -->

        <div class="solicitudes-resumen">

            <span class="solicitudes-contador"></span>

        </div>


        <!-- ==========================================================
        SOLICITUDES
        =========================================================== -->

        <div class="lista-solicitudes">


            <?php foreach ($registros as $registro) : ?>


                <?php

                $tipos_texto = implode(
                    ' / ',
                    $registro['tipos']
                );

                $ciudades_texto = implode(
                    ' / ',
                    $registro['ciudades']
                );

                $recamaras_texto = implode(
                    ', ',
                    $registro['recamaras']
                );

                $banos_texto = implode(
                    ', ',
                    $registro['banos']
                );

                $amueblado_texto = implode(
                    ', ',
                    $registro['amueblado']
                );


                /*
                | PRECIO
                */

                $precio_texto = '';

                if (
                    $registro['precio_min']
                    ||
                    $registro['precio_max']
                ) {

                    if ($registro['moneda']) {

                        $precio_texto .=
                            $registro['moneda'] . ' ';
                    }

                    if ($registro['precio_min']) {

                        $precio_texto .=
                            number_format(
                                $registro['precio_min'],
                                0,
                                '.',
                                ','
                            );
                    }

                    if (
                        $registro['precio_min']
                        &&
                        $registro['precio_max']
                    ) {

                        $precio_texto .= ' – ';
                    }

                    if ($registro['precio_max']) {

                        $precio_texto .=
                            number_format(
                                $registro['precio_max'],
                                0,
                                '.',
                                ','
                            );
                    }
                }


                /*
                | SUPERFICIE
                */

                $superficie_texto = '';

                if (
                    $registro['sup_min']
                    ||
                    $registro['sup_max']
                ) {

                    if ($registro['sup_min']) {

                        $superficie_texto .=
                            number_format(
                                $registro['sup_min'],
                                0
                            );
                    }

                    if (
                        $registro['sup_min']
                        &&
                        $registro['sup_max']
                    ) {

                        $superficie_texto .= '–';
                    }

                    if ($registro['sup_max']) {

                        $superficie_texto .=
                            number_format(
                                $registro['sup_max'],
                                0
                            );
                    }

                    $superficie_texto .= ' m²';
                }


                /*
                | UBICACIÓN
                */

                $ubicacion = $ciudades_texto;

                if ($registro['zona']) {

                    if ($ubicacion) {
                        $ubicacion .= ' · ';
                    }

                    $ubicacion .= $registro['zona'];
                }

                ?>


                <article
                    class="solicitud-card"

                    data-operacion="<?php echo esc_attr(
                        $registro['operacion']
                    ); ?>"

                    data-tipos="<?php echo esc_attr(
                        wp_json_encode(
                            $registro['tipos']
                        )
                    ); ?>"

                    data-ciudades="<?php echo esc_attr(
                        wp_json_encode(
                            $registro['ciudades']
                        )
                    ); ?>"

                    data-zona="<?php echo esc_attr(
                        $registro['zona']
                    ); ?>"

                    data-precio-min="<?php echo esc_attr(
                        $registro['precio_min']
                    ); ?>"

                    data-precio-max="<?php echo esc_attr(
                        $registro['precio_max']
                    ); ?>"

                    data-recamaras="<?php echo esc_attr(
                        wp_json_encode(
                            $registro['recamaras']
                        )
                    ); ?>"

                    data-banos="<?php echo esc_attr(
                        wp_json_encode(
                            $registro['banos']
                        )
                    ); ?>"

                    data-superficie-min="<?php echo esc_attr(
                        $registro['sup_min']
                    ); ?>"

                    data-superficie-max="<?php echo esc_attr(
                        $registro['sup_max']
                    ); ?>"
                >


                    <div class="solicitud-linea-principal">


                        <?php if ($registro['operacion']) : ?>

                            <span
                                class="solicitud-operacion"
                                tabindex="0"
                                role="button"
                            >

                                <?php echo esc_html(
                                    $registro['operacion']
                                ); ?>


                                <span class="solicitud-tooltip">

                                    <span class="tooltip-titulo">
                                        Detalle de la solicitud
                                    </span>


                                    <?php if ($tipos_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Inmueble:</b>
                                            <?php echo esc_html(
                                                $tipos_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($ciudades_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Ciudad:</b>
                                            <?php echo esc_html(
                                                $ciudades_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($registro['zona']) : ?>

                                        <span class="tooltip-fila">
                                            <b>Zona:</b>
                                            <?php echo esc_html(
                                                $registro['zona']
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($registro['colonia']) : ?>

                                        <span class="tooltip-fila">
                                            <b>Colonia:</b>
                                            <?php echo esc_html(
                                                $registro['colonia']
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($registro['codigo_postal']) : ?>

                                        <span class="tooltip-fila">
                                            <b>Código postal:</b>
                                            <?php echo esc_html(
                                                $registro['codigo_postal']
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($precio_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Presupuesto:</b>
                                            <?php echo esc_html(
                                                $precio_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($recamaras_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Recámaras:</b>
                                            <?php echo esc_html(
                                                $recamaras_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($banos_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Baños:</b>
                                            <?php echo esc_html(
                                                $banos_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($amueblado_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Amueblado:</b>
                                            <?php echo esc_html(
                                                $amueblado_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($superficie_texto) : ?>

                                        <span class="tooltip-fila">
                                            <b>Superficie:</b>
                                            <?php echo esc_html(
                                                $superficie_texto
                                            ); ?>
                                        </span>

                                    <?php endif; ?>


                                    <?php if ($registro['mas_informacion']) : ?>

                                        <span class="tooltip-fila tooltip-descripcion">
                                            <b>Información adicional:</b>

                                            <?php echo esc_html(
                                                $registro['mas_informacion']
                                            ); ?>

                                        </span>

                                    <?php endif; ?>


                                    <span class="tooltip-fecha">

                                        Publicada:

                                        <?php echo esc_html(
                                            date_i18n(
                                                'd/m/Y',
                                                strtotime(
                                                    $registro['created_at']
                                                )
                                            )
                                        ); ?>

                                    </span>

                                </span>

                            </span>

                        <?php endif; ?>


                        <?php if ($tipos_texto) : ?>

                            <strong class="solicitud-tipo">

                                <?php echo esc_html(
                                    $tipos_texto
                                ); ?>

                            </strong>

                        <?php endif; ?>


                        <?php if ($ubicacion) : ?>

                            <span class="solicitud-ubicacion">

                                📍

                                <?php echo esc_html(
                                    $ubicacion
                                ); ?>

                            </span>

                        <?php endif; ?>


                        <?php if ($precio_texto) : ?>

                            <strong class="solicitud-precio">

                                <?php echo esc_html(
                                    $precio_texto
                                ); ?>

                            </strong>

                        <?php endif; ?>


                    </div>


                    <div class="solicitud-linea-detalles">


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


                    </div>


                    <!-- ==================================================
                    OFRECER INMUEBLE
                    =================================================== -->

                    <div class="solicitud-accion">

                        <button
                            type="button"
                            class="btn-ofrecer-inmueble"
                            data-solicitud-id="<?php echo esc_attr(
                                $registro['id']
                            ); ?>"
                        >
                            Ofrecer inmueble
                        </button>

                    </div>


                </article>


            <?php endforeach; ?>


        </div>


        <!-- ==========================================================
        SIN RESULTADOS
        =========================================================== -->

        <div
            class="sin-resultados"
            style="display:none;"
        >
            No se encontraron solicitudes con esos filtros.
        </div>


        <!-- ==========================================================
        PAGINACIÓN
        =========================================================== -->

        <div class="solicitudes-paginacion">

            <button
                type="button"
                class="pagina-anterior"
            >
                ‹
            </button>

            <div class="paginas-numeros"></div>

            <button
                type="button"
                class="pagina-siguiente"
            >
                ›
            </button>

        </div>


        <!-- ==========================================================
        MODAL OFRECER INMUEBLE
        IMPORTANTE: ESTÁ DENTRO DEL WRAPPER
        =========================================================== -->

        <div
            class="inmoseeker-modal"
            style="display:none;"
        >

            <div class="inmoseeker-modal-fondo"></div>


            <div class="inmoseeker-modal-contenido">


                <button
                    type="button"
                    class="inmoseeker-modal-cerrar"
                    aria-label="Cerrar"
                >
                    ×
                </button>


                <h3>
                    Ofrecer inmueble
                </h3>


                <p class="inmoseeker-modal-intro">

                    Si tienes un inmueble que puede ajustarse a esta
                    solicitud, puedes enviarnos información para que
                    sea revisada por los administradores de Inmoseeker.

                </p>


                <form
                    class="inmoseeker-form-oferta"
                    enctype="multipart/form-data"
                >


                    <input
                        type="hidden"
                        name="solicitud_id"
                        class="oferta-solicitud-id"
                        value=""
                    >


                    <div class="oferta-solicitud-referencia"></div>


                    <div class="inmoseeker-campo">

                        <label>

                            Enlace del inmueble

                            <span>
                                (opcional)
                            </span>

                        </label>


                        <input
                            type="url"
                            name="enlace_inmueble"
                            placeholder="https://..."
                        >


                        <small>

                            Puedes colocar el enlace donde el inmueble
                            ya esté publicado.

                        </small>

                    </div>


                    <div class="inmoseeker-campo">

                        <label>

                            Información del inmueble

                            <span>
                                (opcional)
                            </span>

                        </label>


                        <textarea
                            name="informacion_inmueble"
                            rows="6"
                            maxlength="5000"
                            placeholder="Describe el inmueble, ubicación, precio, características, condiciones u otra información relevante..."
                        ></textarea>

                    </div>


                    <div class="inmoseeker-campo">

                        <label>

                            Fotografías

                            <span>
                                (opcional)
                            </span>

                        </label>


                        <input
                            type="file"
                            name="imagenes[]"
                            class="oferta-imagenes"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                        >


                        <small>
                            Puedes subir hasta 5 fotografías.
                        </small>


                        <div class="oferta-imagenes-info"></div>

                    </div>


                    <div class="inmoseeker-form-mensaje"></div>


                    <button
                        type="submit"
                        class="inmoseeker-enviar-oferta"
                    >
                        Enviar oferta
                    </button>


                </form>


            </div>

        </div>


    </div>


    <!-- ==============================================================
    CSS
    =============================================================== -->

    <style>

    #<?php echo esc_html($uid); ?> {
        width: 100%;
        font-family: inherit;
    }


    #<?php echo esc_html($uid); ?> .buscar-solicitudes-header {
        margin-bottom: 20px;
    }


    #<?php echo esc_html($uid); ?> .buscar-solicitudes-header h2 {
        margin: 0 0 5px;
        color: #12284C;
    }


    #<?php echo esc_html($uid); ?> .buscar-solicitudes-header p {
        margin: 0;
        color: #777;
    }


    #<?php echo esc_html($uid); ?> .solicitudes-filtros {

        display: grid;

        grid-template-columns:
            2fr
            repeat(3, 1fr)
            repeat(2, .9fr);

        gap: 8px;

        margin-bottom: 12px;
    }


    #<?php echo esc_html($uid); ?> .solicitudes-filtros input,
    #<?php echo esc_html($uid); ?> .solicitudes-filtros select {

        width: 100%;

        height: 50px;

        padding: 0 10px;

        border: 1px solid #dedede;

        background: #fff;

        border-radius: 5px;

        font-size: 15px;

        box-sizing: border-box;

        outline: none;
    }


    #<?php echo esc_html($uid); ?> .solicitudes-filtros input:focus,
    #<?php echo esc_html($uid); ?> .solicitudes-filtros select:focus {

        border-color: #F9423A;
    }


    #<?php echo esc_html($uid); ?> .limpiar-filtros {

        height: 40px;

        border: none;

        background: #12284C;

        color: #fff;

        padding: 0 16px;

        cursor: pointer;

        border-radius: 5px;

        font-size: 13px;
    }


    #<?php echo esc_html($uid); ?> .limpiar-filtros:hover {

        background: #F9423A;
    }


    #<?php echo esc_html($uid); ?> .solicitudes-resumen {

        font-size: 14px;

        color: #777;

        margin-bottom: 7px;
    }


    #<?php echo esc_html($uid); ?> .solicitud-card {

        position: relative;

        background: #fff;

        border: 1px solid #e8e8e8;

        border-left: 3px solid #F9423A;

        padding: 14px 16px;

        margin-bottom: 7px;

        border-radius: 5px;

        transition:
            box-shadow .2s ease,
            transform .2s ease;

        overflow: visible;
    }


    #<?php echo esc_html($uid); ?> .solicitud-card:hover {

        box-shadow: 0 5px 18px rgba(0,0,0,.07);

        transform: translateY(-1px);
    }


    #<?php echo esc_html($uid); ?> .solicitud-card:hover,
    #<?php echo esc_html($uid); ?> .solicitud-card:focus-within,
    #<?php echo esc_html($uid); ?> .solicitud-card.card-activa {

        z-index: 100;
    }


    #<?php echo esc_html($uid); ?> .solicitud-linea-principal {

        display: flex;

        align-items: center;

        gap: 8px;

        flex-wrap: wrap;

        font-size: 15px;

        line-height: 1.35;
    }


    #<?php echo esc_html($uid); ?> .solicitud-operacion {

        position: relative;

        display: inline-block;

        background: #F9423A;

        color: #fff;

        padding: 2px 7px;

        border-radius: 4px;

        font-size: 15px;

        font-weight: 600;

        text-transform: uppercase;

        cursor: pointer;

        outline: none;

        z-index: 10;
    }


    #<?php echo esc_html($uid); ?> .solicitud-operacion:hover {

        background: #e63831;
    }


    #<?php echo esc_html($uid); ?> .solicitud-tooltip {

        position: absolute;

        top: calc(100% + 10px);

        left: 0;

        width: 360px;

        max-width: 82vw;

        padding: 16px 18px;

        background: #12284C;

        color: #fff;

        border-radius: 8px;

        box-shadow: 0 14px 35px rgba(0,0,0,.20);

        z-index: 99999;

        opacity: 0;

        visibility: hidden;

        transform: translateY(-5px);

        transition:
            opacity .18s ease,
            visibility .18s ease,
            transform .18s ease;

        pointer-events: none;

        text-transform: none;

        font-size: 15px;

        font-weight: 400;

        line-height: 1.5;

        text-align: left;

        white-space: normal;
    }


    #<?php echo esc_html($uid); ?> .solicitud-tooltip::before {

        content: '';

        position: absolute;

        top: -6px;

        left: 18px;

        width: 12px;

        height: 12px;

        background: #12284C;

        transform: rotate(45deg);
    }


    #<?php echo esc_html($uid); ?>
    .solicitud-operacion.tooltip-abierto
    .solicitud-tooltip {

        opacity: 1;

        visibility: visible;

        transform: translateY(0);
    }


    @media (hover: hover) {

        #<?php echo esc_html($uid); ?>
        .solicitud-operacion:hover
        .solicitud-tooltip,

        #<?php echo esc_html($uid); ?>
        .solicitud-operacion:focus
        .solicitud-tooltip {

            opacity: 1;

            visibility: visible;

            transform: translateY(0);
        }
    }


    #<?php echo esc_html($uid); ?> .tooltip-titulo {

        display: block;

        font-size: 14px;

        font-weight: 700;

        margin-bottom: 10px;

        padding-bottom: 8px;

        border-bottom: 1px solid rgba(255,255,255,.18);
    }


    #<?php echo esc_html($uid); ?> .tooltip-fila {

        display: block;

        margin-bottom: 5px;

        color: rgba(255,255,255,.88);
    }


    #<?php echo esc_html($uid); ?> .tooltip-fila b {

        color: #fff;

        font-weight: 600;
    }


    #<?php echo esc_html($uid); ?> .tooltip-descripcion {

        margin-top: 9px;

        padding-top: 9px;

        border-top: 1px solid rgba(255,255,255,.15);
    }


    #<?php echo esc_html($uid); ?> .tooltip-fecha {

        display: block;

        margin-top: 10px;

        padding-top: 8px;

        border-top: 1px solid rgba(255,255,255,.15);

        color: rgba(255,255,255,.60);

        font-size: 10px;
    }


    #<?php echo esc_html($uid); ?> .solicitud-tipo {

        color: #12284C;
    }


    #<?php echo esc_html($uid); ?> .solicitud-ubicacion {

        color: #666;
    }


    #<?php echo esc_html($uid); ?> .solicitud-precio {

        color: #F9423A;

        margin-left: auto;

        white-space: nowrap;
    }


    #<?php echo esc_html($uid); ?> .solicitud-linea-detalles {

        display: flex;

        align-items: center;

        gap: 15px;

        margin-top: 5px;

        color: #777;

        font-size: 12px;
    }


    /*
    |--------------------------------------------------------------------------
    | BOTÓN OFRECER
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .solicitud-accion {

        margin-top: 12px;

        display: flex;

        justify-content: flex-end;
    }


    #<?php echo esc_html($uid); ?> .btn-ofrecer-inmueble {

        border: 1px solid #F9423A;

        background: #fff;

        color: #F9423A;

        padding: 8px 16px;

        border-radius: 5px;

        cursor: pointer;

        font-weight: 600;
    }


    #<?php echo esc_html($uid); ?> .btn-ofrecer-inmueble:hover {

        background: #F9423A;

        color: #fff;
    }


    /*
    |--------------------------------------------------------------------------
    | MODAL
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .inmoseeker-modal {

        position: fixed;

        inset: 0;

        z-index: 999999;

        align-items: center;

        justify-content: center;

        padding: 20px;

        box-sizing: border-box;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-modal-fondo {

        position: absolute;

        inset: 0;

        background: rgba(18,40,76,.72);
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido {

        position: relative;

        z-index: 2;

        width: 100%;

        max-width: 620px;

        max-height: 90vh;

        overflow-y: auto;

        background: #fff;

        border-radius: 10px;

        padding: 28px;

        box-sizing: border-box;

        box-shadow: 0 20px 60px rgba(0,0,0,.25);
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido h3 {

        margin: 0 40px 8px 0;

        color: #12284C;

        font-size: 24px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-modal-intro {

        margin: 0 0 22px;

        color: #666;

        line-height: 1.5;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-modal-cerrar {

        position: absolute;

        right: 15px;

        top: 12px;

        border: none;

        background: transparent;

        color: #12284C;

        font-size: 30px;

        cursor: pointer;

        line-height: 1;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo {

        margin-bottom: 18px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo label {

        display: block;

        margin-bottom: 6px;

        color: #12284C;

        font-weight: 600;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo label span {

        color: #888;

        font-weight: 400;

        font-size: 12px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo input[type="url"],
    #<?php echo esc_html($uid); ?> .inmoseeker-campo textarea {

        width: 100%;

        box-sizing: border-box;

        border: 1px solid #ddd;

        border-radius: 5px;

        padding: 11px 12px;

        font-family: inherit;

        font-size: 14px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo textarea {

        resize: vertical;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-campo small {

        display: block;

        margin-top: 5px;

        color: #888;

        font-size: 12px;
    }


    #<?php echo esc_html($uid); ?> .oferta-solicitud-referencia {

        margin-bottom: 18px;

        padding: 9px 12px;

        background: #f5f7fa;

        border-left: 3px solid #F9423A;

        color: #12284C;

        font-size: 13px;
    }


    #<?php echo esc_html($uid); ?> .oferta-imagenes {

        width: 100%;
    }


    #<?php echo esc_html($uid); ?> .oferta-imagenes-info {

        margin-top: 5px;

        color: #12284C;

        font-size: 12px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-form-mensaje {

        display: none;

        margin-bottom: 12px;

        padding: 10px 12px;

        border-radius: 5px;

        font-size: 13px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-form-mensaje.ok {

        display: block;

        background: #edf8f0;

        color: #176b32;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-form-mensaje.error {

        display: block;

        background: #fff0f0;

        color: #a02020;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-enviar-oferta {

        width: 100%;

        border: none;

        background: #F9423A;

        color: #fff;

        padding: 12px 18px;

        border-radius: 5px;

        cursor: pointer;

        font-weight: 700;

        font-size: 15px;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-enviar-oferta:hover {

        background: #e63831;
    }


    #<?php echo esc_html($uid); ?> .inmoseeker-enviar-oferta:disabled {

        opacity: .6;

        cursor: not-allowed;
    }


    /*
    |--------------------------------------------------------------------------
    | PAGINACIÓN
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .solicitudes-paginacion {

        display: flex;

        align-items: center;

        justify-content: center;

        gap: 5px;

        margin-top: 15px;
    }


    #<?php echo esc_html($uid); ?> .solicitudes-paginacion button {

        min-width: 34px;

        height: 34px;

        border: 1px solid #ddd;

        background: #fff;

        color: #12284C;

        cursor: pointer;

        border-radius: 4px;
    }


    #<?php echo esc_html($uid); ?>
    .solicitudes-paginacion button.activa {

        background: #F9423A;

        border-color: #F9423A;

        color: #fff;
    }


    #<?php echo esc_html($uid); ?>
    .solicitudes-paginacion button:disabled {

        opacity: .35;

        cursor: default;
    }


    #<?php echo esc_html($uid); ?> .paginas-numeros {

        display: flex;

        gap: 5px;
    }


    #<?php echo esc_html($uid); ?> .sin-resultados,
    #<?php echo esc_html($uid); ?> .inmoseeker-no-solicitudes {

        padding: 30px;

        text-align: center;

        border: 1px dashed #ddd;

        color: #777;

        border-radius: 5px;
    }


    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1100px) {

        #<?php echo esc_html($uid); ?> .solicitudes-filtros {

            grid-template-columns: repeat(3, 1fr);
        }

        #<?php echo esc_html($uid); ?> .filtro-busqueda {

            grid-column: span 3;
        }
    }


    @media (max-width: 700px) {

        #<?php echo esc_html($uid); ?> .solicitudes-filtros {

            grid-template-columns: 1fr 1fr;
        }

        #<?php echo esc_html($uid); ?> .filtro-busqueda {

            grid-column: span 2;
        }

        #<?php echo esc_html($uid); ?> .solicitud-precio {

            width: 100%;

            margin-left: 0;
        }

        #<?php echo esc_html($uid); ?> .solicitud-linea-detalles {

            gap: 8px;

            flex-wrap: wrap;
        }

        #<?php echo esc_html($uid); ?> .inmoseeker-modal {

            padding: 10px;
        }

        #<?php echo esc_html($uid); ?> .inmoseeker-modal-contenido {

            padding: 22px 18px;
        }
    }

    </style>


    <!-- ==============================================================
    JAVASCRIPT
    =============================================================== -->

    <script>

    (function () {

        const contenedor =
            document.getElementById(
                <?php echo wp_json_encode($uid); ?>
            );

        if (!contenedor) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | ELEMENTOS
        |--------------------------------------------------------------------------
        */

        const porPagina =
            parseInt(
                contenedor.dataset.perPage,
                10
            ) || 12;


        const tarjetas =
            Array.from(
                contenedor.querySelectorAll(
                    '.solicitud-card'
                )
            );


        const inputTexto =
            contenedor.querySelector(
                '.filtro-texto'
            );

        const filtroOperacion =
            contenedor.querySelector(
                '.filtro-operacion'
            );

        const filtroTipo =
            contenedor.querySelector(
                '.filtro-tipo'
            );

        const filtroCiudad =
            contenedor.querySelector(
                '.filtro-ciudad'
            );

        const filtroPrecioMin =
            contenedor.querySelector(
                '.filtro-precio-min'
            );

        const filtroPrecioMax =
            contenedor.querySelector(
                '.filtro-precio-max'
            );

        const filtroRecamaras =
            contenedor.querySelector(
                '.filtro-recamaras'
            );

        const filtroBanos =
            contenedor.querySelector(
                '.filtro-banos'
            );

        const filtroSuperficieMin =
            contenedor.querySelector(
                '.filtro-superficie-min'
            );

        const filtroSuperficieMax =
            contenedor.querySelector(
                '.filtro-superficie-max'
            );

        const botonLimpiar =
            contenedor.querySelector(
                '.limpiar-filtros'
            );

        const contador =
            contenedor.querySelector(
                '.solicitudes-contador'
            );

        const sinResultados =
            contenedor.querySelector(
                '.sin-resultados'
            );

        const paginacion =
            contenedor.querySelector(
                '.solicitudes-paginacion'
            );

        const paginasNumeros =
            contenedor.querySelector(
                '.paginas-numeros'
            );

        const botonAnterior =
            contenedor.querySelector(
                '.pagina-anterior'
            );

        const botonSiguiente =
            contenedor.querySelector(
                '.pagina-siguiente'
            );


        let paginaActual = 1;

        let filtradas = [...tarjetas];


        /*
        |--------------------------------------------------------------------------
        | UTILIDADES
        |--------------------------------------------------------------------------
        */

        function normalizar(texto) {

            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(
                    /[\u0300-\u036f]/g,
                    ''
                )
                .trim();
        }


        function leerArray(valor) {

            try {

                const resultado =
                    JSON.parse(
                        valor || '[]'
                    );

                return Array.isArray(resultado)
                    ? resultado
                    : [];

            } catch (e) {

                return [];
            }
        }


        function rangoCompatible(
            registroMin,
            registroMax,
            filtroMin,
            filtroMax
        ) {

            registroMin =
                parseFloat(registroMin) || 0;

            registroMax =
                parseFloat(registroMax) || 0;

            filtroMin =
                parseFloat(filtroMin) || 0;

            filtroMax =
                parseFloat(filtroMax) || 0;


            if (!filtroMin && !filtroMax) {
                return true;
            }


            if (!registroMin && !registroMax) {
                return false;
            }


            const rMin =
                registroMin || registroMax;

            const rMax =
                registroMax || registroMin;

            const fMin =
                filtroMin || 0;

            const fMax =
                filtroMax || Infinity;


            return (
                rMax >= fMin &&
                rMin <= fMax
            );
        }


        /*
        |--------------------------------------------------------------------------
        | FILTROS
        |--------------------------------------------------------------------------
        */

        function aplicarFiltros() {

            const texto =
                normalizar(
                    inputTexto.value
                );

            const operacion =
                normalizar(
                    filtroOperacion.value
                );

            const tipo =
                normalizar(
                    filtroTipo.value
                );

            const ciudad =
                normalizar(
                    filtroCiudad.value
                );

            const recamaras =
                normalizar(
                    filtroRecamaras.value
                );

            const banos =
                normalizar(
                    filtroBanos.value
                );

            const precioMin =
                filtroPrecioMin.value;

            const precioMax =
                filtroPrecioMax.value;

            const superficieMin =
                filtroSuperficieMin.value;

            const superficieMax =
                filtroSuperficieMax.value;


            filtradas =
                tarjetas.filter(
                    tarjeta => {


                        const cardOperacion =
                            normalizar(
                                tarjeta.dataset.operacion
                            );


                        const tipos =
                            leerArray(
                                tarjeta.dataset.tipos
                            ).map(normalizar);


                        const ciudades =
                            leerArray(
                                tarjeta.dataset.ciudades
                            ).map(normalizar);


                        const cardRecamaras =
                            leerArray(
                                tarjeta.dataset.recamaras
                            ).map(normalizar);


                        const cardBanos =
                            leerArray(
                                tarjeta.dataset.banos
                            ).map(normalizar);


                        /*
                        | BÚSQUEDA GENERAL
                        */

                        if (texto) {

                            const contenido =
                                normalizar(
                                    [
                                        tarjeta.dataset.operacion,

                                        ...leerArray(
                                            tarjeta.dataset.tipos
                                        ),

                                        ...leerArray(
                                            tarjeta.dataset.ciudades
                                        ),

                                        tarjeta.dataset.zona
                                    ].join(' ')
                                );


                            if (
                                !contenido.includes(
                                    texto
                                )
                            ) {
                                return false;
                            }
                        }


                        if (
                            operacion &&
                            cardOperacion !== operacion
                        ) {
                            return false;
                        }


                        if (
                            tipo &&
                            !tipos.includes(tipo)
                        ) {
                            return false;
                        }


                        if (
                            ciudad &&
                            !ciudades.includes(ciudad)
                        ) {
                            return false;
                        }


                        if (
                            recamaras &&
                            !cardRecamaras.includes(
                                recamaras
                            )
                        ) {
                            return false;
                        }


                        if (
                            banos &&
                            !cardBanos.includes(
                                banos
                            )
                        ) {
                            return false;
                        }


                        if (
                            !rangoCompatible(
                                tarjeta.dataset.precioMin,
                                tarjeta.dataset.precioMax,
                                precioMin,
                                precioMax
                            )
                        ) {
                            return false;
                        }


                        if (
                            !rangoCompatible(
                                tarjeta.dataset.superficieMin,
                                tarjeta.dataset.superficieMax,
                                superficieMin,
                                superficieMax
                            )
                        ) {
                            return false;
                        }


                        return true;
                    }
                );


            paginaActual = 1;

            renderizar();
        }


        /*
        |--------------------------------------------------------------------------
        | RENDER
        |--------------------------------------------------------------------------
        */

        function renderizar() {

            tarjetas.forEach(
                tarjeta => {

                    tarjeta.style.display =
                        'none';
                }
            );


            const total =
                filtradas.length;


            const totalPaginas =
                Math.ceil(
                    total / porPagina
                );


            if (
                paginaActual >
                totalPaginas
            ) {

                paginaActual =
                    Math.max(
                        totalPaginas,
                        1
                    );
            }


            const inicio =
                (paginaActual - 1)
                * porPagina;


            const fin =
                inicio + porPagina;


            filtradas
                .slice(
                    inicio,
                    fin
                )
                .forEach(
                    tarjeta => {

                        tarjeta.style.display =
                            '';
                    }
                );


            if (total === 0) {

                contador.textContent =
                    '0 solicitudes encontradas';

            } else {

                const desde =
                    inicio + 1;

                const hasta =
                    Math.min(
                        fin,
                        total
                    );


                contador.textContent =
                    'Mostrando '
                    + desde
                    + '–'
                    + hasta
                    + ' de '
                    + total
                    + ' solicitudes';
            }


            sinResultados.style.display =
                total === 0
                    ? 'block'
                    : 'none';


            renderizarPaginacion(
                totalPaginas
            );
        }


        /*
        |--------------------------------------------------------------------------
        | PAGINACIÓN
        |--------------------------------------------------------------------------
        */

        function renderizarPaginacion(
            totalPaginas
        ) {

            paginasNumeros.innerHTML = '';


            if (totalPaginas <= 1) {

                paginacion.style.display =
                    'none';

                return;
            }


            paginacion.style.display =
                'flex';


            botonAnterior.disabled =
                paginaActual === 1;


            botonSiguiente.disabled =
                paginaActual === totalPaginas;


            for (
                let pagina = 1;
                pagina <= totalPaginas;
                pagina++
            ) {

                const boton =
                    document.createElement(
                        'button'
                    );


                boton.type = 'button';

                boton.textContent = pagina;


                if (
                    pagina ===
                    paginaActual
                ) {

                    boton.classList.add(
                        'activa'
                    );
                }


                boton.addEventListener(
                    'click',
                    function () {

                        paginaActual =
                            pagina;

                        renderizar();
                    }
                );


                paginasNumeros.appendChild(
                    boton
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | EVENTOS FILTROS
        |--------------------------------------------------------------------------
        */

        [
            filtroOperacion,
            filtroTipo,
            filtroCiudad,
            filtroRecamaras,
            filtroBanos

        ].forEach(
            elemento => {

                if (!elemento) {
                    return;
                }

                elemento.addEventListener(
                    'change',
                    aplicarFiltros
                );
            }
        );


        [
            inputTexto,
            filtroPrecioMin,
            filtroPrecioMax,
            filtroSuperficieMin,
            filtroSuperficieMax

        ].forEach(
            elemento => {

                if (!elemento) {
                    return;
                }

                elemento.addEventListener(
                    'input',
                    aplicarFiltros
                );
            }
        );


        botonAnterior.addEventListener(
            'click',
            function () {

                if (paginaActual > 1) {

                    paginaActual--;

                    renderizar();
                }
            }
        );


        botonSiguiente.addEventListener(
            'click',
            function () {

                const totalPaginas =
                    Math.ceil(
                        filtradas.length
                        / porPagina
                    );


                if (
                    paginaActual <
                    totalPaginas
                ) {

                    paginaActual++;

                    renderizar();
                }
            }
        );


        botonLimpiar.addEventListener(
            'click',
            function () {

                inputTexto.value = '';

                filtroOperacion.value = '';

                filtroTipo.value = '';

                filtroCiudad.value = '';

                filtroPrecioMin.value = '';

                filtroPrecioMax.value = '';

                filtroRecamaras.value = '';

                filtroBanos.value = '';

                filtroSuperficieMin.value = '';

                filtroSuperficieMax.value = '';

                aplicarFiltros();
            }
        );


        /*
        |--------------------------------------------------------------------------
        | TOOLTIP
        |--------------------------------------------------------------------------
        */

        const operaciones =
            contenedor.querySelectorAll(
                '.solicitud-operacion'
            );


        function cerrarTooltips() {

            contenedor
                .querySelectorAll(
                    '.tooltip-abierto'
                )
                .forEach(
                    elemento => {

                        elemento
                            .classList
                            .remove(
                                'tooltip-abierto'
                            );
                    }
                );


            contenedor
                .querySelectorAll(
                    '.card-activa'
                )
                .forEach(
                    elemento => {

                        elemento
                            .classList
                            .remove(
                                'card-activa'
                            );
                    }
                );
        }


        operaciones.forEach(
            operacion => {

                operacion.addEventListener(
                    'click',
                    function (evento) {

                        evento.stopPropagation();


                        const abrir =
                            !operacion
                                .classList
                                .contains(
                                    'tooltip-abierto'
                                );


                        cerrarTooltips();


                        if (abrir) {

                            operacion
                                .classList
                                .add(
                                    'tooltip-abierto'
                                );


                            const card =
                                operacion.closest(
                                    '.solicitud-card'
                                );


                            if (card) {

                                card
                                    .classList
                                    .add(
                                        'card-activa'
                                    );
                            }
                        }
                    }
                );
            }
        );


        document.addEventListener(
            'click',
            cerrarTooltips
        );


        /*
        |--------------------------------------------------------------------------
        | MODAL OFRECER INMUEBLE
        |--------------------------------------------------------------------------
        */

        const modalOferta =
            contenedor.querySelector(
                '.inmoseeker-modal'
            );


        const formularioOferta =
            contenedor.querySelector(
                '.inmoseeker-form-oferta'
            );


        const campoSolicitudId =
            contenedor.querySelector(
                '.oferta-solicitud-id'
            );


        const referenciaSolicitud =
            contenedor.querySelector(
                '.oferta-solicitud-referencia'
            );


        const botonesOfrecer =
            contenedor.querySelectorAll(
                '.btn-ofrecer-inmueble'
            );


        const botonCerrarModal =
            contenedor.querySelector(
                '.inmoseeker-modal-cerrar'
            );


        const fondoModal =
            contenedor.querySelector(
                '.inmoseeker-modal-fondo'
            );


        const inputImagenes =
            contenedor.querySelector(
                '.oferta-imagenes'
            );


        const infoImagenes =
            contenedor.querySelector(
                '.oferta-imagenes-info'
            );


        const mensajeOferta =
            contenedor.querySelector(
                '.inmoseeker-form-mensaje'
            );


        const botonEnviarOferta =
            contenedor.querySelector(
                '.inmoseeker-enviar-oferta'
            );


        function abrirModalOferta(
            solicitudId
        ) {

            if (
                !modalOferta ||
                !formularioOferta
            ) {
                return;
            }


            formularioOferta.reset();


            campoSolicitudId.value =
                solicitudId;


            referenciaSolicitud.textContent =
                'Solicitud seleccionada: #'
                + solicitudId;


            mensajeOferta.className =
                'inmoseeker-form-mensaje';


            mensajeOferta.textContent =
                '';


            infoImagenes.textContent =
                '';


            modalOferta.style.display =
                'flex';


            document.body.style.overflow =
                'hidden';
        }


        function cerrarModalOferta() {

            if (!modalOferta) {
                return;
            }


            modalOferta.style.display =
                'none';


            document.body.style.overflow =
                '';
        }


        /*
        |--------------------------------------------------------------------------
        | BOTONES OFRECER
        |--------------------------------------------------------------------------
        */

        botonesOfrecer.forEach(
            boton => {

                boton.addEventListener(
                    'click',
                    function (evento) {

                        evento.preventDefault();

                        evento.stopPropagation();


                        const solicitudId =
                            boton.dataset.solicitudId;


                        if (!solicitudId) {
                            return;
                        }


                        cerrarTooltips();


                        abrirModalOferta(
                            solicitudId
                        );
                    }
                );
            }
        );


        /*
        |--------------------------------------------------------------------------
        | CERRAR MODAL
        |--------------------------------------------------------------------------
        */

        if (botonCerrarModal) {

            botonCerrarModal.addEventListener(
                'click',
                cerrarModalOferta
            );
        }


        if (fondoModal) {

            fondoModal.addEventListener(
                'click',
                cerrarModalOferta
            );
        }


        document.addEventListener(
            'keydown',
            function (evento) {

                if (
                    evento.key === 'Escape'
                    &&
                    modalOferta
                    &&
                    modalOferta.style.display
                        !== 'none'
                ) {

                    cerrarModalOferta();
                }
            }
        );


        /*
        |--------------------------------------------------------------------------
        | IMÁGENES
        |--------------------------------------------------------------------------
        */

        if (inputImagenes) {

            inputImagenes.addEventListener(
                'change',
                function () {


                    const cantidad =
                        inputImagenes
                            .files
                            .length;


                    if (cantidad > 5) {

                        inputImagenes.value =
                            '';


                        infoImagenes.textContent =
                            '';


                        mensajeOferta.className =
                            'inmoseeker-form-mensaje error';


                        mensajeOferta.textContent =
                            'Puedes subir un máximo de 5 fotografías.';


                        return;
                    }


                    mensajeOferta.className =
                        'inmoseeker-form-mensaje';


                    mensajeOferta.textContent =
                        '';


                    if (cantidad > 0) {

                        infoImagenes.textContent =
                            cantidad
                            + (
                                cantidad === 1
                                ? ' fotografía seleccionada'
                                : ' fotografías seleccionadas'
                            );

                    } else {

                        infoImagenes.textContent =
                            '';
                    }
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | ENVIAR OFERTA AJAX
        |--------------------------------------------------------------------------
        */

        if (formularioOferta) {

            formularioOferta.addEventListener(
                'submit',
                async function (evento) {

                    evento.preventDefault();


                    const cantidadImagenes =
                        inputImagenes
                            ? inputImagenes.files.length
                            : 0;


                    if (
                        cantidadImagenes > 5
                    ) {

                        mensajeOferta.className =
                            'inmoseeker-form-mensaje error';


                        mensajeOferta.textContent =
                            'Puedes subir un máximo de 5 fotografías.';


                        return;
                    }


                    if (
                        !campoSolicitudId.value
                    ) {

                        mensajeOferta.className =
                            'inmoseeker-form-mensaje error';


                        mensajeOferta.textContent =
                            'No se pudo identificar la solicitud.';


                        return;
                    }


                    botonEnviarOferta.disabled =
                        true;


                    botonEnviarOferta.textContent =
                        'Enviando...';


                    mensajeOferta.className =
                        'inmoseeker-form-mensaje';


                    mensajeOferta.textContent =
                        '';


                    const datos =
                        new FormData(
                            formularioOferta
                        );


                    datos.append(
                        'action',
                        'inmoseeker_enviar_oferta'
                    );


                    datos.append(
                        'nonce',
                        contenedor.dataset.ofertaNonce
                    );


                    try {


                        const respuesta =
                            await fetch(
                                contenedor.dataset.ajaxUrl,
                                {
                                    method: 'POST',

                                    body: datos,

                                    credentials: 'same-origin'
                                }
                            );


                        /*
                         * Primero leemos texto.
                         * Esto facilita detectar errores PHP
                         * que devuelvan HTML en vez de JSON.
                         */
                        const textoRespuesta =
                            await respuesta.text();


                        let resultado;


                        try {

                            resultado =
                                JSON.parse(
                                    textoRespuesta
                                );

                        } catch (errorJSON) {

                            console.error(
                                'Respuesta AJAX no válida:',
                                textoRespuesta
                            );


                            throw new Error(
                                'La respuesta del servidor no es JSON.'
                            );
                        }


                        if (resultado.success) {


                            mensajeOferta.className =
                                'inmoseeker-form-mensaje ok';


                            mensajeOferta.textContent =
                                resultado.data?.message
                                ||
                                'Tu inmueble fue enviado correctamente para revisión.';


                            /*
                             * Vaciar campos visibles.
                             * NO borramos solicitud_id
                             * hasta cerrar.
                             */
                            const inputEnlace =
                                formularioOferta.querySelector(
                                    'input[name="enlace_inmueble"]'
                                );


                            const textareaInfo =
                                formularioOferta.querySelector(
                                    'textarea[name="informacion_inmueble"]'
                                );


                            if (inputEnlace) {
                                inputEnlace.value = '';
                            }


                            if (textareaInfo) {
                                textareaInfo.value = '';
                            }


                            if (inputImagenes) {
                                inputImagenes.value = '';
                            }


                            if (infoImagenes) {
                                infoImagenes.textContent = '';
                            }


                            /*
                             * Cerrar después de mostrar mensaje.
                             */
                            setTimeout(
                                cerrarModalOferta,
                                2200
                            );


                        } else {


                            mensajeOferta.className =
                                'inmoseeker-form-mensaje error';


                            mensajeOferta.textContent =
                                resultado.data?.message
                                ||
                                'No fue posible enviar la oferta.';
                        }


                    } catch (error) {


                        console.error(
                            'Error Inmoseeker:',
                            error
                        );


                        mensajeOferta.className =
                            'inmoseeker-form-mensaje error';


                        mensajeOferta.textContent =
                            'Se produjo un error al enviar la oferta. Revisa la consola del navegador si el problema continúa.';
                    }


                    botonEnviarOferta.disabled =
                        false;


                    botonEnviarOferta.textContent =
                        'Enviar oferta';
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | INICIAL
        |--------------------------------------------------------------------------
        */

        renderizar();


    })();

    </script>

    <?php

    return ob_get_clean();

});
