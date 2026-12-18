<?php
/**
 * SGR - Configuración principal de la aplicación
 */

$tokenSecret = getenv('TOKEN_SECRET');
if (empty($tokenSecret)) {
    // Fallar cerrado: nunca firmar tokens Bearer con un valor por defecto
    // adivinable. Un TOKEN_SECRET débil/hardcodeado permite forjar tokens
    // válidos para cualquier usuario (ver corrección de seguridad 2026-08-31).
    throw new \RuntimeException(
        'TOKEN_SECRET no está definido. Configure una variable de entorno ' .
        'con un valor único y secreto (ver .env.example) antes de iniciar la aplicación.'
    );
}

$dbPassword = getenv('DB_PASSWORD');
if (empty($dbPassword)) {
    // Misma política que TOKEN_SECRET: nunca conectar a la BD con una
    // contraseña por defecto hardcodeada en el código.
    throw new \RuntimeException(
        'DB_PASSWORD no está definido. Configure una variable de entorno ' .
        'con la contraseña real (ver .env.example) antes de iniciar la aplicación.'
    );
}

return [
    'app' => [
        'name'    => 'ObraSync - Trazabilidad de pedidos en obra',
        'version' => '1.0.0',
        'env'     => getenv('APP_ENV') ?: 'development',
        'debug'   => getenv('APP_DEBUG') === 'true',
        'url'     => getenv('APP_URL') ?: 'http://localhost',
    ],

    'database' => [
        'driver'   => 'sqlsrv',
        'host'     => getenv('DB_HOST') ?: 'localhost',
        'port'     => getenv('DB_PORT') ?: '1433',
        'name'     => getenv('DB_NAME') ?: 'sgr_db',
        'user'     => getenv('DB_USER') ?: 'sa',
        'password' => $dbPassword,
    ],

    'session' => [
        'name'     => 'SGR_SESSION',
        'lifetime' => 3600,      // 1 hora
        'secure'   => getenv('APP_ENV') === 'production',
        'httponly'  => true,
        'samesite' => 'Lax',
    ],

    'security' => [
        'token_expiry'   => 3600,
        'token_secret'   => $tokenSecret,
        'max_attempts'    => 5,   // por email
        'max_attempts_ip' => 20,  // por IP (credential stuffing: varios emails, misma IP)
        'lockout_time'   => 900, // 15 minutos
        'bcrypt_cost'    => 12,
    ],
];
