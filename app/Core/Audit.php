<?php
/**
 * SGR - Auditoría de acciones de usuario (sis.Auditoria)
 *
 * Log de solo-inserción de acciones administrativas/sensibles: quién
 * (usuario + IP), qué acción, sobre qué entidad, y cuándo. Ver
 * database/migrations/014_auditoria.sql para el esquema de la tabla.
 *
 * Uso típico desde un controller:
 *   Audit::log('USUARIO_CREADO', 'Usuario', $id, ['email' => $email]);
 *
 * Nunca debe tumbar la acción real del usuario: cualquier fallo al
 * escribir la auditoría se registra en el Logger de aplicación y se
 * descarta silenciosamente.
 */

namespace App\Core;

class Audit
{
    /**
     * Registrar una acción auditable.
     *
     * @param string      $accion   Código corto de la acción, ej. 'USUARIO_CREADO', 'LOGIN'
     * @param string|null $entidad  Tipo de entidad afectada, ej. 'Usuario', 'Rol', 'Modulo'
     * @param string|null $idEntidad Id de la entidad afectada (como texto: UUID o int)
     * @param array|null  $detalle  Datos adicionales, se guardan como JSON
     * @param string|null $emailOverride Email a registrar si ya se conoce (ej. en login,
     *                                   evita una consulta extra); si no se pasa, se resuelve
     *                                   automáticamente desde el usuario autenticado en sesión.
     */
    public static function log(
        string $accion,
        ?string $entidad = null,
        ?string $idEntidad = null,
        ?array $detalle = null,
        ?string $emailOverride = null,
        ?string $userIdOverride = null
    ): void {
        try {
            $userId = $userIdOverride ?? Session::getUserId();
            $email  = $emailOverride ?? self::resolveEmail($userId);

            Database::getInstance()->insert('sis.Auditoria', [
                'IdUsuario' => $userId,
                'Email'     => $email,
                'Accion'    => $accion,
                'Entidad'   => $entidad,
                'IdEntidad' => $idEntidad !== null ? (string) $idEntidad : null,
                'Detalle'   => $detalle !== null ? json_encode($detalle, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) : null,
                'IpCliente' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // La auditoría es una capa de observabilidad, no debe romper
            // la operación real que se estaba auditando.
            Logger::exception($e, ['origen' => __METHOD__, 'accion_auditada' => $accion]);
        }
    }

    private static function resolveEmail(?string $userId): ?string
    {
        if (!$userId) {
            return null;
        }
        try {
            $email = Database::getInstance()->fetchColumn(
                'SELECT Email FROM sis.Usuarios WHERE IdUsuario = :id',
                [':id' => $userId]
            );
            return $email ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
