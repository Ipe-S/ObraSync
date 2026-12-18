<?php
/**
 * SGR - Middleware RBAC (Role-Based Access Control) - SQL Server 2022
 * 
 * Verifica que el rol del usuario autenticado tenga permisos para
 * ejecutar el método HTTP solicitado en la ruta actual.
 * 
 * Schema: sis.*
 */

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;

class RBACMiddleware
{
    private Request $request;
    private Response $response;

    public function __construct(Request $request, Response $response)
    {
        $this->request  = $request;
        $this->response = $response;
    }

    /**
     * Verificar permisos RBAC para la solicitud actual
     */
    public function handle(string $method, string $path): bool
    {
        $userId = Session::getUserId();

        if (empty($userId)) {
            $this->response->unauthorized('No se pudo determinar la identidad del usuario.');
            return false;
        }

        try {
            $db = Database::getInstance();

            $modulePath = $this->resolveModulePath($path);

            $hasPermission = $db->fetchOne(
                "SELECT CASE WHEN EXISTS(
                    SELECT 1
                    FROM sis.UsuariosRoles ur
                    JOIN sis.RolesPermisos rp ON rp.IdRol = ur.IdRol
                    JOIN sis.PermisosAcciones pa ON pa.IdPermisoAccion = rp.IdPermisoAccion
                    JOIN sis.ModulosRutas mr ON mr.IdModuloRuta = pa.IdModuloRuta
                    JOIN sis.Roles r ON r.IdRol = ur.IdRol
                    WHERE ur.IdUsuario = :usuario_id
                      AND pa.MetodoHttp = :metodo
                      AND (
                          mr.Ruta = :ruta1 
                          OR mr.Endpoint = :endpoint1
                          OR :ruta2 LIKE mr.Ruta + '/%'
                          OR :endpoint2 LIKE mr.Endpoint + '/%'
                      )
                      AND mr.Habilitado = 1
                      AND mr.Activo = 1
                      AND r.Activo = 1
                      AND rp.Activo = 1
                      AND ur.Activo = 1
                      AND pa.Activo = 1
                ) THEN 1 ELSE 0 END AS permitido",
                [
                    ':usuario_id' => $userId,
                    ':metodo'     => strtoupper($method),
                    ':ruta1'      => $modulePath,
                    ':ruta2'      => $modulePath,
                    ':endpoint1'  => $path,
                    ':endpoint2'  => $path,
                ]
            );

            if (!$hasPermission || !$hasPermission['permitido']) {
                $this->response->forbidden(
                    "No tiene permisos para ejecutar [{$method}] en esta ruta."
                );
                return false;
            }

            $userRole = Session::getUserRole();
            $db->setRLSContext($userId, $userRole ?? '');

            return true;

        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al verificar permisos de acceso.');
            return false;
        }
    }

    /**
     * Resolver la ruta del módulo desde la ruta de la API
     */
    private function resolveModulePath(string $path): string
    {
        if (str_starts_with($path, '/api')) {
            return substr($path, 4);
        }
        return $path;
    }

    /**
     * Obtener todos los permisos del usuario
     */
    public static function getUserPermissions(string $userId): array
    {
        $db = Database::getInstance();

        return $db->fetchAll(
            "SELECT DISTINCT
                mr.Ruta AS ruta,
                mr.Endpoint AS endpoint,
                pa.MetodoHttp AS metodo_http,
                mr.Nombre AS modulo_nombre
             FROM sis.UsuariosRoles ur
             JOIN sis.RolesPermisos rp ON rp.IdRol = ur.IdRol
             JOIN sis.PermisosAcciones pa ON pa.IdPermisoAccion = rp.IdPermisoAccion
             JOIN sis.ModulosRutas mr ON mr.IdModuloRuta = pa.IdModuloRuta
             JOIN sis.Roles r ON r.IdRol = ur.IdRol
             WHERE ur.IdUsuario = :usuario_id
               AND mr.Habilitado = 1
               AND mr.Activo = 1
               AND r.Activo = 1
               AND rp.Activo = 1
               AND ur.Activo = 1
               AND pa.Activo = 1
             ORDER BY mr.Ruta, pa.MetodoHttp",
            [':usuario_id' => $userId]
        );
    }
}
