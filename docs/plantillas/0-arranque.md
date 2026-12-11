# Parte 0 · Arranque (lo único que se pega)


Vas a dejar la configuración de trabajo con agentes de este repositorio completa y verificable, con el
núcleo universal de la Parte 1 y el adaptador de Claude Code de la Parte 5: memoria del
proyecto (CLAUDE.md), permisos, hooks, subagentes, skills, la documentación que los sostiene, la calidad
en el CI y el entorno de pruebas. Todo cambio no trivial pasa por plan → implementación → verificación →
revisión, con puertas de aprobación mías. Los errores caros (borrar datos, filtrar secretos, romper una
invariante) los frenan los hooks, no la buena memoria del agente.

No implementes lógica de negocio. Donde una regla dependa del dominio, deja `<!-- DOMINIO: ... -->` y
pregúntame.

## Modo de trabajo

**Paso previo.** Comprueba que existe `docs/plantillas/README.md` con los archivos que indexa. Si falta
alguno, **detente** y pídeme que copie la plantilla: no la reconstruyas de memoria (principio 9).

Después mira si existe `.claude/` (o `CLAUDE.md` en la raíz):

- **Modo A, desde cero**: no hay configuración. Crea todo según las Partes 1–5, por fases (ver
  Parte 5, "Orden de trabajo, modo A").
- **Modo B, validar y completar**: ya hay configuración. **No sobrescribas nada.** Primero haz un
  inventario de solo lectura comparando lo existente contra las Partes 1–5, entrégame el informe y
  espera mi aprobación. Después completa solo lo aprobado, por fases (ver Parte 5, "Orden de trabajo, modo B").
  Lo que exista con otro nombre o forma pero cumpla el mismo fin cuenta como existente: no lo dupliques.

Aplica desde ya la Parte 1 y la Parte 5, sección 10 ("Disciplina de trabajo y continuidad"), a esta
misma tarea. Tu primer
mensaje es **una sola ronda**: el modo detectado, la escala propuesta (Parte 2) con su motivo, la reformulación de 10.1 y lo que falte de "Datos del
proyecto", con opciones y recomendación.

## Datos del proyecto (rellenar)

- Nombre: `Mono Loçrio · sitio web (repositorio monolocrio/Ubicanos)`
- Etapa: `en producción`: GitHub Pages publica `main` en `https://monolocrio.github.io/Ubicanos/`;
  todo push a `main` es un despliegue
- Escala (Parte 2): `E1 ligero`; módulos con escala mayor: `ninguno`. Las exigencias de E1 que no
  aplican a un sitio estático (migraciones, FK, capas con tests de arquitectura, logs estructurados) se
  anotan como "no aplica" con su motivo en el ADR de escala
- Herramienta de agente: `Claude Code (Parte 5)`
- Stack y versiones: `HTML5, CSS y JavaScript sin build ni dependencias; GitHub Pages (Jekyll por
  defecto, configurado en _config.yml)`
- Perfil de stack (Parte 5, sección 11): `ninguno de los existentes: sitio estático` (definir uno mínimo)
- Comandos:
  - servidor local: `php -S localhost:8000` desde la raíz (o Laragon)
  - validar HTML: `npx html-validate index.html Menu.html`
  - enlaces rotos: `lychee --no-progress index.html Menu.html` (en CI: `lycheeverse/lychee-action`)
  - tests, estilo, análisis estático, build, E2E, auditoría de dependencias: `no aplica`
- Capas con reglas propias (carpetas): `index.html y Menu.html (páginas publicadas), img/ (imágenes
  publicadas), sitemap.xml, _config.yml (qué se publica)`
- Bases de datos: `ninguna`
- Archivos de secretos: `ninguno hoy`; se bloquean igual `.env, .env.*` por si aparecen
- Ramas compartidas (nunca push directo): `main`. Todo cambio va por rama + PR, también las ediciones
  desde la web de GitHub; se activa protección de rama en GitHub (PR obligatorio, CI en verde)
- Idioma de respuestas, documentación y commits: `español`
- Personas y equipos: `1 persona, 2 equipos`
- Intérprete para los hooks: **uno solo para todos los proyectos, independiente del stack**, en el PATH
  de todas las terminales: `php` (PHP 8.3 de Laragon; los hooks se crean en `.claude/hooks/`, forma exec;
  excepción a la recomendación de Python 3)
- Plataforma local **de cada equipo**: `Windows nativo con Git Bash y PowerShell` (los dos equipos);
  ¿Git Bash en todos los equipos Windows?: `sí`. Windows nativo no tiene sandbox: se aplica la barrera
  degradada de la Parte 5, sección 2, y su riesgo residual va al ADR
- Modos de permiso admitidos: `default y plan`
- Versión de Claude Code **en cada equipo**: extensión de Claude Code para VS Code en los dos equipos;
  equipo 1: `2.1.345`; equipo 2: `<versión de la extensión>` (se anotan en el ADR de hooks; la mínima es
  **2.1.332** en todos: `PreSkillShellCommand`, F-45)
- ¿Otros agentes de código usan el repositorio (Codex, Cursor, Copilot…)?: `no` (política
  AGENTS.md, Parte 5, sección 1)
- ¿Hay settings administrados por una organización?: `no`: proyecto personal en cuenta personal (habilitan `requiredMinimumVersion`,
  `strictKnownMarketplaces`: F-48, F-54)
- CI: `GitHub Actions` con dos controles en cada PR: validar HTML y enlaces rotos
- Servidor de pruebas (si existe): `ninguno` (se prueba en local con el servidor de arriba)
- Scripts de despliegue existentes: `ninguno`; despliega GitHub Pages automáticamente desde `main`


**Orden de lectura para ti**: ahora `docs/plantillas/1-nucleo.md` completo y
`docs/plantillas/5-claude-code/` sección 10 ("Disciplina de trabajo y continuidad"). `2-escalas.md` al
fijar la escala. Del resto de `5-claude-code/`, solo la sección que pide la fase en curso. No cargues el
anexo salvo para verificar un hecho de la plataforma. Nunca leas la carpeta entera.

**Fin de la Parte 0.**
