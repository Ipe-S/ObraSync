<?php
/**
 * SGR - Autoloader PSR-4 nativo
 * Mapea el namespace App\ al directorio /app/
 */

namespace App\Core;

class Autoloader
{
    private static string $baseDir = '';

    public static function register(): void
    {
        self::$baseDir = BASE_PATH . '/app/';
        spl_autoload_register([self::class, 'load']);
    }

    private static function load(string $class): void
    {
        // Solo resolver clases del namespace App\
        $prefix = 'App\\';
        $prefixLen = strlen($prefix);

        if (strncmp($prefix, $class, $prefixLen) !== 0) {
            return;
        }

        // Convertir namespace a ruta de archivo
        $relativeClass = substr($class, $prefixLen);
        $file = self::$baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }
}
