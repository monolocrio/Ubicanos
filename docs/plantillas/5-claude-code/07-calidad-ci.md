## 7. Calidad en el CI y el repositorio

| Elemento | Referencia |
|----------|------------|
| Pipeline | Lo mismo que "Terminado significa": audits, estilo, análisis estático, build, tests (incluido `tests/Hooks`) con cobertura y E2E. Actions fijadas por SHA, `permissions: contents: read`. |
| Análisis estático | Subir de nivel de uno en uno, con baseline como trinquete (no crece; se reduce al tocar esos archivos). |
| SAST | CodeQL o Semgrep con el conjunto de reglas del lenguaje, baseline como trinquete; bloquea en severidad alta. Es la puerta determinista: una revisión con IA solo comenta. |
| Arquitectura | `tests/Arquitectura` con la herramienta del perfil (Deptrac, ArchUnit, NetArchTest, dependency-cruiser, import-linter…): dependencias permitidas entre capas, con baseline. |
| SBOM y vulnerabilidades | SBOM CycloneDX en cada build (Syft o el generador del ecosistema); OSV-Scanner o el audit del gestor; rompe el CI en severidad alta. |
| ASVS | Nivel objetivo en un ADR (L1 en desarrollo, L2 antes de producción) y la lista de requisitos que verifica `qa-review`. |
| Revisión con IA (opcional) | Si se usa `claude-code-action`: SHA fijado, `permissions` mínimos, sin `allowed_non_write_users`, `allowed_bots` explícito, y el cuerpo de issues y PR tratado como dato (principio 4). |
| Cobertura | Umbral en el CI = actual − 2 puntos, para que no baje. |
| Secretos | gitleaks en el CI (historia completa la primera vez, diff después); los `.example` en la lista de ignorados. Un hallazgo en la historia se me reporta; no se reescribe la historia. |
| Dependencias | `dependabot.yml` para el gestor de paquetes del backend, del frontend y `github-actions`: semanal, menores y parches agrupados, mayores por separado, con límite de PR abiertos. |
| PR | `pull_request_template.md` con "Terminado significa", el enlace al plan y si hay migración o UI. |
| CODEOWNERS | Solo si hay más de una persona. |
| Versionado | SemVer `0.x.y` mientras no haya producción; tags y CHANGELOG. |
