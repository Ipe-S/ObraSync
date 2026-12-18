# Spec: Auditoría

**Slug:** `auditoria` · **Ruta:** `/auditoria` (`/api/auditoria`) · **Schema:** `sis`
**Código:** `app/Core/Audit.php`, `sis.Auditoria`

## Propósito
Registrar y consultar acciones relevantes del sistema.

## Requirements

### Requirement: Registro de acciones
El sistema DEBE registrar con `Audit::log(accion, entidad, id, detalle)` logins, altas/bajas/cambios de usuarios, roles y módulos, y toda acción relevante de módulos nuevos.

### Requirement: Consulta
El sistema DEBE permitir consultar el registro de auditoría a roles con permiso GET sobre `/auditoria` (`admin`, `auditor`).
