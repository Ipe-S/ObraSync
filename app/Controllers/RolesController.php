<?php
/**
 * SGR - Controlador de Gestión de Roles
 * 
 * Endpoints:
 * - GET    /api/admin/roles              → Listar roles
 * - POST   /api/admin/roles              → Crear rol
 * - PUT    /api/admin/roles              → Actualizar rol
 * - PATCH  /api/admin/roles              → Toggle activo/inactivo
 * - DELETE /api/admin/roles              → Eliminar rol
 * - GET    /api/admin/roles/permisos     → Obtener matriz de permisos de un rol
 * - POST   /api/admin/roles/permisos     → Sincronizar permisos de un rol
 * - POST   /api/admin/roles/toggle-permiso → Toggle un permiso individual
 * - GET    /api/admin/roles/usuarios     → Obtener usuarios de un rol
 * - POST   /api/admin/roles/usuarios     → Asignar usuario a rol
 * - DELETE /api/admin/roles/usuarios     → Remover usuario de rol
 */

namespace App\Controllers;

use App\Models\RolesModel;
use App\Core\Audit;

class RolesController extends BaseController
{
    private RolesModel $model;

    public function __construct(\App\Core\Request $request, \App\Core\Response $response)
    {
        parent::__construct($request, $response);
        $this->model = new RolesModel();
    }

    // ========================================================
    // CRUD DE ROLES
    // ========================================================

    /**
     * GET /api/admin/roles
     * Listar todos los roles con estadísticas
     */
    public function index(): void
    {
        $roles = $this->model->getAll();

        $this->response->success([
            'roles' => $roles,
        ]);
    }

    /**
     * POST /api/admin/roles
     * Crear un nuevo rol
     */
    public function store(): void
    {
        $data = $this->validateRequired(['nombre']);
        if ($data === null) return;

        $data['nombre'] = $this->sanitize($data['nombre']);

        // Validar unicidad
        if ($this->model->nameExists($data['nombre'])) {
            $this->response->error("El rol '{$data['nombre']}' ya existe.", 409);
            return;
        }

        try {
            $id = $this->model->create($data);
            $rol = $this->model->getById($id);

            Audit::log('ROL_CREADO', 'Rol', $id, ['nombre' => $data['nombre']]);

            $this->response->success(
                ['rol' => $rol],
                'Rol creado correctamente.',
                201
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al crear el rol.');
        }
    }

    /**
     * PUT /api/admin/roles
     * Actualizar un rol existente
     */
    public function update(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de rol inválido.', 422);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        // Validar unicidad del nombre si cambió
        if (isset($data['nombre'])) {
            $data['nombre'] = $this->sanitize($data['nombre']);
            if ($this->model->nameExists($data['nombre'], $id)) {
                $this->response->error("El rol '{$data['nombre']}' ya existe.", 409);
                return;
            }
        }

        try {
            $this->model->update($id, $data);
            $rol = $this->model->getById($id);

            Audit::log('ROL_ACTUALIZADO', 'Rol', $id, ['campos' => array_keys($data)]);

            $this->response->success(
                ['rol' => $rol],
                'Rol actualizado correctamente.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al actualizar el rol.');
        }
    }

    /**
     * PATCH /api/admin/roles
     * Toggle activo/inactivo
     */
    public function toggle(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de rol inválido.', 422);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        try {
            $nuevoEstado = $this->model->toggleActive($id);

            $estado = $nuevoEstado ? 'activado' : 'desactivado';
            Audit::log($nuevoEstado ? 'ROL_ACTIVADO' : 'ROL_DESACTIVADO', 'Rol', $id, ['nombre' => $existing['nombre']]);
            $this->response->success(
                ['id' => $id, 'activo' => $nuevoEstado],
                "Rol '{$existing['nombre']}' {$estado}."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al cambiar estado del rol.');
        }
    }

    /**
     * DELETE /api/admin/roles
     * Eliminar un rol
     */
    public function destroy(): void
    {
        $data = $this->request->getBody();
        $id   = $data['id'] ?? $this->request->getQuery('id');

        if (empty($id) || !$this->isValidUuid($id)) {
            $this->response->error('ID de rol requerido y válido.', 422);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        // Advertencia si tiene usuarios asignados
        if ((int)$existing['total_usuarios'] > 0) {
            // Permitir eliminar pero informar
        }

        try {
            $this->model->delete($id);

            Audit::log('ROL_ELIMINADO', 'Rol', $id, ['nombre' => $existing['nombre']]);

            $this->response->success(
                ['id' => $id],
                "Rol '{$existing['nombre']}' eliminado."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al eliminar el rol.');
        }
    }

    // ========================================================
    // MATRIZ DE PERMISOS
    // ========================================================

    /**
     * GET /api/admin/roles/permisos?id=UUID
     * Obtener la matriz de permisos para un rol
     */
    public function getPermissions(): void
    {
        $roleId = $this->request->getQuery('id');

        if (empty($roleId) || !$this->isValidUuid($roleId)) {
            $this->response->error('ID de rol requerido.', 422);
            return;
        }

        $existing = $this->model->getById($roleId);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        $matrix = $this->model->getPermissionsMatrix($roleId);

        $this->response->success([
            'rol'    => $existing,
            'matrix' => $matrix,
        ]);
    }

    /**
     * POST /api/admin/roles/permisos
     * Sincronizar permisos completos de un rol
     */
    public function syncPermissions(): void
    {
        $data = $this->validateRequired(['id', 'permisos']);
        if ($data === null) return;

        $roleId  = $data['id'];
        $permisos = $data['permisos'];

        if (!$this->isValidUuid($roleId)) {
            $this->response->error('ID de rol inválido.', 422);
            return;
        }

        if (!is_array($permisos)) {
            $this->response->error('El campo permisos debe ser un array.', 422);
            return;
        }

        // Validar cada permiso ID
        foreach ($permisos as $pid) {
            if (!$this->isValidUuid($pid)) {
                $this->response->error("ID de permiso inválido: {$pid}", 422);
                return;
            }
        }

        $existing = $this->model->getById($roleId);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        try {
            $this->model->syncPermissions($roleId, $permisos);

            $matrix = $this->model->getPermissionsMatrix($roleId);

            Audit::log('ROL_PERMISOS_SINCRONIZADOS', 'Rol', $roleId, ['nombre' => $existing['nombre'], 'total_permisos' => count($permisos)]);

            $this->response->success(
                ['matrix' => $matrix],
                'Permisos actualizados correctamente. Total: ' . count($permisos) . ' permisos asignados.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al sincronizar permisos.');
        }
    }

    /**
     * POST /api/admin/roles/toggle-permiso
     * Toggle un permiso individual (asignar/revocar)
     */
    public function togglePermission(): void
    {
        $data = $this->validateRequired(['rol_id', 'permiso_id']);
        if ($data === null) return;

        $roleId    = $data['rol_id'];
        $permisoId = $data['permiso_id'];

        if (!$this->isValidUuid($roleId) || !$this->isValidUuid($permisoId)) {
            $this->response->error('IDs inválidos.', 422);
            return;
        }

        try {
            $asignado = $this->model->togglePermission($roleId, $permisoId);

            $accion = $asignado ? 'asignado' : 'revocado';
            Audit::log('ROL_PERMISO_' . strtoupper($accion), 'Rol', $roleId, ['permiso_id' => $permisoId]);
            $this->response->success(
                ['asignado' => $asignado],
                "Permiso {$accion}."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al cambiar permiso.');
        }
    }

    // ========================================================
    // USUARIOS ASIGNADOS
    // ========================================================

    /**
     * GET /api/admin/roles/usuarios?id=UUID
     * Obtener usuarios asignados y disponibles para un rol
     */
    public function getUsers(): void
    {
        $roleId = $this->request->getQuery('id');

        if (empty($roleId) || !$this->isValidUuid($roleId)) {
            $this->response->error('ID de rol requerido.', 422);
            return;
        }

        $existing = $this->model->getById($roleId);
        if (!$existing) {
            $this->response->notFound('Rol no encontrado.');
            return;
        }

        $asignados   = $this->model->getRoleUsers($roleId);
        $disponibles = $this->model->getAvailableUsers($roleId);

        $this->response->success([
            'rol'         => $existing,
            'asignados'   => $asignados,
            'disponibles' => $disponibles,
        ]);
    }

    /**
     * POST /api/admin/roles/usuarios
     * Asignar un usuario a un rol
     */
    public function assignUser(): void
    {
        $data = $this->validateRequired(['rol_id', 'usuario_id']);
        if ($data === null) return;

        $roleId = $data['rol_id'];
        $userId = $data['usuario_id'];

        if (!$this->isValidUuid($roleId) || !$this->isValidUuid($userId)) {
            $this->response->error('IDs inválidos.', 422);
            return;
        }

        try {
            $this->model->assignUser($roleId, $userId);

            Audit::log('ROL_USUARIO_ASIGNADO', 'Rol', $roleId, ['usuario_id' => $userId]);

            $this->response->success(null, 'Usuario asignado al rol correctamente.');
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al asignar usuario.');
        }
    }

    /**
     * DELETE /api/admin/roles/usuarios
     * Remover un usuario de un rol
     */
    public function removeUser(): void
    {
        $data = $this->request->getBody();
        $roleId = $data['rol_id'] ?? null;
        $userId = $data['usuario_id'] ?? null;

        if (empty($roleId) || empty($userId)) {
            $this->response->error('rol_id y usuario_id son requeridos.', 422);
            return;
        }

        if (!$this->isValidUuid($roleId) || !$this->isValidUuid($userId)) {
            $this->response->error('IDs inválidos.', 422);
            return;
        }

        try {
            $this->model->removeUser($roleId, $userId);

            Audit::log('ROL_USUARIO_REMOVIDO', 'Rol', $roleId, ['usuario_id' => $userId]);

            $this->response->success(null, 'Usuario removido del rol correctamente.');
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al remover usuario del rol.');
        }
    }
}
