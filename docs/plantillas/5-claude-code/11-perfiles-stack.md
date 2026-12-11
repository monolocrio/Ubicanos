## 11. Perfiles de stack (`.claude/stack.json`)

El perfil es **datos, no código** (principio 15): las guardias, `reglas`, `formato-archivo`,
`ejecutor-tests` y los skills leen de aquí todo lo que depende del lenguaje o del framework. Es archivo
de control. Un perfil nuevo se escribe completo antes de la fase B y se prueba con `tests/Hooks`.

Esquema (ilustrativo; el real es JSON estricto y tiene un esquema que valida el test de registro):

```jsonc
{
  "perfil": "php-laravel",
  "extensionesCodigo": [".php"],
  "comandos": { "tests": "...", "testsFiltro": "...", "estilo": "...", "formatearArchivo": "...",
                "analisisEstatico": "...", "sast": "...", "arquitectura": "...", "auditoria": ["..."],
                "build": "...", "e2e": "...", "limpiarCache": "..." },
  "capas": { "<capa>": ["<patrón glob>"] },          /* alimenta `paths` de .claude/rules/ */
  "secretos": [".env", ".env.*"], "secretosEjemplo": [".env.example"],
  "secretosUbicacionExterna": "<ruta fuera del repo o variables de usuario>",  /* obligatorio en Windows nativo */
  "busquedaRecursiva": ["grep -r", "grep -R", "rg", "findstr /s", "Select-String -Recurse"],  /* ask en Windows nativo */
  "programasLectura": ["grep", "rg", "find", "cat", "type", "Get-Content", "Select-String"],  /* presupuesto-lectura */
  "manifiestos": ["..."], "configTests": ["..."], "configCalidad": ["..."],
  "volcadoConfig": ["..."],                          /* ask */
  "bd": { "destructivos": ["..."], "selectorEntorno": ["..."], "cacheConfig": "..." },
  "interpretesEnLinea": ["php -r", "node -e", "python -c"],
  "contenido": { "catchGenerico": "<regex>", "sqlInterpolado": "<regex>",
                 "salidaSinEscapar": "<regex>", "asignacionMasiva": "<regex>" },
  "tokenizadorMetodos": "<nombre | lineas>",
  "plantillasExcluidasDeFormato": ["..."], "carpetasTerceros": ["vendor/", "node_modules/"],
  "lsp": "<plugin LSP oficial>", "dependabot": ["composer", "npm", "github-actions"]
}
```

Ejemplos de valores por perfil (punto de partida; cada proyecto los confirma):

| Campo | `php-laravel` | `node-ts` | `python` |
|-------|---------------|-----------|----------|
| tests | `php artisan test` | `npm test` | `pytest` |
| análisis estático | `vendor/bin/phpstan analyse` | `tsc --noEmit` + `eslint .` | `mypy .` + `ruff check .` |
| arquitectura | Deptrac | dependency-cruiser | import-linter |
| manifiestos | `composer.json`, `composer.lock`, `package.json` | `package.json`, lockfile | `pyproject.toml`, lockfile |
| configTests | `phpunit.xml` | `vitest.config.*` / `jest.config.*` | `pytest.ini` / `pyproject.toml` |
| configCalidad | `phpstan.neon`, `phpstan-baseline.neon`, `deptrac.yaml` | `eslint.config.*`, `.dependency-cruiser.*` | `mypy.ini`, `ruff.toml`, `.importlinter` |
| bd.destructivos | `migrate:fresh`, `migrate:reset`, `migrate:refresh`, `db:wipe` | `prisma migrate reset`, `knex migrate:rollback --all` | `alembic downgrade base`, `flush` de Django |
| bd.selectorEntorno | `--env=testing`, `DB_DATABASE=` | `DATABASE_URL=` | `DATABASE_URL=` |
| volcadoConfig | `config:show`, `tinker` | `node -p process.env` | `python -c` con settings |
| lsp | `php-lsp` | `typescript-lsp` | `pyright-lsp` |

Para Java, .NET o Go se completa la misma tabla (Maven/Gradle + ArchUnit, `dotnet test` +
NetArchTest, `go test` + reglas de `go vet`/depguard) antes de la fase B.
