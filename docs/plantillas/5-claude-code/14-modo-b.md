## 14. Orden de trabajo, modo B (validar y completar)

1. La ronda única de "Modo de trabajo" (modo, reformulación y "Datos del proyecto").
2. **Inventario (solo lectura)** de las Partes 1–4 y de cada sección de esta Parte 5 (1 a 12). Incluye
   además:
   - Escala real del proyecto y de cada módulo contra la declarada, y qué filas de la Parte 2 faltan.
   - Qué filas de la Parte 3 aplican y cuáles no tienen verificación.
   - Qué controles están en observar, avisar o bloquear, y si alguno irreversible no bloquea.
   - Las rutas, clases y comandos citados en los CLAUDE.md siguen existiendo (lista los rotos).
   - Reglas repetidas entre skills, agentes y CLAUDE.md.
   - La tabla de hooks de la documentación coincide con `settings.json` y con el ADR.
   - Latencia medida de cada hook con un evento de ejemplo.
   - Qué pasa hoy si falta el intérprete o Git Bash (¿falla abierto?).
   - Qué avisos usan `systemMessage` esperando que los lea Claude.
   - Si `guardia-comandos` está también en `PreSkillShellCommand`, si su matcher cubre `Monitor` y si los
     skills inyectan comandos (`disableSkillShellExecution`).
   - Tabla de vías (sección 2): cada herramienta que ejecuta, lee o publica, contra la referencia de
     herramientas vigente; las que no tienen control. Flujos dinámicos: `disableWorkflows` en cada
     equipo y scripts en `.claude/workflows/` o `~/.claude/workflows/`.
   - Barrera de secretos por plataforma de cada equipo, probada con un `.env` de prueba: ¿una búsqueda
     recursiva por shell lo lee? En Windows nativo, ¿hay secretos reales dentro del árbol?
   - Dónde vive la auditoría y si el agente puede escribirla o borrarla.
   - Si algún skill en fork depende de lanzar otro agente, y si el flujo deja ver el test en rojo antes
     de implementar.
   - Revisión de instrucciones con `/doctor prompt-audit` (F-61): CLAUDE.md, reglas, skills y agentes.
   - Qué deny/ask del hook no tienen su regla nativa equivalente (capa 1) y si el sandbox está activo
     donde la plataforma lo permite.
   - Cuánto del núcleo nombra un framework en vez de leer `.claude/stack.json`.
   - `.mcp.json`, servidores aprobados y `enableAllProjectMcpServers` en todo ámbito; plugins y
     marketplaces instalados, con versión y origen (sección 12).
   - Skills, comandos y agentes que cargan los directorios de `--add-dir` o `additionalDirectories`
     (F-25).
   - `AGENTS.md` y CLAUDE.md: si conviven, ¿hay `@AGENTS.md`?
   - Si cada agente y skill sigue el contrato de Parte 1, 1.2 y trae su ejemplo de salida.
   - Qué archivos de control puede editar el agente sin confirmación, fila por fila de la tabla y
     probándolo con un evento de ejemplo, no leyendo el código.
   - **Todos los ámbitos**, no solo el del proyecto: `~/.claude/settings.json`, cada
     `.claude/settings.local.json` (también en los directorios desde los que se abre Claude, F-24) y el
     administrado si existe. Por cada `allow` y cada `allowed-tools` de un skill: si abre una vía que el
     ADR declara fuera de alcance, si da lectura fuera del proyecto (`Read(//…)`) o si es una aprobación
     puntual que no debió guardarse. También `disableAllHooks`, `additionalDirectories`, las
     herramientas MCP permitidas y los skills o agentes de usuario que sustituyen a los del proyecto.
   - La versión de Claude Code de cada equipo contra la mínima que exigen los hooks.
   - Duplicados entre la memoria automática y la versionada.
   - El nivel del análisis estático y el tamaño del baseline.
   - Continuidad (sección 10):
     - ¿Tienen los planes de las ramas activas "Estado" y "Decisiones" al día con el `git log`?
     - ¿Hay decisiones que solo existen en la memoria automática?
     - ¿Se registra el cierre del día?
     - En la memoria versionada, ¿qué correcciones mías se repiten y siguen sin convertirse en regla o hook?
     - En `docs/contexto/errores-caros.md`, ¿cada entrada tiene su contramedida verificada?
   - SAST, SBOM, tests de arquitectura y ADR de ASVS en el CI.
   - Esta misma plantilla: ¿cada fila del "Anexo · Hechos de la plataforma Claude Code" sigue siendo cierta en la
     versión instalada? Lo que cambió se corrige aquí antes de tocar la configuración (10.7, paso 5).
3. Entrega el **informe** (formato abajo) y espera mi aprobación. No guardes nada todavía. Cada hallazgo
   lleva un identificador (`H-01`…) que se conserva en el plan junto con su texto: un plan que cita
   identificadores sin la lista no deja verificar qué se corrigió.
4. Con lo aprobado, completa por fases:
   1. Seguridad (P1).
   2. Calidad del flujo (P2).
   3. Entorno de pruebas.
   4. Comodidad (P3).

   Cada hook nuevo o cambiado lleva sus tests antes de registrarse. Las acciones sobre el servidor
   (snapshots, despliegues, restauraciones) las ejecuto yo o pasan por ask: tú escribes los scripts y la
   documentación y me das los comandos exactos.
5. Al cerrar cada fase: verificaciones en verde, resumen y commit propuesto con rutas explícitas, sin hacerlo.

### Formato del informe (modo B)

Escala: ✅ existe y cumple · 🟡 parcial (qué falta) · ❌ falta y aplica · ⏸ no aplica en esta etapa ·
❔ sin verificar (qué acceso o comando hace falta). Prioridad: **P1** seguridad o pérdida de datos,
**P2** calidad o confiabilidad, **P3** comodidad. Esfuerzo: **S** < 1 h, **M** medio día, **L** más.

1. **Resumen**: tres líneas y una tabla de cobertura por fase del ciclo (requisitos, diseño,
   implementación, pruebas, revisión, seguridad, control de versiones, CI, documentación,
   mantenimiento, entorno de pruebas, escala, normas), con un porcentaje estimado y su justificación. Las fases ⏸
   se nombran aparte, fuera del cálculo.
2. **Inventario**: `Sección · Elemento · Veredicto · Evidencia (archivo:línea o comando) · Qué falta`.
3. **Propuestas**: `Elemento · Propuesta · Prioridad · Esfuerzo · Archivos que crearía o cambiaría`.
4. **Hallazgos fuera de las Partes 1–5**, con el mismo formato.
5. **Decisiones para el usuario**: pregunta, opciones y recomendación.
6. **Plan por fases**, solo con lo ❌ o 🟡.

Si lo apruebo, guárdalo en `docs/planes/configuracion-claude.md`.
