<?php
/**
 * SGR - Modelo de Auditoría (sis.Auditoria)
 *
 * Solo lectura: quien escribe en sis.Auditoria es App\Core\Audit,
 * invocado desde los controllers de autenticación y administración.
 * Ver database/migrations/014_auditoria.sql.
 */

namespace App\Models;

use App\Core\Database;

class AuditoriaModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Listar registros de auditoría, más recientes primero, con filtros
     * opcionales y paginación.
     */
    public function listar(array $filtros = [], int $limite = 50, int $offset = 0): array
    {
        $where = [];
        $params = [];

        if (!empty($filtros['accion'])) {
            $where[] = 'Accion = :accion';
            $params[':accion'] = $filtros['accion'];
        }
        if (!empty($filtros['email'])) {
            $where[] = 'Email LIKE :email';
            $params[':email'] = '%' . $filtros['email'] . '%';
        }
        if (!empty($filtros['desde'])) {
            $where[] = 'FechaCreacion >= :desde';
            $params[':desde'] = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $where[] = 'FechaCreacion <= :hasta';
            $params[':hasta'] = $filtros['hasta'];
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM sis.Auditoria {$whereSql}", $params);

        // Igual convención que ReportesModel::ejecutar(): OFFSET/FETCH con
        // enteros ya validados por PHP, interpolados directo (no bind), para
        // evitar problemas conocidos de pdo_sqlsrv con parámetros ahí.
        $limite = max(1, min($limite, 200));
        $offset = max(0, $offset);

        $filas = $this->db->fetchAll(
            "SELECT IdAuditoria AS id, IdUsuario AS id_usuario, Email AS email, Accion AS accion,
                    Entidad AS entidad, IdEntidad AS id_entidad, Detalle AS detalle, IpCliente AS ip,
                    FechaCreacion AS fecha
             FROM sis.Auditoria
             {$whereSql}
             ORDER BY FechaCreacion DESC
             OFFSET {$offset} ROWS FETCH NEXT {$limite} ROWS ONLY",
            $params
        );

        return ['total' => $total, 'filas' => $filas];
    }

    /**
     * Códigos de acción distintos ya registrados (para el filtro del frontend)
     */
    public function getAcciones(): array
    {
        return array_column(
            $this->db->fetchAll("SELECT DISTINCT Accion FROM sis.Auditoria ORDER BY Accion"),
            'Accion'
        );
    }
}
