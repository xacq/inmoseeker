<?php

/**
 * Filtro que permite visualizar el PHP que lista mis solicitudes
 */
add_filter( 'rtcl_my_account_content', 'mostrar_solicitudes_en_mis_anuncios' );
function mostrar_solicitudes_en_mis_anuncios( $content ) {
    // El endpoint correcto según tu URL es 'listings'
    if ( function_exists('rtcl_get_current_endpoint') && rtcl_get_current_endpoint() === 'listings' ) {
        return do_shortcode('[mis_solicitudes_inmobiliarias]');
    }
    return $content;
}
