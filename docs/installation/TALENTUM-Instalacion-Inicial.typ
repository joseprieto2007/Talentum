#set document(title: "Instalación inicial y validación de Talentum")
#set page(paper: "us-letter", margin: 1in, numbering: "1")
#set text(lang: "es", size: 10pt)
#set par(justify: true)
#set heading(numbering: "1.1")
#show heading: set text(fill: rgb("#245440"))
#show raw: set text(size: 8pt)
#show raw.where(block: true): set align(left)

#let source(path) = {
  let lines = read("../../" + path).trim().split("\n")
  let columns = 92
  let formatted = lines.map(line => {
    if line.len() <= columns {
      line
    } else {
      let characters = line.clusters()
      range(0, characters.len(), step: columns).map(offset => {
        characters.slice(offset, calc.min(offset + columns, characters.len())).join()
      }).join("\n")
    }
  }).join("\n")
  raw(formatted, lang: "php", block: true)
}

#align(center)[
  #v(1.2in)
  *Servicio Nacional de Aprendizaje – SENA*
  #v(0.65in)
  #text(size: 20pt, fill: rgb("#245440"))[Instalación inicial y validación de Talentum]
  #v(0.65in)
  Proyecto: Talentum \
  Tecnología en Análisis y Desarrollo de Software
  #v(1in)
  Informe técnico de implementación y pruebas en MySQL \
  20 de diciembre de 2026
]

#pagebreak()
#outline(title: [Tabla de contenido], depth: 1)
#pagebreak()

= Objetivo y alcance

Preparar el catálogo inicial del sistema y habilitar la creación auditada de una sola cuenta raíz. La incorporación de `superadministrador` amplía los requisitos originales: separa la gestión de administradores de la gestión académica e institucional. La instalación no crea usuarios por defecto ni añade migraciones, interfaces web o mecanismos de inicio de sesión.

= Jerarquía y matriz de autorización

#table(
  columns: (1.25fr, 2fr, 0.65fr),
  table.header([*Rol*], [*Responsabilidad*], [*Permisos*]),
  [`superadministrador`], [Cuenta raíz y gestión de administradores.], [7],
  [`administrador`], [Gestión académica e institucional.], [11],
  [`instructor`], [Seguimiento de etapas productivas.], [10],
  [`aprendiz`], [Entregas y seguimiento personal.], [4],
  [*Total*], [26 permisos únicos.], [*32 asignaciones*],
)

- *Superadministrador:* `administrators.view`, `administrators.create`, `administrators.update`, `administrators.disable`, `administrators.enable`, `dashboard.view`, `activity_logs.view`.
- *Administrador:* `training_programs.manage`, `training_groups.manage`, `training_groups.assign`, `instructors.manage`, `apprentices.manage`, `productive_stage_options.manage`, `imports.create`, `dashboard.view`, `cloud_accounts.link`, `documents.view`, `activity_logs.view`.
- *Instructor:* `companies.manage`, `productive_stages.activate`, `documents.view`, `logbooks.view`, `logbooks.view_document`, `logbooks.approve`, `logbooks.request_correction`, `follow_up_visits.create`, `follow_up_visits.view`, `follow_up_visits.view_document`.
- *Aprendiz:* `logbooks.submit`, `logbooks.view`, `follow_up_visits.view`, `follow_up_visits.view_document`.

Los cinco permisos `administrators.*` son exclusivos de la cuenta raíz por medio de su rol. No hay autorización indiscriminada mediante `Gate::before`. Cuando exista el panel, sus Policies deberán impedir que un administrador ordinario cree administradores, actúe sobre la cuenta raíz o se eleve de rol. También deberán impedir retirar el rol raíz mediante operaciones ordinarias. La recuperación de una cuenta raíz inhabilitada o eliminada requiere un procedimiento administrativo aparte.

= Inicialización de los catálogos

`DatabaseSeeder` llama a `RoleSeeder`, `PermissionSeeder`, `RolePermissionSeeder` y `ProductiveStageOptionSeeder`, en ese orden. Los dos primeros localizan o crean registros por nombre y ámbito `web`; el tercero sincroniza la matriz explícita en una transacción e invalida la caché de Spatie. Las tres opciones iniciales se crean por código: `APPRENTICESHIP_CONTRACT`, `INTERNSHIP` y `PRODUCTIVE_PROJECT`. Repetir la inicialización preserva las opciones que se hayan editado o añadido. No hay inserciones de usuarios ni de datos ficticios en estos seeders.

#source("database/seeders/DatabaseSeeder.php")

= Procedimiento de instalación

En una instalación nueva, con la base de destino identificada, ejecute los comandos en este orden. El instalador necesita una terminal interactiva y un registro de auditoría activo, sin búfer y en la misma conexión. En este informe el instalador se ejercitó únicamente por medio de Pest, con datos ficticios.

```bash
php artisan migrate
php artisan db:seed
php artisan talentum:install
php artisan talentum:status
```

Laravel descubre los dos comandos en `app/Console/Commands`. `talentum:install` verifica la conexión, el historial de migraciones, el esquema, la matriz y las opciones iniciales antes de pedir los datos; no ejecuta migraciones ni seeders. `talentum:status` muestra el entorno y el estado del esquema sin escribir en la base ni mostrar datos personales. Solo devuelve un código de salida exitoso cuando la instalación está completa.

= Validación, transacción y auditoría

Los nombres y apellidos admiten hasta 100 caracteres; el tipo de documento, hasta 12; el número y el teléfono, hasta 32. El teléfono es opcional. El correo se valida hasta 254 caracteres y debe ser único. El documento es único por tipo y número. Ambas comprobaciones incluyen registros eliminados lógicamente.

La contraseña se ingresa dos veces de forma oculta, tiene al menos 15 caracteres y conserva espacios. Con bcrypt se rechazan entradas superiores a 72 bytes para evitar truncamiento; Argon2id admite frases más largas si se configura como algoritmo del proyecto. El modelo `User` aplica el hash. El instalador activa la cuenta como `ACTIVO`, deja el correo sin verificar y asigna únicamente `superadministrador`.

La transacción bloquea la fila del rol y vuelve a consultar la cuenta raíz con un bloqueo de lectura para proteger la instalación frente a ejecuciones simultáneas. La creación del usuario, su rol y el evento de auditoría se revierten juntos si falla alguna escritura. El evento `initial_superadmin_created`, en la categoría `system`, conserva el usuario como sujeto, la fecha y hora y `artisan` como origen, sin causante autenticado, contraseña, hash ni documento de identidad. Si ya existe una cuenta raíz, el instalador no la reemplaza ni modifica.

= Resultados y evidencias

Se utilizó MySQL con `APP_ENV=testing`, `DB_CONNECTION=mysql` y `DB_DATABASE=talentum_testing`. La clase base de la suite comprueba `SELECT DATABASE()` con el PDO de escritura antes del refresco. La base principal `talentum` no se utilizó para ninguna escritura de esta implementación.

#raw(read("verificacion.txt"), block: true)

La primera ejecución se detuvo porque el esquema de pruebas todavía no existía en el servidor predeterminado; se repitió en una instancia local aislada. Las primeras pruebas nuevas detectaron que el generador de esquema de Laravel no expone `hasTables()` y que la comprobación de registros intactos comparaba atributos sin recargar el modelo. Se sustituyó la llamada por `getTableListing()` y se tomó la instantánea desde la base antes de ejecutar el comando.

== Capturas manuales pendientes

#figure(block(width: 100%, height: 0.85in, inset: 8pt, stroke: 0.5pt)[
  Espacio reservado para la captura del instalador en una terminal de ensayo, sin datos personales ni credenciales.
], caption: [Interfaz de instalación inicial.])

#figure(block(width: 100%, height: 0.85in, inset: 8pt, stroke: 0.5pt)[
  Espacio reservado para la captura del diagnóstico final en una instalación de ensayo.
], caption: [Consulta de estado.])

= Código fuente de los comandos

== InstallTalentum
#source("app/Console/Commands/InstallTalentum.php")

== TalentumStatus
#source("app/Console/Commands/TalentumStatus.php")

== Comprobaciones compartidas
#source("app/Console/InstallationStatus.php")
