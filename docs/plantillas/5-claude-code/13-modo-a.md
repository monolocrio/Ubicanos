## 13. Orden de trabajo, modo A (desde cero)

1. La ronda única de "Modo de trabajo" (modo, reformulación y "Datos del proyecto").
2. **Fase A, núcleo**: `.claude/CLAUDE.md` (y `AGENTS.md` según su política), `.claude/stack.json` del
   perfil, `.gitignore` (`settings.local.json`, secretos), esqueleto de `docs/` (la plantilla ya está
   en `docs/plantillas/`: paso previo de la Parte 0), `settings.json` con permisos (incluidos los `deny`
   y `ask` nativos de la capa 1 y la tabla de vías de la sección 2), sandbox donde exista o barrera
   degradada en Windows nativo (secretos reales fuera del árbol), `"disableAllHooks": false`,
   `"enableAllProjectMcpServers": false` y `"disableSkillShellExecution": true`. **Ámbito de usuario, en
   cada equipo** (fuera del repositorio: me das los cambios exactos y los aplico yo): `deny` absoluto de
   secretos (sección 2), revisión de sus `allow`, `disableAllHooks` (en el de usuario y en
   `.claude/settings.local.json`, que tiene más precedencia que el proyecto: F-20) y skills o agentes con
   el mismo nombre que los del proyecto, plugins instalados y su versión, `disableBypassPermissionsMode`,
   `"disableWorkflows": true` (mientras F-58 no esté confirmado),
   la versión de Claude Code contra la mínima (2.1.332) y el directorio de auditoría fuera del
   espacio de trabajo. Muéstrame el resultado.
3. **Fase B, hooks**: `lib` (con auditoría fuera del espacio de trabajo), `reglas*`, los hooks de la
   sección 3 (incluidos `Monitor` en el matcher, `PreSkillShellCommand`, `auditar-config` y el único
   hook de Stop), sus tests (registro, paridad, adversariales, barrera de secretos por plataforma y
   agnosticismo con dos perfiles) y el ADR con las capas del principio 3 y el riesgo residual por
   plataforma.
   Registra un hook en `settings.json` solo cuando sus tests pasen, y pruébalo a mano con un JSON de ejemplo.
   Cada hook entra en el modo que dice Parte 1, 1.6: secretos, borrado irreversible, push forzado o a
   ramas compartidas y archivos de control, en `bloquear` (deny a subagentes y shell, ask a Write/Edit
   de la sesión principal); el resto, en `observar`, con su avance anotado en el ADR.
4. **Fase C, skills y agentes**, en el orden del ciclo de vida; después los skills por especialidad
   que el proyecto usa (Parte 4); `dirigir` al final.
5. **Fase D**: `.claude/rules/<capa>.md` con `paths` y `<!-- DOMINIO -->`, `docs/contexto/README.md`, escenarios y la
   continuidad de la sección 10 (`cerrar-sesion`, bitácora, `pre-compactar`, `cierre-turno`,
   `error-caro` y `docs/contexto/errores-caros.md` vacío con su encabezado).
6. **Fase E, CI y repositorio**: sección 7 (SAST, arquitectura, SBOM y ADR de ASVS incluidos).
7. **Fase F, entorno de pruebas**: sección 8, si hay servidor.
8. **Fase G, escala y normas**: lo que la escala exige y es comprobable (contratos y su detector de
   cambios incompatibles, tests de estados, auditoría de negocio) entra al CI; un ADR fija la escala,
   el nivel ASVS y qué filas de la Parte 3 aplican.
9. Al cerrar cada fase: verificaciones en verde, resumen y commit propuesto con rutas explícitas, sin hacerlo.
