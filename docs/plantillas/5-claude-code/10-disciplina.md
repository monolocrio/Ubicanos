## 10. Disciplina de trabajo y continuidad

Esta sección corrige los errores que más trabajo cuestan: perder el contexto, repetir trabajo por no
entender la solicitud, leer el proyecto completo sin necesidad y no dejar escrito lo decidido. Las reglas
van en una sección "Forma de trabajo" del CLAUDE.md núcleo (≤ 12 líneas) y lo comprobable va en hooks.

### 10.1 Entender antes de actuar

- **Solicitud no trivial** (más de un archivo, ambigua o con entregable): antes de leer código a fondo
  o de escribir, reformula la solicitud en 3–5 líneas y espera mi confirmación. Incluye:
  - qué entendiste;
  - el entregable y su **formato** (respuesta en el chat, archivo nuevo, edición de uno existente);
  - qué queda fuera;
  - qué ya existe y se reutiliza.
- **Solicitud trivial o inequívoca**: actúa sin preguntar.
- **Autonomía**: lo que tiene un valor por defecto convencional, o se resuelve leyendo el código, los
  ADR, el plan o la memoria, lo decides tú y lo dices en una línea. Solo me preguntas lo que es mío
  (principio 7: negocio, texto visible, trade-offs, excepciones a un ADR) o lo irreversible (principio 8).
  Al entregar, separa lo **verificado** (con el comando o la lectura que lo prueba) de lo **no
  verificado**; nunca presentes como hecho algo que no probaste.
- **No crear archivos que no pedí.** Si el formato de entrega es ambiguo, pregunta o responde en el
  chat. "Uno" significa uno: si hace falta otro, dilo antes.
- Las preguntas van en una sola ronda, con opciones y una recomendación.
- Al terminar, contrasta el resultado con la reformulación aprobada y di qué cambió y por qué.

### 10.2 No repetir trabajo

Antes de proponer o implementar, busca si ya se hizo o se decidió y cita lo encontrado. Si contradice
algo decidido, lo planteas como decisión; no lo rehaces en silencio. Dónde buscar:

- `docs/planes/` (estado y decisiones);
- `docs/adr/`;
- la memoria versionada;
- `git log --oneline --grep=<tema>`;
- ramas abiertas.

### 10.3 Lectura dirigida (presupuesto de contexto)

- Orden: el índice (`docs/arquitectura/README.md`) → el doc del módulo → `Grep`/`Glob` → `Read` del
  archivo o del rango de líneas que importa.
- Prohibido leer el proyecto completo o carpetas enteras "para entender", salvo en `full-audit` o si
  lo pido yo.
- Para barridos amplios, un subagente de exploración que devuelva conclusiones y rutas, no volcados.
- Para navegar símbolos (definiciones, referencias), el plugin LSP oficial del lenguaje que declara el
  perfil, antes que un MCP de búsqueda de terceros.
- No releas lo que ya está en el contexto sin un motivo (cambió el archivo o hubo una compactación).
- Las salidas largas (tests, logs) pasan por `ejecutor-tests` o se filtran: solo totales y fallos.
- **Hook opcional `presupuesto-lectura`** (PostToolUse Read|Grep|Glob|Bash): cuenta las lecturas, y
  de Bash solo los comandos cuyo programa real está en `programasLectura` del perfil, porque en macOS,
  Linux y WSL las búsquedas van por Bash (F-56). Cuenta desde la
  última edición o el último mensaje mío (lo reinicia el mismo script registrado también en
  UserPromptSubmit). Ignora las lecturas de subagentes (`agent_id` presente): ni las cuenta ni avisa en
  ellos. Al superar un umbral (p. ej. 25), emite `additionalContext` para Claude ("¿sigue siendo
  necesario leer más? resume lo que ya sabes"). Nunca bloquea.

### 10.4 Estado escrito: el plan de la rama es la memoria de trabajo

- Cada rama tiene `docs/planes/<tema>.md` cuya cabecera lleva la línea `Rama: <nombre-de-la-rama>`
  (una por rama si el plan abarca varias). Así los hooks y skills encuentran el plan sin adivinar
  (`git grep --untracked -l "^Rama: <rama>$" docs/planes/`, para encontrar también un plan recién creado
  sin `git add`); sin coincidencia, lo dicen. Tiene tres secciones que se
  actualizan **durante** el trabajo, no solo al final:
  - **Estado**: hecho, en curso y siguiente paso concreto.
  - **Decisiones**: fecha, decisión, motivo y quién decidió.
  - **Pendientes**.
- Cada decisión que tome (respuesta a una pregunta, aprobación de un plan, cambio de alcance) se anota
  **en el momento** en "Decisiones". Si afecta a más de una rama, también va en la memoria versionada.
  Si es arquitectónica, va en un ADR.
- La conversación no es un lugar de almacenamiento: lo que no está escrito en el repo se da por perdido.

### 10.5 Resistir la pérdida de contexto

- El plan de la rama tiene que estar al día **antes** de que llegue la compactación (10.4): PreCompact
  no le da a Claude un turno para escribirlo.
- **Hook `PreCompact`** (`pre-compactar`): guarda `git status` + la rama en el temporal e imprime por
  stdout instrucciones para el resumen (≤ 10.000 caracteres): "conserva el siguiente paso, las
  decisiones tomadas que aún no estén en el plan y los archivos en curso". No usa `systemMessage`
  (se descarta) ni bloquea.
- **`contexto-sesion`** (también con `compact`, `resume` y `fork`) imprime:
  - el plan de la rama y su "Estado" (siguiente paso incluido);
  - las últimas decisiones;
  - la última entrada de la bitácora;
  - los archivos sin commit.
- Tras una compactación, no confíes en el resumen para afirmar nada del código: relee los archivos
  que vayas a tocar y el plan de la rama. El CLAUDE.md de la raíz se reinyecta solo; los de subcarpetas
  vuelven al tocar de nuevo un archivo de esa carpeta (F-33, F-34). Como no está claro que
  `.claude/CLAUDE.md` cuente como el de la raíz, `contexto-sesion` con `compact` repite su ruta.
- Las sesiones largas se dividen por hitos: al cerrar un hito, actualizar el plan y proponer commit.
  Un tema distinto va en una sesión nueva.

### 10.6 Cierre del día (skill `cerrar-sesion`)

Lo lanzo yo (`/cerrar-sesion`, con `disable-model-invocation: true`) al terminar el día o antes de
cambiar de equipo. Pasos:

1. Actualizar "Estado", "Decisiones" y "Pendientes" del plan de cada rama tocada hoy.
2. Escribir `docs/contexto/bitacora/AAAA-MM-DD.md`, con un máximo de 15 líneas:
   - qué se hizo (con commits);
   - las decisiones (con enlace al plan o ADR);
   - lo que quedó a medias y el siguiente paso;
   - los bloqueos.
3. Pasar a la memoria versionada lo aprendido del negocio o de mis preferencias. Revisar que lo que la
   memoria automática guardó hoy esté también en la versionada, o no haga falta.
4. Revisar si algo de lo hecho deja desactualizado un CLAUDE.md, un doc de arquitectura o la
   hoja de ruta, y listarlo.
5. Proponer el commit y el push de la rama, con rutas explícitas y sin hacerlos, y confirmar que no
   queda `ahead`.

**Recordatorio de contexto** (parte del hook `cierre-turno`, Stop): si el diff toca código pero no el
plan de la rama ni la bitácora del día, añade al aviso único para Claude "actualiza el Estado del plan"
y un `systemMessage` para mí ("falta /cerrar-sesion", porque ese skill solo lo lanzo yo). Una vez por
estado del diff; nunca bloquea.

### 10.7 Errores caros (skill `error-caro`)

Un error es **caro** si obligó a rehacer trabajo, puso en riesgo datos, secretos o la configuración, o me
obligó a supervisar lo que debía salir bien solo. Una corrección menor ("no era eso") se guarda en la
memoria versionada como `feedback` (**Por qué** + **Cómo aplicarlo**); un error caro pasa por el skill.

Lo lanzo yo (`/error-caro`, con `disable-model-invocation: true`). Cuando corrijo un error tuyo, tú lo
propones en una línea, sin ejecutarlo. Pasos:

1. **Hechos**: qué pasó, qué costó, quién lo detectó (yo, una revisión, un test). Sin atenuantes.
2. **Causa raíz por capas**, marcando cuál falló: no existía regla · la regla era solo prosa · había un
   control y algo lo anuló (otro ámbito de permisos, una versión, un camino que no pasa por el hook) · lo
   verificó el mismo que lo escribió · la afirmación salió de la memoria y no de una fuente.
3. **¿Se repite?** Busca en `docs/contexto/errores-caros.md` y en la memoria versionada (`feedback`). Si la
   lección ya existía, la contramedida **tiene que ser un control**: más prosa no cuenta.
4. **Contramedida**, de la más fuerte a la más débil: hook o test que reproduce el error · paso
   obligatorio de un skill con criterio de salida comprobable · línea en un CLAUDE.md · solo memoria. Si
   eliges una débil, justifica por qué no cabe una más fuerte.
5. **Si el error nace de la configuración, la corrección empieza por esta plantilla** y de ahí baja al
   repositorio; una configuración que diverge de su plantilla repite el error en el próximo proyecto. Si
   la plantilla no está en el repositorio, la corrección se me entrega en el chat como parche.
6. **Registro** en `docs/contexto/errores-caros.md`: `ID (EC-NN) · fecha · error · costo · causa ·
   contramedida · control o instrucción · verificada (sí/no, con qué)`. En la memoria versionada, una
   entrada `feedback` de una línea que apunta a `EC-NN`, sin repetir el texto (principio 1).
7. **Criterio de salida**: la contramedida está verificada:
   - control: el test falla sin ella y pasa con ella, o el hook se probó con un evento de ejemplo;
   - instrucción (skill, CLAUDE.md, plantilla): un caso nuevo en `escenarios-agentes.md` que la
     ejercita, y la revisión independiente del documento cambiado (principio 13) hecha y guardada;
   - si nada de eso se puede hacer todavía, el registro dice ❔ y qué falta.

   Commit propuesto, sin hacerlo.
