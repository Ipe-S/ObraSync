<?php
/**
 * SGR - Middleware de Módulo (SQL Server 2022)
 * 
 * Verifica que el módulo/ruta solicitado tenga Habilitado = 1
 * en la tabla sis.ModulosRutas. Si está deshabilitado, bloquea el acceso.
 * 
 * Schema: sis.*
 */

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class ModuleMiddleware
{
    private Request $request;
    private Response $response;

    public function __construct(Request $request, Response $response)
    {
        $this->request  = $request;
        $this->response = $response;
    }

    /**
     * Verificar que el módulo esté habilitado
     */
    public function handle(string $path): bool
    {
        $modulePath = $this->resolveModulePath($path);

        try {
            $db = Database::getInstance();

            $modulo = $db->fetchOne(
                "SELECT TOP 1 IdModuloRuta, Nombre, Habilitado, IdPadre 
                 FROM sis.ModulosRutas 
                 WHERE (Ruta = :ruta OR Endpoint = :endpoint) AND Activo = 1",
                [':ruta' => $modulePath, ':endpoint' => $path]
            );

            if ($modulo === null) {
                return true;
            }

            if (!$modulo['Habilitado']) {
                $this->response->error(
                    "El módulo '{$modulo['Nombre']}' se encuentra deshabilitado.",
                    403
                );
                return false;
            }

            if ($modulo['IdPadre'] !== null) {
                return $this->checkParentEnabled($db, $modulo['IdPadre']);
            }

            return true;

        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al verificar estado del módulo.');
            return false;
        }
    }

    private function resolveModulePath(string $path): string
    {
        if (str_starts_with($path, '/api')) {
            return substr($path, 4);
        }
        return $path;
    }

    private function checkParentEnabled(Database $db, string $parentId): bool
    {
        $parent = $db->fetchOne(
            "SELECT IdModuloRuta, Nombre, Habilitado, IdPadre 
             FROM sis.ModulosRutas 
             WHERE IdModuloRuta = :id AND Activo = 1",
            [':id' => $parentId]
        );

        if ($parent === null) {
            return true;
        }

        if (!$parent['Habilitado']) {
            $this->response->error(
                "El módulo padre '{$parent['Nombre']}' se encuentra deshabilitado.",
                403
            );
            return false;
        }

        if ($parent['IdPadre'] !== null) {
            return $this->checkParentEnabled($db, $parent['IdPadre']);
        }

        return true;
    }
}
