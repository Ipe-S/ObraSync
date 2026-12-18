<?php
/**
 * SGR - Configuración específica de base de datos
 * Se usa por Database.php para construir el DSN.
 */

$appConfig = require __DIR__ . '/app.php';

return $appConfig['database'];
