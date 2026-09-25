<?php

/**
 * Lista de solicitudes para home
 */
add_shortcode('ultimas_solicitudes', function () {

    global $wpdb;

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    $form_id          = 3;
    $limite_registros = 20;
    $por_pagina       = 9;

    $tabla = $wpdb->prefix . 'fluentform_submissions';


    /*
    |--------------------------------------------------------------------------
    | OBTENER SOLICITUDES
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

    if (!$solicitudes) {
        return '<p>No hay solicitudes disponibles.</p>';
    }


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
    | PREPARAR DATOS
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
        | CAMPOS REALES DE FLUENT FORMS
        |--------------------------------------------------------------------------
        */

        // Tipo operación
        $operacion = trim(
            $datos['dropdown'] ?? ''
        );

        // Tipo propiedad
        $tipos = $array_valores(
            $datos['checkbox'] ?? []
        );

        // Ciudad
        $ciudades = $array_valores(
            $datos['multi_select'] ?? []
        );

        // Zona / residencial
        $zona = trim(
            $datos['input_text_2'] ?? ''
        );

        // Colonia
        $colonia = trim(
            $datos['input_text_1'] ?? ''
        );

        // Código postal
        $codigo_postal = trim(
            $datos['numeric_field'] ?? ''
        );

        // Precio mínimo
        $precio_min = $numero(
            $datos['dropdown_5'] ?? ''
        );

        // Moneda
        $moneda = trim(
            $datos['dropdown_1'] ?? ''
        );

        // Precio máximo
        $precio_max = $numero(
            $datos['dropdown_4'] ?? ''
        );

        // Amueblado
        $amueblado = $array_valores(
            $datos['checkbox_1'] ?? []
        );

        // Recámaras
        $recamaras = $array_valores(
            $datos['checkbox_2'] ?? []
        );

        // Baños
        $banos = $array_valores(
            $datos['checkbox_3'] ?? []
        );

        // Superficie mínima
        $sup_min = $numero(
            $datos['numeric_field_2'] ?? ''
        );

        // Superficie máxima
        $sup_max = $numero(
            $datos['numeric_field_3'] ?? ''
        );

        // Más información
        $mas_informacion = trim(
            $datos['description'] ?? ''
        );


        /*
        |--------------------------------------------------------------------------
        | OPCIONES DISPONIBLES PARA FILTROS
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
        | REGISTRO PROCESADO
        |--------------------------------------------------------------------------
        */

        $registros[] = [

            'id' => $solicitud->id,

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
        return '<p>No hay solicitudes disponibles.</p>';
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
        ? wp_unique_id('solicitudes-home-')
        : 'solicitudes-home-' . uniqid();


    ob_start();

    ?>

    <div
        id="<?php echo esc_attr($uid); ?>"
        class="solicitudes-home-wrapper"
        data-per-page="<?php echo esc_attr($por_pagina); ?>"
    >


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


            <div class="filtro-precio">

                <input
                    type="number"
                    class="filtro-precio-min"
                    placeholder="Precio mín."
                    min="0"
                >

            </div>


            <div class="filtro-precio">

                <input
                    type="number"
                    class="filtro-precio-max"
                    placeholder="Precio máx."
                    min="0"
                >

            </div>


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
                        <?php echo esc_html($valor); ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <div class="filtro-superficie">

                <input
                    type="number"
                    class="filtro-superficie-min"
                    placeholder="m² mín."
                    min="0"
                >

            </div>


            <div class="filtro-superficie">

                <input
                    type="number"
                    class="filtro-superficie-max"
                    placeholder="m² máx."
                    min="0"
                >

            </div>


            <button
                type="button"
                class="limpiar-filtros"
            >
                Limpiar
            </button>

        </div>


        <!-- ==========================================================
             CONTADOR
        =========================================================== -->

        <div class="solicitudes-resumen">

            <span class="solicitudes-contador"></span>

        </div>


        <!-- ==========================================================
             LISTA
        =========================================================== -->

        <div class="lista-solicitudes-home">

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
                |--------------------------------------------------------------------------
                | PRECIO
                |--------------------------------------------------------------------------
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
                |--------------------------------------------------------------------------
                | SUPERFICIE
                |--------------------------------------------------------------------------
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
                |--------------------------------------------------------------------------
                | UBICACIÓN
                |--------------------------------------------------------------------------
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

                    data-operacion="<?php echo esc_attr($registro['operacion']); ?>"

                    data-tipos="<?php echo esc_attr(
                        wp_json_encode($registro['tipos'])
                    ); ?>"

                    data-ciudades="<?php echo esc_attr(
                        wp_json_encode($registro['ciudades'])
                    ); ?>"

                    data-zona="<?php echo esc_attr($registro['zona']); ?>"

                    data-precio-min="<?php echo esc_attr($registro['precio_min']); ?>"

                    data-precio-max="<?php echo esc_attr($registro['precio_max']); ?>"

                    data-recamaras="<?php echo esc_attr(
                        wp_json_encode($registro['recamaras'])
                    ); ?>"

                    data-banos="<?php echo esc_attr(
                        wp_json_encode($registro['banos'])
                    ); ?>"

                    data-superficie-min="<?php echo esc_attr($registro['sup_min']); ?>"

                    data-superficie-max="<?php echo esc_attr($registro['sup_max']); ?>"
                >


                    <!-- ==================================================
                         LÍNEA PRINCIPAL
                    =================================================== -->

                    <div class="solicitud-linea-principal">


                        <?php if ($registro['operacion']) : ?>

                            <span
                                class="solicitud-operacion"
                                tabindex="0"
                                role="button"
                                aria-label="Ver detalle completo"
                            >

                                <?php echo esc_html(
                                    $registro['operacion']
                                ); ?>


                                <!-- ======================================
                                     TOOLTIP DETALLE COMPLETO
                                ======================================= -->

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


                    <!-- ==================================================
                         LÍNEA DETALLES
                    =================================================== -->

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
                aria-label="Página anterior"
            >
                ‹
            </button>

            <div class="paginas-numeros"></div>

            <button
                type="button"
                class="pagina-siguiente"
                aria-label="Página siguiente"
            >
                ›
            </button>

        </div>

    </div>


    <!-- ==============================================================
         ESTILOS
    =============================================================== -->

    <style>

    #<?php echo esc_html($uid); ?> {

        width: 100%;
        font-family: inherit;

    }


    /* ================================================================
       FILTROS
    ================================================================= */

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
        height: 55px;

        padding: 0 10px;

        border: 1px solid #dedede;

        background: #fff;

        border-radius: 5px;

        font-size: 18px;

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


    /* ================================================================
       RESUMEN
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitudes-resumen {

        font-size: 15px;

        color: #777;

        margin-bottom: 7px;

    }


    /* ================================================================
       TARJETA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-card {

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

        position: relative;

    }


    #<?php echo esc_html($uid); ?> .solicitud-card:hover {

        box-shadow:
            0 5px 18px
            rgba(0, 0, 0, .07);

        transform: translateY(-1px);

    }
/*	
	#<?php echo esc_html($uid); ?> .solicitud-card:hover,
#<?php echo esc_html($uid); ?> .solicitud-card:focus-within,
#<?php echo esc_html($uid); ?> .solicitud-card:has(.tooltip-abierto) {

    z-index: 100;

}*/
	#<?php echo esc_html($uid); ?> .solicitud-card:hover,
	#<?php echo esc_html($uid); ?> .solicitud-card:focus-within,
	#<?php echo esc_html($uid); ?> .solicitud-card.card-activa {
		z-index: 100;
	}

	/* Táctil: no levantar la tarjeta (el hover queda "pegado") */
	@media (hover: none) {
		#<?php echo esc_html($uid); ?> .solicitud-card:hover {
			transform: none;
		}
	}
	
	


    /* ================================================================
       PRIMERA LÍNEA  PARA MEJORAR TAMAÑO DE LETRAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-linea-principal {

        display: flex;

        align-items: center;

        gap: 8px;

        flex-wrap: wrap;

        font-size: 15px;

        line-height: 1.35;

    }


    /*
    |--------------------------------------------------------------------------
    | ETIQUETA OPERACIÓN
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | TOOLTIP
    |--------------------------------------------------------------------------
    */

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

        box-shadow:
            0 14px 35px
            rgba(0, 0, 0, .20);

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


    /*
    |--------------------------------------------------------------------------
    | FLECHA TOOLTIP
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | MOSTRAR TOOLTIP
    |--------------------------------------------------------------------------
    */
/*
    #<?php echo esc_html($uid); ?> .solicitud-operacion:hover .solicitud-tooltip,
    #<?php echo esc_html($uid); ?> .solicitud-operacion:focus .solicitud-tooltip,
    #<?php echo esc_html($uid); ?> .solicitud-operacion.tooltip-abierto .solicitud-tooltip {

        opacity: 1;

        visibility: visible;

        transform: translateY(0);

    }
*/
	#<?php echo esc_html($uid); ?> .solicitud-operacion.tooltip-abierto .solicitud-tooltip {
		opacity: 1;
		visibility: visible;
		transform: translateY(0);
	}

	@media (hover: hover) {
		#<?php echo esc_html($uid); ?> .solicitud-operacion:hover .solicitud-tooltip,
		#<?php echo esc_html($uid); ?> .solicitud-operacion:focus .solicitud-tooltip {
			opacity: 1;
			visibility: visible;
			transform: translateY(0);
		}
	}

    /*
    |--------------------------------------------------------------------------
    | CONTENIDO TOOLTIP
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .tooltip-titulo {

        display: block;

        color: #fff;

        font-size: 14px;

        font-weight: 700;

        margin-bottom: 10px;

        padding-bottom: 8px;

        border-bottom:
            1px solid
            rgba(255,255,255,.18);

    }


    #<?php echo esc_html($uid); ?> .tooltip-fila {

        display: block;

        margin-bottom: 5px;

        color:
            rgba(255,255,255,.88);

    }


    #<?php echo esc_html($uid); ?> .tooltip-fila b {

        color: #fff;

        font-weight: 600;

    }


    #<?php echo esc_html($uid); ?> .tooltip-descripcion {

        margin-top: 9px;

        padding-top: 9px;

        border-top:
            1px solid
            rgba(255,255,255,.15);

    }


    #<?php echo esc_html($uid); ?> .tooltip-fecha {

        display: block;

        margin-top: 10px;

        padding-top: 8px;

        border-top:
            1px solid
            rgba(255,255,255,.15);

        color:
            rgba(255,255,255,.60);

        font-size: 10px;

    }


    /*
    |--------------------------------------------------------------------------
    | RESTO PRIMERA LÍNEA
    |--------------------------------------------------------------------------
    */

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


    /* ================================================================
       SEGUNDA LÍNEA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-linea-detalles {

        display: flex;

        align-items: center;

        gap: 15px;

        margin-top: 5px;

        color: #777;

        font-size: 12px;

    }


    /* ================================================================
       PAGINACIÓN
    ================================================================= */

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


    #<?php echo esc_html($uid); ?> .solicitudes-paginacion button:hover {

        border-color: #F9423A;

        color: #F9423A;

    }


    #<?php echo esc_html($uid); ?> .solicitudes-paginacion button.activa {

        background: #F9423A;

        border-color: #F9423A;

        color: #fff;

    }


    #<?php echo esc_html($uid); ?> .solicitudes-paginacion button:disabled {

        opacity: .35;

        cursor: default;

    }


    #<?php echo esc_html($uid); ?> .paginas-numeros {

        display: flex;

        gap: 5px;

    }


    /* ================================================================
       SIN RESULTADOS
    ================================================================= */

    #<?php echo esc_html($uid); ?> .sin-resultados {

        padding: 30px;

        text-align: center;

        border: 1px dashed #ddd;

        color: #777;

        border-radius: 5px;

    }


    /* ================================================================
       RESPONSIVE
    ================================================================= */

    @media (max-width: 1100px) {

        #<?php echo esc_html($uid); ?> .solicitudes-filtros {

            grid-template-columns:
                repeat(3, 1fr);

        }

        #<?php echo esc_html($uid); ?> .filtro-busqueda {

            grid-column:
                span 3;

        }

    }


    @media (max-width: 700px) {

        #<?php echo esc_html($uid); ?> .solicitudes-filtros {

            grid-template-columns:
                1fr 1fr;

        }

        #<?php echo esc_html($uid); ?> .filtro-busqueda {

            grid-column:
                span 2;

        }

        #<?php echo esc_html($uid); ?> .solicitud-linea-principal {

            gap: 5px;

        }

        #<?php echo esc_html($uid); ?> .solicitud-precio {

            width: 100%;

            margin-left: 0;

        }

        #<?php echo esc_html($uid); ?> .solicitud-linea-detalles {

            gap: 8px;

            flex-wrap: wrap;

        }

        #<?php echo esc_html($uid); ?> .solicitud-tooltip {

            width: 290px;

            max-width: 78vw;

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


        const porPagina =
            parseInt(
                contenedor.dataset.perPage,
                10
            ) || 10;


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
        | NORMALIZAR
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


        /*
        |--------------------------------------------------------------------------
        | LEER ARRAY JSON
        |--------------------------------------------------------------------------
        */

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


        /*
        |--------------------------------------------------------------------------
        | RANGOS COMPATIBLES
        |--------------------------------------------------------------------------
        */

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
        | FILTRAR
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


                        const zona =
                            normalizar(
                                tarjeta.dataset.zona
                            );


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


                        /*
                        | OPERACIÓN
                        */

                        if (
                            operacion &&
                            cardOperacion !== operacion
                        ) {

                            return false;
                        }


                        /*
                        | TIPO
                        */

                        if (
                            tipo &&
                            !tipos.includes(tipo)
                        ) {

                            return false;
                        }


                        /*
                        | CIUDAD
                        */

                        if (
                            ciudad &&
                            !ciudades.includes(ciudad)
                        ) {

                            return false;
                        }


                        /*
                        | RECÁMARAS
                        */

                        if (
                            recamaras &&
                            !cardRecamaras.includes(
                                recamaras
                            )
                        ) {

                            return false;
                        }


                        /*
                        | BAÑOS
                        */

                        if (
                            banos &&
                            !cardBanos.includes(
                                banos
                            )
                        ) {

                            return false;
                        }


                        /*
                        | PRECIO
                        */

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


                        /*
                        | SUPERFICIE
                        */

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
        | RENDERIZAR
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
                inicio
                + porPagina;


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


            /*
            | CONTADOR
            */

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


            /*
            | SIN RESULTADOS
            */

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

            paginasNumeros.innerHTML =
                '';


            if (
                totalPaginas <= 1
            ) {

                paginacion.style.display =
                    'none';

                return;
            }


            paginacion.style.display =
                'flex';


            botonAnterior.disabled =
                paginaActual === 1;


            botonSiguiente.disabled =
                paginaActual ===
                totalPaginas;


            for (
                let pagina = 1;
                pagina <= totalPaginas;
                pagina++
            ) {

                const boton =
                    document.createElement(
                        'button'
                    );


                boton.type =
                    'button';


                boton.textContent =
                    pagina;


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

                elemento.addEventListener(
                    'input',
                    aplicarFiltros
                );
            }
        );


        /*
        |--------------------------------------------------------------------------
        | BOTONES PAGINACIÓN
        |--------------------------------------------------------------------------
        */

        botonAnterior.addEventListener(
            'click',
            function () {

                if (
                    paginaActual > 1
                ) {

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


        /*
        |--------------------------------------------------------------------------
        | LIMPIAR FILTROS
        |--------------------------------------------------------------------------
        */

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
        | TOOLTIP EN MÓVIL / CLICK
        |--------------------------------------------------------------------------
        */

/*        const operaciones =
            contenedor.querySelectorAll(
                '.solicitud-operacion'
            );


        operaciones.forEach(
            operacion => {

                operacion.addEventListener(
                    'click',
                    function (evento) {

                        evento.stopPropagation();

                        operaciones.forEach(
                            otra => {

                                if (
                                    otra !== operacion
                                ) {

                                    otra.classList.remove(
                                        'tooltip-abierto'
                                    );
                                }
                            }
                        );


                        operacion.classList.toggle(
                            'tooltip-abierto'
                        );
                    }
                );
            }
        );
*/
		
		const operaciones = contenedor.querySelectorAll('.solicitud-operacion');

		function cerrarTooltips() {
			contenedor.querySelectorAll('.tooltip-abierto')
				.forEach(el => el.classList.remove('tooltip-abierto'));
			contenedor.querySelectorAll('.card-activa')
				.forEach(el => el.classList.remove('card-activa'));
		}

		operaciones.forEach(operacion => {
			operacion.addEventListener('click', function (evento) {
				evento.stopPropagation();

				const abrir = !operacion.classList.contains('tooltip-abierto');

				cerrarTooltips();

				if (abrir) {
					operacion.classList.add('tooltip-abierto');
					operacion.closest('.solicitud-card').classList.add('card-activa');
				}
			});
		});

		document.addEventListener('click', cerrarTooltips);

        /*
        |--------------------------------------------------------------------------
        | CERRAR TOOLTIP AL HACER CLICK FUERA
        |--------------------------------------------------------------------------
        */

        document.addEventListener(
            'click',
            function () {

                operaciones.forEach(
                    operacion => {

                        operacion.classList.remove(
                            'tooltip-abierto'
                        );
                    }
                );
            }
        );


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
