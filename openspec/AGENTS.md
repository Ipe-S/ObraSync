# OpenSpec — Flujo de trabajo por especificaciones

Todo cambio funcional (módulo nuevo, función nueva, cambio de comportamiento) se define **primero** como especificación y luego se implementa. Contexto del proyecto: `openspec/project.md`. Reglas técnicas: `CLAUDE.md`.

## Regla principal: todo pertenece a un módulo

Siempre que se implemente algo, **primero se identifica el módulo** al que pertenece y todo lo asociado (requerimientos, diseño, tareas) se registra **bajo ese módulo**.

- Módulo existente → se modifica su spec en `openspec/specs/<modulo>/`.
- Módulo nuevo → se crea `openspec/specs/<modulo>/` (copiar `openspec/templates/`) y se registra en `openspec/modules.md`.
- Un cambio que toca varios módulos tiene una carpeta de spec **por cada módulo** dentro del cambio.
- No se aceptan tareas, requerimientos ni diseños "sueltos" sin módulo.
- El slug del módulo debe coincidir con el segmento de ruta / nombre en `sis.ModulosRutas` (ej. `admin-usuarios` ↔ `/admin/usuarios`).

## Estructura

```
openspec/
├── AGENTS.md              ← este archivo
├── project.md             ← contexto y convenciones del proyecto
├── modules.md             ← índice de módulos (slug, ruta, estado, dueño)
├── templates/             ← plantillas (proposal, design, tasks, spec)
├── specs/                 ← VERDAD ACTUAL: lo que el sistema hace hoy
│   └── <modulo>/
│       ├── spec.md        ← requerimientos vigentes del módulo
│       └── design.md      ← diseño vigente (opcional, si hay decisiones técnicas)
└── changes/               ← PROPUESTAS en curso
    ├── <id-cambio>/       ← kebab-case, verbo primero: agregar-modulo-inventario
    │   ├── proposal.md    ← por qué y qué cambia; lista de módulos afectados
    │   ├── design.md      ← (opcional) decisiones técnicas del cambio
    │   ├── tasks.md       ← tareas agrupadas POR MÓDULO
    │   └── specs/<modulo>/spec.md   ← deltas: ADDED / MODIFIED / REMOVED
    └── archive/           ← cambios ya implementados (AAAA-MM-DD-<id-cambio>)
```

## Ciclo de vida

1. **Proponer**: crear `changes/<id-cambio>/` desde `templates/`. Identificar módulo(s) en `proposal.md` (sección *Módulos afectados*).
2. **Especificar**: escribir los deltas en `changes/<id>/specs/<modulo>/spec.md`.
3. **Aprobar**: el usuario revisa y aprueba antes de codificar.
4. **Implementar**: seguir `tasks.md` marcando `[x]`. Respetar `CLAUDE.md` (migración con permiso GET, `Audit::log`, RBAC, etc.).
5. **Archivar**: aplicar los deltas a `specs/<modulo>/spec.md`, mover el cambio a `changes/archive/AAAA-MM-DD-<id>/` y actualizar `modules.md`.

## Formato de requerimientos

```markdown
### Requirement: <nombre>
El sistema DEBE <comportamiento verificable>.

#### Scenario: <nombre>
- **DADO** <contexto>
- **CUANDO** <acción>
- **ENTONCES** <resultado>
```

En deltas, agrupar bajo `## ADDED Requirements`, `## MODIFIED Requirements` (con el texto completo nuevo) o `## REMOVED Requirements`.

## Tareas

En `tasks.md` cada grupo es un módulo; las tareas se numeran `<slug>.N`:

```markdown
## admin-usuarios
- [ ] admin-usuarios.1 Migración: ...
- [ ] admin-usuarios.2 Backend: ...
```

Capas típicas por módulo: BD (migración + permiso GET) → Backend (Model/Controller/rutas) → Frontend (`modules/<x>.js` + `router.js`) → Auditoría → Verificación.
