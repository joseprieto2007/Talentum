#set document(title: "Implementación y validación de pruebas de integridad de la base de datos de Talentum", author: "José Prieto")
#set page(paper: "us-letter", margin: 1in, numbering: "1")
#set text(lang: "es", size: 10pt)
#set par(justify: true)
#set heading(numbering: "1.1")
#show heading: set text(fill: rgb("#245440"))
#show raw: set text(size: 7.4pt)
#show raw.where(block: true): set align(left)
#let root = "../../tests/"
#let runs = json("resultados/ejecuciones.json")
#let individual = runs.filter(r => r.file.ends-with(".php"))
#let total = runs.last()
#let src(path, language: "php") = raw(read(path), lang: language, block: true)
#let title = [Implementación y validación de pruebas de integridad de la base de datos de Talentum]
#align(center)[
  #v(1.2in)
  *Servicio Nacional de Aprendizaje — SENA*
  #v(0.65in)
  #text(size: 20pt, fill: rgb("#245440"), title)
  #v(0.65in)
  Proyecto: Talentum \
  Autor: José Prieto \
  Tecnología en Análisis y Desarrollo de Software
  #v(1in)
  Informe técnico de validación en MySQL \
  19 de diciembre de 2026
]
#pagebreak()
#outline(title: [Tabla de contenido], depth: 1)
#pagebreak()
= Introducción
Una matrícula con fecha final anterior a la inscripción puede tener tipos de datos correctos y, aun así, ser inválida. Una consulta al catálogo muestra que existe una restricción; una escritura controlada permite observar si MySQL realmente la aplica. Este informe combina ambas formas de verificación con la lectura de entidades mediante Eloquent.

= Objetivo general
Validar que el esquema migrado de Talentum acepta las operaciones previstas y rechaza las que vulneran la identidad, las referencias o los dominios de los datos, sin escribir en la base principal.

= Objetivos específicos
- Contrastar las migraciones aplicadas con las tablas, índices y restricciones del esquema de ensayo.
- Aislar la regla evaluada en cada escritura negativa y reconocer su diagnóstico nativo.
- Recuperar desde la base las asociaciones, versiones, errores estructurados y referencias históricas.
- Vincular cada resultado con su código, comando, fecha, salida y código de terminación.

= Alcance de las pruebas
Ocho archivos cubren 17 modelos propios. Las tablas auxiliares de Laravel y Spatie forman parte del inventario, no de una validación funcional de sus paquetes. No se procesan libros de Excel ni se invocan servicios de correo, OneDrive o Graph. Los archivos, rutas, identificadores y mensajes de error utilizados como datos son ficticios.

= Tecnologías y versiones utilizadas
#table(columns: (1fr, 2fr), [*Componente*], [*Versión o dato observado*],
  [PHP CLI / Laravel], [8.4.29 / 13.47.0],
  [Pest / integración Laravel], [5.4.0 / 5.0.1],
  [Motor de persistencia], [Conexión `mysql`; `SELECT VERSION()` devolvió `26.10.0` en el entorno disponible.],
  [Spatie Permission / Activitylog], [7.4.2 / 5.1.8],
  [Typst], [0.15.1; compilación desde la raíz del repositorio.])

= Fundamentos de las pruebas automatizadas
Cada caso prepara sus propios registros, ejecuta una operación y compara lo observado con una condición explícita. Un rechazo esperado es un éxito del caso. Por ejemplo, para aislar la versión duplicada de una entrega se utiliza un documento distinto: de otro modo podría fallar el índice del documento sin probar la regla de versiones.

= Diferencias entre pruebas unitarias, funcionales y de integración
Una prueba unitaria puede comparar dos fechas en memoria, sin consultar MySQL. Una prueba funcional puede verificar que un formulario de matrícula comunica un error al usuario. Estas pruebas son de integración: escriben con Laravel, hacen intervenir al motor y leen las relaciones o excepciones resultantes. Están en `Feature` por la convención de Pest del proyecto, pero no ejercitan rutas HTTP.

= Configuración del entorno de pruebas
El archivo local `.env.testing`, excluido de Git, selecciona `APP_ENV=testing`, `DB_CONNECTION=mysql` y `DB_DATABASE=talentum_testing`. Las credenciales no forman parte del informe. Antes de ejecutar se revisaron las variables heredadas de conexión, la posible redirección por URL y la caché de configuración. Se verificó el destino efectivo por PDO antes de iniciar Pest.
#src("resultados/preflight.txt", language: "txt")

= Separación entre la base principal y la base de pruebas
`talentum` no es un destino autorizado para estos comandos. La base desechable `talentum_testing` debe existir y admitir reconstrucción. El nombre en un archivo no acredita el destino efectivo: una URL puede prevalecer sobre valores individuales y una configuración cacheada puede ignorar el entorno local.

= Configuración de Pest
`phpunit.xml` selecciona el entorno de pruebas y fuerza la conexión, la base y la URL vacía. `tests/Pest.php` vincula `Feature` a la clase base protegida. La factory existente genera usuarios válidos; `IntegrityData` crea únicamente datos de preparación del dominio. Para metadatos protegidos se usa asignación interna o `associate()`, sin cambiar los atributos asignables de producción.

= Explicación de RefreshDatabase
Al inicio del proceso, el rasgo reconstruye el esquema mediante las migraciones. Después inicia una transacción por prueba y revierte sus datos al terminar. Por eso el catálogo permanece disponible para consulta, pero un caso no puede depender de una fila creada por otro. Cada invocación individual es un proceso nuevo.

= Protección contra ejecuciones accidentales en la base principal
La clase base implementa `beforeRefreshingDatabase()`: Laravel invoca este método *antes* de migrar o abrir la transacción. El control rechaza la caché de configuración, un entorno distinto, otro controlador, otro nombre de base o una URL no vacía. Luego consulta `SELECT DATABASE()` sobre `getPdo()`, que corresponde a escritura. Si la consulta falla o la respuesta no coincide exactamente, la reconstrucción no comienza. El control corresponde a esta suite; no convierte las invocaciones manuales de Artisan en comandos protegidos.
#figure(block(inset: 8pt, stroke: 0.5pt)[Configuración efectiva → PDO de escritura → coincidencia exacta → reconstrucción → transacción del caso.], caption: [Orden de autorización de la reconstrucción del esquema.])

= Estructura de directorios
```text
tests/
  TestCase.php                  Protección previa al refresco
  Pest.php                      Vinculación y aserción de MySQL
  Fixtures/IntegrityData.php    Preparación reutilizable
  Feature/Database/             Ocho archivos Pest
docs/database-testing/
  TALENTUM-Pruebas-Integridad.typ y .pdf
  evidencias/{migraciones,pruebas,errores}/
  resultados/                   Salidas y registro de ejecuciones
```

= Ejecución y validación de migraciones
La primera migración satisfactoria comunicada por el proyecto es un antecedente. La comprobación de este informe corresponde a otra base: tras ejecutar la suite protegida se consultó `migrations` en `talentum_testing`. Las 21 migraciones figuran en el lote 1. El anexo conserva la consulta y los nombres devueltos. No es necesario ejecutar `migrate:fresh` manualmente para reproducir el ensayo.

= Verificación de tablas, índices y restricciones
#table(columns: (2fr, 1fr, 1fr), [*Objeto*], [*Antecedente*], [*Ensayo*],
  [Tablas base], [31], [31], [Claves primarias], [31], [31], [Claves foráneas], [32], [32],
  [Restricciones UNIQUE], [19], [19], [Restricciones CHECK], [13], [13], [Índices por tabla y nombre], [No informado], [81])
Los índices compuestos se cuentan una sola vez agrupando `statistics` por tabla y nombre. El total incluye los índices primarios y únicos: no debe sumarse a la columna de restricciones. Las consultas se limitaron al esquema devuelto por `DATABASE()`.

= Hallazgos de la auditoría D01–D07 y sus correcciones
#table(columns: (auto, 1fr), [*Código*], [*Corrección histórica verificada en el repositorio*],
  [D01], [Se delimitó `row_number` en el CHECK de filas de importación.],
  [D02], [MySQL como respaldo y configuración de ejemplo; PHPUnit fija la base de ensayo y neutraliza una URL heredada.],
  [D03], [CHECK admite fin nulo o no anterior a la matrícula.],
  [D04], [Diez relaciones de autoría incluyen usuarios eliminados lógicamente.],
  [D05], [Se excluyeron responsables y metadatos internos de asignación masiva.],
  [D06], [PHP mínimo `^8.4`; se sincronizaron los metadatos del archivo de bloqueo.],
  [D07], [Se eliminó el usuario de demostración con columna `name` inexistente.])
Son antecedentes, no fallos de las ejecuciones registradas. Se conservan por separado los fragmentos históricos anteriores y posteriores en los anexos.

= Implementación de las pruebas automatizadas
Cada ficha recoge sus datos distintivos y precondiciones. El procedimiento literal se lee del archivo PHP, desde la preparación hasta la aserción; los auxiliares se reproducen completos en el anexo. En casos negativos, el código 1062 identifica duplicados, 1452 una referencia sin padre y 3819 un CHECK infringido. La aserción compara también el nombre de la restricción en el diagnóstico del controlador. Una excepción distinta, un error en la preparación o una escritura aceptada hacen fallar el caso.

#include "fichas.typ"

= Resultados individuales
#let results-table(rows) = table(columns: (1.8fr, auto, auto, auto, auto, auto), inset: 4pt,
  table.header([*Archivo / grupo*], [*Casos*], [*As.*], [*OK*], [*Fall.*], [*Omit.*]),
  ..rows.map(r => (r.file.replace("IntegrityTest.php", ""), str(r.tests), str(r.assertions), str(r.passed), str(r.failed), str(r.skipped))).flatten())
#results-table(individual)
El anexo indica comando, fecha y hora con zona, salida real, duración del proceso y código de salida. La duración interna que comunica Pest excluye parte del arranque de Artisan.

= Errores encontrados
Las nueve ejecuciones terminaron con código cero. No hubo fallos de configuración, datos, pruebas ni código del proyecto durante estas ejecuciones. Las infracciones provocadas deliberadamente en registros ficticios no son incidencias. La posible redirección de base o el uso de configuración en caché son riesgos preventivos, no accidentes observados.

= Correcciones realizadas
Se incorporó la comprobación previa a `RefreshDatabase`. No se modificaron migraciones, modelos ni reglas de negocio para obtener un resultado favorable. No hubo parches derivados de una prueba fallida ni trazas de error de Pest que adjuntar.

= Resultados posteriores a las correcciones
Las pruebas se ejecutaron con D01–D07 ya aplicados. No existe una ejecución comparable anterior a la auditoría en este registro. La ejecución general confirmó en un mismo proceso el resultado obtenido por archivos independientes.

= Ejecución general de las pruebas
#raw(total.command, lang: "bash", block: true)
#results-table((total,))
#src("resultados/Database.txt", language: "json")

= Matriz de cobertura
#table(columns: (1fr, 1.2fr, 3fr), [*Dominio*], [*Casos*], [*Reglas cubiertas*],
  [Usuarios], [USR01–05], [Identidad, factory, unicidad simple y compuesta, borrado lógico y restauración.],
  [Formación], [FOR01–10], [Programa, ficha, instructor y matrícula: claves, fechas y asociaciones.],
  [Etapa], [ETP01–06], [Alternativas, booleanos, NIT, fechas y autores históricos.],
  [Bitácoras], [BIT01–11], [Número, periodo, versiones, documento, revisión y decisiones válidas.],
  [Visitas], [VIS01–04], [Catálogo, documento único, tipo por etapa y autor histórico.],
  [Nube], [NUB01–06], [Cuenta única, identificador fijo, pendientes, referencia remota y serialización.],
  [Importación], [IMP01–05], [Ficha opcional, huella reutilizable, hoja, fila, errores JSON y relaciones.],
  [Notificación], [NOT01–03], [Destinatario, revisión, canales y privacidad del error.])

= Conclusiones
Los resultados reproducen los conteos de esquema comunicados por el proyecto y muestran que las reglas ejercitadas son efectivas sobre MySQL. Por ejemplo, dos importaciones pueden compartir huella, mientras que dos entregas no pueden compartir documento. La integridad depende de la clave definida para cada entidad y no de una regla uniforme de deduplicación. Los resultados no acreditan el funcionamiento de integraciones externas ni de futuras reglas de aplicación.

= Recomendaciones
Repetir la ejecución protegida cuando cambien migraciones, relaciones, casts o índices. Conservar conjuntamente la revisión del código y sus salidas; no confundir un informe de una revisión anterior con una validación del árbol actual. Utilizar permisos de base limitados al esquema de ensayo en nuevos entornos.

= Referencias técnicas
- Laravel 13: #link("https://laravel.com/docs/13.x/database-testing")[Database Testing], #link("https://laravel.com/docs/13.x/eloquent-relationships")[Eloquent Relationships].
- Pest: #link("https://pestphp.com/docs/expectations")[Expectations].
- MySQL: #link("https://dev.mysql.com/doc/refman/8.4/en/information-schema-table-constraints-table.html")[TABLE_CONSTRAINTS], #link("https://dev.mysql.com/doc/mysql-errors/8.4/en/server-error-reference.html")[Server Error Message Reference].
- Typst: #link("https://typst.app/docs/reference/")[referencia del lenguaje].
- Fuentes primarias: migraciones, modelos, `composer.lock`, pruebas del repositorio y catálogo consultado.

= Anexos con código fuente completo y evidencias
== Reproducción desde la raíz
Preparar `.env.testing` con una conexión local autorizada a la base desechable. Revisar el entorno sin imprimir secretos. El siguiente comando de lectura usa la misma protección que la suite:
```bash
php artisan tinker --env=testing --no-interaction \
  --execute='Tests\TestCase::verifyDatabaseTarget(); echo DB::connection()->getPdo()->query("SELECT DATABASE()")->fetchColumn();'
```
#for r in runs [
  *#r.file* — #r.date. Proceso: #r.seconds s; Pest: #r.duration_ms ms; salida: #r.exit. \
  #raw(r.command, lang: "bash", block: true)
  #src("resultados/" + r.log, language: "json")
]
```bash
typst compile --root . docs/database-testing/TALENTUM-Pruebas-Integridad.typ \
  docs/database-testing/TALENTUM-Pruebas-Integridad.pdf
```
== Catálogo y verificación estática
#src("resultados/esquema.txt", language: "sql")
#src("resultados/verificacion.txt", language: "txt")
== Capturas manuales complementarias
#for name in ("migraciones", "pruebas") [
  #figure(block(inset: 8pt, stroke: 0.5pt, src("evidencias/" + name + "/captura.txt", language: "txt")), caption: [Guía de captura pendiente: #name. No es una captura obtenida.])
]
== Antecedentes preservados
#for side in ("antes", "despues") [
  *Fragmentos: #side.* Las elipsis indican límites de fragmentos del diff histórico.
  #src("evidencias/errores/auditoria-" + side + ".txt", language: "txt")
]
== Código completo
#for path in ("Pest.php", "TestCase.php", "Fixtures/IntegrityData.php") + individual.map(r => "Feature/Database/" + r.file) [
  #heading(level: 3, path)
  #src(root + path)
]
