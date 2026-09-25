<?php

/**
 * Codigo PHP para mostrar una lista de las solicitudes realizadas por el cliente
 */
add_shortcode( 'mis_solicitudes_inmobiliarias', 'render_solicitudes_inmobiliarias' );
function render_solicitudes_inmobiliarias() {
    if ( ! is_user_logged_in() ) {
        return '<p>Debes iniciar sesión para ver tus solicitudes.</p>';
    }

    $user_id = get_current_user_id();
    $form_id = 3; // <-- CORREGIDO: Tu formulario es el ID 3

    global $wpdb;
    $table_name = $wpdb->prefix . 'fluentform_submissions';

    // Obtenemos los envíos del usuario actual para este formulario
    $results = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM $table_name WHERE form_id = %d AND user_id = %d ORDER BY created_at DESC",
        $form_id, $user_id
    ) );

    if ( empty( $results ) ) {
        return '<p class="no-solicitudes">Aún no has generado ninguna solicitud.</p>';
    }

    $html = '<div class="solicitudes-lista">';

    foreach ( $results as $row ) {
        // Los datos de Fluent Forms se guardan en formato JSON
        $data = json_decode( $row->response, true );

        // Extraemos los campos con los nombres REALES de tu base de datos
        $tipo_operacion = isset( $data['dropdown'] ) ? $data['dropdown'] : 'SOLICITUD';
        $tipo_propiedad = isset( $data['checkbox'] ) ? implode( ' / ', (array) $data['checkbox'] ) : '';
        $ciudad         = isset( $data['multi_select'] ) ? implode( ' / ', (array) $data['multi_select'] ) : '';
        $precio_min     = isset( $data['dropdown_5'] ) ? $data['dropdown_5'] : '';
        $precio_max     = isset( $data['dropdown_4'] ) ? $data['dropdown_4'] : '';
        $moneda         = isset( $data['dropdown_1'] ) ? $data['dropdown_1'] : 'MXN';
        $recamaras      = isset( $data['checkbox_2'] ) ? implode( ' / ', (array) $data['checkbox_2'] ) : '';
        $banos          = isset( $data['checkbox_3'] ) ? implode( ' / ', (array) $data['checkbox_3'] ) : '';
        $superficie_min = isset( $data['numeric_field_2'] ) ? $data['numeric_field_2'] : '';
        $superficie_max = isset( $data['numeric_field_3'] ) ? $data['numeric_field_3'] : '';
        $mas_info       = isset( $data['description'] ) ? $data['description'] : '';

        // Formateamos la fecha de creación
        $fecha = date( 'd/m/Y', strtotime( $row->created_at ) );

        // Construimos la tarjeta HTML
        $html .= '<div class="solicitud-card">';
        
        // Fila superior: Badge, Tipo, Ubicación y Precio
        $html .= '  <div class="solicitud-header">';
        $html .= '      <div class="solicitud-header-left">';
        $html .= '          <span class="badge-operacion">' . esc_html( strtoupper($tipo_operacion) ) . '</span>';
        $html .= '          <span class="tipo-propiedad">' . esc_html( $tipo_propiedad ) . '</span>';
        $html .= '          <span class="ubicacion">📍 ' . esc_html( $ciudad ) . '</span>';
        $html .= '      </div>';
        $html .= '      <div class="solicitud-header-right">';
        $html .= '          <span class="precio">' . esc_html( $moneda . ' ' . $precio_min . ' - ' . $precio_max ) . '</span>';
        $html .= '      </div>';
        $html .= '  </div>';

        // Fila inferior: Detalles, Más info y Fecha
        $html .= '  <div class="solicitud-footer">';
        $html .= '      <div class="detalles">';
        if ( $recamaras ) $html .= '<span>🛏 ' . esc_html( $recamaras ) . ' rec.</span>';
        if ( $banos ) $html .= '<span>🛁 ' . esc_html( $banos ) . ' baños</span>';
        if ( $superficie_min ) $html .= '<span>📐 ' . esc_html( $superficie_min . ' - ' . $superficie_max ) . ' m²</span>';
        if ( $mas_info ) $html .= '<span>📝 ' . esc_html( $mas_info ) . '</span>';
        $html .= '      </div>';
        $html .= '      <div class="fecha-solicitud">📅 Solicitud: ' . esc_html( $fecha ) . '</div>';
        $html .= '  </div>';

		$ver_url = add_query_arg(
			'id',
			intval( $row->id ),
			site_url('/mi-solicitud/')
		);

		$html .= '<div class="solicitud-acciones">';
		$html .= '<a class="btn-ver-solicitud" href="' . esc_url( $ver_url ) . '">Ver</a>';
		$html .= '</div>';
		
        $html .= '</div>';
    }

    $html .= '</div>';
    return $html;
}
