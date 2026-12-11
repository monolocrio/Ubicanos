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
- En curso: commit y PR.
- Siguiente paso: abrir el PR y comprobar que los tres jobs del CI pasan en GitHub (lychee no se probó
  en local); después, abrir una sesión nueva para que cargue `.claude/settings.json` y probar el hook en
  vivo (escenarios abajo).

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

- Versión de la extensión de Claude Code en el equipo 2 (mínima 2.1.332).
- Ajustes de ámbito de usuario en cada equipo (los aplica el dueño; ver ADR).
- Protección de rama de `main` en GitHub y, con el CI en marcha, checks obligatorios.
