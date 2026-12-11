# Parte 3 · Normas traducidas a reglas verificables

Las normas no se citan como aspiración: cada una se convierte en reglas con su verificación. Los textos
ISO son de pago y no se leyeron para esta plantilla: la numeración de controles va marcada ❔ y se
confirma con el texto oficial antes de usarla en una auditoría formal (principio 9).

| Marco | Regla verificable en este marco | Cómo se verifica | Escala |
|-------|--------------------------------|------------------|--------|
| ISO/IEC 25010:2023 (calidad del producto) | Cada característica con una métrica: mantenibilidad (tamaño de archivo y método, complejidad, duplicación), fiabilidad (tests y cobertura con trinquete), seguridad (SAST, ASVS), eficiencia de desempeño (p95 de endpoints críticos), compatibilidad (contratos), capacidad de interacción (validación de UX), flexibilidad (perfil de stack), seguridad física (*safety*: solo si el sistema puede causar daño) | Umbrales en CI; la auditoría completa informa por característica | E1 métricas de código; E2+ todas |
| ISO/IEC/IEEE 12207 (ciclo de vida) | Proceso plan → implementación → verificación → revisión con puertas; trazabilidad requisito → plan → test → commit; gestión de configuración (rutas explícitas, tags, CHANGELOG) | Plan con criterios citados por los tests; PR con enlace al plan | Todas |
| ISO/IEC 27001 / 27002:2022 (seguridad de la información) | Ver tabla de controles abajo | Controles del adaptador (guardias, CI) y sección "Amenazas" del plan | Según la tabla de abajo |
| ISO/IEC/IEEE 29119 (pruebas) | Estrategia de pruebas escrita por módulo; técnicas explícitas en el skill de escritura de tests (particiones de equivalencia, valores límite, tablas de decisión, transiciones de estado); test rojo antes de implementar; informe de pruebas con totales y fallos | Plan "Tests" nombra la técnica; el rol de pruebas entrega el informe | Todas; transiciones de estado en E2+ |
| ISO/IEC/IEEE 42010 (descripción de arquitectura) | `docs/arquitectura/` con interesados, preocupaciones, puntos de vista y vistas; decisiones en ADR | Revisión humana; test que exige que cada módulo tenga su documento | E2 resumen; E3 completo |
| OWASP ASVS 5.0 / Top 10 (versión vigente fijada en el ADR) | Nivel ASVS por escala; requisitos aplicables listados en el plan; revisión de seguridad por requisito | SAST, revisión de cierre, rol de seguridad | L1 en E1, L2 en E2/E3 |
| Contratos OpenAPI / AsyncAPI / JSON Schema | Contratos versionados en `contratos/`; lint del contrato; test de contrato; un cambio incompatible exige versión mayor y ADR | Lint y detector de cambios incompatibles en CI | Opcional E1; obligatorio E2/E3 |
| ADR | Toda decisión de arquitectura, excepción a una regla o dependencia nueva tiene ADR con estado y fecha | Test: ninguna excepción de baseline sin ADR citado | Todas |
| ISO/IEC 42001 (sistema de gestión de IA), opcional | Solo como referencia si la organización lo adopta: inventario de herramientas de IA usadas en el desarrollo, sus datos de entrada y sus controles (este marco ya produce esa evidencia) | Revisión humana | Opcional |

**Controles ISO/IEC 27002:2022 que este marco prepara.** Números y títulos coherentes con mapeos
públicos NIST SP 800-53 ↔ ISO 27002:2022; el texto oficial no se leyó (❔). Sirven para dejar bases si
un día se certifica; la Declaración de Aplicabilidad exige confirmarlos con la norma.

| Control ❔ | Qué exige este marco | Evidencia | E1 | E2/E3 |
|-----------|---------------------|-----------|----|-------|
| 5.8 Seguridad en la gestión de proyectos | Sección "Amenazas" en el plan del flujo completo | Planes en `docs/planes/` | Solo si toca autenticación, autorización o datos personales | Siempre en el flujo completo |
| 5.23 Seguridad en el uso de servicios en la nube | El proveedor del modelo recibe código: ADR con qué sale de la máquina, qué herramientas publican fuera y cuáles están quitadas (principio 20) | ADR de extensiones y de herramientas | Sí | Sí |
| 8.4 Acceso al código fuente | Ramas compartidas protegidas, sin push directo, commits con rutas explícitas | Reglas del repositorio y guardias | Sí | Sí |
| 8.8 Gestión de vulnerabilidades técnicas | SCA y SBOM en el CI, rompe en severidad alta | Informes del CI | Sí | Sí |
| 8.9 Gestión de la configuración | Archivos de control con confirmación, revisión del diff de la configuración, inventario de ámbitos | Tabla de archivos de control y sus tests | Sí | Sí |
| 8.11 Enmascaramiento de datos / 8.33 Información de prueba | Solo datos ficticios en desarrollo, pruebas y servidor de pruebas | Seeders; prohibición en el entorno de pruebas | Sí | Sí |
| 8.12 Prevención de fuga de datos | Secretos fuera del alcance de lectura del agente; herramientas que publican, quitadas | Barrera de secretos por plataforma y sus tests | Sí | Sí |
| 8.15 Registro | Auditoría de controles fuera del espacio de trabajo, solo añadir | Archivo de auditoría | Sí | Sí, más auditoría de negocio |
| 8.25 Ciclo de desarrollo seguro / 8.26 Requisitos de seguridad de las aplicaciones | Flujo con puertas, requisitos ASVS en el plan | Planes y revisiones | Parcial: ASVS L1 | Completo: ASVS L2 |
| 8.27 Arquitectura y principios de ingeniería seguros | Capas con tests de arquitectura, puntos únicos de autorización | `tests/Arquitectura`, ADR | Sí | Sí, con modelado de amenazas |
| 8.28 Codificación segura | Reglas de contenido con trinquete y SAST | Guardias y CI | Sí | Sí |
| 8.29 Pruebas de seguridad en desarrollo y aceptación | Tests negativos, SAST, revisión de seguridad | CI y revisión | Negativos y SAST | Más rol de seguridad obligatorio |
| 8.31 Separación de entornos | Bases de desarrollo, tests y E2E distintas; guardias de BD | Guardias de BD y sus tests | Sí | Sí |
| 8.32 Gestión de cambios | Plan aprobado, revisión, PR enlazado al plan | Planes, PR | Sí | Sí |
