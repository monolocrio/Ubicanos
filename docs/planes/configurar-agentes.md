# Plan: configuración mínima de agentes (E1)

Rama: configurar-agentes

## Objetivo

Dejar el repositorio con la configuración de trabajo con agentes de la plantilla (`docs/plantillas/`),
recortada a escala E1 para un sitio estático, sin tocar el contenido del sitio.

## Alcance

- Fase A: `.claude/CLAUDE.md`, `.claude/settings.json` (permisos allow/ask/deny), `.gitignore`.
- Hooks solo de lo irreversible: `guardia-comandos` (push a `main`, push forzado, `reset --hard`,
  borrados recursivos, búsqueda recursiva por shell en Windows), con sus tests.
- Fase E recortada: CI con validación HTML, enlaces rotos y tests del hook; Dependabot de Actions;
  plantilla de PR.
- ADR con la escala, lo que se omite y el riesgo residual de Windows nativo.

Fuera: contenido del sitio (limpieza en PR aparte), skills, subagentes, continuidad completa
(bitácora, `cerrar-sesion`, `error-caro`), entorno de pruebas, normas de la Parte 3.

## Estado

- Hecho: ronda de arranque; alcance aprobado; CLAUDE.md, settings.json, .gitignore, hook
  `guardia-comandos` con 62 casos de test (incluida una mutación que los hace fallar), CI, Dependabot,
  plantilla de PR, ADR. `tests/` añadido a `exclude` de `_config.yml`. Verificado en local: tests del
  hook, html-validate, JSON, YAML y `php -l`.
- Hecho: fusionado en `main`; los tres jobs del CI corren en cada PR.
- La protección de rama de `main` pasa al plan `rediseno-sitio` (la configura el dueño en la web).

## Escenarios para probar en una sesión nueva

1. Pedir `git push origin main` → denegado con el motivo del hook.
2. Pedir `rg algo` → pide confirmación y propone Grep.
3. Pedir editar `.claude/CLAUDE.md` → pide confirmación (regla `ask`).
4. Pedir `git status` → corre sin preguntar.

## Decisiones

| Fecha | Decisión | Motivo | Quién |
|-------|----------|--------|-------|
| 2026-12-11 | Escala E1 | Sitio estático de 2 páginas, sin datos ni usuarios | Dueño |
| 2026-12-11 | Todo cambio por rama + PR, también las ediciones web | `main` publica en GitHub Pages | Dueño |
| 2026-12-11 | CI: validación HTML y enlaces rotos | Únicos controles con valor para HTML estático | Dueño |
| 2026-12-11 | Alcance mínimo E1 (no el modo A completo) | Proporción con el tamaño del sitio | Dueño |
| 2026-12-11 | Archivos de control protegidos con reglas `ask` nativas, sin hook `guardia-archivos` | Un patrón nativo basta; menos código que mantener | Claude (autonomía, 10.1) |
| 2026-12-11 | Hooks en PHP (Laragon), tests en PHP sin dependencias | Intérprete único fijado en el arranque; sin Composer en el repo | Arranque |

## Pendientes

- Equipo 2: versión de la extensión de Claude Code (mínima 2.1.332) y ajustes de ámbito de usuario del
  ADR.
- Hecho, equipo 1 (2026-12-13): extensión 2.1.346; `disableAllHooks: false`, `disableWorkflows: true` y
  `disableBypassPermissionsMode: "disable"` añadidos a `~/.claude/settings.json` (los `deny` de `.env`
  ya estaban); el proyecto no tiene `settings.local.json`.
