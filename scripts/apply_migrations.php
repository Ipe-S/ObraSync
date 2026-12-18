<?php
/**
 * SGR - Aplicar el esquema de BD (init.sql + migraciones propias, si las hay)
 *
 * Este script:
 *   1. Crea la base de datos `sgr_base_db` si no existe (conectando a master).
 *   2. Aplica database/init.sql (schemas base, tablas RBAC, seed inicial).
 *   3. Aplica database/migrations/*.sql en orden numérico.
 *
 * Uso (dentro del contenedor app_php, no necesita sqlcmd/mssql-tools):
 *   docker exec sgr_base_app php /var/www/html/scripts/apply_migrations.php
 *
 * Todas las migraciones son idempotentes (IF NOT EXISTS / guards por fila),
 * así que este script es seguro de correr más de una vez.
 *
 */

declare(strict_types=1);

$host     = getenv('DB_HOST') ?: 'db_sqlserver';
$port     = getenv('DB_PORT') ?: '1433';
$dbName   = getenv('DB_NAME') ?: 'sgr_base_db';
$user     = getenv('DB_USER') ?: 'sa';
$password = getenv('DB_PASSWORD') ?: die("DB_PASSWORD no está definido. Configure la variable de entorno con la contraseña real (ver .env.example).\n");


function conectar(string $host, string $port, string $dbName, string $user, string $password): PDO
{
    $dsn = "sqlsrv:Server={$host},{$port};Database={$dbName};TrustServerCertificate=yes";
    return new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

/**
 * Ejecutar un archivo .sql dividido en batches por "GO" (igual que sqlcmd).
 * @return array{executed:int, errors:string[]}
 */
function ejecutarArchivo(PDO $pdo, string $path): array
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        return ['executed' => 0, 'errors' => ["No se pudo leer {$path}"]];
    }
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql); // BOM UTF-8

    $blocks = preg_split('/^\s*GO\s*$/mi', $sql);
    $executed = 0;
    $errors = [];

    foreach ($blocks as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        try {
            $pdo->exec($block);
            $executed++;
        } catch (PDOException $e) {
            $errors[] = substr($e->getMessage(), 0, 300);
        }
    }

    return ['executed' => $executed, 'errors' => $errors];
}

echo "=== SGR: Aplicar esquema completo (init.sql + migraciones) ===\n\n";

// 1. Crear la base de datos si no existe
echo "[1/3] Conectando a master en {$host}:{$port}...\n";
$pdoMaster = conectar($host, $port, 'master', $user, $password);

$existe = $pdoMaster->query("SELECT DB_ID('{$dbName}')")->fetchColumn();
if (!$existe) {
    echo "      Base de datos '{$dbName}' no existe, creándola...\n";
    $pdoMaster->exec("CREATE DATABASE [{$dbName}]");
} else {
    echo "      Base de datos '{$dbName}' ya existe.\n";
}
$pdoMaster = null;

$pdo = conectar($host, $port, $dbName, $user, $password);

// 2. Aplicar init.sql — a diferencia de las migraciones 001+ (todas con
// guardas IF NOT EXISTS), init.sql NO es re-ejecutable: sus INSERT de
// seed (Roles/Usuarios/ModulosRutas/...) no tienen esa guarda, porque
// solo estaba pensado para correr una vez sobre una BD recién creada.
// Se detecta con una tabla+fila ya sembrada por el propio init.sql
// (sis.Roles) y se salta entero si ya corrió antes — así el script
// sigue siendo seguro de re-ejecutar en un entorno ya inicializado.
echo "\n[2/3] Aplicando database/init.sql...\n";
$baseDir = dirname(__DIR__) . '/database';
// Dos consultas separadas: en una BD recién creada, referenciar sis.Roles
// en el mismo batch que el chequeo de existencia falla al compilar
// ("Invalid object name") antes de que el EXISTS llegue a evaluarse.
$yaInicializado = false;
if ((bool) $pdo->query("SELECT 1 FROM sys.tables WHERE name = 'Roles' AND schema_id = SCHEMA_ID('sis')")->fetchColumn()) {
    $yaInicializado = (bool) $pdo->query("SELECT CASE WHEN EXISTS (SELECT 1 FROM sis.Roles) THEN 1 ELSE 0 END")->fetchColumn();
}

if ($yaInicializado) {
    echo "      Ya estaba inicializado (sis.Roles ya tiene datos) — se salta init.sql.\n";
} else {
    $r = ejecutarArchivo($pdo, "{$baseDir}/init.sql");
    echo "      Bloques ejecutados: {$r['executed']}\n";
    foreach ($r['errors'] as $e) {
        echo "      [ERROR] {$e}\n";
    }
    if (!empty($r['errors'])) {
        echo "\n[ABORTADO] init.sql tuvo errores — revise antes de continuar con las migraciones.\n";
        exit(1);
    }
}

// 3. Aplicar migraciones en orden numérico
echo "\n[3/3] Aplicando database/migrations/*.sql en orden...\n";
$archivos = glob("{$baseDir}/migrations/*.sql") ?: [];
natsort($archivos); // orden natural: 001, 002, ..., 010, 011, ... (no alfabético puro)

$totalErrores = 0;
foreach ($archivos as $path) {
    $nombre = basename($path);


    $r = ejecutarArchivo($pdo, $path);
    $estado = empty($r['errors']) ? 'OK' : 'CON ERRORES';
    echo sprintf("  %-55s bloques=%-4d %s\n", $nombre, $r['executed'], $estado);
    foreach ($r['errors'] as $e) {
        echo "      [ERROR] {$e}\n";
        $totalErrores++;
    }
}

echo "\n=== Listo ===\n";
if ($totalErrores > 0) {
    echo "Terminó con {$totalErrores} error(es) — revise el detalle arriba.\n";
    echo "Siguiente paso (si todo salió bien): docker exec sgr_base_app php /var/www/html/scripts/seed_admin.php\n";
    exit(1);
}
echo "Esquema aplicado correctamente.\n";
echo "Siguiente paso: docker exec sgr_base_app php /var/www/html/scripts/seed_admin.php\n";
echo "Login inicial: admin@sgr.local (la contraseña la fija seed_admin.php)\n";
