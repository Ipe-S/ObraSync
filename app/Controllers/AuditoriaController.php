<?php
/**
 * SGR - Controlador de Auditoría (solo lectura)
 *
 * Endpoints:
 * - GET /api/auditoria           → listar registros (filtros + paginación)
 * - GET /api/auditoria/acciones  → códigos de acción distintos ya registrados
 */

namespace App\Controllers;

use App\Models\AuditoriaModel;

class AuditoriaController extends BaseController
{
    private AuditoriaModel $model;

    public function __construct(\App\Core\Request $request, \App\Core\Response $response)
    {
        parent::__construct($request, $response);
        $this->model = new AuditoriaModel();
    }

    /**
     * GET /api/auditoria
     * Query: accion?, email?, desde?, hasta?, limite?, offset?
     */
    public function index(): void
    {
        $filtros = [
            'accion' => $this->request->getQuery('accion'),
            'email'  => $this->request->getQuery('email'),
            'desde'  => $this->request->getQuery('desde'),
            'hasta'  => $this->request->getQuery('hasta'),
        ];

        $limite = (int) ($this->request->getQuery('limite') ?? 50);
        $offset = (int) ($this->request->getQuery('offset') ?? 0);

        $resultado = $this->model->listar($filtros, $limite, $offset);

        $this->response->success($resultado);
    }

    /**
     * GET /api/auditoria/acciones
     */
    public function acciones(): void
    {
        $this->response->success(['acciones' => $this->model->getAcciones()]);
    }
}
