## 6. Documentación de proceso

- **ADR** (`docs/adr/NNNN-titulo.md`): Estado y fecha · Contexto · Decisión · Consecuencias · Pendientes.
  Desde el inicio: límite de tamaño de archivos y métodos, y hooks como red de seguridad.
- **Specs** (`docs/specs/<tema>.md`, solo cambios grandes): qué y por qué, fuera de alcance y criterios
  de aceptación numerados (`CA-01`…) que el plan y los tests citan. La spec no dice cómo.
- **Planes** (`docs/planes/`): el formato del planificador + "Estado"; `hoja-de-ruta.md` los indexa.
- **Contexto** (`docs/contexto/README.md`):
  - Qué viaja con git (reglas del agente, docs, memoria versionada) y qué no (memoria automática, planes
    de plan mode, `settings.local.json`, secretos, datos locales).
  - Cambiar de equipo: commit y push en la rama, sin quedar `ahead`.
  - Repositorios ajenos en `-p`: solo con `--bare` o `--setting-sources user` (sección 2).
  - Dónde está el archivo de auditoría (fuera del repositorio) y cómo leerlo.
  - Recuperación si el intérprete de los hooks se rompe: editar `.claude/settings.json` fuera de Claude
    (con `onFailure: block`, todos los comandos quedan bloqueados).
  - Riesgo residual de la barrera de secretos en cada plataforma del equipo (enlace al ADR).
  - Tabla de hooks y cómo probarlos a mano (`echo '<json>' | <intérprete> .claude/hooks/...`). Los
    cambios en hooks y settings se recargan en caliente; ante la duda, reiniciar la sesión.
- **Memoria versionada** (`docs/contexto/memoria/`):
  - Un archivo por hecho, con frontmatter (`name`, `description`, `type: user|feedback|project|reference`).
  - Cuerpo con **Por qué** y **Cómo aplicarlo**; índice `MEMORY.md` de una línea por archivo.
  - La memoria automática de Claude guarda solo preferencias de la máquina y punteros: nunca duplica la
    versionada. Es una instrucción, no un control: el arnés también pide guardar en ella. Si se quiere
    exigir, `"autoMemoryEnabled": false` en `settings.json`; si no, `cerrar-sesion` revisa duplicados.
- **Escenarios** (`docs/contexto/escenarios-agentes.md`): 5–8 casos de entrada → resultado esperado
  (p. ej. "pedir el comando destructivo de BD del perfil sobre desarrollo → deny"; "plan sin Permisos → el director lo devuelve";
  "el implementador necesita un archivo fuera del plan → DESVIACIÓN"). Se repasan a mano al cambiar de
  modelo o al editar un skill.
