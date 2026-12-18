<?php
/**
 * SGR - Modelo de Bloques de Módulos (SQL Server 2022)
 *
 * CRUD completo para la tabla sis.BloquesModulos. Un bloque agrupa
 * módulos raíz de sis.ModulosRutas en una sección visual del menú
 * lateral (ej. "SGR Interno", "Sistema Escritorio"), útil cuando esos
 * módulos gestionan procesos contra distintos orígenes de base de datos.
 *
 * Schema: sis.*
 * Nomenclatura: PascalCase, PKs Id+Entidad
 */

namespace App\Models;

use App\Core\Database;

class BloquesModulosModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Listar todos los bloques activos, con cantidad de módulos asignados
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT b.IdBloque AS id, b.Nombre AS nombre, b.Orden AS orden, b.Activo AS activo,
                    b.FechaCreacion AS creado_en, b.FechaActualizacion AS actualizado_en,
                    (SELECT COUNT(*) FROM sis.ModulosRutas m WHERE m.IdBloque = b.IdBloque AND m.Activo = 1) AS total_modulos
             FROM sis.BloquesModulos b
             ORDER BY b.Orden, b.Nombre"
        );
    }

    /**
     * Obtener un bloque por ID
     */
    public function getById(string $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT IdBloque AS id, Nombre AS nombre, Orden AS orden, Activo AS activo,
                    FechaCreacion AS creado_en, FechaActualizacion AS actualizado_en
             FROM sis.BloquesModulos
             WHERE IdBloque = :id",
            [':id' => $id]
        );
    }

    /**
     * Crear un nuevo bloque
     */
    public function create(array $data): string
    {
        return $this->db->insert('sis.BloquesModulos', [
            'Nombre' => $data['nombre'],
            'Orden'  => $data['orden'] ?? 0,
            'Activo' => $data['activo'] ?? 1,
        ]);
    }

    /**
     * Actualizar un bloque existente
     */
    public function update(string $id, array $data): int
    {
        $updateData = [];

        if (isset($data['nombre'])) $updateData['Nombre'] = $data['nombre'];
        if (isset($data['orden']))  $updateData['Orden']  = $data['orden'];

        if (empty($updateData)) {
            return 0;
        }

        return $this->db->update('sis.BloquesModulos', $updateData, 'IdBloque = :id', [':id' => $id]);
    }

    /**
     * Activar/desactivar un bloque. Al desactivarlo, los módulos que
     * tenía asignados quedan sin bloque (vuelven a mostrarse sueltos
     * en el menú, sin separador de sección) en vez de referenciar un
     * bloque inactivo.
     */
    public function toggle(string $id, bool $activo): int
    {
        $affected = $this->db->update(
            'sis.BloquesModulos',
            ['Activo' => $activo ? 1 : 0],
            'IdBloque = :id',
            [':id' => $id]
        );

        if (!$activo) {
            $this->db->update(
                'sis.ModulosRutas',
                ['IdBloque' => null],
                'IdBloque = :id',
                [':id' => $id]
            );
        }

        return $affected;
    }

    /**
     * Verificar si ya existe un bloque con ese nombre
     */
    public function nombreExists(string $nombre, ?string $excludeId = null): bool
    {
        $sql = "SELECT CASE WHEN EXISTS(SELECT 1 FROM sis.BloquesModulos WHERE Nombre = :nombre";
        $params = [':nombre' => $nombre];

        if ($excludeId) {
            $sql .= " AND IdBloque != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ") THEN 1 ELSE 0 END";

        return (bool) $this->db->fetchColumn($sql, $params);
    }
}
