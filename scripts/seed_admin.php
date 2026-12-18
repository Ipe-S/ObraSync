<?php
/**
 * SGR Base - Fijar la contraseña del usuario administrador (SQL Server)
 *
 * Uso:
 *   php scripts/seed_admin.php                       -> genera una contraseña aleatoria y la imprime
 *   php scripts/seed_admin.php "MiClaveSegura1!"     -> usa la contraseña indicada
 *   php scripts/seed_admin.php "Clave" otro@mail.com -> cambia el email del admin sembrado
 *
 * Variables de entorno: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
 * El admin queda con RequiereCambioPassword = 1 (debe cambiarla al entrar).
 */

$host = getenv('DB_HOST') ?: 'db_sqlserver';
$port = getenv('DB_PORT') ?: '1433';
$name = getenv('DB_NAME') ?: 'sgr_base_db';
$user = getenv('DB_USER') ?: 'sa';
$pass = getenv('DB_PASSWORD') ?: die("DB_PASSWORD no está definido. Configure la variable de entorno con la contraseña real (ver .env.example).\n");

$nueva = $argv[1] ?? null;
$email = $argv[2] ?? null;
$generada = false;
if ($nueva === null || $nueva === '') {
    $nueva = substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . '#1';
    $generada = true;
}
if (strlen($nueva) < 8) {
    fwrite(STDERR, "La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

$dsn = "sqlsrv:Server={$host},{$port};Database={$name};TrustServerCertificate=yes";

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $hash = password_hash($nueva, PASSWORD_BCRYPT, ['cost' => 12]);
    $idAdmin = 'D0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A44';

    $pdo->prepare("UPDATE sis.Usuarios SET PasswordHash = ?, RequiereCambioPassword = 1 WHERE IdUsuario = ?")
        ->execute([$hash, $idAdmin]);
    if ($email !== null && $email !== '') {
        $pdo->prepare("UPDATE sis.Usuarios SET Email = ? WHERE IdUsuario = ?")->execute([strtolower(trim($email)), $idAdmin]);
    }
    $emailFinal = $pdo->query("SELECT Email FROM sis.Usuarios WHERE IdUsuario = '{$idAdmin}'")->fetchColumn();

    echo "[OK] Contraseña del administrador actualizada.\n";
    echo "     Email:    {$emailFinal}\n";
    echo "     Password: {$nueva}" . ($generada ? "  (generada — anótela, no se vuelve a mostrar)" : '') . "\n";
    echo "     Se pedirá cambiarla en el primer ingreso.\n";
} catch (PDOException $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
