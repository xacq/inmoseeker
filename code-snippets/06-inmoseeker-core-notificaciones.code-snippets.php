<?php

/**
 * 06 – INMOSEEKER CORE NOTIFICACIONES
 */
/**
 * ==========================================================
 * INMOSEEKER
 * CORE - NOTIFICACIONES
 * Versión 1.0
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| CREAR O ACTUALIZAR TABLA
|--------------------------------------------------------------------------
*/

add_action(
    'init',
    'inmoseeker_instalar_tabla_notificaciones',
    5
);


if (!function_exists('inmoseeker_instalar_tabla_notificaciones')) {

    function inmoseeker_instalar_tabla_notificaciones() {

        if (
            !defined('INMOSEEKER_TABLE_NOTIFICACIONES')
        ) {
            return;
        }

        $version = '1.0.0';

        if (
            get_option(
                'inmoseeker_notificaciones_db_version'
            ) === $version
        ) {
            return;
        }

        global $wpdb;

        require_once ABSPATH
            . 'wp-admin/includes/upgrade.php';

        $charset_collate =
            $wpdb->get_charset_collate();

        $tabla =
            INMOSEEKER_TABLE_NOTIFICACIONES;

        $sql = "
            CREATE TABLE {$tabla} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                user_id bigint(20) unsigned NOT NULL,
                tipo varchar(50) NOT NULL,
                entidad_tipo varchar(30) NOT NULL,
                entidad_id bigint(20) unsigned NOT NULL,
                titulo varchar(190) NOT NULL,
                mensaje text NOT NULL,
                url text NULL,
                leida tinyint(1) NOT NULL DEFAULT 0,
                created_at datetime NOT NULL,
                read_at datetime NULL,
                PRIMARY KEY (id),
                KEY user_id (user_id),
                KEY user_leida (user_id, leida),
                KEY entidad (entidad_tipo, entidad_id),
                KEY created_at (created_at)
            ) {$charset_collate};
        ";

        dbDelta($sql);

        update_option(
            'inmoseeker_notificaciones_db_version',
            $version,
            false
        );
    }
}


/*
|--------------------------------------------------------------------------
| CREAR NOTIFICACIÓN
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_crear_notificacion')) {

    function inmoseeker_crear_notificacion($datos) {

        global $wpdb;

        $user_id =
            absint($datos['user_id'] ?? 0);

        $entidad_id =
            absint($datos['entidad_id'] ?? 0);

        $tipo =
            sanitize_key($datos['tipo'] ?? '');

        $entidad_tipo =
            sanitize_key(
                $datos['entidad_tipo'] ?? ''
            );

        $titulo =
            sanitize_text_field(
                $datos['titulo'] ?? ''
            );

        $mensaje =
            sanitize_textarea_field(
                $datos['mensaje'] ?? ''
            );

        $url =
            esc_url_raw($datos['url'] ?? '');

        if (
            !$user_id
            ||
            !$tipo
            ||
            !$entidad_tipo
            ||
            !$entidad_id
            ||
            !$titulo
        ) {
            return false;
        }

        $insertado =
            $wpdb->insert(
                INMOSEEKER_TABLE_NOTIFICACIONES,
                [
                    'user_id'       => $user_id,
                    'tipo'          => $tipo,
                    'entidad_tipo'  => $entidad_tipo,
                    'entidad_id'    => $entidad_id,
                    'titulo'        => $titulo,
                    'mensaje'       => $mensaje,
                    'url'           => $url,
                    'leida'         => 0,
                    'created_at'    => current_time('mysql'),
                    'read_at'       => null
                ],
                [
                    '%d',
                    '%s',
                    '%s',
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%d',
                    '%s',
                    '%s'
                ]
            );

        if ($insertado === false) {
            return false;
        }

        return (int) $wpdb->insert_id;
    }
}


/*
|--------------------------------------------------------------------------
| OBTENER NOTIFICACIONES DEL USUARIO
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_notificaciones_usuario')) {

    function inmoseeker_get_notificaciones_usuario(
        $user_id,
        $limite = 50
    ) {

        global $wpdb;

        $user_id = absint($user_id);

        $limite = max(
            1,
            min(100, absint($limite))
        );

        if (!$user_id) {
            return [];
        }

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_NOTIFICACIONES . "
                WHERE user_id = %d
                ORDER BY created_at DESC, id DESC
                LIMIT %d
                ",
                $user_id,
                $limite
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| CONTAR NOTIFICACIONES NO LEÍDAS
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_contar_notificaciones_no_leidas')) {

    function inmoseeker_contar_notificaciones_no_leidas(
        $user_id
    ) {

        global $wpdb;

        $user_id = absint($user_id);

        if (!$user_id) {
            return 0;
        }

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM " . INMOSEEKER_TABLE_NOTIFICACIONES . "
                WHERE user_id = %d
                AND leida = 0
                ",
                $user_id
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| MARCAR UNA NOTIFICACIÓN COMO LEÍDA
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_marcar_notificacion_leida')) {

    function inmoseeker_marcar_notificacion_leida(
        $notificacion_id,
        $user_id
    ) {

        global $wpdb;

        return $wpdb->update(
            INMOSEEKER_TABLE_NOTIFICACIONES,
            [
                'leida'   => 1,
                'read_at' => current_time('mysql')
            ],
            [
                'id'      => absint($notificacion_id),
                'user_id' => absint($user_id)
            ],
            [
                '%d',
                '%s'
            ],
            [
                '%d',
                '%d'
            ]
        );
    }
}


/*
|--------------------------------------------------------------------------
| MARCAR TODAS COMO LEÍDAS
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_marcar_todas_notificaciones_leidas')) {

    function inmoseeker_marcar_todas_notificaciones_leidas(
        $user_id
    ) {

        global $wpdb;

        return $wpdb->query(
            $wpdb->prepare(
                "
                UPDATE " . INMOSEEKER_TABLE_NOTIFICACIONES . "
                SET leida = 1,
                    read_at = %s
                WHERE user_id = %d
                AND leida = 0
                ",
                current_time('mysql'),
                absint($user_id)
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| OBTENER UNA NOTIFICACIÓN DEL USUARIO
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_notificacion_usuario')) {

    function inmoseeker_get_notificacion_usuario(
        $notificacion_id,
        $user_id
    ) {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_NOTIFICACIONES . "
                WHERE id = %d
                AND user_id = %d
                LIMIT 1
                ",
                absint($notificacion_id),
                absint($user_id)
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| ABRIR NOTIFICACIÓN
|--------------------------------------------------------------------------
*/

add_action(
    'admin_post_inmoseeker_abrir_notificacion',
    'inmoseeker_procesar_abrir_notificacion'
);


if (!function_exists('inmoseeker_procesar_abrir_notificacion')) {

    function inmoseeker_procesar_abrir_notificacion() {

        if (!is_user_logged_in()) {
            auth_redirect();
        }

        $notificacion_id =
            isset($_GET['notificacion_id'])
                ? absint($_GET['notificacion_id'])
                : 0;

        if (!$notificacion_id) {
            wp_safe_redirect(
                home_url('/panel/novedades/')
            );
            exit;
        }

        check_admin_referer(
            'inmoseeker_abrir_notificacion_'
            . $notificacion_id
        );

        $user_id =
            get_current_user_id();

        $notificacion =
            inmoseeker_get_notificacion_usuario(
                $notificacion_id,
                $user_id
            );

        if (!$notificacion) {
            wp_die(
                'La notificación no existe o no te pertenece.'
            );
        }

        inmoseeker_marcar_notificacion_leida(
            $notificacion_id,
            $user_id
        );

		$destino = home_url('/panel/novedades/');

		if (
			!empty($notificacion->entidad_tipo)
			&& $notificacion->entidad_tipo === 'solicitud'
			&& !empty($notificacion->entidad_id)
		) {
			$destino = add_query_arg(
				'id',
				(int) $notificacion->entidad_id,
				home_url('/panel/mi-solicitud/')
			);
		} elseif (!empty($notificacion->url)) {
			$destino = $notificacion->url;
		}

		wp_safe_redirect($destino);
		exit;    
	}
}


/*
|--------------------------------------------------------------------------
| MARCAR TODAS COMO LEÍDAS
|--------------------------------------------------------------------------
*/

add_action(
    'admin_post_inmoseeker_leer_todas_notificaciones',
    'inmoseeker_procesar_leer_todas_notificaciones'
);


if (
    !function_exists(
        'inmoseeker_procesar_leer_todas_notificaciones'
    )
) {

    function inmoseeker_procesar_leer_todas_notificaciones() {

        if (!is_user_logged_in()) {
            auth_redirect();
        }

        check_admin_referer(
            'inmoseeker_leer_todas_notificaciones'
        );

        inmoseeker_marcar_todas_notificaciones_leidas(
            get_current_user_id()
        );

        wp_safe_redirect(
            home_url('/panel/novedades/')
        );

        exit;
    }
}
