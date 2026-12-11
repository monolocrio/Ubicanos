## 12. Extensiones de terceros

Plugins, marketplaces, servidores MCP, skills y agentes ajenos (principio 16). Criterio para que una
entre:

1. ADR: qué hace, qué datos salen de la máquina y a dónde, qué escribe, cómo se desinstala.
2. Versión o SHA fijado. Prohibido `@latest`, `curl | bash` y cualquier instalador (`npx …`) que escriba
   `.claude/` o `~/.claude/`.
3. Mantenida (último cambio < 6 meses), licencia declarada, código leído antes de usarla.
4. Ningún `allow` amplio ni `allowed-tools` que abra una vía fuera de alcance.
5. Preferir primera parte: plugins oficiales internos de Anthropic y LSP oficiales antes que terceros.
6. Una idea ajena (un método de depuración, un formato de spec) entra como skill propio de < 500 líneas,
   con su escenario en `escenarios-agentes.md` y revisión independiente (principio 13).

Plugins: sus hooks y `bin/` viven fuera del repositorio y `bin/` entra al `PATH` de Bash (F-54); por eso
`~/.claude/plugins/` está en "Archivos de control". Si hay settings administrados, `strictKnownMarketplaces`
limita los orígenes (F-54). Un servidor MCP que envía código o consultas a un servicio externo exige ADR y
va en el ámbito de usuario, no en `.mcp.json` del proyecto.

Alternativa para cuando haya varios proyectos: empaquetar el núcleo como plugin propio en un marketplace
privado (versión fijada, `engines` con la versión mínima) y un plugin o perfil por stack. Mientras haya
uno o dos proyectos, se mantiene todo dentro del repositorio, que deja todo bajo "Archivos de control".
