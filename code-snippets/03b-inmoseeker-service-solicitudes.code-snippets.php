<?php

/**
 * 03B - Inmoseeker Service Solicitudes
 */
/**
 * ==========================================================
 * INMOSEEKER
 * SERVICE - SOLICITUDES
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Obtener una solicitud completa
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_solicitud')) {

    function inmoseeker_service_get_solicitud($id) {

        $registro = inmoseeker_repo_get_solicitud($id);

        if (!$registro) {
            return false;
        }

        $registro->datos = inmoseeker_leer_solicitud(
            $registro->response
        );
		
		$usuario =
			get_userdata(
				(int) $registro->user_id
			);

		$registro->usuario = [
			'nombre' => $usuario
				? $usuario->display_name
				: '',

			'email' => $usuario
				? $usuario->user_email
				: '',

			'telefono' => get_user_meta(
				(int) $registro->user_id,
				INMOSEEKER_META_TELEFONO,
				true
			),
		];

        return $registro;

    }

}


/*
|--------------------------------------------------------------------------
| Obtener solicitudes de un usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_solicitudes_usuario')) {

    function inmoseeker_service_get_solicitudes_usuario($user_id) {

        $rows = inmoseeker_repo_get_solicitudes_usuario($user_id);

        foreach ($rows as &$row) {

            $row->datos = inmoseeker_leer_solicitud(
                $row->response
            );

        }

        return $rows;

    }

}

/*
|--------------------------------------------------------------------------
| Contar solicitudes pendientes de un usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_count_pendientes_usuario')) {

    function inmoseeker_service_count_pendientes_usuario($user_id) {

        $user_id = absint($user_id);

        if (!$user_id) {
            return 0;
        }

        return inmoseeker_repo_count_pendientes_usuario(
            $user_id
        );
    }
}


/*
|--------------------------------------------------------------------------
| Obtener solicitudes públicas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_publicas')) {

    function inmoseeker_service_get_publicas() {

        $rows = inmoseeker_repo_get_solicitudes_publicas();

        foreach ($rows as &$row) {

            $row->datos = inmoseeker_leer_solicitud(
                $row->response
            );

        }

        return $rows;

    }

}

/*
|--------------------------------------------------------------------------
| Obtener solicitudes pendientes
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_pendientes')) {

    function inmoseeker_service_get_pendientes() {

        $rows =
            inmoseeker_repo_get_solicitudes_pendientes();

			foreach ($rows as &$row) {

				$row->datos =
					inmoseeker_leer_solicitud(
						$row->response
					);

				$usuario =
					get_userdata(
						(int) $row->user_id
					);

				$row->usuario = [
					'nombre'   => $usuario
						? $usuario->display_name
						: '',

					'email'    => $usuario
						? $usuario->user_email
						: '',

					'telefono' => get_user_meta(
						(int) $row->user_id,
						INMOSEEKER_META_TELEFONO,
						true
					),
				];
			}

        unset($row);

        return $rows;
    }
}


/*
|--------------------------------------------------------------------------
| Aprobar solicitud
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_aprobar_solicitud')) {

    function inmoseeker_service_aprobar_solicitud($id) {

        $id = absint($id);

        if (!$id) {
            return false;
        }

        return inmoseeker_repo_aprobar_solicitud(
            $id
        );
    }
}
