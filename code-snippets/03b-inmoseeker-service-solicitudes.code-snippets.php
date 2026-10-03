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
		
		$registro->motivo_rechazo = '';

		if (
			$registro->status
			=== INMOSEEKER_SOLICITUD_RECHAZADA
		) {

			$registro->motivo_rechazo =
				inmoseeker_repo_get_motivo_rechazo(
					(int) $registro->id
				);
		}
		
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

        if (!current_user_can('manage_options')) {
            return false;
        }

        $id = absint($id);

        if (!$id) {
            return false;
        }

        $solicitud =
            inmoseeker_repo_get_solicitud($id);

        if (
            !$solicitud
            ||
            $solicitud->status
                !== INMOSEEKER_SOLICITUD_PENDIENTE
        ) {
            return false;
        }

        $resultado =
            inmoseeker_repo_aprobar_solicitud($id);

        if ($resultado !== 1) {
            return false;
        }

		$url_solicitud =
			add_query_arg(
				'id',
				(int) $solicitud->id,
				home_url('/panel/mi-solicitud/')
			);

		inmoseeker_crear_notificacion(
			[
				'user_id' =>
					(int) $solicitud->user_id,

				'tipo' =>
					'solicitud_aprobada',

				'entidad_tipo' =>
					'solicitud',

				'entidad_id' =>
					(int) $solicitud->id,

				'titulo' =>
					'Solicitud aprobada',

				'mensaje' =>
					'Tu solicitud #'
					. (int) $solicitud->id
					. ' fue aprobada y ya está publicada.',

				'url' =>
					$url_solicitud
			]
		);
		
		
        inmoseeker_service_notificar_solicitud_aprobada(
            $solicitud
        );

        return true;
    }
}


/*
|--------------------------------------------------------------------------
| Resumen global de solicitudes
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_resumen_solicitudes')) {

    function inmoseeker_service_get_resumen_solicitudes() {

        $resumen = [
            'total'      => 0,
            'pendientes' => 0,
            'aprobadas'  => 0,
        ];

        $datos =
            inmoseeker_repo_get_resumen_solicitudes();

        if (!is_array($datos)) {
            return $resumen;
        }

        foreach ($resumen as $clave => $valor) {

            $resumen[$clave] =
                isset($datos[$clave])
                    ? (int) $datos[$clave]
                    : 0;
        }

        return $resumen;
    }
}


/*
|--------------------------------------------------------------------------
| Rechazar solicitud
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_rechazar_solicitud')) {

    function inmoseeker_service_rechazar_solicitud(
        $solicitud_id,
        $motivo
    ) {

        if (!current_user_can('manage_options')) {

            return new WP_Error(
                'sin_permisos',
                'No tienes permisos para rechazar solicitudes.'
            );
        }

        $solicitud_id = absint($solicitud_id);

        $motivo = sanitize_textarea_field(
            wp_unslash($motivo)
        );

        if (!$solicitud_id) {

            return new WP_Error(
                'solicitud_invalida',
                'La solicitud no es válida.'
            );
        }

        if (mb_strlen($motivo) < 5) {

            return new WP_Error(
                'motivo_invalido',
                'Debes indicar el motivo del rechazo.'
            );
        }

        $solicitud =
            inmoseeker_repo_get_solicitud(
                $solicitud_id
            );

        if (
            !$solicitud
            ||
            (int) $solicitud->form_id
                !== INMOSEEKER_FORM_SOLICITUD
            ||
            $solicitud->status
                !== INMOSEEKER_SOLICITUD_PENDIENTE
        ) {

            return new WP_Error(
                'solicitud_no_disponible',
                'La solicitud no está pendiente.'
            );
        }

        $rechazada =
            inmoseeker_repo_rechazar_solicitud(
                $solicitud_id,
                $motivo,
                get_current_user_id()
            );

        if (!$rechazada) {

            return new WP_Error(
                'rechazo_fallido',
                'No se pudo rechazar la solicitud.'
            );
        }

		$url_solicitud =
			add_query_arg(
				'id',
				(int) $solicitud->id,
				home_url('/panel/mi-solicitud/')
			);

		inmoseeker_crear_notificacion(
			[
				'user_id' =>
					(int) $solicitud->user_id,

				'tipo' =>
					'solicitud_rechazada',

				'entidad_tipo' =>
					'solicitud',

				'entidad_id' =>
					(int) $solicitud->id,

				'titulo' =>
					'Tu solicitud requiere correcciones',

				'mensaje' =>
					'Solicitud #'
					. (int) $solicitud->id
					. ': '
					. $motivo,

				'url' =>
					$url_solicitud
			]
		);
		
		
        inmoseeker_service_notificar_solicitud_rechazada(
            $solicitud,
            $motivo
        );

        return true;
    }
}


/*
|--------------------------------------------------------------------------
| Notificar rechazo al usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_notificar_solicitud_rechazada')) {

    function inmoseeker_service_notificar_solicitud_rechazada(
        $solicitud,
        $motivo
    ) {

        $usuario = get_userdata(
            (int) $solicitud->user_id
        );

        if (
            !$usuario
            ||
            !is_email($usuario->user_email)
        ) {
            return false;
        }

        $solicitud_id =
            (int) $solicitud->id;

        $nombre =
            esc_html($usuario->display_name);

        $motivo_html =
            nl2br(esc_html($motivo));

        $url_panel = esc_url(
            home_url('/panel/')
        );

        $asunto =
            '[InmoSeeker] Solicitud #'
            . $solicitud_id
            . ' requiere correcciones';

        $mensaje = <<<HTML
<!doctype html>
<html lang="es">
<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#333333;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:30px 15px;">
<tr>
<td align="center">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:650px;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;">

<tr>
<td align="center" style="background:white;padding:24px;">
<img
    src="https://inmoseeker.com/wp-content/uploads/2026/09/logo_main_limpio-removebg-preview.png"
    alt="InmoSeeker"
    width="220"
    style="display:block;max-width:220px;width:100%;height:auto;border:0;"
>
</td>
</tr>

<tr>
<td style="padding:30px;">

<h1 style="margin:0 0 15px;color:#12284c;font-size:24px;">
Tu solicitud requiere correcciones
</h1>

<p style="color:#555555;font-size:15px;line-height:1.6;">
Hola {$nombre}, la solicitud #{$solicitud_id} fue revisada por el equipo de InmoSeeker y no pudo ser aprobada.
</p>

<div style="margin:20px 0;padding:20px;background:#f8f9fb;border-left:4px solid #f9423a;border-radius:6px;">
<strong>Motivo:</strong>
<p style="margin:10px 0 0;line-height:1.6;">
{$motivo_html}
</p>
</div>

<p style="color:#555555;font-size:15px;line-height:1.6;">
Puedes ingresar a tu panel para revisar y corregir la información.
</p>

<p style="text-align:center;margin:25px 0 5px;">
<a
    href="{$url_panel}"
    style="display:inline-block;padding:13px 24px;background:#f9423a;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;"
>
Ir a mi panel
</a>
</p>

</td>
</tr>

<tr>
<td align="center" style="padding:18px 25px;background:#12284c;color:#ffffff;font-size:12px;line-height:1.5;">
Notificación automática de InmoSeeker<br>
No respondas directamente a este mensaje.
</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>
HTML;

        return wp_mail(
            $usuario->user_email,
            $asunto,
            $mensaje,
            [
                'Content-Type: text/html; charset=UTF-8'
            ]
        );
    }
}


/*
|--------------------------------------------------------------------------
| Solicitudes rechazadas por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_rechazadas_usuario')) {

    function inmoseeker_service_get_rechazadas_usuario(
        $user_id
    ) {

        $user_id = absint($user_id);

        if (!$user_id) {
            return [];
        }

        $solicitudes =
            inmoseeker_repo_get_rechazadas_usuario(
                $user_id
            );

        foreach ($solicitudes as $solicitud) {

            $solicitud->datos =
                inmoseeker_leer_solicitud(
                    $solicitud->response
                );

            $solicitud->motivo_rechazo =
                inmoseeker_repo_get_motivo_rechazo(
                    (int) $solicitud->id
                );
        }

        return $solicitudes;
    }
}


/*
|--------------------------------------------------------------------------
| Notificar solicitud aprobada
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_notificar_solicitud_aprobada')) {

    function inmoseeker_service_notificar_solicitud_aprobada(
        $solicitud
    ) {

        $usuario =
            get_userdata(
                (int) $solicitud->user_id
            );

        if (
            !$usuario
            ||
            !is_email($usuario->user_email)
        ) {
            return false;
        }

        $solicitud_id =
            (int) $solicitud->id;

        $nombre =
            esc_html($usuario->display_name);

        $url_solicitud =
            esc_url(
                add_query_arg(
                    'id',
                    $solicitud_id,
                    home_url(
                        '/panel/mi-solicitud/'
                    )
                )
            );

        $asunto =
            '[InmoSeeker] Solicitud #'
            . $solicitud_id
            . ' aprobada';

        $mensaje = <<<HTML
<!doctype html>
<html lang="es">
<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#333333;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:30px 15px;">
<tr>
<td align="center">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:650px;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;">

<tr>
<td align="center" style="background:white;padding:24px;">
<img
    src="https://inmoseeker.com/wp-content/uploads/2026/09/logo_main_limpio-removebg-preview.png"
    alt="InmoSeeker"
    width="220"
    style="display:block;max-width:220px;width:100%;height:auto;border:0;"
>
</td>
</tr>

<tr>
<td style="padding:30px;">

<h1 style="margin:0 0 15px;color:#12284c;font-size:24px;">
Tu solicitud fue aprobada
</h1>

<p style="color:#555555;font-size:15px;line-height:1.6;">
Hola {$nombre}, la solicitud #{$solicitud_id} fue revisada y aprobada por el equipo de InmoSeeker.
</p>

<div style="margin:20px 0;padding:20px;background:#edf8f0;border-left:4px solid #16a34a;border-radius:6px;color:#176b3a;">
<strong>La solicitud ya está publicada.</strong>
<p style="margin:8px 0 0;line-height:1.6;">
Los usuarios registrados ahora pueden visualizarla y enviar ofertas inmobiliarias relacionadas.
</p>
</div>

<p style="text-align:center;margin:25px 0 5px;">
<a
    href="{$url_solicitud}"
    style="display:inline-block;padding:13px 24px;background:#f9423a;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;"
>
Ver solicitud aprobada
</a>
</p>

<p style="margin:25px 0 0;color:#777777;font-size:13px;line-height:1.5;">
Si el botón no funciona, accede directamente a:<br>
<a href="{$url_solicitud}" style="color:#12284c;">
{$url_solicitud}
</a>
</p>

</td>
</tr>

<tr>
<td align="center" style="padding:18px 25px;background:#12284c;color:#ffffff;font-size:12px;line-height:1.5;">
Notificación automática de InmoSeeker<br>
No respondas directamente a este mensaje.
</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>
HTML;

        return wp_mail(
            $usuario->user_email,
            $asunto,
            $mensaje,
            [
                'Content-Type: text/html; charset=UTF-8'
            ]
        );
    }
}
