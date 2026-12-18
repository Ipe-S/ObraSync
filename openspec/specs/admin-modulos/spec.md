# Spec: Gestor de Módulos

**Slug:** `admin-modulos` · **Ruta:** `/admin/modulos` (`/api/admin/modulos`) · **Schema:** `sis`

## Propósito
Administrar los módulos del menú (`sis.ModulosRutas`) y sus bloques de agrupación.

## Requirements

### Requirement: Alta y edición de módulos y bloques
El sistema DEBE permitir crear/editar módulos y bloques del menú, incluyendo jerarquía (`IdPadre`), orden, icono y habilitación.

### Requirement: Menú por permisos
El menú de un usuario DEBE contener solo los módulos con permiso GET asignado a alguno de sus roles.

### Requirement: Módulos de negocio por migración
Los módulos nuevos DEBEN crearse por migración con su permiso GET y asignación a roles; crearlos solo desde este gestor no los hace visibles.
