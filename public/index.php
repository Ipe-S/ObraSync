<?php
/**
 * SGR - Front Controller
 * Todo el tráfico HTTP se dirige aquí vía .htaccess / nginx rewrite.
 */

declare(strict_types=1);

// Definir constante de ruta base
define('BASE_PATH', dirname(__DIR__));

// Autoload de clases
require_once BASE_PATH . '/app/Core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Logger;

// Registrar autoloader
Autoloader::register();

/**
 * Manejo global de errores/excepciones no capturadas (observabilidad).
 * Registrado lo antes posible para cubrir también fallas al cargar
 * configuración o al iniciar sesión, no solo dentro del Router.
 * Ver app/Core/Logger.php.
 */
set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0): bool {
    // Respetar @supresión: si error_reporting() no incluye esta severidad
    // en este punto, el operador @ la silenció intencionalmente.
    if (!(error_reporting() & $severity)) {
        return false;
    }
    Logger::error($message, ['type' => 'php_error', 'severity' => $severity, 'file' => $file, 'line' => $line]);
    return false; // dejar que PHP también aplique su manejo normal (display_errors, etc.)
});

set_exception_handler(function (\Throwable $e): void {
    Logger::exception($e, ['type' => 'uncaught_exception']);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor.',
    ]);
});

register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        Logger::critical($error['message'], [
            'type' => 'fatal_error',
            'file' => $error['file'],
            'line' => $error['line'],
        ]);
    }
});

// Cargar configuración
$config = require_once BASE_PATH . '/config/app.php';

// Iniciar sesión segura
Session::start();

// Crear objetos de solicitud y respuesta
$request  = new Request();
$response = new Response();

// Iniciar router y despachar
$router = new Router($request, $response);
$router->dispatch();
