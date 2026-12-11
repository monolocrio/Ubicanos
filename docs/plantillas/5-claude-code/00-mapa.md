# Parte 5 · Adaptador Claude Code

Todo lo que depende de Claude Code vive aquí. Las secciones conservan la numeración de la v2; el mapa no
lleva número para no confundirse con la sección 5 (skills).


## Mapa del núcleo a Claude Code

| Concepto del núcleo (Partes 1–4) | En Claude Code |
|----------------------------------|----------------|
| Instrucciones raíz | `.claude/CLAUDE.md` (o `@AGENTS.md` si hay otros agentes), sección 1 |
| Reglas por capa cargadas bajo demanda | `.claude/rules/<capa>.md` con `paths`, sección 1 |
| Capas de defensa 1, 2 y 4 (principio 3) | `permissions` deny/ask, `sandbox` (o barrera degradada en Windows nativo), modo `default`, sección 2 |
| Inventario cerrado de vías (principio 20) | Tabla "Vías de ejecución, lectura y salida", sección 2, y F-55..F-58 |
| Guardias (capa 3) y auditoría | Hooks de la sección 3 y `lib` |
| Roles (1.4) | Subagentes de la sección 4 |
| Dirección y flujos (1.5) | Skill `dirigir` y skills de ciclo, sección 5 |
| Revisión de cierre / auditoría completa | Skills `qa-review` / `full-audit`, sección 5 |
| Escritura de tests / validación de UX | Skills `write-tests` / `validate-ux`, sección 5 |
| Skills por especialidad (Parte 4) | `.claude/skills/estandar-*/SKILL.md` con `paths`, sección 5 |
| Perfil de stack (principio 15) | `.claude/stack.json`, sección 11 |
| Adopción gradual (1.6) | Modo de cada hook en el ADR: `observar` (solo auditoría), `avisar` (`ask` o `additionalContext`), `bloquear` (`deny` a subagentes y shell; `ask` a Write/Edit de la sesión principal) |
| Auditoría fuera del espacio de trabajo (principio 17) | `<estado del usuario>/claude-auditoria/<proyecto>/AAAA-MM.jsonl`, sección 3 |
| Hechos de la herramienta (principio 9) | Anexo F-NN |
