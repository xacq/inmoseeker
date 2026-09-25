<?php

/**
 * Muestra menu para usuarios logeados
 */
add_filter( 'wp_nav_menu_args', function( $args ) {

    if ( ! is_user_logged_in() || 'primary' !== $args['theme_location'] ) {
        return $args;
    }

    // Administrador
    if ( current_user_can( 'manage_options' ) ) {
        $args['menu'] = 'Menú Administrador';
        return $args;
    }

    // Usuario logueado normal
    $args['menu'] = 'Menú Usuario Loggeado';

    return $args;
});
