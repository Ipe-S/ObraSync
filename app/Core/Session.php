<?php
/**
 * SGR - Gestión de sesiones seguras
 */

namespace App\Core;

class Session
{
    /**
     * Iniciar sesión con configuración segura
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $config = require BASE_PATH . '/config/app.php';
        $sessionConfig = $config['session'];

        // Configuración de cookie segura
        session_set_cookie_params([
            'lifetime' => $sessionConfig['lifetime'],
            'path'     => '/',
            'domain'   => '',
            'secure'   => $sessionConfig['secure'],
            'httponly'  => $sessionConfig['httponly'],
            'samesite' => $sessionConfig['samesite'],
        ]);

        session_name($sessionConfig['name']);
        session_start();

        // Regenerar ID periódicamente para prevenir fixation
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - $_SESSION['_created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }
    }

    /**
     * Obtener valor de sesión
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Establecer valor en sesión
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Verificar si existe una clave en sesión
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Eliminar una clave de sesión
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Destruir la sesión completamente
     */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Obtener ID del usuario autenticado
     */
    public static function getUserId(): ?string
    {
        return self::get('user_id');
    }

    /**
     * Obtener rol del usuario autenticado
     */
    public static function getUserRole(): ?string
    {
        return self::get('user_role');
    }

    /**
     * Verificar si hay sesión activa de usuario
     */
    public static function isAuthenticated(): bool
    {
        return self::has('user_id') && self::has('authenticated') && self::get('authenticated') === true;
    }

    /**
     * Establecer datos de autenticación en sesión
     */
    public static function setAuth(string $userId, string $role, string $email): void
    {
        session_regenerate_id(true);
        self::set('user_id', $userId);
        self::set('user_role', $role);
        self::set('user_email', $email);
        self::set('authenticated', true);
        self::set('auth_time', time());
    }

    /**
     * Generar token CSRF
     */
    public static function getCsrfToken(): string
    {
        if (!self::has('csrf_token')) {
            self::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return self::get('csrf_token');
    }

    /**
     * Validar token CSRF
     */
    public static function validateCsrf(string $token): bool
    {
        return hash_equals(self::getCsrfToken(), $token);
    }
}
