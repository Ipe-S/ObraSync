# Spec: Gestión de Usuarios

**Slug:** `admin-usuarios` · **Ruta:** `/admin/usuarios` (`/api/admin/usuarios`) · **Schema:** `sis`

## Propósito
Administrar cuentas de usuario y sus roles.

## Requirements

### Requirement: CRUD con permisos por método
El sistema DEBE permitir listar (GET), crear (POST), editar (PUT) y bloquear/desbloquear (PATCH) usuarios, cada acción protegida por su permiso RBAC.

### Requirement: Borrado lógico
El sistema DEBE desactivar usuarios con `Activo = 0` en lugar de eliminarlos físicamente.

### Requirement: Auditoría
El sistema DEBE registrar con `Audit::log` altas, bajas y cambios de usuarios.
