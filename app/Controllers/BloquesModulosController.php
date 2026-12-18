<?php
/**
 * SGR - Controlador de Bloques de Módulos (secciones del menú lateral)
 *
 * Sub-recurso de "Gestor de Módulos": no tiene entrada propia en
 * sis.ModulosRutas ni menú lateral propio, se administra desde la misma
 * pantalla. Hereda el RBAC de /admin/modulos por la regla de prefijo de
 * RBACMiddleware (cualquier rol con permiso GET/POST/PUT/PATCH sobre
 * /admin/modulos lo tiene también sobre /admin/modulos/bloques).
 *
 * Endpoints:
 * - GET    /api/admin/modulos/bloques  → Listar bloques
 * - POST   /api/admin/modulos/bloques  → Crear bloque
 * - PUT    /api/admin/modulos/bloques  → Actualizar bloque
 * - PATCH  /api/admin/modulos/bloques  → Activar/desactivar bloque
 */

namespace App\Controllers;

use App\Models\BloquesModulosModel;
use App\Core\Audit;

class BloquesModulosController extends BaseController
{
    private BloquesModulosModel $model;

    public function __construct(\App\Core\Request $request, \App\Core\Response $response)
    {
        parent::__construct($request, $response);
        $this->model = new BloquesModulosModel();
    }

    /**
     * GET /api/admin/modulos/bloques
     */
    public function index(): void
    {
        $bloques = $this->model->getAll();
        $this->response->success(['bloques' => $bloques]);
    }

    /**
     * POST /api/admin/modulos/bloques
     */
    public function store(): void
    {
        $data = $this->validateRequired(['nombre']);
        if ($data === null) return;

        $data['nombre'] = $this->sanitize($data['nombre']);

        if ($data['nombre'] === '') {
            $this->response->error('El nombre del bloque no puede estar vacío.', 422);
            return;
        }

        if ($this->model->nombreExists($data['nombre'])) {
            $this->response->error("Ya existe un bloque llamado '{$data['nombre']}'.", 409);
            return;
        }

        try {
            $id = $this->model->create($data);
            $bloque = $this->model->getById($id);

            Audit::log('BLOQUE_CREADO', 'BloqueModulo', $id, ['nombre' => $data['nombre']]);

            $this->response->success(
                ['bloque' => $bloque],
                'Bloque creado correctamente.',
                201
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al crear el bloque.');
        }
    }

    /**
     * PUT /api/admin/modulos/bloques
     */
    public function update(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de bloque inválido.', 422);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Bloque no encontrado.');
            return;
        }

        if (isset($data['nombre'])) {
            $data['nombre'] = $this->sanitize($data['nombre']);

            if ($data['nombre'] === '') {
                $this->response->error('El nombre del bloque no puede estar vacío.', 422);
                return;
            }

            if ($this->model->nombreExists($data['nombre'], $id)) {
                $this->response->error("Ya existe un bloque llamado '{$data['nombre']}'.", 409);
                return;
            }
        }

        try {
            $this->model->update($id, $data);
            $bloque = $this->model->getById($id);

            Audit::log('BLOQUE_ACTUALIZADO', 'BloqueModulo', $id, ['campos' => array_keys($data)]);

            $this->response->success(
                ['bloque' => $bloque],
                'Bloque actualizado correctamente.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al actualizar el bloque.');
        }
    }

    /**
     * PATCH /api/admin/modulos/bloques
     * Activar/desactivar un bloque. Al desactivarlo, los módulos que
     * tenía asignados quedan sin bloque.
     */
    public function toggle(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de bloque inválido.', 422);
            return;
        }

        $bloque = $this->model->getById($id);
        if (!$bloque) {
            $this->response->notFound('Bloque no encontrado.');
            return;
        }

        $nuevoEstado = !$bloque['activo'];

        try {
            $this->model->toggle($id, $nuevoEstado);

            $estado = $nuevoEstado ? 'activado' : 'desactivado';
            Audit::log($nuevoEstado ? 'BLOQUE_ACTIVADO' : 'BLOQUE_DESACTIVADO', 'BloqueModulo', $id, ['nombre' => $bloque['nombre']]);
            $this->response->success(
                ['id' => $id, 'activo' => $nuevoEstado],
                "Bloque '{$bloque['nombre']}' {$estado}."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al cambiar estado del bloque.');
        }
    }
}
