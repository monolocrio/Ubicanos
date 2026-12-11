## 8. Entorno de pruebas (si hay servidor, p. ej. Proxmox)

En la etapa de desarrollo, el servidor de pruebas sirve para ensayar el despliegue, el rollback y el
respaldo antes de que exista producción. Va sin guardias ni monitoreo 24/7, pero no se rompe por accidente.

| # | Elemento | Referencia |
|---|----------|------------|
| E1 | Documento | `docs/arquitectura/entorno-pruebas.md`: qué es el invitado, acceso, datos, quién lo usa y para qué. Sin IPs ni credenciales (van en el `.env` del servidor o en `~/.ssh/config` local). |
| E2 | Despliegue reproducible | Un solo script parametrizado (entorno, rama o tag) que falla si faltan variables obligatorias; si ya existe uno, se adapta, no se duplica. Lo ejecuto yo o Claude con ask; nada automático desde el CI. |
| E3 | Snapshot previo | Snapshot del invitado antes de cada despliegue, conservando los últimos N. Es el rollback de código y BD en esta etapa. |
| E4 | Respaldo y restauración | Dump de la BD antes de migrar y un procedimiento probado para restaurarlo en una BD aparte; fecha del último ensayo anotada. |
| E5 | Prueba de humo | Un script que comprueba el endpoint de salud, el login y una página por rol, con código ≠ 0 si falla. Opcional: E2E contra el servidor con una variable de URL base. |
| E6 | Versión visible | El commit o tag desplegado se ve en la app o en un comando, para saber qué se está probando. |
| E7 | Datos | Solo datos ficticios (seeder); prohibido restaurar respaldos con datos personales reales. |
| E8 | Logs | Ubicación, rotación y cómo leerlos. |
| E9 | Qué se despliega | Solo tags `v0.x.y` o una rama fija. |
| E10 | Salida a producción | `GO_LIVE_CHECKLIST.md`: qué ya se ensaya en pruebas y qué falta. |

Con el sandbox activo (sección 2), `ssh`, `scp`, `rsync` y los clientes de BD no conectan desde
comandos sandboxeados: van en `excludedCommands` con ADR, siguen pasando por `ask`, o los ejecuto yo.
