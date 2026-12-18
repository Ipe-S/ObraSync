<?php
/**
 * SGR - Controlador del Gestor de Módulos (Switchboard)
 * 
 * Endpoints:
 * - GET    /api/admin/modulos  → Listar todos los módulos (árbol)
 * - POST   /api/admin/modulos  → Crear nuevo módulo
 * - PUT    /api/admin/modulos  → Actualizar módulo
 * - PATCH  /api/admin/modulos  → Toggle habilitar/deshabilitar
 * - DELETE /api/admin/modulos  → Eliminar módulo
 */

namespace App\Controllers;

use App\Models\ModulosModel;
use App\Core\Audit;

class ModulosController extends BaseController
{
    private ModulosModel $model;

    public function __construct(\App\Core\Request $request, \App\Core\Response $response)
    {
        parent::__construct($request, $response);
        $this->model = new ModulosModel();
    }

    /**
     * GET /api/admin/modulos
     * Listar todos los módulos con jerarquía
     */
    public function index(): void
    {
        $modulos = $this->model->getAll();
        $padres  = $this->model->getRootModules();

        $this->response->success([
            'modulos' => $modulos,
            'padres'  => $padres,
        ]);
    }

    /**
     * POST /api/admin/modulos
     * Crear un nuevo módulo/ruta
     */
    public function store(): void
    {
        $data = $this->validateRequired(['nombre', 'ruta']);
        if ($data === null) return;

        // Sanitizar
        $data['nombre'] = $this->sanitize($data['nombre']);
        $data['ruta']   = trim($data['ruta']);

        // Validar formato de ruta
        if (!$this->isValidRoute($data['ruta'])) {
            $this->response->error('Formato de ruta inválido. Use /segmento/segmento.', 422);
            return;
        }

        // Verificar unicidad de ruta
        if ($this->model->routeExists($data['ruta'])) {
            $this->response->error("La ruta '{$data['ruta']}' ya existe.", 409);
            return;
        }

        // Validar padre_id si viene
        if (!empty($data['padre_id']) && !$this->isValidUuid($data['padre_id'])) {
            $this->response->error('ID de módulo padre inválido.', 422);
            return;
        }

        try {
            $id = $this->model->create($data);

            $modulo = $this->model->getById($id);

            Audit::log('MODULO_CREADO', 'ModuloRuta', $id, ['nombre' => $data['nombre'], 'ruta' => $data['ruta']]);

            $this->response->success(
                ['modulo' => $modulo],
                'Módulo creado correctamente.',
                201
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al crear el módulo.');
        }
    }

    /**
     * PUT /api/admin/modulos
     * Actualizar un módulo existente
     */
    public function update(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de módulo inválido.', 422);
            return;
        }

        // Verificar que existe
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Módulo no encontrado.');
            return;
        }

        // Validar ruta si se está cambiando
        if (isset($data['ruta']) && $data['ruta'] !== $existing['ruta']) {
            if (!$this->isValidRoute($data['ruta'])) {
                $this->response->error('Formato de ruta inválido.', 422);
                return;
            }
            if ($this->model->routeExists($data['ruta'], $id)) {
                $this->response->error("La ruta '{$data['ruta']}' ya existe.", 409);
                return;
            }
        }

        // Sanitizar nombre si viene
        if (isset($data['nombre'])) {
            $data['nombre'] = $this->sanitize($data['nombre']);
        }

        // Prevenir que un módulo sea su propio padre
        if (isset($data['padre_id']) && $data['padre_id'] === $id) {
            $this->response->error('Un módulo no puede ser su propio padre.', 422);
            return;
        }

        try {
            $this->model->update($id, $data);
            $modulo = $this->model->getById($id);

            Audit::log('MODULO_ACTUALIZADO', 'ModuloRuta', $id, ['campos' => array_keys($data)]);

            $this->response->success(
                ['modulo' => $modulo],
                'Módulo actualizado correctamente.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al actualizar el módulo.');
        }
    }

    /**
     * PATCH /api/admin/modulos
     * Toggle habilitar/deshabilitar módulo y sus hijos
     */
    public function toggle(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de módulo inválido.', 422);
            return;
        }

        $modulo = $this->model->getById($id);
        if (!$modulo) {
            $this->response->notFound('Módulo no encontrado.');
            return;
        }

        // Invertir estado actual
        $nuevoEstado = !$modulo['habilitado'];

        try {
            $affected = $this->model->toggle($id, $nuevoEstado);

            $estado = $nuevoEstado ? 'habilitado' : 'deshabilitado';
            Audit::log($nuevoEstado ? 'MODULO_HABILITADO' : 'MODULO_DESHABILITADO', 'ModuloRuta', $id, ['nombre' => $modulo['nombre'], 'afectados' => $affected]);
            $this->response->success(
                [
                    'id'         => $id,
                    'habilitado' => $nuevoEstado,
                    'afectados'  => $affected,
                ],
                "Módulo '{$modulo['nombre']}' {$estado}. {$affected} módulo(s) afectado(s)."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al cambiar estado del módulo.');
        }
    }

    /**
     * DELETE /api/admin/modulos
     * Eliminar un módulo (CASCADE elimina hijos)
     */
    public function destroy(): void
    {
        $data = $this->request->getBody();
        $id   = $data['id'] ?? $this->request->getQuery('id');

        if (empty($id) || !$this->isValidUuid($id)) {
            $this->response->error('ID de módulo requerido y válido.', 422);
            return;
        }

        $modulo = $this->model->getById($id);
        if (!$modulo) {
            $this->response->notFound('Módulo no encontrado.');
            return;
        }

        try {
            $this->model->delete($id);

            Audit::log('MODULO_ELIMINADO', 'ModuloRuta', $id, ['nombre' => $modulo['nombre']]);

            $this->response->success(
                ['id' => $id],
                "Módulo '{$modulo['nombre']}' eliminado correctamente."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al eliminar el módulo.');
        }
    }

    /**
     * Validar formato de ruta (debe empezar con / y solo alfanuméricos, guiones y /)
     */
    private function isValidRoute(string $ruta): bool
    {
        return (bool) preg_match('/^\/[a-z0-9\-\/]+$/', $ruta);
    }
}
