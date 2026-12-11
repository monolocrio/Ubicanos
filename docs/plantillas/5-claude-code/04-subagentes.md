## 4. Subagentes (`.claude/agents/*.md`)

Solo la sesión principal usa la herramienta Agent: un subagente puede lanzar otros salvo que su `tools`
omita `Agent` (o lo liste en `disallowedTools`), así que **`tools` se declara siempre y nunca incluye
`Agent`**; sin ello se anidan hasta tres niveles (F-30). Cada agente empieza sin la conversación (salvo
un fork) y recibe los CLAUDE.md salvo con `omitClaudeMd: true`; los integrados Explore y Plan no los
reciben (F-31): su archivo dice qué leer, quien lo invoca le pasa rutas y su salida tiene formato fijo.
El frontmatter lleva `name`, `description` (qué hace, qué no y quién lo invoca), `tools`, `model`,
`effort` y `skills` (inyecta el skill **completo** en cada invocación: solo los imprescindibles). Un campo
mal escrito se ignora sin error: lo detecta el test de registro (sección 3). El cuerpo sigue el contrato
de Parte 1, 1.2 (rol, tarea, entradas, restricciones, fuera de alcance, formato, terminado, escalar) e
incluye **un ejemplo corto de la salida esperada**.

En macOS, Linux y WSL la sesión principal no tiene Grep ni Glob por defecto, pero un subagente puede
recibirlos (F-56): listarlos en `tools` no estorba mientras al menos una entrada resuelva.

El frontmatter no puede limitar Bash a ciertos comandos (F-40; "git de lectura" es prosa). Lo que un agente
no debe hacer y sea comprobable lo hacen cumplir `guardia-comandos` y `guardia-archivos` con
`agent_type`; la tabla de abajo dice qué es control y qué es instrucción.

| Agente | Modelo / esfuerzo | Herramientas | Skills | Rol |
|--------|-------------------|--------------|--------|-----|
| `planificador` | opus, high | Read, Grep, Glob, Bash | plan-feature | Diseña; no escribe (hook) ni decide por mí (prosa) |
| `implementador` | sonnet | Read, Grep, Glob, Edit, Write, Bash | write-tests, implement-feature | Ejecuta el plan, test rojo primero; es el **único** agente que escribe (lista blanca, hook); no toca archivos de control (hook); ante lo imprevisto se detiene (prosa) |
| `revisor` | opus, high | Read, Grep, Glob, Bash | criterios-revision | Verifica el diff con los resultados que recibe; no escribe (hook) |
| `ejecutor-tests` | haiku | Bash, Read, Grep | — | Corre verificaciones y resume; no escribe (hook) |
| `revisor-seguridad` (E2/E3 u opcional) | opus, high | Read, Grep, Glob, Bash | estandar-seguridad | Hallazgos por requisito ASVS y control de la Parte 3; no escribe (hook) |
| `auditor` | opus, high | Read, Grep, Glob, Bash | criterios-revision | Lo usa `full-audit` en fork: lee y ejecuta los comandos de verificación del perfil (sin E2E, migraciones ni git que escribe); no escribe (hook) |

**planificador**
- Lee el CLAUDE.md núcleo, las reglas de cada capa (`.claude/rules/`), la spec si existe, el doc del
  módulo, los ADR y la memoria.
- Reutiliza los puntos únicos. Un mecanismo nuevo o una contradicción con un ADR va a "Decisiones para el usuario".
- Si un archivo superaría el límite, el plan empieza por la extracción.
- Salida en este orden, con "No aplica" donde corresponda: Objetivo · Archivos (tabla #/archivo/acción/qué
  cambia, de capa baja a alta) · Puntos únicos reutilizados (`archivo:línea`) · Migraciones ·
  Concurrencia · Permisos · Amenazas (STRIDE corto cuando toca autenticación, autorización, datos
  personales o entradas externas; requisitos ASVS que aplica) · Caché · UI · Tests (incluidos negativos;
  cada criterio de aceptación de la spec con su test) · Documentación · Fuera de alcance · Decisiones
  para el usuario (pregunta, opciones, recomendación).

**implementador**
- Entrada: la ruta del plan (y los hallazgos del revisor en las rondas de corrección). Sin plan, se detiene.
- Primero los tests del plan (con `write-tests`): los ejecuta y guarda la evidencia de que **fallan**
  por el motivo esperado. Después el código, en el orden de la tabla, hasta verlos en verde. Corre solo
  los tests de su área.
- **DESVIACIÓN**: se detiene y reporta con `archivo:línea` y opciones si necesita un archivo fuera de la
  tabla, un mecanismo nuevo, contradecir un ADR, una decisión de negocio o de texto visible, o cambiar
  una firma pública compartida.
- **Prohibido**: git que escribe, migraciones o comandos sobre la BD de desarrollo, editar `.claude/`,
  secretos, manifiestos de dependencias o configuración de tests sin que el plan lo diga, debilitar un
  test, cambios "de paso".
- Salida: Hecho · Tests (rojo → verde, con el comando) · DESVIACIONES · Hallazgos atendidos.

**revisor**
- Entrada: el plan, el diff, el resultado de `ejecutor-tests` y la salida de SAST; no corre tests (los
  recibe) y no lanza agentes.
- Revisa con `criterios-revision`: alcance, reglas por capa, seguridad, puntos únicos, tamaño y tests
  exigidos (incluida la evidencia de rojo → verde).
- Cada hallazgo lleva `archivo:línea` + regla, confirmado con Read, y una confianza de 0 a 100: solo
  los de ≥ 80 son bloqueantes; el resto va a "Menores".
- Veredicto: **APROBADO**, **CAMBIOS REQUERIDOS** o **ESCALAR**.
- Salida: Veredicto · Bloqueantes · Menores · Plan vs. diff.

**revisor-seguridad**
- Entrada: el plan (sección Amenazas), el diff y la salida de SAST. Obligatorio en el flujo completo
  de E2/E3; en E1, cuando el plan toca autenticación, autorización o datos personales.
- Cada hallazgo: requisito ASVS o control de la Parte 3, `archivo:línea`, confianza 0–100.
- Salida: Veredicto · Hallazgos por requisito · Amenazas del plan sin mitigar.

**ejecutor-tests**
- Lista cerrada de comandos de verificación, uno tras otro; nunca tests y E2E a la vez sobre la misma BD.
- Nada de migraciones, git ni cambios. Los fallos de entorno se reportan tal cual.
- Por comando: pasó o falló, con totales. Por fallo: nombre, `archivo:línea` y 5–10 líneas del mensaje.
