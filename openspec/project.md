# Contexto del proyecto — ObraSync (base SGR)

ObraSync: trazabilidad de pedidos en obra de construcción mediante documentación e instrucciones enviadas desde un dispositivo, con un orquestador de agentes para distintas tareas. Base técnica: esqueleto SGR (login, administración, auditoría y dashboard del sistema). Los módulos de negocio se agregan mediante especificaciones OpenSpec (ver `AGENTS.md`).

## Stack (no negociable; detalle en `CLAUDE.md`)

- PHP 8.3+ nativo, MVC puro, sin Composer/ORM/frameworks.
- HTML/CSS/JS ES6+ nativo, sin npm ni librerías de UI.
- SQL Server 2022 (`Modern_Spanish_CI_AS`), PDO con prepared statements.
- Apache 2.4 + Docker Compose (app `http://localhost:8081`).

## Convenciones

- Schemas: `sis` (seguridad, PK GUID), `prc` (procesos de negocio, PK `INT IDENTITY`).
- Tablas plurales PascalCase con columnas de auditoría y borrado lógico.
- Seguridad: pipeline `Auth → Module → RBAC`; escapar texto antes de `innerHTML`; `Audit::log` en acciones relevantes.
- Migraciones en `database/migrations/` numeradas; aplicar con `-f 65001`.
- Trampa conocida: un módulo necesita al menos un permiso GET asignado a un rol para verse en el menú.

## Módulos

Índice y estado en `openspec/modules.md`. Specs vigentes en `openspec/specs/<modulo>/`.

## Idioma

Especificaciones, tareas y documentación en español. Identificadores de código según las convenciones existentes.
