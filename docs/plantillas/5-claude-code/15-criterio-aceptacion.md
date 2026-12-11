## 15. Criterio de aceptación (ambos modos)

**Verificable con un comando o test:**

- `settings.json` es JSON válido y declara `"disableAllHooks": false`,
  `"enableAllProjectMcpServers": false` y `"disableSkillShellExecution": true` (o hay ADR que lo
  reactiva).
- Cada vía de la tabla de vías (sección 2) tiene su control; las herramientas de publicación y
  `Workflow` están en `deny` (y `disableWorkflows: true` en el ámbito de usuario de cada equipo); el matcher de `guardia-comandos` cubre `Bash`, `PowerShell` y `Monitor`.
- La suite de hooks pasa (también en Windows si aplica) contra al menos dos perfiles y cubre deny, ask,
  falsos positivos, adversariales (incluidos un comando inyectado por un skill y uno lanzado por
  `Monitor`), registro y paridad.
- Cada deny o ask del hook que se puede escribir como patrón tiene su regla nativa equivalente.
- En macOS, Linux o WSL2, el sandbox está activo con `failIfUnavailable`, sin reintento fuera de él y
  con `denyRead` de los secretos del perfil; en Windows nativo, la barrera degradada está aplicada
  (secretos reales fuera del árbol, ask en búsquedas recursivas por shell) y el ADR registra el riesgo
  residual; en E2/E3, WSL2 o ADR con fecha de revisión.
- Barrera de secretos, en cada plataforma del equipo: con un `.env` de prueba con un marcador, una
  búsqueda recursiva por shell no devuelve el marcador sin confirmación, y `.env.example` se sigue
  leyendo.
- Un deny deja su línea en el archivo de auditoría, fuera del espacio de trabajo; un subagente o un
  comando de shell que intenta escribirla recibe deny.
- Un subagente distinto de `implementador` que intenta escribir recibe deny (lista blanca).
- Ningún skill con `context: fork` lanza agentes; `qa-review` corre en la conversación principal.
- Stop tiene un solo hook.
- Un hook que no puede arrancar bloquea la herramienta (`onFailure`). **Lo pruebo yo, fuera de la
  sesión** (si lo hiciera Claude renombrando el intérprete, se bloquearía también el comando que lo
  devuelve a su nombre). En `-p` todo lo que pide aprobación se rechaza igual, así que la prueba usa
  un comando ya permitido y un control: `claude -p --allowedTools "Bash(echo *)" --settings <json>` con un
  hook PreToolUse de Bash cuyo `command` no existe, pidiendo `echo ok`. Sin `onFailure` el `echo` corre;
  con `"onFailure": "block"` se rechaza y el motivo nombra el hook. Fecha y versión en el ADR.
- En cada equipo: ni `allow` de ningún ámbito ni `allowed-tools` abren una vía que el ADR declara fuera de
  alcance; existe el `deny` absoluto de secretos en el ámbito de usuario y funciona en los dos sentidos;
  ningún ámbito pone `disableAllHooks: true`; `disableBypassPermissionsMode` está en `"disable"`; no hay
  plugins sin versión fijada; la versión de Claude Code es ≥ 2.1.332. Esto vive fuera
  del repositorio: se comprueba con el usuario en cada equipo, no en el CI.
- Cada fila de "Archivos de control" tiene un test de Write/Edit y otro de escritura por shell.
- Test de la plantilla (si se versiona en el repositorio): cada fila del anexo tiene una URL de
  `code.claude.com/docs`, el nombre de una página cuya URL aparece en una fila anterior, o ❔; cada `F-NN`
  citado en el cuerpo existe; el anexo declara fecha y versión de verificación.
- Revisión independiente de esta plantilla hecha y guardada con ID (principio 13) antes de aplicarla.
- Ningún subagente tiene `Agent` en `tools`.
- El CI corre lo que exige "Terminado significa", más SAST, tests de arquitectura y SBOM.
- Ningún secreto, host ni IP en el repositorio ni en la configuración del agente (gitleaks).

**Revisión humana (juicio):**

- Confirmo en `/hooks` que los hooks están cargados (es un menú interactivo: no lo puede abrir Claude).
- Ningún skill o agente repite una regla que ya vive en un CLAUDE.md o en `.claude/rules/`.
- Ninguna guardia, regla o skill del núcleo nombra un framework: lo concreto está en el perfil.
- Cada agente tiene salida con formato fijo y su lista de prohibiciones, marcada como hook o prosa.
- Si hay servidor de pruebas, se puede desplegar, probar y revertir siguiendo solo la documentación.
- Todo lo que depende del negocio está marcado `<!-- DOMINIO -->`, no inventado.
- En modo B, cada veredicto ✅ tiene evidencia; nada se sobrescribió sin aprobación.
- Una sesión nueva (o tras una compactación) sabe qué sigue leyendo solo lo que imprime `contexto-sesion`
  y el plan de la rama, sin que yo lo repita.
- Cada decisión tomada está escrita en el plan, un ADR o la memoria versionada, con fecha.
- Esta misma tarea cumplió la sección 10.1: reformulaste antes de empezar y entregaste solo lo pedido.
- La escala está fijada en un ADR y cada exigencia comprobable de su fila (Parte 2) tiene control.
- Ningún archivo de las Partes 1–4 nombra archivos, eventos, claves ni skills de una herramienta; lo de
  Claude Code está en esta Parte 5 y se enlaza por el "Mapa del núcleo".
- Ningún archivo de `docs/plantillas/` supera el presupuesto de lectura de una sesión: se lee por partes
  porque está partido, no porque una instrucción lo pida.
