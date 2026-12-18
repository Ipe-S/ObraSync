<?php
/**
 * SGR Base - Dashboard Controller
 * Endpoint: GET /api/dashboard
 *
 * Resumen del propio sistema (usuarios, roles, módulos y actividad reciente
 * de auditoría). Los módulos de negocio que se agreguen más adelante pueden
 * añadir sus propios indicadores aquí.
 */

namespace App\Controllers;

use App\Core\Database;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $db = Database::getInstance();

        $totalUsuariosActivos = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM sis.Usuarios WHERE Activo = 1"
        );

        $totalRoles = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM sis.Roles WHERE Activo = 1"
        );

        $totalModulos = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM sis.ModulosRutas WHERE Activo = 1 AND Habilitado = 1"
        );

        $eventosHoy = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM sis.Auditoria
             WHERE FechaCreacion >= CAST(CAST(SYSDATETIMEOFFSET() AS DATE) AS DATETIMEOFFSET)"
        );

        $ultimosEventos = $db->fetchAll(
            "SELECT TOP 8 IdAuditoria, Email, Accion, Entidad, IpCliente, FechaCreacion
             FROM sis.Auditoria ORDER BY FechaCreacion DESC, IdAuditoria DESC"
        );

        $this->response->success([
            'totalUsuariosActivos' => $totalUsuariosActivos,
            'totalRoles'           => $totalRoles,
            'totalModulos'         => $totalModulos,
            'eventosHoy'           => $eventosHoy,
            'ultimosEventos'       => $ultimosEventos,
        ], 'Dashboard cargado.');
    }
}
