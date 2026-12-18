<?php
/**
 * SGR - Controlador de Gestión de Usuarios
 * 
 * Endpoints:
 * - GET    /api/admin/usuarios        → Listar usuarios con roles
 * - POST   /api/admin/usuarios        → Crear nuevo usuario
 * - PUT    /api/admin/usuarios        → Actualizar usuario
 * - PATCH  /api/admin/usuarios        → Toggle bloquear/desbloquear
 * - DELETE /api/admin/usuarios        → Eliminar usuario
 * - POST   /api/admin/usuarios/roles  → Sincronizar roles de un usuario
 */

namespace App\Controllers;

use App\Models\UsuariosModel;
use App\Core\Audit;

class UsuariosController extends BaseController
{
    private UsuariosModel $model;

    public function __construct(\App\Core\Request $request, \App\Core\Response $response)
    {
        parent::__construct($request, $response);
        $this->model = new UsuariosModel();
    }

    /**
     * GET /api/admin/usuarios
     * Listar todos los usuarios con sus perfiles y roles
     */
    public function index(): void
    {
        $usuarios = $this->model->getAll();
        $roles    = $this->model->getAllRoles();

        $this->response->success([
            'usuarios' => $usuarios,
            'roles'    => $roles,
        ]);
    }

    /**
     * POST /api/admin/usuarios
     * Crear un nuevo usuario
     */
    public function store(): void
    {
        $data = $this->validateRequired(['email', 'password', 'nombres', 'apellidos']);
        if ($data === null) return;

        // Sanitizar
        $data['email']    = strtolower(trim($data['email']));
        $data['nombres']  = $this->sanitize($data['nombres']);
        $data['apellidos'] = $this->sanitize($data['apellidos']);

        // Validar email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->response->error('Formato de email inválido.', 422);
            return;
        }

        // Verificar unicidad de email
        if ($this->model->emailExists($data['email'])) {
            $this->response->error("El email '{$data['email']}' ya está registrado.", 409);
            return;
        }

        // Validar password mínimo
        if (strlen($data['password']) < 6) {
            $this->response->error('La contraseña debe tener al menos 6 caracteres.', 422);
            return;
        }

        // Validar roles si vienen
        if (!empty($data['roles']) && is_array($data['roles'])) {
            foreach ($data['roles'] as $rolId) {
                if (!$this->isValidUuid($rolId)) {
                    $this->response->error('ID de rol inválido.', 422);
                    return;
                }
            }
        }

        try {
            $id = $this->model->create($data);
            $usuario = $this->model->getById($id);

            Audit::log('USUARIO_CREADO', 'Usuario', $id, ['email' => $data['email']]);

            $this->response->success(
                ['usuario' => $usuario],
                'Usuario creado correctamente.',
                201
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al crear el usuario.');
        }
    }

    /**
     * PUT /api/admin/usuarios
     * Actualizar datos de un usuario existente
     */
    public function update(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de usuario inválido.', 422);
            return;
        }

        // Verificar que existe
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Usuario no encontrado.');
            return;
        }

        // Validar email si cambió
        if (isset($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $this->response->error('Formato de email inválido.', 422);
                return;
            }
            if ($this->model->emailExists($data['email'], $id)) {
                $this->response->error("El email '{$data['email']}' ya está registrado.", 409);
                return;
            }
        }

        // Validar password si viene
        if (!empty($data['password']) && strlen($data['password']) < 6) {
            $this->response->error('La contraseña debe tener al menos 6 caracteres.', 422);
            return;
        }

        // Sanitizar campos de texto
        if (isset($data['nombres']))  $data['nombres']  = $this->sanitize($data['nombres']);
        if (isset($data['apellidos'])) $data['apellidos'] = $this->sanitize($data['apellidos']);

        try {
            $this->model->update($id, $data);
            $usuario = $this->model->getById($id);

            Audit::log('USUARIO_ACTUALIZADO', 'Usuario', $id, ['campos' => array_keys($data)]);

            $this->response->success(
                ['usuario' => $usuario],
                'Usuario actualizado correctamente.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al actualizar el usuario.');
        }
    }

    /**
     * PATCH /api/admin/usuarios
     * Toggle bloquear/desbloquear usuario
     */
    public function toggle(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de usuario inválido.', 422);
            return;
        }

        // No permitir bloquearse a sí mismo
        if ($id === $this->getUserId()) {
            $this->response->error('No puede bloquear su propia cuenta.', 403);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Usuario no encontrado.');
            return;
        }

        try {
            $nuevoEstado = $this->model->toggleActive($id);

            $estado = $nuevoEstado ? 'desbloqueado' : 'bloqueado';
            Audit::log($nuevoEstado ? 'USUARIO_DESBLOQUEADO' : 'USUARIO_BLOQUEADO', 'Usuario', $id);
            $this->response->success(
                [
                    'id'     => $id,
                    'activo' => $nuevoEstado,
                ],
                "Usuario '{$existing['nombres']} {$existing['apellidos']}' {$estado}."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al cambiar estado del usuario.');
        }
    }

    /**
     * DELETE /api/admin/usuarios
     * Eliminar un usuario
     */
    public function destroy(): void
    {
        $data = $this->request->getBody();
        $id   = $data['id'] ?? $this->request->getQuery('id');

        if (empty($id) || !$this->isValidUuid($id)) {
            $this->response->error('ID de usuario requerido y válido.', 422);
            return;
        }

        // No permitir eliminarse a sí mismo
        if ($id === $this->getUserId()) {
            $this->response->error('No puede eliminar su propia cuenta.', 403);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Usuario no encontrado.');
            return;
        }

        try {
            $this->model->delete($id);

            Audit::log('USUARIO_ELIMINADO', 'Usuario', $id, ['email' => $existing['email'] ?? null]);

            $this->response->success(
                ['id' => $id],
                "Usuario '{$existing['nombres']} {$existing['apellidos']}' eliminado."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al eliminar el usuario.');
        }
    }

    /**
     * POST /api/admin/usuarios/roles
     * Sincronizar roles de un usuario (reemplaza todos los roles)
     */
    public function syncRoles(): void
    {
        $data = $this->validateRequired(['id', 'roles']);
        if ($data === null) return;

        $id    = $data['id'];
        $roles = $data['roles'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de usuario inválido.', 422);
            return;
        }

        if (!is_array($roles)) {
            $this->response->error('El campo roles debe ser un array.', 422);
            return;
        }

        // Validar cada rol ID
        foreach ($roles as $rolId) {
            if (!$this->isValidUuid($rolId)) {
                $this->response->error("ID de rol inválido: {$rolId}", 422);
                return;
            }
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Usuario no encontrado.');
            return;
        }

        try {
            $this->model->syncRoles($id, $roles);
            $usuario = $this->model->getById($id);

            Audit::log('USUARIO_ROLES_SINCRONIZADOS', 'Usuario', $id, ['roles' => $roles]);

            $this->response->success(
                ['usuario' => $usuario],
                'Roles actualizados correctamente.'
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al sincronizar roles.');
        }
    }

    /**
     * POST /api/admin/usuarios/reset-password
     * Restablecer contraseña asistido por admin: no hay servidor de
     * correo en este despliegue, así que en vez de mandar un link se
     * genera una contraseña temporal que el admin le comunica al usuario
     * por fuera del sistema. El usuario deberá cambiarla en su próximo
     * login (RequiereCambioPassword, ver AuthController::cambiarPassword).
     */
    public function resetPassword(): void
    {
        $data = $this->validateRequired(['id']);
        if ($data === null) return;

        $id = $data['id'];

        if (!$this->isValidUuid($id)) {
            $this->response->error('ID de usuario inválido.', 422);
            return;
        }

        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->response->notFound('Usuario no encontrado.');
            return;
        }

        $tempPassword = $this->generarPasswordTemporal();

        try {
            $this->model->resetPassword($id, $tempPassword);

            // No se guarda la contraseña en texto plano en ningún lado
            // (tampoco en el detalle de auditoría) — solo se devuelve una
            // vez en esta respuesta para que el admin la copie y se la
            // pase al usuario.
            Audit::log('USUARIO_PASSWORD_RESETEADO', 'Usuario', $id, ['email' => $existing['email'] ?? null]);

            $this->response->success(
                ['passwordTemporal' => $tempPassword],
                "Contraseña temporal generada para '{$existing['nombres']} {$existing['apellidos']}'."
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $this->response->internalError('Error al restablecer la contraseña.');
        }
    }

    /**
     * Generar una contraseña temporal legible (sin caracteres ambiguos
     * tipo 0/O, 1/l/I) para que el admin la transcriba sin errores.
     */
    private function generarPasswordTemporal(): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
        $max = strlen($chars) - 1;
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $chars[random_int(0, $max)];
        }
        return $password;
    }
}
