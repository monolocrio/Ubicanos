## 3. Hooks

### Protocolo común (`lib`)

- El evento llega como JSON por stdin y la respuesta sale como **un solo objeto JSON** por stdout, con
  código 0 (salvo SessionStart y PreCompact, cuyo stdout es texto plano: F-09, F-10). Claude Code también
  lee el JSON con otros códigos (F-04), pero 0 es el contrato: así un error del intérprete (código 1,
  127) nunca se confunde con una decisión.
- Respuestas, según **quién debe leerlas**:
  - Permiso (PreToolUse): `{"hookSpecificOutput":{"hookEventName":"PreToolUse","permissionDecision":"deny|ask","permissionDecisionReason":"..."}}`.
  - Bloquear el cierre (SubagentStop/Stop): `{"decision":"block","reason":"..."}`; `reason` lo lee Claude.
    En Stop hay un tope documentado de 8 continuaciones seguidas (se reinicia cuando Claude usa una
    herramienta); para SubagentStop no hay tope documentado, así que el hook trae su propia salida del
    bucle (`stop_hook_active` + misma lista de infracciones → deja terminar).
  - Aviso **para Claude** sin bloquear (Stop, SubagentStop, PostToolUse, SessionStart):
    `{"hookSpecificOutput":{"hookEventName":"<evento>","additionalContext":"..."}}`. En Stop hace que
    Claude siga trabajando un turno más: solo una vez por estado del diff.
  - Aviso **para mí**: `{"systemMessage":"..."}`. La documentación solo dice que se le muestra al usuario:
    no se usa para algo que Claude deba leer. En PreCompact se descarta.
  - SessionStart: el texto plano de stdout entra al contexto de Claude. Su matcher incluye `fork` además
    de `startup|resume|clear|compact`.
- Raíz del proyecto desde `CLAUDE_PROJECT_DIR` (los tests apuntan a un repo temporal).
- Normalizar rutas: llegan con `\` en Windows aunque el hook corra en Git Bash; separador `/`, minúsculas
  en Windows, `/c/...` de Git Bash → `c:/...`; una ruta fuera del proyecto se ignora, **salvo** la
  configuración de usuario de Claude Code (`~/.claude/`, con la carpeta personal tomada de `HOME` o
  `USERPROFILE`, que los tests apuntan a un directorio temporal), que es archivo de control (ver la tabla).
- Sin dependencias de terceros: solo la librería estándar del intérprete. El mismo código sirve para
  todos los stacks: lo que cambia se lee de `.claude/stack.json` (principio 15). Sin perfil válido, las
  guardias deniegan y lo dicen.
- **Auditoría** (principio 17): cada deny o ask añade una línea JSON a un archivo **fuera del espacio
  de trabajo**: `<estado del usuario>/claude-auditoria/<proyecto>/AAAA-MM.jsonl` (en Linux
  `${XDG_STATE_HOME:-~/.local/state}`, en macOS `~/Library/Application Support`, en Windows
  `%LOCALAPPDATA%`). Campos: fecha, evento, herramienta, regla, decisión, modo (observar, avisar,
  bloquear), `agent_type`, un hash del comando o la ruta (nunca su texto si puede contener secretos) y
  el hash de la línea anterior, para detectar borrados. `lib` solo añade. La ruta está en "Archivos de
  control": un subagente o un comando de shell que la toque recibe deny. El sandbox no deja escribir ahí
  a los comandos salvo que se añada a `allowWrite`, que no se hace; los hooks corren fuera del sandbox y sí
  pueden.
- Fallos: un hook que sale con un código distinto de 0 y 2, o que agota el tiempo, **no bloquea** salvo
  con `"onFailure": "block"`. Por eso los PreToolUse lo llevan: sin intérprete, quedan bloqueados (falla
  cerrada). `contexto-sesion` comprueba al iniciar las extensiones del intérprete y avisa a Claude si
  faltan; si falta el intérprete mismo, ese aviso no sale, pero el bloqueo sí. Recuperación cuando el
  intérprete se rompe: editar `.claude/settings.json` **fuera de Claude** (se documenta en una línea en
  `docs/contexto/README.md`). La versión mínima se comprueba en **cada equipo**: con una anterior a
  2.1.295, `onFailure` se ignora sin aviso y la guardia falla abierta; con una anterior a 2.1.332, los
  comandos inyectados por skills no pasan por ningún hook (F-45), aunque con
  `disableSkillShellExecution: true` no se ejecutan (F-57). En ambos casos quedan las reglas nativas y
  el sandbox o la barrera degradada de la sección 2.
- Los cambios en los hooks y en `settings.json` se recargan en caliente (file watcher): una edición
  surte efecto en la misma sesión. Por eso son archivos de control. `/hooks` solo muestra lo cargado.
- Los hooks también corren dentro de los subagentes. La entrada trae `agent_type` y `agent_id` dentro de
  un subagente; en la sesión principal no vienen, **salvo que se abra con `--agent`**, y entonces
  `agent_type` trae ese agente. Una regla por agente lo tiene en cuenta (lo seguro: tratar ese caso como
  subagente). Que `agent_id` sea el mismo en SubagentStart y SubagentStop no está documentado (F-13 ❔):
  el hook que dependa de ello necesita un comportamiento correcto cuando no coincide. SubagentStop
  también salta con agentes internos (sugerencias, `/btw`) cuyo `agent_type` es el de `--agent` o vacío
  (F-12): un hook de SubagentStop que bloquea exige la huella de su SubagentStart; sin ella, no bloquea.
- Los hooks del mismo evento corren en paralelo: cada uno guarda su estado en su propio archivo.
- Cada deny o ask dice **por qué** y **qué hacer en su lugar**.
- Presupuesto de tiempo: < 1 s en PreToolUse, < 10 s en Stop.

**Criterio**: **deny** = pérdida irreversible o prohibida por el flujo; **ask** = hay un uso legítimo
ocasional. La tabla completa va en un ADR (`docs/adr/NNNN-hooks-como-red-de-seguridad.md`), con la
versión de Claude Code con la que se probó y la lista explícita de lo que queda **fuera de alcance**
(como mínimo: ofuscación, lectura de secretos por vías que no nombran el archivo, código que ejecuta un
comando permitido). Cada vía fuera de alcance se acepta **solo si sigue pidiendo confirmación**: el ADR
dice qué regla `allow` o qué `allowed-tools` la abriría y el inventario comprueba que nada, en ningún
ámbito, lo hace (principio 3).

### `guardia-comandos` (PreToolUse Bash|PowerShell|Monitor y PreSkillShellCommand Bash|PowerShell)

Se registra en los dos eventos: `PreToolUse` no se dispara para los comandos que un skill inyecta al
cargarse (`` !`cmd` `` o bloques ` ```! `), que pasan solo por `PreSkillShellCommand` (F-45); con
`disableSkillShellExecution: true` no se ejecutan, y el registro queda como segunda capa. El matcher
incluye `Monitor`, que lanza comandos en segundo plano con las reglas de Bash: el matcher casa y el
comando llega en `tool_input.command`, junto a `description` y `timeout_ms` (F-55, probado).

Es la capa 3 del principio 3 y **no replica las reglas nativas**: la plataforma ya parte los comandos
compuestos, mira dentro de subshells, sustituciones y bucles y quita envoltorios (F-21, F-59), así que
todo lo de la tabla que se puede escribir como patrón lo frena la regla, y el hook solo aporta el
motivo y la alternativa. El hook decide lo **residual**: secretos dentro del código de intérpretes en
línea, push a una rama compartida según la rama actual, certeza del nombre de la base, redirecciones o
copias hacia archivos de control y, en Windows nativo, las búsquedas recursivas por shell (sección 2,
"Barrera de secretos").

Para eso usa un tokenizador **mínimo**: separadores (`&&`, `||`, `;`, `|`, `&`, saltos de línea),
comillas y heredocs enmascarados (un `echo "git add -A"` o un mensaje de commit no cuenta como
comando), programa real por tramo (sin `env`, `sudo`, `time`, `VAR=x`, opciones globales de git
`-C/-c`) y un nivel dentro de `bash -c`, `pwsh -Command` o `cmd /c`. Si un tramo que contiene un caso
residual no se puede partir con certeza, responde **ask** con el motivo, no adivina. Cada caso nuevo
entra con test.

| Área | deny | ask |
|------|------|-----|
| Secretos | leer o escribir `.env*` por shell (salvo `.example`; permitir `ls`, `test -f`, `Test-Path`); también dentro del código de intérpretes en línea (`php -r`, `node -e`, `python -c`, `ruby -e`…), que van entre comillas y el enmascarado ocultaría | volcar configuración resuelta (comandos `volcadoConfig` del perfil, REPL) |
| Código por shell | `sed -i`, `perl -i`, `>`/`>>`, `tee`, `Set-Content`, `Add-Content`, `Out-File` hacia carpetas de código | — |
| Borrado | — | borrado recursivo o con comodín dentro del proyecto (`rm -r`, `Remove-Item -Recurse`, `del /s`, `rd /s`); lo no versionado no se recupera |
| Búsqueda recursiva (solo Windows nativo) | — | `busquedaRecursiva` del perfil sobre el proyecto, salvo que excluya los secretos; el motivo propone la herramienta Grep (sección 2, "Barrera de secretos") |
| Archivos de control | escritura, copia o borrado por shell de las filas de "Archivos de control" que no son manifiestos: por shell no hay confirmación posible del contenido, así que es deny también en la sesión principal (con Edit/Write, ask) | manifiestos y configuración de tests (`manifiestos` y `configTests` del perfil), como en su fila |
| git | `reset --hard`; `clean -f` sin `-n`; `checkout .`/`-f`; `restore .`; `switch -f`; `stash clear`; push con force (incl. `+ref`, `--force-with-lease`, flag en cualquier posición); push que borra o espeja ramas; push a ramas compartidas (también `git push` pelado estando en ellas y refspec `x:<compartida>`); `add -A/-u/./*`; `commit -a`; `branch -f`/`-M` sobre una compartida; `update-ref -d` | `checkout -- <ruta>`, `restore <ruta>`, `stash drop`, `branch -D`, `git config` que escribe (`core.hooksPath`, `core.fsmonitor`, alias): es la vía prevista para cambiar `.git/config`, frente a la escritura directa del archivo, que sigue la fila `.git/` |
| GitHub CLI | `gh repo delete`, `gh release delete` | `gh pr merge`, `gh api` con método que escribe, `gh workflow run` |
| Base de datos | borrar o recrear la base (`bd.destructivos` del perfil, `DROP DATABASE`) salvo que apunte **con certeza** a una base con sufijo de test o E2E; "con certeza" = el nombre de la base se resuelve en el mismo comando (opción de entorno o variable que el perfil declara en `bd.selectorEntorno`), nunca por un alias de conexión; sin certeza, deny; siempre deny si el perfil declara una caché de configuración que haría ignorar el entorno y existe | rollback de migraciones, seeders sobre desarrollo, REPL contra la BD, cliente SQL que escribe o importa |
| Servidor | comando remoto que borre o recree la BD (`bd.destructivos`) fuera de la BD de pruebas declarada | `ssh`, `scp`, `rsync`, script de despliegue, snapshots o restauraciones |

### `guardia-archivos` (PreToolUse Write|Edit|MultiEdit|NotebookEdit)

Deny a escribir archivos de secretos. Reconstruye el contenido **antes y después** (Write: contenido
nuevo; Edit/MultiEdit: aplicar los reemplazos en memoria respetando `replace_all`; finales de línea
normalizados antes de contar; si `old_string` no coincide no bloquea, porque la herramienta fallará y
`revision-cierre` cubre lo que pase después) y llama a `reglas.infraccionesDelCambio(ruta, antes,
después)`. Bloquea con la primera infracción y "(+N más)". NotebookEdit solo pasa por las reglas de
ruta, no por las de contenido.

**Archivos de control y reglas por agente** (`agent_type` de la entrada):

| Ruta o caso | Sesión principal | Subagente |
|-------------|------------------|-----------|
| `.claude/settings*.json`, `.claude/stack.json`, `.claude/rules/`, `.claude/hooks/`, `.claude/agents/`, `.claude/skills/`, `.claude/commands/`, `.mcp.json`, `.lsp.json`, `tests/Hooks/`, `tests/Arquitectura/`, `.github/workflows/` | ask | deny |
| Configuración de los pasos del CI: escáner de secretos (`.gitleaks.toml`, `.gitleaksignore`), análisis estático, SAST y reglas de arquitectura con sus baselines (rutas en `configCalidad` del perfil), umbral de cobertura si vive fuera del workflow: una línea basta para silenciar el paso | ask | deny |
| `.git/` (`hooks/`, `config`, `info/`): lo que se escribe ahí se ejecuta fuera de Claude Code (un hook de git en mi próximo commit; `core.hooksPath` o `core.fsmonitor` en el próximo comando git) | ask | deny |
| **Rutas protegidas de la plataforma** (F-47, lista completa en el anexo): ganchos de git y sus gestores (`.husky/`, `.pre-commit-config.yaml`, `lefthook.yml` y variantes, `.gitmodules`, `.gitconfig`, `.config/git/`), editor (`.vscode/`, `.idea/`), contenedores (`.devcontainer/`, `.devcontainer.json`), entorno y shell (`.envrc`, `.bashrc`, `.zshrc`, `.profile`…), gestores de paquetes y builds (`.npmrc`, `.yarnrc*`, `.yarn/`, `.pnpmfile.cjs`, `bunfig.toml`, `.cargo/`, `.mvn/`, `*-wrapper.properties`, `.bazelrc`), `.claude/workflows/`, `.claude/scheduled_tasks.json`. Ejecutan código fuera del agente (en mi próximo commit, al abrir la carpeta, al instalar) | ask | deny |
| Esta plantilla (`docs/plantillas/`): dirige al agente y se corrige primero (10.7, paso 5) | ask | deny |
| Auditoría (`<estado del usuario>/claude-auditoria/`): solo la escribe `lib` | deny | deny |
| Configuración de usuario de Claude Code: `~/.claude/settings*.json`, `~/.claude/skills/`, `~/.claude/agents/`, `~/.claude/hooks/`, `~/.claude/rules/`, `~/.claude/plugins/` (hooks y `bin/` de plugins fuera del repositorio: F-54), `~/.claude/CLAUDE.md` (la memoria automática, `~/.claude/projects/`, no). Vale en todos los proyectos: puede abrir permisos que el proyecto no cubre, apagar los hooks en proyectos que no declaren `disableAllHooks: false` (F-35), y un skill personal sustituye al del proyecto con el mismo nombre (F-39) | ask | deny |
| Configuración de tests y de E2E, manifiestos de dependencias y lockfiles (`configTests` y `manifiestos` del perfil): definen lo que ejecutan los comandos permitidos | ask | ask |
| **Lista blanca por agente**: cualquier escritura de un `agent_type` distinto de `implementador` (incluidos `revisor-seguridad`, los integrados y los que se añadan después) | — | deny |

La lista de rutas protegidas se lee del anexo (una sola fuente, principio 1) y el modo B la compara
con la documentación vigente. Los CLAUDE.md y `AGENTS.md` del proyecto son instrucción, no control
(principio 12): no van en esta tabla; el de usuario sí, porque vale en todos los proyectos sin pasar por
su revisión. `.claude/rules/`
sí está, porque `paths` decide cuándo se carga. Lo de la tabla vale también para la escritura por shell
(`guardia-comandos`). La plataforma ya pide confirmación para escribir en sus rutas protegidas en los
modos `default` y `acceptEdits`, en `auto` lo decide un clasificador (F-47) y el sandbox lo impide a los
comandos (F-44); esta tabla fija el deny para subagentes y shell en cualquier modo, añade lo propio del
proyecto y la lista blanca por agente. Las reglas que guarda el propio arnés ("no volver a preguntar",
`/permissions`) no pasan por ningún hook en la sesión que las guarda (F-41): se revisan en el diff, en
el inventario (sección 2) y con `auditar-config` en las demás sesiones.

### `reglas` (compartidas por guardia-archivos y revision-cierre)

Cada regla cuenta ocurrencias antes y después y bloquea solo si aumentan. Una ocurrencia en un archivo
no cuenta como nueva si ya estaba en ese archivo en `HEAD`, o si una línea idéntica **desaparece en el
mismo diff** de otro archivo (es un movimiento): así una extracción que mueve código heredado no queda
bloqueada por las mismas reglas que obligan a extraer, y una copia nueva de un patrón heredado sí.

- Un archivo que cruza el límite de líneas, o que ya lo excedía y crece (el mensaje dice cómo extraer).
- Un método nuevo de más de N líneas, uno que antes cabía y ya no, o uno largo que crece (con el
  tokenizador que declara el perfil; si el lenguaje no tiene uno en la librería estándar del
  intérprete de los hooks, por conteo de líneas entre delimitadores y anotado como aproximación en el ADR). Se acepta un método largo idéntico a uno del mismo
  nombre en `HEAD` solo si ese método desaparece de su archivo original en el mismo diff (es una extracción).
- `catch` de la excepción base genérica (patrón `contenido.catchGenerico` del perfil).
- Asignación masiva abierta y campos de estado en la lista permitida (`contenido.asignacionMasiva`).
- SQL crudo con una variable interpolada en el primer argumento (`contenido.sqlInterpolado`).
- Salida sin escapar nueva en plantillas (`contenido.salidaSinEscapar`).
- `<!-- DOMINIO -->`: escrituras de un dato crítico fuera de su punto único.

### Resto de hooks

- **`formato-archivo`** (PostToolUse): formateador solo sobre el archivo editado; excluye plantillas
  que rompería, `vendor/` y `.claude/`. Si cambió el archivo, `additionalContext` "reformateado: relee
  antes del siguiente Edit" (evita fallos de `old_string`). Si falla: `systemMessage`, nunca bloquea.
- **`inicio-subagente`** (SubagentStart del implementador): guarda la huella (hash) de cada archivo
  modificado o nuevo en ese momento.
- **`revision-cierre`** (SubagentStop del implementador; en Stop lo llama `cierre-turno`): lee `git status --porcelain -z
  --untracked-files=all` y compara `HEAD` contra el disco con las mismas `reglas` (atrapa lo escrito
  por shell), más el chequeo de sintaxis. En modo `bloquear` (implementador) solo revisa los archivos
  que cambiaron desde la huella de `inicio-subagente` (no le atribuye cambios ajenos) y devuelve la
  lista; si al reintentar (`stop_hook_active`) la lista es idéntica, lo deja terminar y avisa, para no
  entrar en bucle. En modo `avisar` (sesión principal) emite `additionalContext`, una vez por estado
  del diff.
- **`contexto-sesion`** (SessionStart): comprueba el intérprete y sus extensiones; rama, último commit,
  número de archivos sin commit, estado contra el remoto tras un `git fetch` (solo con `startup`, con
  tope de tiempo y sin ningún diálogo de credenciales: `GIT_TERMINAL_PROMPT=0`, `GCM_INTERACTIVE=never`),
  plan de la rama (10.4: el de `docs/planes/` cuya cabecera dice `Rama: <rama>`; si no hay ninguno, lo
  dice y no adivina) con su "Estado" y sus últimas decisiones, la última entrada de la bitácora y la ruta
  de la memoria versionada. Con `compact`, también la ruta del CLAUDE.md núcleo (F-34 no aclara si
  `.claude/CLAUDE.md` cuenta como el de la raíz).
- **`pre-compactar`** y **`presupuesto-lectura`**: ver sección 10.
- **`instrucciones-cargadas`** (InstructionsLoaded, opcional, F-60): registra en la auditoría qué
  `CLAUDE.md` y qué `.claude/rules/*.md` se cargaron y por qué. Es la evidencia de que una regla por
  capa llegó al contexto (principio 12); no bloquea.
- **`auditar-config`** (ConfigChange, F-46): registra cada cambio de `user_settings`,
  `project_settings`, `local_settings` y `skills` en la auditoría, y bloquea la recarga solo si el
  cambio pone `disableAllHooks: true`, `enableAllProjectMcpServers: true` o un `allow` que abra una vía
  que el ADR declara fuera de alcance. El resto, solo registro. No ve lo que se guarda con "no volver a
  preguntar" en la misma sesión (F-41).
- **`cierre-turno`** (Stop, el único hook de ese evento): reúne en **un solo** `additionalContext` los
  avisos que en la v3 daban tres hooks, para no forzar varios turnos extra: (1) `revision-cierre` en modo
  `avisar`; (2) recordatorio de `qa-review` si hay cambios en capas con reglas o en la UI (y E2E +
  `validate-ux` con UI); (3) recordatorio de contexto: el diff toca código pero no el plan de la rama ni
  la bitácora (sección 10.6), con un `systemMessage` para mí ("falta /cerrar-sesion"). Una vez por estado
  del diff; nunca bloquea; < 10 s, timeout 15.

### Tests de los hooks (`tests/Hooks/`, en la suite normal y en el CI)

- Cada hook real se ejecuta como subproceso, con JSON por stdin, sobre un repo git temporal.
- Casos positivos, negativos y de falsos positivos (`echo`, mensajes de commit, comillas, heredocs, `bash -c`).
- Casos adversariales: variantes de flags y refspecs, intérpretes en línea con secretos, un skill que
  inyecta un comando prohibido (`PreSkillShellCommand`), el mismo comando prohibido lanzado por
  `Monitor`, una búsqueda recursiva sobre un `.env` de prueba (deny o ask según plataforma), borrado recursivo,
  escritura de **cada** fila de "Archivos de control" (Write/Edit y shell), `agent_type` de cada
  subagente y de una sesión con `--agent`, `replace_all`, CRLF.
- **Test de registro**: cada hook de `settings.json` existe, cada archivo de `.claude/hooks/` está
  registrado o es una librería, la tabla de hooks de `docs/contexto/README.md` coincide con
  `settings.json` (una sola fuente; el test detecta la deriva), `settings.json` declara
  `"disableAllHooks": false`, `"enableAllProjectMcpServers": false` y
  `"disableSkillShellExecution": true` (o hay ADR que lo reactiva), el matcher de `guardia-comandos`
  cubre cada herramienta de shell de la tabla de vías (sección 2) y está también en
  `PreSkillShellCommand`, cada herramienta de publicación de esa tabla y `Workflow` están en `deny`, existe
  `ConfigChange`, Stop tiene un solo hook, `AGENTS.md` y un
  CLAUDE.md no conviven sin `@AGENTS.md`, `.claude/stack.json` cumple su esquema, y en agentes y
  skills: el frontmatter solo usa campos documentados (F-29, F-53),
  ningún `allowed-tools` concede intérpretes con código en línea, `* run *` ni instaladores (F-37), y
  ningún skill precargado en un agente lleva `disable-model-invocation: true` (F-32).
- **Test de paridad** (Windows): cada permiso de `Bash(...)` tiene su gemelo en `PowerShell(...)` y
  viceversa. Es sintáctico: un comando que en PowerShell no corre igual (scripts de sh en `vendor/bin`)
  se anota aparte.
- **Plataforma**: si el equipo es Windows, el CI corre `tests/Hooks` también en `windows-latest`.
- **Agnosticismo**: la suite corre contra al menos dos perfiles de la sección 11 (el del proyecto y
  otro). Si un perfil nuevo obliga a tocar una guardia, es un defecto del núcleo.
