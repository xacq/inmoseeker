<?php

/**
 * lista mejorada para home
 */
add_shortcode('ultimas_solicitudes_grid_+UX', function () {

    global $wpdb;

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    $form_id          = 3;
    $limite_registros = 48;
    $por_pagina       = 12;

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


        $operacion = trim($datos['dropdown'] ?? '');
        $tipos     = $array_valores($datos['checkbox'] ?? []);
        $ciudades  = $array_valores($datos['multi_select'] ?? []);
        $zona      = trim($datos['input_text_2'] ?? '');
        $colonia   = trim($datos['input_text_1'] ?? '');
        $codigo_postal = trim($datos['numeric_field'] ?? '');

        $precio_min = $numero($datos['dropdown_5'] ?? '');
        $moneda     = trim($datos['dropdown_1'] ?? '');
        $precio_max = $numero($datos['dropdown_4'] ?? '');

        $amueblado = $array_valores($datos['checkbox_1'] ?? []);
        $recamaras = $array_valores($datos['checkbox_2'] ?? []);
        $banos     = $array_valores($datos['checkbox_3'] ?? []);

        $sup_min = $numero($datos['numeric_field_2'] ?? '');
        $sup_max = $numero($datos['numeric_field_3'] ?? '');

        $mas_informacion = trim($datos['description'] ?? '');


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


    natcasesort($operaciones_disponibles);
    natcasesort($tipos_disponibles);
    natcasesort($ciudades_disponibles);
    natcasesort($recamaras_disponibles);
    natcasesort($banos_disponibles);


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
                <option value="">Operación</option>
                <?php foreach ($operaciones_disponibles as $valor) : ?>
                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="filtro-tipo">
                <option value="">Tipo de inmueble</option>
                <?php foreach ($tipos_disponibles as $valor) : ?>
                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="filtro-ciudad">
                <option value="">Ciudad</option>
                <?php foreach ($ciudades_disponibles as $valor) : ?>
                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="filtro-precio">
                <input type="number" class="filtro-precio-min" placeholder="Precio mín." min="0">
            </div>

            <div class="filtro-precio">
                <input type="number" class="filtro-precio-max" placeholder="Precio máx." min="0">
            </div>

            <select class="filtro-recamaras">
                <option value="">Recámaras</option>
                <?php foreach ($recamaras_disponibles as $valor) : ?>
                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?> rec.
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="filtro-banos">
                <option value="">Baños</option>
                <?php foreach ($banos_disponibles as $valor) : ?>
                    <option value="<?php echo esc_attr($valor); ?>">
                        <?php echo esc_html($valor); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="filtro-superficie">
                <input type="number" class="filtro-superficie-min" placeholder="m² mín." min="0">
            </div>

            <div class="filtro-superficie">
                <input type="number" class="filtro-superficie-max" placeholder="m² máx." min="0">
            </div>

            <button type="button" class="limpiar-filtros">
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
             GRID DE TARJETAS
        =========================================================== -->

        <div class="lista-solicitudes-home">

            <?php foreach ($registros as $registro) : ?>

                <?php

                $tipos_texto     = implode(' / ', $registro['tipos']);
                $ciudades_texto  = implode(' / ', $registro['ciudades']);
                $recamaras_texto = implode(', ', $registro['recamaras']);
                $banos_texto     = implode(', ', $registro['banos']);
                $amueblado_texto = implode(', ', $registro['amueblado']);


                /*
                |--------------------------------------------------------------------------
                | PRECIO
                |--------------------------------------------------------------------------
                */

                $precio_texto = '';

                if ($registro['precio_min'] || $registro['precio_max']) {

                    if ($registro['moneda']) {
                        $precio_texto .= $registro['moneda'] . ' ';
                    }

                    if ($registro['precio_min']) {
                        $precio_texto .= number_format($registro['precio_min'], 0, '.', ',');
                    }

                    if ($registro['precio_min'] && $registro['precio_max']) {
                        $precio_texto .= ' – ';
                    }

                    if ($registro['precio_max']) {
                        $precio_texto .= number_format($registro['precio_max'], 0, '.', ',');
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | SUPERFICIE
                |--------------------------------------------------------------------------
                */

                $superficie_texto = '';

                if ($registro['sup_min'] || $registro['sup_max']) {

                    if ($registro['sup_min']) {
                        $superficie_texto .= number_format($registro['sup_min'], 0);
                    }

                    if ($registro['sup_min'] && $registro['sup_max']) {
                        $superficie_texto .= '–';
                    }

                    if ($registro['sup_max']) {
                        $superficie_texto .= number_format($registro['sup_max'], 0);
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
                    data-tipos="<?php echo esc_attr(wp_json_encode($registro['tipos'])); ?>"
                    data-ciudades="<?php echo esc_attr(wp_json_encode($registro['ciudades'])); ?>"
                    data-zona="<?php echo esc_attr($registro['zona']); ?>"
                    data-precio-min="<?php echo esc_attr($registro['precio_min']); ?>"
                    data-precio-max="<?php echo esc_attr($registro['precio_max']); ?>"
                    data-recamaras="<?php echo esc_attr(wp_json_encode($registro['recamaras'])); ?>"
                    data-banos="<?php echo esc_attr(wp_json_encode($registro['banos'])); ?>"
                    data-superficie-min="<?php echo esc_attr($registro['sup_min']); ?>"
                    data-superficie-max="<?php echo esc_attr($registro['sup_max']); ?>"
                >


                    <!-- ==================================================
                         CABECERA: OPERACIÓN (estática) + PRECIO
                    =================================================== -->

                    <div class="solicitud-card-header">

                        <?php if ($registro['operacion']) : ?>
                            <span class="solicitud-operacion">
                                <?php echo esc_html($registro['operacion']); ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($precio_texto) : ?>
                            <strong class="solicitud-precio">
                                <?php echo esc_html($precio_texto); ?>
                            </strong>
                        <?php endif; ?>

                    </div>


                    <!-- ==================================================
                         CUERPO: TIPO + UBICACIÓN
                    =================================================== -->

                    <div class="solicitud-card-body">

                        <?php if ($tipos_texto) : ?>
                            <strong class="solicitud-tipo">
                                <?php echo esc_html($tipos_texto); ?>
                            </strong>
                        <?php endif; ?>

                        <?php if ($ubicacion) : ?>
                            <span class="solicitud-ubicacion">
                                📍 <?php echo esc_html($ubicacion); ?>
                            </span>
                        <?php endif; ?>

                    </div>


                    <!-- ==================================================
                         PIE: DETALLES RÁPIDOS
                    =================================================== -->

                    <div class="solicitud-card-footer">

                        <?php if ($recamaras_texto) : ?>
                            <span class="detalle-item">
                                🛏 <?php echo esc_html($recamaras_texto); ?> rec.
                            </span>
                        <?php endif; ?>

                        <?php if ($banos_texto) : ?>
                            <span class="detalle-item">
                                🚿 <?php echo esc_html($banos_texto); ?> baños
                            </span>
                        <?php endif; ?>

                        <?php if ($superficie_texto) : ?>
                            <span class="detalle-item">
                                📐 <?php echo esc_html($superficie_texto); ?>
                            </span>
                        <?php endif; ?>

                    </div>


                    <!-- ==================================================
                         CTA: VER DETALLES (abre tooltip)
                    =================================================== -->

                    <button
                        type="button"
                        class="solicitud-ver-detalles"
                        aria-label="Ver detalle completo de la solicitud"
                        aria-expanded="false"
                    >

                        <span class="ver-detalles-texto">
                            Ver detalles completos
                        </span>

                        <span class="ver-detalles-icono" aria-hidden="true">▾</span>


                        <!-- ==========================================
                             TOOLTIP DETALLE COMPLETO
                        =========================================== -->

                        <span class="solicitud-tooltip" role="tooltip">

                            <span class="tooltip-titulo">
                                Detalle de la solicitud
                            </span>

                            <?php if ($registro['operacion']) : ?>
                                <span class="tooltip-fila">
                                    <b>Operación:</b>
                                    <?php echo esc_html($registro['operacion']); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($tipos_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Inmueble:</b>
                                    <?php echo esc_html($tipos_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($ciudades_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Ciudad:</b>
                                    <?php echo esc_html($ciudades_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($registro['zona']) : ?>
                                <span class="tooltip-fila">
                                    <b>Zona:</b>
                                    <?php echo esc_html($registro['zona']); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($registro['colonia']) : ?>
                                <span class="tooltip-fila">
                                    <b>Colonia:</b>
                                    <?php echo esc_html($registro['colonia']); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($registro['codigo_postal']) : ?>
                                <span class="tooltip-fila">
                                    <b>Código postal:</b>
                                    <?php echo esc_html($registro['codigo_postal']); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($precio_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Presupuesto:</b>
                                    <?php echo esc_html($precio_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($recamaras_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Recámaras:</b>
                                    <?php echo esc_html($recamaras_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($banos_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Baños:</b>
                                    <?php echo esc_html($banos_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($amueblado_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Amueblado:</b>
                                    <?php echo esc_html($amueblado_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($superficie_texto) : ?>
                                <span class="tooltip-fila">
                                    <b>Superficie:</b>
                                    <?php echo esc_html($superficie_texto); ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($registro['mas_informacion']) : ?>
                                <span class="tooltip-fila tooltip-descripcion">
                                    <b>Información adicional:</b>
                                    <?php echo esc_html($registro['mas_informacion']); ?>
                                </span>
                            <?php endif; ?>

                            <span class="tooltip-fecha">
                                Publicada:
                                <?php echo esc_html(
                                    date_i18n(
                                        'd/m/Y',
                                        strtotime($registro['created_at'])
                                    )
                                ); ?>
                            </span>

                        </span>

                    </button>

                </article>

            <?php endforeach; ?>

        </div>


        <!-- ==========================================================
             SIN RESULTADOS
        =========================================================== -->

        <div class="sin-resultados" style="display:none;">
            No se encontraron solicitudes con esos filtros.
        </div>


        <!-- ==========================================================
             PAGINACIÓN
        =========================================================== -->

        <div class="solicitudes-paginacion">

            <button type="button" class="pagina-anterior" aria-label="Página anterior">
                ‹
            </button>

            <div class="paginas-numeros"></div>

            <button type="button" class="pagina-siguiente" aria-label="Página siguiente">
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
       GRID DE TARJETAS
    ================================================================= */

    #<?php echo esc_html($uid); ?> .lista-solicitudes-home {

        display: grid;

        grid-template-columns:
            repeat(auto-fill, minmax(280px, 1fr));

        gap: 16px;

        align-items: stretch;

    }


    /* ================================================================
       TARJETA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-card {

        display: flex;
        flex-direction: column;

        background: #fff;

        border: 1px solid #e8e8e8;
        border-top: 3px solid #F9423A;

        padding: 16px;

        border-radius: 8px;

        transition:
            box-shadow .2s ease,
            transform .2s ease;

        overflow: visible;
        position: relative;

        min-height: 200px;

        box-sizing: border-box;

    }


    #<?php echo esc_html($uid); ?> .solicitud-card:hover {

        box-shadow: 0 8px 24px rgba(0, 0, 0, .09);
        transform: translateY(-2px);

    }


    #<?php echo esc_html($uid); ?> .solicitud-card:hover,
    #<?php echo esc_html($uid); ?> .solicitud-card:focus-within,
    #<?php echo esc_html($uid); ?> .solicitud-card.card-activa {
        z-index: 100;
    }


    @media (hover: none) {
        #<?php echo esc_html($uid); ?> .solicitud-card:hover {
            transform: none;
        }
    }


    /* ================================================================
       CABECERA DE TARJETA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-card-header {

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 8px;

        margin-bottom: 12px;

    }


    /*
    |--------------------------------------------------------------------------
    | ETIQUETA OPERACIÓN (ahora ESTÁTICA)
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .solicitud-operacion {

        display: inline-block;

        background: #F9423A;
        color: #fff;

        padding: 3px 9px;
        border-radius: 4px;

        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;

        letter-spacing: .3px;

        /* ya no es interactiva */
        cursor: default;
        user-select: none;

    }


    /*
    |--------------------------------------------------------------------------
    | PRECIO
    |--------------------------------------------------------------------------
    */

    #<?php echo esc_html($uid); ?> .solicitud-precio {

        color: #F9423A;

        font-size: 15px;
        font-weight: 700;

        white-space: nowrap;

        text-align: right;

    }


    /* ================================================================
       CUERPO DE TARJETA
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-card-body {

        display: flex;
        flex-direction: column;

        gap: 6px;

        flex: 1 1 auto;

        margin-bottom: 12px;

    }


    #<?php echo esc_html($uid); ?> .solicitud-tipo {

        color: #12284C;

        font-size: 17px;
        line-height: 1.3;

        font-weight: 700;

    }


    #<?php echo esc_html($uid); ?> .solicitud-ubicacion {

        color: #666;

        font-size: 14px;
        line-height: 1.35;

        word-break: break-word;

    }


    /* ================================================================
       PIE DE TARJETA (detalles)
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-card-footer {

        display: flex;
        align-items: center;

        flex-wrap: wrap;

        gap: 10px;

        padding-top: 10px;

        border-top: 1px solid #f0f0f0;

        color: #777;

        font-size: 13px;

    }


    #<?php echo esc_html($uid); ?> .detalle-item {
        white-space: nowrap;
    }


    /* ================================================================
       BOTÓN "VER DETALLES" (nuevo CTA)
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles {

        position: relative;

        display: flex;
        align-items: center;
        justify-content: center;

        gap: 6px;

        width: 100%;

        margin-top: 12px;

        padding: 10px 14px;

        background: #f5f6f8;
        color: #12284C;

        border: 1px solid #e2e5ea;
        border-radius: 6px;

        font-size: 13px;
        font-weight: 600;

        cursor: pointer;

        text-align: center;

        transition:
            background .2s ease,
            color .2s ease,
            border-color .2s ease;

    }


    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles:hover,
    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles:focus-visible {

        background: #12284C;
        color: #fff;
        border-color: #12284C;

        outline: none;

    }


    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles.tooltip-abierto {

        background: #12284C;
        color: #fff;
        border-color: #12284C;

    }


    #<?php echo esc_html($uid); ?> .ver-detalles-icono {

        display: inline-block;

        font-size: 12px;

        transition: transform .2s ease;

        transform: translateY(-1px);

    }


    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles.tooltip-abierto .ver-detalles-icono {

        transform: rotate(180deg);

    }


    /* ================================================================
       TOOLTIP (ahora se abre ARRIBA del botón)
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitud-tooltip {

        position: absolute;

        bottom: calc(100% + 10px);
        left: 50%;

        transform: translate(-50%, 5px);

        width: 320px;
        max-width: 82vw;

        padding: 16px 18px;

        background: #12284C;
        color: #fff;

        border-radius: 8px;

        box-shadow: 0 14px 35px rgba(0, 0, 0, .20);

        z-index: 99999;

        opacity: 0;
        visibility: hidden;

        transition:
            opacity .18s ease,
            visibility .18s ease,
            transform .18s ease;

        pointer-events: none;

        text-transform: none;

        font-size: 14px;
        font-weight: 400;
        line-height: 1.5;
        text-align: left;

        white-space: normal;

    }


    /* Flecha apuntando hacia abajo (hacia el botón) */
    #<?php echo esc_html($uid); ?> .solicitud-tooltip::before {

        content: '';

        position: absolute;

        bottom: -6px;
        left: 50%;

        width: 12px;
        height: 12px;

        margin-left: -6px;

        background: #12284C;

        transform: rotate(45deg);

    }


    #<?php echo esc_html($uid); ?> .solicitud-ver-detalles.tooltip-abierto .solicitud-tooltip {

        opacity: 1;
        visibility: visible;
        transform: translate(-50%, 0);

    }


    @media (hover: hover) {

        #<?php echo esc_html($uid); ?> .solicitud-ver-detalles:hover .solicitud-tooltip,
        #<?php echo esc_html($uid); ?> .solicitud-ver-detalles:focus-visible .solicitud-tooltip {

            opacity: 1;
            visibility: visible;
            transform: translate(-50%, 0);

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


    /* ================================================================
       PAGINACIÓN
    ================================================================= */

    #<?php echo esc_html($uid); ?> .solicitudes-paginacion {

        display: flex;
        align-items: center;
        justify-content: center;

        gap: 5px;

        margin-top: 20px;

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

        #<?php echo esc_html($uid); ?> .lista-solicitudes-home {
            grid-template-columns: 1fr;
        }

        #<?php echo esc_html($uid); ?> .solicitud-card-header {
            flex-wrap: wrap;
        }

        #<?php echo esc_html($uid); ?> .solicitud-tooltip {
            width: 290px;
            max-width: 86vw;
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
            parseInt(contenedor.dataset.perPage, 10) || 10;


        const tarjetas =
            Array.from(
                contenedor.querySelectorAll('.solicitud-card')
            );


        const inputTexto          = contenedor.querySelector('.filtro-texto');
        const filtroOperacion     = contenedor.querySelector('.filtro-operacion');
        const filtroTipo          = contenedor.querySelector('.filtro-tipo');
        const filtroCiudad        = contenedor.querySelector('.filtro-ciudad');
        const filtroPrecioMin     = contenedor.querySelector('.filtro-precio-min');
        const filtroPrecioMax     = contenedor.querySelector('.filtro-precio-max');
        const filtroRecamaras     = contenedor.querySelector('.filtro-recamaras');
        const filtroBanos         = contenedor.querySelector('.filtro-banos');
        const filtroSuperficieMin = contenedor.querySelector('.filtro-superficie-min');
        const filtroSuperficieMax = contenedor.querySelector('.filtro-superficie-max');

        const botonLimpiar   = contenedor.querySelector('.limpiar-filtros');
        const contador       = contenedor.querySelector('.solicitudes-contador');
        const sinResultados  = contenedor.querySelector('.sin-resultados');
        const paginacion     = contenedor.querySelector('.solicitudes-paginacion');
        const paginasNumeros = contenedor.querySelector('.paginas-numeros');
        const botonAnterior  = contenedor.querySelector('.pagina-anterior');
        const botonSiguiente = contenedor.querySelector('.pagina-siguiente');


        let paginaActual = 1;
        let filtradas = [...tarjetas];


        function normalizar(texto) {

            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();
        }


        function leerArray(valor) {

            try {
                const resultado = JSON.parse(valor || '[]');
                return Array.isArray(resultado) ? resultado : [];
            } catch (e) {
                return [];
            }
        }


        function rangoCompatible(registroMin, registroMax, filtroMin, filtroMax) {

            registroMin = parseFloat(registroMin) || 0;
            registroMax = parseFloat(registroMax) || 0;
            filtroMin   = parseFloat(filtroMin) || 0;
            filtroMax   = parseFloat(filtroMax) || 0;

            if (!filtroMin && !filtroMax) {
                return true;
            }

            if (!registroMin && !registroMax) {
                return false;
            }

            const rMin = registroMin || registroMax;
            const rMax = registroMax || registroMin;
            const fMin = filtroMin || 0;
            const fMax = filtroMax || Infinity;

            return (rMax >= fMin && rMin <= fMax);
        }


        function aplicarFiltros() {

            const texto         = normalizar(inputTexto.value);
            const operacion     = normalizar(filtroOperacion.value);
            const tipo          = normalizar(filtroTipo.value);
            const ciudad        = normalizar(filtroCiudad.value);
            const recamaras     = normalizar(filtroRecamaras.value);
            const banos         = normalizar(filtroBanos.value);
            const precioMin     = filtroPrecioMin.value;
            const precioMax     = filtroPrecioMax.value;
            const superficieMin = filtroSuperficieMin.value;
            const superficieMax = filtroSuperficieMax.value;


            filtradas = tarjetas.filter(tarjeta => {

                const cardOperacion = normalizar(tarjeta.dataset.operacion);
                const tipos         = leerArray(tarjeta.dataset.tipos).map(normalizar);
                const ciudades      = leerArray(tarjeta.dataset.ciudades).map(normalizar);
                const zona          = normalizar(tarjeta.dataset.zona);
                const cardRecamaras = leerArray(tarjeta.dataset.recamaras).map(normalizar);
                const cardBanos     = leerArray(tarjeta.dataset.banos).map(normalizar);


                if (texto) {

                    const contenido = normalizar(
                        [
                            tarjeta.dataset.operacion,
                            ...leerArray(tarjeta.dataset.tipos),
                            ...leerArray(tarjeta.dataset.ciudades),
                            tarjeta.dataset.zona
                        ].join(' ')
                    );

                    if (!contenido.includes(texto)) {
                        return false;
                    }
                }

                if (operacion && cardOperacion !== operacion) {
                    return false;
                }

                if (tipo && !tipos.includes(tipo)) {
                    return false;
                }

                if (ciudad && !ciudades.includes(ciudad)) {
                    return false;
                }

                if (recamaras && !cardRecamaras.includes(recamaras)) {
                    return false;
                }

                if (banos && !cardBanos.includes(banos)) {
                    return false;
                }

                if (!rangoCompatible(
                    tarjeta.dataset.precioMin,
                    tarjeta.dataset.precioMax,
                    precioMin,
                    precioMax
                )) {
                    return false;
                }

                if (!rangoCompatible(
                    tarjeta.dataset.superficieMin,
                    tarjeta.dataset.superficieMax,
                    superficieMin,
                    superficieMax
                )) {
                    return false;
                }

                return true;
            });


            paginaActual = 1;
            renderizar();
        }


        function renderizar() {

            tarjetas.forEach(tarjeta => {
                tarjeta.style.display = 'none';
            });

            const total = filtradas.length;
            const totalPaginas = Math.ceil(total / porPagina);

            if (paginaActual > totalPaginas) {
                paginaActual = Math.max(totalPaginas, 1);
            }

            const inicio = (paginaActual - 1) * porPagina;
            const fin = inicio + porPagina;

            filtradas.slice(inicio, fin).forEach(tarjeta => {
                tarjeta.style.display = '';
            });


            if (total === 0) {
                contador.textContent = '0 solicitudes encontradas';
            } else {
                const desde = inicio + 1;
                const hasta = Math.min(fin, total);
                contador.textContent =
                    'Mostrando ' + desde + '–' + hasta +
                    ' de ' + total + ' solicitudes';
            }


            sinResultados.style.display = total === 0 ? 'block' : 'none';

            renderizarPaginacion(totalPaginas);
        }


        function renderizarPaginacion(totalPaginas) {

            paginasNumeros.innerHTML = '';

            if (totalPaginas <= 1) {
                paginacion.style.display = 'none';
                return;
            }

            paginacion.style.display = 'flex';

            botonAnterior.disabled = paginaActual === 1;
            botonSiguiente.disabled = paginaActual === totalPaginas;

            for (let pagina = 1; pagina <= totalPaginas; pagina++) {

                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = pagina;

                if (pagina === paginaActual) {
                    boton.classList.add('activa');
                }

                boton.addEventListener('click', function () {
                    paginaActual = pagina;
                    renderizar();
                });

                paginasNumeros.appendChild(boton);
            }
        }


        [filtroOperacion, filtroTipo, filtroCiudad, filtroRecamaras, filtroBanos]
            .forEach(elemento => {
                elemento.addEventListener('change', aplicarFiltros);
            });


        [inputTexto, filtroPrecioMin, filtroPrecioMax, filtroSuperficieMin, filtroSuperficieMax]
            .forEach(elemento => {
                elemento.addEventListener('input', aplicarFiltros);
            });


        botonAnterior.addEventListener('click', function () {
            if (paginaActual > 1) {
                paginaActual--;
                renderizar();
            }
        });


        botonSiguiente.addEventListener('click', function () {
            const totalPaginas = Math.ceil(filtradas.length / porPagina);
            if (paginaActual < totalPaginas) {
                paginaActual++;
                renderizar();
            }
        });


        botonLimpiar.addEventListener('click', function () {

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
        });


        /*
        |--------------------------------------------------------------------------
        | TOOLTIP — ahora disparado por el botón "Ver detalles"
        |--------------------------------------------------------------------------
        */

        const botonesDetalles =
            contenedor.querySelectorAll('.solicitud-ver-detalles');


        function cerrarTooltips() {

            contenedor.querySelectorAll('.tooltip-abierto')
                .forEach(el => {
                    el.classList.remove('tooltip-abierto');
                    el.setAttribute('aria-expanded', 'false');
                });

            contenedor.querySelectorAll('.card-activa')
                .forEach(el => el.classList.remove('card-activa'));
        }


        botonesDetalles.forEach(boton => {

            boton.addEventListener('click', function (evento) {

                evento.stopPropagation();

                const abrir = !boton.classList.contains('tooltip-abierto');

                cerrarTooltips();

                if (abrir) {

                    boton.classList.add('tooltip-abierto');
                    boton.setAttribute('aria-expanded', 'true');

                    const card = boton.closest('.solicitud-card');

                    if (card) {
                        card.classList.add('card-activa');
                    }
                }
            });
        });


        document.addEventListener('click', cerrarTooltips);


        /* Cerrar con ESC */
        document.addEventListener('keydown', function (evento) {

            if (evento.key === 'Escape') {
                cerrarTooltips();
            }
        });


        renderizar();

    })();

    </script>

    <?php

    return ob_get_clean();

});
