# Spec: Gestión de Roles

**Slug:** `admin-roles` · **Ruta:** `/admin/roles` (`/api/admin/roles`) · **Schema:** `sis`

## Propósito
Administrar roles y su matriz de permisos (módulo × método HTTP).

## Requirements

### Requirement: Matriz de permisos
El sistema DEBE permitir asignar a cada rol permisos de `sis.PermisosAcciones` mediante `sis.RolesPermisos`.

### Requirement: Visibilidad en la matriz
Un módulo DEBE aparecer en la matriz solo si tiene al menos un permiso GET definido (ver trampa conocida en `CLAUDE.md`).

### Requirement: Roles sembrados
El sistema DEBE incluir los roles `admin` (todo), `operador` y `auditor`.
