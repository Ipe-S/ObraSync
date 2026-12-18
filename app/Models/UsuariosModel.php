<?php
/**
 * SGR - Modelo de Usuarios (SQL Server 2022)
 * 
 * CRUD completo de usuarios con:
 * - Crear usuario + perfil
 * - Editar datos personales
 * - Bloquear/Desbloquear (toggle activo)
 * - Eliminar usuario
 * - Asignar/revocar roles
 * 
 * Schema: sis.*
 * Nomenclatura: PascalCase, PKs Id+Entidad
 */

namespace App\Models;

use App\Core\Database;

class UsuariosModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ========================================================
    // LISTADO
    // ========================================================

    /**
     * Obtener todos los usuarios con perfil y roles
     */
    public function getAll(): array
    {
        $usuarios = $this->db->fetchAll(
            "SELECT 
                u.IdUsuario AS id,
                u.Email AS email,
                u.Activo AS activo,
                u.FechaCreacion AS creado_en,
                u.FechaActualizacion AS actualizado_en,
                up.Nombres AS nombres,
                up.Apellidos AS apellidos,
                up.Telefono AS telefono,
                ISNULL(
                    STUFF((
                        SELECT ', ' + r2.Nombre
                        FROM sis.UsuariosRoles ur2
                        JOIN sis.Roles r2 ON r2.IdRol = ur2.IdRol AND r2.Activo = 1
                        WHERE ur2.IdUsuario = u.IdUsuario AND ur2.Activo = 1
                        ORDER BY r2.Nombre
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, ''),
                    'Sin rol'
                ) AS roles_nombres
             FROM sis.Usuarios u
             LEFT JOIN sis.UsuariosPerfiles up ON up.IdUsuario = u.IdUsuario
             ORDER BY up.Apellidos, up.Nombres, u.Email"
        );

        foreach ($usuarios as &$user) {
            $user['roles'] = $this->getUserRoles($user['id']);
        }

        return $usuarios;
    }

    /**
     * Obtener un usuario por ID con perfil y roles
     */
    public function getById(string $id): ?array
    {
        $user = $this->db->fetchOne(
            "SELECT 
                u.IdUsuario AS id,
                u.Email AS email,
                u.Activo AS activo,
                u.FechaCreacion AS creado_en,
                u.FechaActualizacion AS actualizado_en,
                up.Nombres AS nombres,
                up.Apellidos AS apellidos,
                up.Telefono AS telefono,
                up.AvatarUrl AS avatar_url
             FROM sis.Usuarios u
             LEFT JOIN sis.UsuariosPerfiles up ON up.IdUsuario = u.IdUsuario
             WHERE u.IdUsuario = :id",
            [':id' => $id]
        );

        if ($user) {
            $user['roles'] = $this->getUserRoles($id);
        }

        return $user;
    }

    /**
     * Obtener roles asignados a un usuario
     */
    public function getUserRoles(string $userId): array
    {
        return $this->db->fetchAll(
            "SELECT r.IdRol AS id, r.Nombre AS nombre, r.Descripcion AS descripcion
             FROM sis.Roles r
             JOIN sis.UsuariosRoles ur ON ur.IdRol = r.IdRol
             WHERE ur.IdUsuario = :usuario_id
               AND r.Activo = 1
               AND ur.Activo = 1
             ORDER BY r.Nombre",
            [':usuario_id' => $userId]
        );
    }

    /**
     * Obtener todos los roles disponibles (para el selector)
     */
    public function getAllRoles(): array
    {
        return $this->db->fetchAll(
            "SELECT IdRol AS id, Nombre AS nombre, Descripcion AS descripcion
             FROM sis.Roles
             WHERE Activo = 1
             ORDER BY Nombre"
        );
    }

    // ========================================================
    // CREAR
    // ========================================================

    /**
     * Crear un nuevo usuario con perfil
     */
    public function create(array $data): string
    {
        return $this->db->transaction(function (Database $db) use ($data) {
            $config = require BASE_PATH . '/config/app.php';
            $hash = password_hash($data['password'], PASSWORD_BCRYPT, [
                'cost' => $config['security']['bcrypt_cost'],
            ]);

            $userId = $db->insert('sis.Usuarios', [
                'Email'        => strtolower(trim($data['email'])),
                'PasswordHash' => $hash,
                'Activo'       => 1,
            ]);

            $db->insert('sis.UsuariosPerfiles', [
                'IdUsuario' => $userId,
                'Nombres'   => trim($data['nombres']),
                'Apellidos' => trim($data['apellidos']),
                'Telefono'  => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ]);

            if (!empty($data['roles']) && is_array($data['roles'])) {
                foreach ($data['roles'] as $rolId) {
                    $db->insert('sis.UsuariosRoles', [
                        'IdUsuario' => $userId,
                        'IdRol'     => $rolId,
                    ]);
                }
            }

            return $userId;
        });
    }

    // ========================================================
    // EDITAR
    // ========================================================

    /**
     * Actualizar datos del usuario y perfil
     */
    public function update(string $id, array $data): bool
    {
        return $this->db->transaction(function (Database $db) use ($id, $data) {
            if (isset($data['email'])) {
                $db->update(
                    'sis.Usuarios',
                    ['Email' => strtolower(trim($data['email']))],
                    'IdUsuario = :id',
                    [':id' => $id]
                );
            }

            if (!empty($data['password'])) {
                $config = require BASE_PATH . '/config/app.php';
                $hash = password_hash($data['password'], PASSWORD_BCRYPT, [
                    'cost' => $config['security']['bcrypt_cost'],
                ]);
                $db->update(
                    'sis.Usuarios',
                    ['PasswordHash' => $hash],
                    'IdUsuario = :id',
                    [':id' => $id]
                );
            }

            $profileData = [];
            if (isset($data['nombres']))  $profileData['Nombres']  = trim($data['nombres']);
            if (isset($data['apellidos'])) $profileData['Apellidos'] = trim($data['apellidos']);
            if (array_key_exists('telefono', $data)) $profileData['Telefono'] = !empty($data['telefono']) ? trim($data['telefono']) : null;

            if (!empty($profileData)) {
                $exists = $db->exists('sis.UsuariosPerfiles', 'IdUsuario = :uid', [':uid' => $id]);
                if ($exists) {
                    $db->update('sis.UsuariosPerfiles', $profileData, 'IdUsuario = :uid', [':uid' => $id]);
                } else {
                    $profileData['IdUsuario'] = $id;
                    $db->insert('sis.UsuariosPerfiles', $profileData);
                }
            }

            if (isset($data['roles']) && is_array($data['roles'])) {
                $db->delete('sis.UsuariosRoles', 'IdUsuario = :uid', [':uid' => $id]);

                foreach ($data['roles'] as $rolId) {
                    if (!empty($rolId)) {
                        $db->insert('sis.UsuariosRoles', [
                            'IdUsuario' => $id,
                            'IdRol'     => $rolId,
                        ]);
                    }
                }
            }

            return true;
        });
    }

    /**
     * Restablecer contraseña (asistido por admin): fija una contraseña
     * temporal y marca al usuario para que deba cambiarla en su próximo
     * login. No hay servidor de correo en este despliegue — el admin le
     * comunica la contraseña temporal al usuario por fuera del sistema.
     */
    public function resetPassword(string $id, string $newPassword): int
    {
        $config = require BASE_PATH . '/config/app.php';
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, [
            'cost' => $config['security']['bcrypt_cost'],
        ]);

        return $this->db->update(
            'sis.Usuarios',
            ['PasswordHash' => $hash, 'RequiereCambioPassword' => 1],
            'IdUsuario = :id',
            [':id' => $id]
        );
    }

    // ========================================================
    // BLOQUEAR / DESBLOQUEAR
    // ========================================================

    public function toggleActive(string $id): bool
    {
        $user = $this->db->fetchOne(
            "SELECT Activo FROM sis.Usuarios WHERE IdUsuario = :id",
            [':id' => $id]
        );

        if (!$user) {
            throw new \RuntimeException('Usuario no encontrado.');
        }

        $nuevoEstado = !$user['Activo'];

        $this->db->update(
            'sis.Usuarios',
            ['Activo' => $nuevoEstado ? 1 : 0],
            'IdUsuario = :id',
            [':id' => $id]
        );

        return $nuevoEstado;
    }

    // ========================================================
    // ELIMINAR
    // ========================================================

    public function delete(string $id): int
    {
        return $this->db->delete('sis.Usuarios', 'IdUsuario = :id', [':id' => $id]);
    }

    // ========================================================
    // GESTIÓN DE ROLES
    // ========================================================

    public function syncRoles(string $userId, array $roleIds): void
    {
        $this->db->transaction(function (Database $db) use ($userId, $roleIds) {
            $db->delete('sis.UsuariosRoles', 'IdUsuario = :uid', [':uid' => $userId]);

            foreach ($roleIds as $rolId) {
                $db->insert('sis.UsuariosRoles', [
                    'IdUsuario' => $userId,
                    'IdRol'     => $rolId,
                ]);
            }
        });
    }

    public function addRole(string $userId, string $roleId): void
    {
        $exists = $this->db->exists(
            'sis.UsuariosRoles',
            'IdUsuario = :uid AND IdRol = :rid',
            [':uid' => $userId, ':rid' => $roleId]
        );

        if (!$exists) {
            $this->db->insert('sis.UsuariosRoles', [
                'IdUsuario' => $userId,
                'IdRol'     => $roleId,
            ]);
        }
    }

    public function removeRole(string $userId, string $roleId): void
    {
        $this->db->delete(
            'sis.UsuariosRoles',
            'IdUsuario = :uid AND IdRol = :rid',
            [':uid' => $userId, ':rid' => $roleId]
        );
    }

    // ========================================================
    // VALIDACIONES
    // ========================================================

    public function emailExists(string $email, ?string $excludeId = null): bool
    {
        $sql = "SELECT CASE WHEN EXISTS(SELECT 1 FROM sis.Usuarios WHERE Email = :email";
        $params = [':email' => strtolower(trim($email))];

        if ($excludeId) {
            $sql .= " AND IdUsuario != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ") THEN 1 ELSE 0 END";

        return (bool) $this->db->fetchColumn($sql, $params);
    }
}
