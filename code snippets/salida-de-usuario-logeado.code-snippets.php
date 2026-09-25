<?php

/**
 * Salida de usuario logeado
 */
/**
 * Forzar redirección a la página de inicio después de cerrar sesión.
 */
add_filter( 'logout_redirect', 'forzar_redireccion_logout_inicio', 10, 3 );
function forzar_redireccion_logout_inicio( $redirect_to, $requested_redirect_to, $user ) {
    // Devuelve siempre la URL de la página de inicio de tu sitio
    return home_url( '/' );
}
