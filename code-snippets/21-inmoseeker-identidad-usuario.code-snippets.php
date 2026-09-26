<?php

/**
 * 21 - INMOSEEKER IDENTIDAD USUARIO
 */
/**
 * Shortcode:
 * [inmoseeker_usuario_actual]
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode(
    'inmoseeker_usuario_actual',
    function () {

        if (!is_user_logged_in()) {
            return '';
        }

        $usuario = wp_get_current_user();

        $tipo_usuario = current_user_can('manage_options')
            ? 'Administrador'
            : 'Usuario general';

        ob_start();
        ?>

        <div class="inmoseeker-identidad-usuario">

            <div class="identidad-avatar">
                <?php echo get_avatar(
                    $usuario->ID,
                    48
                ); ?>
            </div>

            <div class="identidad-datos">

                <span class="identidad-nombre">
                    <?php echo esc_html(
                        $usuario->display_name
                    ); ?>
                </span>

                <span class="identidad-rol">
                    <?php echo esc_html(
                        $tipo_usuario
                    ); ?>
                </span>

            </div>

        </div>

        <style>
            .inmoseeker-identidad-usuario {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 20px;
                padding: 14px 18px;
                background: #fff;
                border: 1px solid #e5e7eb;
                border-left: 4px solid #12284c;
                border-radius: 8px;
            }

            .identidad-avatar img {
                display: block;
                border-radius: 50%;
            }

            .identidad-datos {
                display: flex;
                flex-direction: column;
            }

            .identidad-nombre {
                color:#f9423A;
                font-size: 16px;
                font-weight: 700;
            }

            .identidad-rol {
                color: #6b7280;
                font-size: 13px;
            }
        </style>

        <?php
        return ob_get_clean();
    }
);
