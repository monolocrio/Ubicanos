# Parte 2 · Perfiles de escala

La escala ajusta la exigencia sin sobrecargar proyectos pequeños. Se fija en "Datos del proyecto", se
anota en las instrucciones raíz (sección "Estado") y puede subir; nunca baja sin ADR. Un módulo puede tener
una escala mayor que el resto (p. ej. el módulo de facturación de un sistema E1).

| Escala | Ejemplos | Rasgo que la define |
|--------|----------|---------------------|
| **E1 Ligero / CRUD** | Registro de asistencia, inventario simple, sitio interno | Pocas entidades, sin estados de negocio complejos ni concurrencia relevante |
| **E2 Transaccional empresarial** | ERP, CRM, SCM, HRM/RR. HH., SGA/WMS | Estados de negocio, permisos finos, concurrencia, trazabilidad legal o contable |
| **E3 Documental, procesos o analítico** | DMS/ECM, BPM, BI, integración con Data Warehouse | Flujos largos, documentos versionados, cargas ETL, modelado dimensional |

Exigencias por dimensión (cada nivel incluye el anterior):

| Dimensión | E1 | E2 añade | E3 añade |
|-----------|----|----------|----------|
| Requisitos | Historia con criterios de aceptación | Spec con criterios numerados y matriz requisito → test | Modelo del proceso (BPMN o diagrama de estados) por flujo |
| Arquitectura | Capas con tests de arquitectura | Módulos por dominio con límites explícitos y sin dependencias cruzadas de datos | Vistas de arquitectura por interesado (Parte 3, 42010) |
| Datos | Migraciones reversibles, FK con `ON DELETE` | Máquina de estados explícita por entidad con estado; bloqueo optimista o pesimista documentado; historial de cambios (quién, cuándo, antes, después) | Cargas ETL idempotentes y reprocesables, linaje, modelo dimensional (hechos y dimensiones, dimensiones lentas), reconciliación origen-destino |
| Permisos | Roles simples centralizados | Control por rol y atributo, segregación de funciones, permisos por registro donde aplique | Permisos por documento, versión y paso del flujo |
| Contratos | Opcional | OpenAPI versionado para toda API pública, test de contrato, detección de cambios incompatibles en CI | AsyncAPI para eventos y JSON Schema para mensajes y documentos |
| Pruebas | Unitarias e integración, negativos | Concurrencia, contrato, E2E de flujos críticos, datos de prueba sintéticos | Calidad de datos (completitud, unicidad, reconciliación), volumen y rendimiento de cargas |
| Seguridad | ASVS L1, secretos, dependencias; aislamiento del sistema operativo donde exista, o barrera degradada con riesgo aceptado en ADR | ASVS L2, modelado de amenazas en cada plan del flujo completo, rol de seguridad obligatorio; aislamiento del SO obligatorio (en Windows, WSL2) salvo ADR que acepte el riesgo residual con fecha de revisión | Clasificación de documentos y datos, retención y borrado |
| Operación | Logs estructurados | Auditoría inmutable de acciones de negocio, métricas y trazas, idempotencia en reintentos | Reintentos con cola de errores, ventanas y SLA de cargas, monitoreo de frescura de datos |
| Documentación | ADR, README de módulo | Diagramas C4 (contexto y contenedores), catálogo de estados | Catálogo de datos y glosario de negocio |

El planificador lee la fila de la escala del módulo que toca y la sección "Tests" y "Amenazas" del plan
la cubren; el revisor comprueba esas filas. Lo que en E2/E3 sea comprobable (contratos, tests de
arquitectura, estados) entra como control, no como prosa (principio 2).
