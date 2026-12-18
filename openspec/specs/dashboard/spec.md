# Spec: Dashboard

**Slug:** `dashboard` · **Ruta:** `/dashboard` (`/api/dashboard`) · **Schema:** `sis`

## Propósito
Mostrar KPIs del propio sistema (usuarios, roles, actividad).

## Requirements

### Requirement: Acceso por RBAC
El sistema DEBE mostrar el dashboard solo a roles con permiso GET sobre `/dashboard` (`admin`, `operador`, `auditor` sembrados).

### Requirement: KPIs del sistema
El sistema DEBE presentar indicadores propios del sistema; los módulos de negocio futuros agregan sus KPIs vía specs de este módulo.
