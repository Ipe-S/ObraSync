<?php
/**
 * SGR - Modelo de Módulos/Rutas (SQL Server 2022)
 * 
 * CRUD completo para la tabla sis.ModulosRutas.
 * Incluye operaciones de habilitar/deshabilitar (toggle).
 * CTEs recursivas adaptadas a T-SQL.
 * 
 * Schema: sis.*
 * Nomenclatura: PascalCase, PKs Id+Entidad
 */

namespace App\Models;

use App\Core\Database;

class ModulosModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Obtener todos los módulos en estructura jerárquica plana
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            ";WITH Arbol AS (
                SELECT
                    IdModuloRuta AS id, Nombre AS nombre, Ruta AS ruta, Endpoint AS endpoint,
                    Icono AS icono, Orden AS orden, IdPadre AS padre_id, Habilitado AS habilitado,
                    IdBloque AS bloque_id,
                    FechaCreacion AS creado_en, FechaActualizacion AS actualizado_en,
                    0 AS nivel,
                    CAST(Nombre AS NVARCHAR(MAX)) AS path_nombre
                FROM sis.ModulosRutas
                WHERE IdPadre IS NULL AND Activo = 1

                UNION ALL

                SELECT
                    hijo.IdModuloRuta, hijo.Nombre, hijo.Ruta, hijo.Endpoint, hijo.Icono, hijo.Orden,
                    hijo.IdPadre, hijo.Habilitado, hijo.IdBloque,
                    hijo.FechaCreacion, hijo.FechaActualizacion,
                    padre.nivel + 1,
                    CAST(padre.path_nombre + N' > ' + hijo.Nombre AS NVARCHAR(MAX))
                FROM sis.ModulosRutas hijo
                INNER JOIN Arbol padre ON hijo.IdPadre = padre.id
                WHERE hijo.Activo = 1
            )
            SELECT
                a.*,
                (SELECT COUNT(*) FROM sis.ModulosRutas WHERE IdPadre = a.id AND Activo = 1) AS total_hijos,
                p.Nombre AS padre_nombre,
                b.Nombre AS bloque_nombre
            FROM Arbol a
            LEFT JOIN sis.ModulosRutas p ON p.IdModuloRuta = a.padre_id
            LEFT JOIN sis.BloquesModulos b ON b.IdBloque = a.bloque_id
            ORDER BY a.path_nombre, a.orden"
        );
    }

    /**
     * Obtener módulos raíz para selector de padre
     */
    public function getRootModules(): array
    {
        return $this->db->fetchAll(
            "SELECT IdModuloRuta AS id, Nombre AS nombre, Ruta AS ruta 
             FROM sis.ModulosRutas 
             WHERE IdPadre IS NULL AND Activo = 1
             ORDER BY Orden"
        );
    }

    /**
     * Obtener un módulo por ID
     */
    public function getById(string $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT mr.IdModuloRuta AS id, mr.Nombre AS nombre, mr.Ruta AS ruta,
                    mr.Endpoint AS endpoint, mr.Icono AS icono, mr.Orden AS orden,
                    mr.IdPadre AS padre_id, mr.Habilitado AS habilitado, mr.IdBloque AS bloque_id,
                    mr.FechaCreacion AS creado_en, mr.FechaActualizacion AS actualizado_en,
                    p.Nombre AS padre_nombre, b.Nombre AS bloque_nombre
             FROM sis.ModulosRutas mr
             LEFT JOIN sis.ModulosRutas p ON p.IdModuloRuta = mr.IdPadre
             LEFT JOIN sis.BloquesModulos b ON b.IdBloque = mr.IdBloque
             WHERE mr.IdModuloRuta = :id AND mr.Activo = 1",
            [':id' => $id]
        );
    }

    /**
     * Crear un nuevo módulo/ruta
     */
    public function create(array $data): string
    {
        return $this->db->insert('sis.ModulosRutas', [
            'Nombre'     => $data['nombre'],
            'Ruta'       => $data['ruta'],
            'Endpoint'   => $data['endpoint'] ?? null,
            'Icono'      => $data['icono'] ?? null,
            'Orden'      => $data['orden'] ?? 0,
            'IdPadre'    => $data['padre_id'] ?: null,
            'IdBloque'   => $data['bloque_id'] ?: null,
            'Habilitado' => $data['habilitado'] ?? 1,
        ]);
    }

    /**
     * Actualizar módulo existente
     */
    public function update(string $id, array $data): int
    {
        $updateData = [];

        if (isset($data['nombre']))    $updateData['Nombre']     = $data['nombre'];
        if (isset($data['ruta']))      $updateData['Ruta']       = $data['ruta'];
        if (array_key_exists('endpoint', $data))  $updateData['Endpoint']   = $data['endpoint'];
        if (array_key_exists('icono', $data))     $updateData['Icono']      = $data['icono'];
        if (isset($data['orden']))     $updateData['Orden']      = $data['orden'];
        if (array_key_exists('padre_id', $data))  $updateData['IdPadre']    = $data['padre_id'] ?: null;
        if (array_key_exists('bloque_id', $data)) $updateData['IdBloque']   = $data['bloque_id'] ?: null;
        if (isset($data['habilitado'])) $updateData['Habilitado'] = $data['habilitado'] ? 1 : 0;

        if (empty($updateData)) {
            return 0;
        }

        return $this->db->update('sis.ModulosRutas', $updateData, 'IdModuloRuta = :id', [':id' => $id]);
    }

    /**
     * Toggle: habilitar/deshabilitar un módulo y todos sus descendientes
     */
    public function toggle(string $id, bool $habilitado): int
    {
        $valor = $habilitado ? 1 : 0;

        $affected = $this->db->query(
            ";WITH Descendientes AS (
                SELECT IdModuloRuta FROM sis.ModulosRutas WHERE IdModuloRuta = :id AND Activo = 1
                UNION ALL
                SELECT hijo.IdModuloRuta 
                FROM sis.ModulosRutas hijo
                INNER JOIN Descendientes d ON hijo.IdPadre = d.IdModuloRuta
                WHERE hijo.Activo = 1
            )
            UPDATE sis.ModulosRutas 
            SET Habilitado = :habilitado, FechaActualizacion = SYSDATETIMEOFFSET()
            WHERE IdModuloRuta IN (SELECT IdModuloRuta FROM Descendientes)",
            [':id' => $id, ':habilitado' => $valor]
        );

        return $affected->rowCount();
    }

    /**
     * Eliminar un módulo (borrado lógico)
     */
    public function delete(string $id): int
    {
        return $this->db->update(
            'sis.ModulosRutas',
            ['Activo' => 0],
            'IdModuloRuta = :id',
            [':id' => $id]
        );
    }

    /**
     * Verificar si una ruta ya existe
     */
    public function routeExists(string $ruta, ?string $excludeId = null): bool
    {
        $sql = "SELECT CASE WHEN EXISTS(SELECT 1 FROM sis.ModulosRutas WHERE Ruta = :ruta AND Activo = 1";
        $params = [':ruta' => $ruta];

        if ($excludeId) {
            $sql .= " AND IdModuloRuta != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ") THEN 1 ELSE 0 END";

        return (bool) $this->db->fetchColumn($sql, $params);
    }

    /**
     * Obtener permisos/acciones de un módulo
     */
    public function getModulePermissions(string $moduleId): array
    {
        return $this->db->fetchAll(
            "SELECT pa.IdPermisoAccion AS id, pa.MetodoHttp AS metodo_http, pa.Descripcion AS descripcion,
                    COUNT(rp.IdRolPermiso) AS roles_asignados
             FROM sis.PermisosAcciones pa
             LEFT JOIN sis.RolesPermisos rp ON rp.IdPermisoAccion = pa.IdPermisoAccion AND rp.Activo = 1
             WHERE pa.IdModuloRuta = :modulo_id AND pa.Activo = 1
             GROUP BY pa.IdPermisoAccion, pa.MetodoHttp, pa.Descripcion
             ORDER BY pa.MetodoHttp",
            [':modulo_id' => $moduleId]
        );
    }
}
