<?php
/**
 * SGR - Logger nativo de aplicación (sin dependencias externas)
 *
 * Escribe líneas JSON (una por evento) a storage/logs/app-YYYY-MM-DD.log,
 * dentro del propio árbol de la app (persiste en el bind mount del host,
 * sobrevive a que se recree el contenedor). Los niveles error/critical
 * además se espejan con error_log() nativo de PHP como respaldo (por si
 * algo consume los logs de Apache/Docker directamente).
 *
 * Uso:
 *   Logger::error('Mensaje', ['contexto' => 'lo que sea']);
 *   Logger::exception($e, ['controller' => static::class]);
 */

namespace App\Core;

class Logger
{
    public static function debug(string $message, array $context = []): void
    {
        self::write('debug', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function critical(string $message, array $context = []): void
    {
        self::write('critical', $message, $context);
    }

    /**
     * Loguear una excepción/error capturado, con clase, archivo, línea y stack trace.
     */
    public static function exception(\Throwable $e, array $context = []): void
    {
        self::write('error', $e->getMessage(), array_merge($context, [
            'exception' => get_class($e),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'trace'     => explode("\n", $e->getTraceAsString()),
        ]));
    }

    private static function write(string $level, string $message, array $context): void
    {
        $entry = [
            'timestamp' => date('c'),
            'level'     => strtoupper($level),
            'message'   => $message,
        ];

        if (!empty($context)) {
            $entry['context'] = $context;
        }

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) . PHP_EOL;

        try {
            $dir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $dir . '/app-' . date('Y-m-d') . '.log';
            @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $ignored) {
            // Si ni siquiera se puede escribir el archivo de log, no debe
            // tumbar la request original — cae al respaldo de error_log().
        }

        // Respaldo para error/critical: también al log nativo de PHP/Apache,
        // visible con `docker logs` según cómo esté configurado el SAPI.
        if (in_array($level, ['error', 'critical'], true)) {
            error_log('[SGR] [' . strtoupper($level) . '] ' . $message);
        }
    }
}
