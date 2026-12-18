<?php
/**
 * SGR - Modelo de Gestión de Roles (SQL Server 2022)
 * 
 * CRUD completo de roles con:
 * - Crear/Editar/Eliminar roles
 * - Matriz de permisos: qué acciones HTTP puede ejecutar cada rol en cada módulo
 * - Asignación de usuarios a roles
 * 
 * Schema: sis.*
 * Nomenclatura: PascalCase, PKs Id+Entidad
 */

namespace App\Models;

use App\Core\Database;

class RolesModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ========================================================
    // CRUD DE ROLES
    // ========================================================

    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT 
                r.IdRol AS id,
                r.Nombre AS nombre,
                r.Descripcion AS descripcion,
                r.Activo AS activo,
                r.FechaCreacion AS creado_en,
                r.FechaActualizacion AS actualizado_en,
                COUNT(DISTINCT ur.IdUsuario) AS total_usuarios,
                COUNT(DISTINCT rp.IdPermisoAccion) AS total_permisos
             FROM sis.Roles r
             LEFT JOIN sis.UsuariosRoles ur ON ur.IdRol = r.IdRol AND ur.Activo = 1
             LEFT JOIN sis.RolesPermisos rp ON rp.IdRol = r.IdRol AND rp.Activo = 1
             GROUP BY r.IdRol, r.Nombre, r.Descripcion, r.Activo, r.FechaCreacion, r.FechaActualizacion
             ORDER BY r.Nombre"
        );
    }

    public function getById(string $id): ?array
    {
        $role = $this->db->fetchOne(
            "SELECT r.IdRol AS id, r.Nombre AS nombre, r.Descripcion AS descripcion,
                    r.Activo AS activo, r.FechaCreacion AS creado_en, r.FechaActualizacion AS actualizado_en,
                    COUNT(DISTINCT ur.IdUsuario) AS total_usuarios,
                    COUNT(DISTINCT rp.IdPermisoAccion) AS total_permisos
             FROM sis.Roles r
             LEFT JOIN sis.UsuariosRoles ur ON ur.IdRol = r.IdRol AND ur.Activo = 1
             LEFT JOIN sis.RolesPermisos rp ON rp.IdRol = r.IdRol AND rp.Activo = 1
             WHERE r.IdRol = :id
             GROUP BY r.IdRol, r.Nombre, r.Descripcion, r.Activo, r.FechaCreacion, r.FechaActualizacion",
            [':id' => $id]
        );

        return $role ?: null;
    }

    public function create(array $data): string
    {
        return $this->db->insert('sis.Roles', [
            'Nombre'      => trim($data['nombre']),
            'Descripcion' => !empty($data['descripcion']) ? trim($data['descripcion']) : null,
            'Activo'      => isset($data['activo']) ? ($data['activo'] ? 1 : 0) : 1,
        ]);
    }

    public function update(string $id, array $data): int
    {
        $updateData = [];

        if (isset($data['nombre']))      $updateData['Nombre']      = trim($data['nombre']);
        if (array_key_exists('descripcion', $data)) $updateData['Descripcion'] = !empty($data['descripcion']) ? trim($data['descripcion']) : null;
        if (isset($data['activo']))      $updateData['Activo']      = $data['activo'] ? 1 : 0;

        if (empty($updateData)) {
            return 0;
        }

        return $this->db->update('sis.Roles', $updateData, 'IdRol = :id', [':id' => $id]);
    }

    public function toggleActive(string $id): bool
    {
        $role = $this->db->fetchOne(
            "SELECT Activo FROM sis.Roles WHERE IdRol = :id",
            [':id' => $id]
        );

        if (!$role) {
            throw new \RuntimeException('Rol no encontrado.');
        }

        $nuevoEstado = !$role['Activo'];

        $this->db->update(
            'sis.Roles',
            ['Activo' => $nuevoEstado ? 1 : 0],
            'IdRol = :id',
            [':id' => $id]
        );

        return $nuevoEstado;
    }

    public function delete(string $id): int
    {
        return $this->db->delete('sis.Roles', 'IdRol = :id', [':id' => $id]);
    }

    public function nameExists(string $nombre, ?string $excludeId = null): bool
    {
        $sql = "SELECT CASE WHEN EXISTS(SELECT 1 FROM sis.Roles WHERE LOWER(Nombre) = LOWER(:nombre)";
        $params = [':nombre' => trim($nombre)];

        if ($excludeId) {
            $sql .= " AND IdRol != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ") THEN 1 ELSE 0 END";

        return (bool) $this->db->fetchColumn($sql, $params);
    }

    // ========================================================
    // MATRIZ DE PERMISOS
    // ========================================================

    public function getPermissionsMatrix(string $roleId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT 
                mr.IdModuloRuta AS modulo_id,
                mr.Nombre AS modulo_nombre,
                mr.Ruta AS modulo_ruta,
                mr.IdPadre AS padre_id,
                mr.Orden AS orden,
                pa.IdPermisoAccion AS permiso_id,
                pa.MetodoHttp AS metodo_http,
                pa.Descripcion AS permiso_descripcion,
                CASE WHEN rp.IdRolPermiso IS NOT NULL THEN 1 ELSE 0 END AS asignado
             FROM sis.ModulosRutas mr
             JOIN sis.PermisosAcciones pa ON pa.IdModuloRuta = mr.IdModuloRuta
             LEFT JOIN sis.RolesPermisos rp ON rp.IdPermisoAccion = pa.IdPermisoAccion AND rp.IdRol = :rol_id AND rp.Activo = 1
             WHERE mr.Activo = 1 AND pa.Activo = 1
             ORDER BY mr.Orden, mr.Nombre, pa.MetodoHttp",
            [':rol_id' => $roleId]
        );

        $matrix = [];
        foreach ($rows as $row) {
            $moduloId = $row['modulo_id'];

            if (!isset($matrix[$moduloId])) {
                $matrix[$moduloId] = [
                    'modulo_id'     => $moduloId,
                    'modulo_nombre' => $row['modulo_nombre'],
                    'modulo_ruta'   => $row['modulo_ruta'],
                    'padre_id'      => $row['padre_id'],
                    'permisos'      => [],
                ];
            }

            $matrix[$moduloId]['permisos'][] = [
                'permiso_id'  => $row['permiso_id'],
                'metodo_http' => $row['metodo_http'],
                'descripcion' => $row['permiso_descripcion'],
                'asignado'    => (bool) $row['asignado'],
            ];
        }

        return array_values($matrix);
    }

    public function syncPermissions(string $roleId, array $permisoIds): void
    {
        $this->db->transaction(function (Database $db) use ($roleId, $permisoIds) {
            $db->delete('sis.RolesPermisos', 'IdRol = :rid', [':rid' => $roleId]);

            foreach ($permisoIds as $permisoId) {
                $db->insert('sis.RolesPermisos', [
                    'IdRol'           => $roleId,
                    'IdPermisoAccion' => $permisoId,
                ]);
            }
        });
    }

    public function togglePermission(string $roleId, string $permisoId): bool
    {
        $exists = $this->db->exists(
            'sis.RolesPermisos',
            'IdRol = :rid AND IdPermisoAccion = :pid',
            [':rid' => $roleId, ':pid' => $permisoId]
        );

        if ($exists) {
            $this->db->delete(
                'sis.RolesPermisos',
                'IdRol = :rid AND IdPermisoAccion = :pid',
                [':rid' => $roleId, ':pid' => $permisoId]
            );
            return false;
        } else {
            $this->db->insert('sis.RolesPermisos', [
                'IdRol'           => $roleId,
                'IdPermisoAccion' => $permisoId,
            ]);
            return true;
        }
    }

    // ========================================================
    // USUARIOS ASIGNADOS AL ROL
    // ========================================================

    public function getRoleUsers(string $roleId): array
    {
        return $this->db->fetchAll(
            "SELECT 
                u.IdUsuario AS id,
                u.Email AS email,
                u.Activo AS activo,
                up.Nombres AS nombres,
                up.Apellidos AS apellidos
             FROM sis.Usuarios u
             JOIN sis.UsuariosRoles ur ON ur.IdUsuario = u.IdUsuario
             LEFT JOIN sis.UsuariosPerfiles up ON up.IdUsuario = u.IdUsuario
             WHERE ur.IdRol = :rol_id AND ur.Activo = 1
             ORDER BY up.Apellidos, up.Nombres",
            [':rol_id' => $roleId]
        );
    }

    public function getAvailableUsers(string $roleId): array
    {
        return $this->db->fetchAll(
            "SELECT 
                u.IdUsuario AS id,
                u.Email AS email,
                u.Activo AS activo,
                up.Nombres AS nombres,
                up.Apellidos AS apellidos
             FROM sis.Usuarios u
             LEFT JOIN sis.UsuariosPerfiles up ON up.IdUsuario = u.IdUsuario
             WHERE u.IdUsuario NOT IN (
                SELECT IdUsuario FROM sis.UsuariosRoles WHERE IdRol = :rol_id AND Activo = 1
             )
             AND u.Activo = 1
             ORDER BY up.Apellidos, up.Nombres",
            [':rol_id' => $roleId]
        );
    }

    public function assignUser(string $roleId, string $userId): void
    {
        $exists = $this->db->exists(
            'sis.UsuariosRoles',
            'IdRol = :rid AND IdUsuario = :uid',
            [':rid' => $roleId, ':uid' => $userId]
        );

        if (!$exists) {
            $this->db->insert('sis.UsuariosRoles', [
                'IdRol'     => $roleId,
                'IdUsuario' => $userId,
            ]);
        }
    }

    public function removeUser(string $roleId, string $userId): void
    {
        $this->db->delete(
            'sis.UsuariosRoles',
            'IdRol = :rid AND IdUsuario = :uid',
            [':rid' => $roleId, ':uid' => $userId]
        );
    }

    public function syncUsers(string $roleId, array $userIds): void
    {
        $this->db->transaction(function (Database $db) use ($roleId, $userIds) {
            $db->delete('sis.UsuariosRoles', 'IdRol = :rid', [':rid' => $roleId]);

            foreach ($userIds as $userId) {
                $db->insert('sis.UsuariosRoles', [
                    'IdRol'     => $roleId,
                    'IdUsuario' => $userId,
                ]);
            }
        });
    }
}
