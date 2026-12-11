## 5. Skills (`.claude/skills/<nombre>/SKILL.md`)

- **Frontmatter** (campos documentados en F-53; un campo mal escrito se ignora sin error): `name` +
  `description`, que dice **qué produce y cuándo NO** (nombrando el skill vecino); `when_to_use` para las
  frases que lo disparan. `description` + `when_to_use` se truncan a 1 536 caracteres: lo importante,
  primero. `paths` limita un skill a los archivos de una capa.
- **Skills caros o que solo lanzo yo**: `disable-model-invocation: true`.
- **Skills que orquestan** (`qa-review`, `dirigir`): corren en la conversación principal, porque solo
  ella puede lanzar subagentes (sección 4). Pasan rutas, no resúmenes, y cada subagente devuelve su
  salida corta.
- **Skills que leen mucho sin orquestar** (`full-audit`): `context: fork` y `agent: auditor`, para que
  corran aislados y devuelvan solo el informe. Un skill en fork nunca depende de lanzar otro agente.
- **Conocimiento compartido sin invocación** (`criterios-revision`): `user-invocable: false`; lo
  precargan `revisor` y `auditor` (`skills`), y `qa-review` lo cita. Una regla, un lugar (principio 1).
- **Comandos inyectados** (`` !`cmd` ``): apagados con `disableSkillShellExecution: true` (F-57). Si un
  ADR los reactiva: solo de lectura, pasan por las reglas nativas y por `guardia-comandos` vía
  `PreSkillShellCommand` (F-45). `allowed-tools` nunca concede intérpretes en línea, `* run *` ni
  instaladores (F-37).
- `SKILL.md` < 500 líneas; el material de referencia, en archivos aparte del mismo directorio.
- **Cuerpo**: Cuándo usarlo · Pasos numerados (que apuntan a las reglas, sin copiarlas) · Criterio de salida.

```
plan-feature → design-ux (si hay UI) → write-tests (rojo) → implement-feature (verde) → validate-ux (si hay UI) → qa-review → commit propuesto
```

| Skill | Qué hace | Criterio de salida |
|-------|----------|--------------------|
| `plan-feature` | Alcance y diseño antes de codificar: spec con criterios de aceptación numerados si el cambio es grande (`docs/specs/`), módulo, ADR, capas, concurrencia, migración y backfill, permisos, amenazas, caché, UI | Plan aprobado por mí |
| `design-ux` | Quién usa la pantalla, dispositivo, qué ve cada rol, estados vacío/bloqueo/error, textos | Diseño y textos decididos por mí |
| `implement-feature` | Orden por capas y qué reglas de `.claude/rules/` aplican en cada una; parte de tests ya en rojo | Código del plan, sin salirse del alcance, con los tests del plan en verde |
| `write-tests` | Organización de `tests/`, datos de prueba, integración sin mocks del dominio, negativos obligatorios. **Test rojo primero**: se ve fallar antes de implementar | Lógica nueva con test, incluido el negativo, y evidencia de que falló antes |
| `validate-ux` | Navegador con roles reales y anchos acordados | Flujo probado |
| `qa-review` | Cierre de **un** diff, en la conversación principal: 1) `ejecutor-tests` (tests, estilo, análisis estático, SAST sobre el diff, cobertura); 2) `revisor` con el plan, el diff y esas salidas; 3) `revisor-seguridad` si la escala o el plan lo exigen. Los criterios (reglas por capa, requisitos ASVS del plan, SQL interpolado, salida sin escapar, secretos, catch genérico, logs sensibles, IDOR, SSRF, docs) viven en `criterios-revision` | Todo en verde, veredicto APROBADO y lista de archivos para el commit |
| `full-audit` | Auditoría del proyecto o un módulo en 9 dimensiones (calidad, seguridad, arquitectura, cumplimiento, proceso, rendimiento, mantenibilidad, entorno, pruebas), severidad 🔴/🟡/🔵; lo decidido en un ADR se cita. `disable-model-invocation: true`, `context: fork`, `agent: auditor` | Informe verificado en archivos reales y con la salida de cada comando |
| `criterios-revision` | Lista de comprobación de la revisión de cierre (ver arriba). `user-invocable: false` | — (lo usan `revisor`, `auditor` y `qa-review`) |
| `depurar` | Método para un fallo: reproducir → aislar → hipótesis → causa raíz → test que lo reproduce → corrección. Prohibido corregir sin causa raíz | Causa raíz escrita, test rojo → verde |
| `dirigir` | Orquesta los subagentes (ver abajo). Se activa con "con el equipo" o `/dirigir` | Cambio aprobado por el revisor y commit propuesto |
| `cerrar-sesion` | Cierre del día o antes de cambiar de equipo (sección 10.6). `disable-model-invocation: true` | Plan y bitácora al día, memoria revisada, commit propuesto |
| `error-caro` | Convierte un error caro en una contramedida, de preferencia un control (sección 10.7). `disable-model-invocation: true` | Entrada en el registro con la contramedida probada, o ❔ con lo que falta para probarla |

**`dirigir`**: el director no escribe código ni tests (solo `docs/planes/` y `docs/contexto/`). Las
desviaciones las decido yo (opciones + recomendación) y se anotan en el plan. A cada subagente se le pasa
la **ruta** del plan, no un resumen, con el contrato de Parte 1, 1.2. Elige el flujo de Parte 1, 1.5
y lo dice. Flujo completo:

1. Contexto: `git status`, hoja de ruta y memoria.
2. `planificador`.
3. **Puerta 1**: mi sí explícito; el plan se guarda en `docs/planes/<tema>.md`.
4. `implementador`: tests del plan en rojo (con evidencia), después el código hasta verde.
5. `ejecutor-tests`.
6. `revisor`, con un máximo de 2 rondas de corrección (cada ronda vuelve a pasar por
   `ejecutor-tests`); ESCALAR → a mí. Después, `revisor-seguridad` cuando la escala o el plan lo
   exigen (Parte 1, 1.4).
7. `validate-ux` si hay UI.
8. Cierre y commit propuesto, sin hacerlo.

**Skills por especialidad** (Parte 4): `.claude/skills/estandar-<especialidad>/SKILL.md`, con `paths`
tomados de las capas del perfil, para que se carguen solo al tocar esos archivos. Se crean solo los
que el proyecto usa.
