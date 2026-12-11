## Estructura

```
.claude/
  CLAUDE.md                  # núcleo: estado, stack, comandos, invariantes, "terminado significa"
  settings.json              # permisos y registro de hooks (versionado)
  settings.local.json        # NO versionado (en .gitignore)
  stack.json                 # perfil del stack: comandos, archivos, patrones (sección 11)
  rules/    <capa>.md        # reglas por capa con frontmatter `paths` (sección 1)
  agents/   planificador.md · implementador.md · revisor.md · ejecutor-tests.md · auditor.md ·
            revisor-seguridad.md (E2/E3 u opcional)
  skills/   dirigir · plan-feature · design-ux* · implement-feature · write-tests · validate-ux* ·
            qa-review · full-audit · criterios-revision · depurar · cerrar-sesion · error-caro
            (* solo si hay UI;
            cada uno en <nombre>/SKILL.md)
  hooks/
    lib.<ext>                  # leer evento y perfil, responder, rutas, programa real por tramo, auditoría
    reglas.<ext>               # reglas de contenido compartidas (antes vs. después)
    reglas-comandos-git.<ext> · reglas-comandos-datos.<ext> · reglas-comandos-archivos.<ext>
    contexto-sesion.<ext>      # SessionStart
    guardia-comandos.<ext>     # PreToolUse Bash|PowerShell|Monitor y PreSkillShellCommand Bash|PowerShell
    guardia-archivos.<ext>     # PreToolUse Write|Edit|MultiEdit|NotebookEdit
    formato-archivo.<ext>      # PostToolUse Write|Edit|MultiEdit
    inicio-subagente.<ext>     # SubagentStart (implementador): foto del árbol para revision-cierre
    revision-cierre.<ext>      # SubagentStop (implementador), modo bloquear; librería de cierre-turno
    cierre-turno.<ext>         # Stop, único: revisión (avisar) + recordatorio de QA + plan y bitácora
    pre-compactar.<ext>        # PreCompact
    presupuesto-lectura.<ext>  # PostToolUse Read|Grep|Glob|Bash y UserPromptSubmit (opcional)
    auditar-config.<ext>       # ConfigChange: registra y frena cambios peligrosos de configuración
    instrucciones-cargadas.<ext> # InstructionsLoaded (opcional, observar): qué reglas llegaron al contexto
.mcp.json                      # solo si hay servidores MCP del proyecto (archivo de control)
AGENTS.md                      # solo si otros agentes usan el repo (política en la sección 1)
docs/
  arquitectura/README.md       # índice de módulos y tabla de capas
  arquitectura/entorno-pruebas.md   # si hay servidor de pruebas
  adr/plantilla.md             # estado y fecha, contexto, decisión, consecuencias, pendientes (sin número)
  specs/<tema>.md              # qué y por qué, con criterios de aceptación numerados (cambios grandes)
  plantillas/                  # esta plantilla partida (README + un archivo por parte); archivo de control
  planes/hoja-de-ruta.md       # planes aprobados y pendientes
  contexto/README.md           # qué viaja con git y qué no; tabla de hooks
  contexto/memoria/MEMORY.md   # contexto del negocio no deducible del código, versionado
  contexto/escenarios-agentes.md    # casos para probar hooks, skills y agentes a mano
  contexto/bitacora/AAAA-MM-DD.md   # cierre de cada día (lo escribe cerrar-sesion)
  contexto/errores-caros.md    # registro de errores caros y su contramedida (lo escribe error-caro)
  contexto/revisiones/AAAA-MM-DD-<documento>.md   # revisiones independientes (principio 13)
tests/Hooks/                   # tests de los hooks (suite propia, sin BD), contra ≥ 2 perfiles
tests/Arquitectura/            # dependencias permitidas entre capas (herramienta del perfil)
.github/  workflows/ · dependabot.yml · pull_request_template.md
```

Fuera del repositorio, en cada equipo: la auditoría (`<estado del usuario>/claude-auditoria/<proyecto>/`,
p. ej. `~/.local/state/…` en Linux, `~/Library/Application Support/…` en macOS, `%LOCALAPPDATA%\…` en
Windows) y el ámbito de usuario de Claude Code (`~/.claude/`).
