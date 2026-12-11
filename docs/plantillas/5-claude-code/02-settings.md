## 2. `.claude/settings.json`

Ilustrativo: el archivo real es JSON estricto, sin comentarios ni comas finales (F-38).

```jsonc
{
  "$schema": "https://json.schemastore.org/claude-code-settings.json",
  "disableAllHooks": false,   /* explícito: anula un true del ámbito de usuario (F-35) */
  "disableSkillShellExecution": true,  /* capa 1 contra comandos inyectados por skills (F-57); false solo con ADR */
  "permissions": {
    "allow": [ /* solo lectura y verificación: tests, estilo, análisis, build, audits,
                  git status/diff/log/show. "X *" ya casa con "X" pelado. Duplicado para
                  Bash(...) y PowerShell(...) si algún equipo es Windows */ ],
    "ask":   [ /* git commit *, git push *, gh pr merge *, migraciones, ssh *, scp *, rsync *,
                  script de despliegue; rollback de migraciones, REPL contra la BD (capa 1 de lo
                  que el hook marca ask); CronCreate, SendUserFile (tabla de vías) */ ],
    "deny":  [ /* git push --force*, git push -f*, git reset --hard*, gh repo delete*, comandos
                  destructivos de BD del perfil, Read(**/.env), Read(**/.env.*) y después
                  Read(!**/.env.example): la negación va en la misma lista y detrás (F-36); un allow
                  no abriría la excepción. Artifact, RemoteTrigger, ShareOnboardingGuide y Workflow (tabla de vías) */ ]
  },
  "enableAllProjectMcpServers": false,   /* cada servidor de .mcp.json se aprueba por nombre */
  "sandbox": {                /* macOS, Linux y WSL2 (F-42); en Windows nativo no tiene efecto: barrera degradada */
    "enabled": true,
    "failIfUnavailable": true,          /* sin sandbox no arranca: no falla abierto (F-43) */
    "allowUnsandboxedCommands": false,  /* sin reintento fuera del sandbox (F-43) */
    "filesystem": { "denyRead": [ /* archivos de secretos del perfil: ES la barrera de secretos por shell */ ] },
    "network": { "allowedDomains": [ /* registros de paquetes del perfil y poco más */ ] }
    /* "excludedCommands": solo con ADR; cada uno corre sin sandbox y pasa por permisos */
  },
  "hooks": {
    "SessionStart": [{ "matcher": "startup|resume|clear|compact|fork",
                       "hooks": [{ "type": "command", "command": "<intérprete>",
                                   "args": ["${CLAUDE_PROJECT_DIR}/.claude/hooks/contexto-sesion.<ext>"], "timeout": 20 }] }],
    /* el resto, con la misma forma exec: "command" = intérprete, "args" = ruta del hook (+ modo) */
    "PreToolUse":   [{ "matcher": "Bash|PowerShell|Monitor", "hooks": [ /* guardia-comandos, 10, "onFailure": "block" (F-55) */ ] },
                     { "matcher": "Write|Edit|MultiEdit|NotebookEdit", "hooks": [ /* guardia-archivos, 10, "onFailure": "block" */ ] }],
    "PostToolUse":  [{ "matcher": "Write|Edit|MultiEdit", "hooks": [ /* formato-archivo, 60 */ ] }],
    "SubagentStart":[{ "matcher": "implementador", "hooks": [ /* inicio-subagente, 10 */ ] }],
    "SubagentStop": [{ "matcher": "implementador", "hooks": [ /* revision-cierre bloquear, 60 */ ] }],
    "Stop":         [{ "hooks": [ /* cierre-turno, 15: un solo hook, un solo aviso */ ] }],
    "PreCompact":   [{ "hooks": [ /* pre-compactar, 15 */ ] }],
    "PreSkillShellCommand": [{ "matcher": "Bash|PowerShell", "hooks": [ /* guardia-comandos, 10, "onFailure": "block" (F-45): segunda capa si el ADR reactiva la inyección */ ] }],
    "ConfigChange": [{ "hooks": [ /* auditar-config, 10 */ ] }]
    /* opcional: PostToolUse "Read|Grep|Glob|Bash" y UserPromptSubmit → presupuesto-lectura, 5;
       InstructionsLoaded → instrucciones-cargadas, 5 (observar) */
  }
}
```

- **Capas** (principio 3). Todo lo que la tabla de `guardia-comandos` marca deny o ask y se pueda
  escribir como patrón va **también** como regla nativa en `deny` o `ask`: la regla es la barrera y el
  hook explica qué hacer en su lugar. Las reglas nativas ya parten los comandos compuestos y miran
  dentro de subshells, sustituciones y bucles, y quitan envoltorios (F-21, F-59). El hook se queda solo
  con lo que un patrón no decide: certeza del nombre de la base, push a una rama compartida según la
  rama actual, secretos dentro de `php -r`, `node -e` o `python -c`, escrituras por shell a archivos de
  control y, en Windows nativo, la búsqueda recursiva por shell (ver "Barrera de secretos").
- **Vías de ejecución, lectura y salida** (principio 20). Lista cerrada, revisada contra la referencia
  de herramientas (F-55..F-58) en cada cambio de versión. Una herramienta que no aparece aquí y la
  plataforma añade entra en `deny` hasta que se cubra. Algunas solo existen en ciertas superficies
  (escritorio, nube, Code Mode); la regla se escribe igual.

  | Vía | Herramientas | Control |
  |-----|--------------|---------|
  | Shell | `Bash`, `PowerShell`, `Monitor` (comando en segundo plano) | Reglas nativas (Monitor usa las de Bash), sandbox, `guardia-comandos` con matcher `Bash\|PowerShell\|Monitor` |
  | Comandos inyectados por skills | `` !`cmd` ``, bloques ` ```! ` | `disableSkillShellExecution: true`; si un ADR la reactiva, reglas nativas + `PreSkillShellCommand` |
  | Lectura y búsqueda | `Read`, `Grep`, `Glob`; en macOS, Linux y WSL las búsquedas van por `Bash` (`grep`, `find`) porque Grep y Glob no vienen por defecto (F-56) | "Barrera de secretos", abajo |
  | Edición | `Write`, `Edit`, `NotebookEdit` | `guardia-archivos`, rutas protegidas de la plataforma (F-47) |
  | Publicación fuera de la máquina | `Artifact`, `ShareOnboardingGuide`, `RemoteTrigger` | `deny` |
  | Envío o automatización en la sesión | `SendUserFile`, `CronCreate` | `ask` |
  | Flujos dinámicos (orquestan decenas de subagentes desde un script) | `Workflow`; scripts guardados en `.claude/workflows/` | `deny` mientras F-58 (hooks dentro del flujo) no esté confirmado; además `"disableWorkflows": true` en el ámbito de usuario de cada equipo (F-62). Pasa a `ask` solo con F-58 confirmado y ADR. `.claude/workflows/` es archivo de control |
  | Web | `WebFetch`, `WebSearch` | `ask` salvo dominios de documentación en `allow`; el contenido es dato (principio 4) |
  | Subagentes | `Agent` | Solo la sesión principal (sección 4) |
  | MCP | servidores de `.mcp.json` y de usuario | Aprobación por nombre; sección 12 |

- **Barrera de secretos por plataforma** (R-02 de la revisión). El agente puede leer un secreto sin
  nombrar el archivo (`grep -r valor .`), y en macOS, Linux y WSL así busca siempre (F-56). Los `deny`
  de `Read(...)` no lo cubren (F-22). Por plataforma:

  | Plataforma | Barrera | Riesgo residual (va al ADR) |
  |------------|---------|-----------------------------|
  | macOS, Linux, WSL2 | `sandbox.filesystem.denyRead` con los secretos del perfil, `failIfUnavailable: true`; además los `Read(...)` para las herramientas que corren fuera del sandbox | Lo que corre fuera del sandbox: `excludedCommands`, hooks, servidores MCP |
  | Windows nativo (sin sandbox, F-27) | **Degradada**, en este orden: (1) **los secretos reales no viven en el árbol del proyecto**: la app los toma de una ruta fuera del repo o de variables del usuario (campo `secretosUbicacionExterna` del perfil); dentro solo hay `.env.example` y valores ficticios de desarrollo; (2) Grep y Glob sí vienen por defecto, y les aplican los `Read(...)`; (3) `guardia-comandos` pide confirmación (`ask`) para búsquedas recursivas de contenido por shell (`grep -r`, `rg`, `findstr /s`, `Select-String -Recurse`, `Get-ChildItem -Recurse` con lectura) y propone usar Grep; (4) `deny` absoluto de secretos en el ámbito de usuario | Cualquier programa que lea archivos o imprima el entorno sin nombrarlos (un test, un script, un volcado de configuración) si un secreto real quedó en el árbol; ofuscación deliberada; no hay aislamiento de red ni de escritura por shell. Por eso E2/E3 exigen WSL2 salvo ADR con fecha de revisión (Parte 2) |

  Test de aceptación en cada plataforma: con un `.env` de prueba que contiene un valor marcador,
  `grep -r <marcador> .` (o su equivalente en PowerShell) no lo devuelve o pide confirmación, y leer
  `.env.example` sigue funcionando.
- **Sandbox.** En macOS, Linux y WSL2 va activado con la configuración de arriba. Cubre los comandos
  de `Bash`, `PowerShell` y `Monitor`: Read, Edit, Write, WebFetch, MCP, LSP y los propios hooks corren
  fuera (F-42). Protege por sí mismo la configuración de Claude Code, `.git/hooks` y `config`, los
  archivos de arranque del shell, `.vscode` y `.idea` frente a escrituras de comandos (F-44). `ssh`,
  `docker` y la mayoría de drivers de BD no conectan dentro: o van en `excludedCommands` con ADR (y
  pasan por `ask`), o los ejecuto yo. En Windows nativo, la clave `sandbox` no tiene efecto: rige la
  barrera degradada y el ADR registra el riesgo residual.
- **Modos de permiso.** Los admitidos se fijan en "Datos del proyecto". En `auto` las escrituras en
  rutas protegidas las decide un clasificador (F-47) y puede bloquear lo que `allowed-tools` concede:
  si se admite, los deny críticos deben ser reglas nativas, no solo hooks.
- **Modos peligrosos.** `bypassPermissions` escribe sin preguntar incluso en `.git` y `.claude` (F-47):
  en el ámbito de usuario de cada equipo, `"permissions": { "disableBypassPermissionsMode": "disable" }`.
- **Versión mínima** 2.1.332 (F-45). Con settings administrados, `requiredMinimumVersion` (F-48); si no,
  `contexto-sesion` compara `claude --version` con la del ADR y avisa en cada inicio.
- **MCP.** `.mcp.json` es archivo de control. En sesión interactiva cada servidor se aprueba al
  conectarse; en `-p` o SDK se conectan sin preguntar (F-50). Ningún ámbito pone
  `enableAllProjectMcpServers: true`.
- **Repositorios ajenos.** Un `claude -p` sobre un repositorio que no es del equipo corre con sus hooks,
  sus skills y su `.mcp.json` (F-16, F-37, F-50): solo con `--bare` o `--setting-sources user`.
- **Ámbitos.** Las reglas vienen de varios archivos (de mayor a menor precedencia: administrado, línea
  de comandos, `.claude/settings.local.json`, `.claude/settings.json`, `~/.claude/settings.json`) y las
  listas se **combinan** (los `allow` del proyecto solo tras aceptar el diálogo de confianza: F-49).
  Se evalúa deny → ask → allow: un `allow` del usuario no gana sobre un `ask` o
  `deny` del proyecto, pero **sí abre todo lo que el proyecto no cubre con ask o deny**. Por eso:
  - `~/.claude/settings.json` solo lleva reglas de lectura válidas en cualquier proyecto; nada de
    intérpretes con código en línea, `* run *`, instaladores de paquetes ni `Read(//c/**)`; y nunca
    `"disableAllHooks": true`;
  - los `deny` de secretos del proyecto solo cubren su directorio (F-23): en el ámbito de usuario, **en
    cada equipo**, va un `deny` con ruta absoluta y nombres explícitos: `Read(//**/.env)` y cada variante
    real (`Read(//**/.env.local)`, `Read(//**/.env.testing)`, `Read(//**/.env.production)`…). No
    `Read(//**/.env.*)`: taparía los `.example` de todos los proyectos, y la negación con ruta absoluta no
    está documentada (F-36 ❔). Se prueba en los dos sentidos: leer un `.env` de otro repositorio se
    rechaza y leer el `.env.example` del proyecto sigue funcionando;
  - "Sí, y no volver a preguntar" guarda la regla sin pasar por los hooks (F-41): la CLI, en
    `.claude/settings.local.json`; la extensión de VS Code podría dejar elegir el archivo, incluido el
    `.claude/settings.json` versionado o el del usuario (F-24 ❔). El inventario revisa los tres y el diff
    de `.claude/settings.json` se revisa antes de cada commit.
- Forma exec (`"command"` = intérprete, `"args"` = ruta del hook): es la que recomienda la documentación
  cuando hay `${CLAUDE_PROJECT_DIR}`, no depende de Git Bash ni de comillas (F-15). En Windows `command`
  tiene que resolver a un ejecutable real (`php.exe`, no un `.bat`). La forma shell funciona también:
  `"<intérprete> \"${CLAUDE_PROJECT_DIR}/…\""`, con llaves (en PowerShell `$CLAUDE_PROJECT_DIR` pelado vale
  `$null`).
- En sesión interactiva los hooks esperan a que se acepte el diálogo de confianza; en `-p` o SDK corren
  sin él (F-16).
- `"onFailure": "block"` (≥ 2.1.295; la plantilla exige 2.1.332 por `PreSkillShellCommand`) convierte un hook que falla (intérprete ausente,
  timeout) en bloqueo de la herramienta. Sin él, un código distinto de 0 y 2 sin JSON válido deja pasar
  el comando (F-03); con él, un código distinto de 0 y 2 es fallo aunque imprima JSON válido. No tiene
  efecto en Stop ni SubagentStop. Si el intérprete se rompe, se bloquean
  todos los comandos: se recupera editando el settings fuera de Claude.
- `MultiEdit` en el matcher es inofensivo si la versión ya no expone esa herramienta; no se usa como
  único caso de los tests.
- Ningún comando permitido lleva contraseñas, tokens, hosts ni IPs. `settings.local.json` no se versiona
  ni se usa para desactivar un hook que molesta: se corrige el hook y su test. `guardia-archivos` lo hace
  cumplir (ver "Archivos de control").
- Memoria automática: decide si se desactiva (`"autoMemoryEnabled": false`, en el settings del proyecto o
  en el del usuario; también `CLAUDE_CODE_DISABLE_AUTO_MEMORY=1`) o se revisa en `cerrar-sesion`; una
  instrucción en prosa no impide que se duplique.
