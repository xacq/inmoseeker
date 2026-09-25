<?php

/**
 * Visualizacion de datos en pagina Mi solicitud
 */
add_shortcode('detalle_mi_solicitud', function () {

    if (!is_user_logged_in()) {
        return '<p>Debes iniciar sesión.</p>';
    }

    if (empty($_GET['id'])) {
        return '<p>Solicitud no válida.</p>';
    }

    $submission_id = absint($_GET['id']);
    $user_id       = get_current_user_id();

    global $wpdb;

    $tabla = $wpdb->prefix . 'fluentform_submissions';

    $row = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT *
            FROM {$tabla}
            WHERE id = %d
            AND form_id = 3
            AND user_id = %d
            LIMIT 1
            ",
            $submission_id,
            $user_id
        )
    );

    if (!$row) {
        return '<p>No tienes acceso a esta solicitud.</p>';
    }

    $data = json_decode($row->response, true);

    if (!$data) {
        return '<p>No se pudieron cargar los datos.</p>';
    }

    // Campos reales Fluent Forms
    $operacion = $data['dropdown'] ?? '';

    $tipos = $data['checkbox'] ?? [];
    if (!is_array($tipos)) {
        $tipos = [$tipos];
    }

    $ciudades = $data['multi_select'] ?? [];
    if (!is_array($ciudades)) {
        $ciudades = [$ciudades];
    }

    $zona          = $data['input_text_2'] ?? '';
    $colonia       = $data['input_text_1'] ?? '';
    $codigo_postal = $data['numeric_field'] ?? '';

    $precio_min = $data['dropdown_5'] ?? '';
    $moneda     = $data['dropdown_1'] ?? '';
    $precio_max = $data['dropdown_4'] ?? '';

    $amueblado = $data['checkbox_1'] ?? [];
    if (!is_array($amueblado)) {
        $amueblado = [$amueblado];
    }

    $recamaras = $data['checkbox_2'] ?? [];
    if (!is_array($recamaras)) {
        $recamaras = [$recamaras];
    }

    $banos = $data['checkbox_3'] ?? [];
    if (!is_array($banos)) {
        $banos = [$banos];
    }

    $superficie_min = $data['numeric_field_2'] ?? '';
    $superficie_max = $data['numeric_field_3'] ?? '';

    $mas_info = $data['description'] ?? '';

    ob_start();
    ?>

    <div class="detalle-solicitud">

        <h2>
            <?php echo esc_html($operacion); ?>
            ·
            <?php echo esc_html(implode(' / ', $tipos)); ?>
        </h2>

        <div class="detalle-grid">

            <div>
                <strong>Ciudad</strong>
                <p><?php echo esc_html(implode(' / ', $ciudades)); ?></p>
            </div>

            <div>
                <strong>Zona o Residencial</strong>
                <p><?php echo esc_html($zona); ?></p>
            </div>

            <div>
                <strong>Colonia</strong>
                <p><?php echo esc_html($colonia); ?></p>
            </div>

            <div>
                <strong>Código Postal</strong>
                <p><?php echo esc_html($codigo_postal); ?></p>
            </div>

            <div>
                <strong>Precio mínimo</strong>
                <p><?php echo esc_html($moneda . ' ' . $precio_min); ?></p>
            </div>

            <div>
                <strong>Precio máximo</strong>
                <p><?php echo esc_html($moneda . ' ' . $precio_max); ?></p>
            </div>

            <div>
                <strong>Amueblado</strong>
                <p><?php echo esc_html(implode(' / ', $amueblado)); ?></p>
            </div>

            <div>
                <strong>Recámaras</strong>
                <p><?php echo esc_html(implode(' / ', $recamaras)); ?></p>
            </div>

            <div>
                <strong>Baños</strong>
                <p><?php echo esc_html(implode(' / ', $banos)); ?></p>
            </div>

            <div>
                <strong>Superficie mínima</strong>
                <p><?php echo esc_html($superficie_min); ?> m²</p>
            </div>

            <div>
                <strong>Superficie máxima</strong>
                <p><?php echo esc_html($superficie_max); ?> m²</p>
            </div>

        </div>

        <?php if ($mas_info) : ?>

            <div class="detalle-info">

                <strong>Más información</strong>

                <p>
                    <?php echo nl2br(
                        esc_html($mas_info)
                    ); ?>
                </p>

            </div>

        <?php endif; ?>
			
	<div class="acciones-solicitud">
		<a
			href="<?php echo esc_url($editar_url); ?>"
			class="btn-editar-solicitud"
		>
			Editar solicitud
		</a>
	</div>

    </div>


    <?php

    return ob_get_clean();
	

	$editar_url = add_query_arg(
		'id',
		$submission_id,
		site_url('/panel/editar-solicitud/')
	);
	
});
