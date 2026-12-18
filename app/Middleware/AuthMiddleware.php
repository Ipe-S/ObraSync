<?php
/**
 * SGR - Middleware de Autenticación
 * 
 * Valida que exista una sesión activa o un token Bearer válido.
 * Este es el primer eslabón de la cadena Zero Trust.
 * 
 * Schema: sis.*
 */

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;

class AuthMiddleware
{
    private Request $request;
    private Response $response;

    public function __construct(Request $request, Response $response)
    {
        $this->request  = $request;
        $this->response = $response;
    }

    /**
     * Ejecutar validación de autenticación
     */
    public function handle(): bool
    {
        if (Session::isAuthenticated()) {
            return $this->validateSessionIntegrity();
        }

        $token = $this->request->getBearerToken();
        if ($token !== null) {
            return $this->validateToken($token);
        }

        $this->response->unauthorized('Sesión no activa. Inicie sesión para continuar.');
        return false;
    }

    /**
     * Validar integridad de la sesión existente
     */
    private function validateSessionIntegrity(): bool
    {
        $userId = Session::getUserId();

        if (empty($userId)) {
            Session::destroy();
            $this->response->unauthorized('Sesión corrupta. Inicie sesión nuevamente.');
            return false;
        }

        $authTime = Session::get('auth_time', 0);
        $config   = require BASE_PATH . '/config/app.php';
        $maxLife  = $config['session']['lifetime'];

        if ((time() - $authTime) > $maxLife) {
            Session::destroy();
            $this->response->unauthorized('Sesión expirada. Inicie sesión nuevamente.');
            return false;
        }

        try {
            $db = Database::getInstance();
            $user = $db->fetchOne(
                "SELECT IdUsuario, Activo FROM sis.Usuarios WHERE IdUsuario = :id",
                [':id' => $userId]
            );

            if (!$user || !$user['Activo']) {
                Session::destroy();
                $this->response->unauthorized('Usuario desactivado o inexistente.');
                return false;
            }
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al validar sesión.');
            return false;
        }

        return true;
    }

    /**
     * Validar token Bearer (para llamadas API sin sesión)
     */
    private function validateToken(string $token): bool
    {
        $decoded = $this->decodeToken($token);

        if ($decoded === null) {
            $this->response->unauthorized('Token inválido o malformado.');
            return false;
        }

        $config = require BASE_PATH . '/config/app.php';
        $tokenExpiry = $config['security']['token_expiry'];

        if ((time() - $decoded['timestamp']) > $tokenExpiry) {
            $this->response->unauthorized('Token expirado.');
            return false;
        }

        try {
            $db = Database::getInstance();
            $user = $db->fetchOne(
                "SELECT TOP 1 u.IdUsuario, u.Activo, r.Nombre AS Rol
                 FROM sis.Usuarios u
                 JOIN sis.UsuariosRoles ur ON ur.IdUsuario = u.IdUsuario
                 JOIN sis.Roles r ON r.IdRol = ur.IdRol
                 WHERE u.IdUsuario = :id AND u.Activo = 1 AND ur.Activo = 1 AND r.Activo = 1",
                [':id' => $decoded['user_id']]
            );

            if (!$user) {
                $this->response->unauthorized('Token asociado a usuario inválido.');
                return false;
            }

            Session::set('user_id', $user['IdUsuario']);
            Session::set('user_role', $user['Rol']);
            Session::set('authenticated', true);
            Session::set('auth_time', time());

            return true;

        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al validar token.');
            return false;
        }
    }

    /**
     * Decodificar y verificar firma del token
     */
    private function decodeToken(string $token): ?array
    {
        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 3) {
            return null;
        }

        [$userId, $timestamp, $signature] = $parts;

        $config = require BASE_PATH . '/config/app.php';
        $secret = $config['security']['token_secret'] ?? 'sgr_default_secret_change_me';
        $expectedSignature = hash_hmac('sha256', "{$userId}|{$timestamp}", $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        return [
            'user_id'   => $userId,
            'timestamp' => (int) $timestamp,
        ];
    }

    /**
     * Generar un token para un usuario (usado en login)
     */
    public static function generateToken(string $userId): string
    {
        $config = require BASE_PATH . '/config/app.php';
        $secret = $config['security']['token_secret'] ?? 'sgr_default_secret_change_me';

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$userId}|{$timestamp}", $secret);

        return base64_encode("{$userId}|{$timestamp}|{$signature}");
    }
}
