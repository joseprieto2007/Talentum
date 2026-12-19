// ID | Entidad | Preparación y datos | Regla y resultado esperado
#let catalogue = "USR01|Usuario|UserFactory sin sobrescrituras.|Al recargar el usuario, estado ACTIVO, tipo CC y número decimal de diez dígitos.
USR02|Usuario|Crear un usuario y pasar su correo a una segunda factory con otro documento.|El índice de correo debe impedir el segundo alta.
USR03|Usuario|Dos usuarios con correo diferente, mismo tipo CC y mismo número.|La clave compuesta debe impedir el segundo documento.
USR04|Usuario|Utilizar tipos CC y TI con el mismo número generado.|El segundo usuario debe existir: el número no es único por sí solo.
USR05|Usuario|Un usuario referencia a otro mediante disabled_by; borrar lógicamente al autor.|La consulta ordinaria lo excluye, la autoría lo recupera y restore lo devuelve al conjunto activo.
FOR01|Programa y ficha|Programa FIC-01 y ficha F-101 iniciada el 1 de enero.|La ficha identifica el programa y su relación inversa recupera la misma ficha.
FOR02|Programa|Replicar el programa FIC-01 sin su clave primaria.|MySQL debe rechazar otro registro con el mismo código.
FOR03|Ficha|Replicar la ficha F-101 conservando el número.|MySQL debe rechazar la segunda ficha.
FOR04|Ficha y programa|Asignar a F-101 una clave ausente, superior a la clave del programa del ensayo.|La clave foránea debe impedir la referencia sin padre.
FOR05|Ficha|Inicio 2026-01-01 y fin propuesto 2025-12-31.|El CHECK debe impedir el periodo invertido.
FOR06|Asignación|Ficha F-101, instructor y autor distintos; borrar lógicamente al autor tras guardar.|La asignación recuperada desde la ficha conserva instructor y autor.
FOR07|Asignación|Instructor y autor existentes, inicio 2026-01-01 y fin 2025-12-31.|La cronología debe impedir el alta.
FOR08|Matrícula|Inscribir un aprendiz de la factory en F-101 el 2026-01-01.|Las colecciones de la ficha y del aprendiz deben devolver la misma matrícula.
FOR09|Matrícula|Replicar la inscripción con la misma ficha y el mismo aprendiz.|La pareja no puede inscribirse dos veces.
FOR10|Matrícula|Inscripción el 2026-01-01; proponer su fin el día anterior.|El CHECK debe rechazar la modificación.
ETP01|Alternativa|Crear la alternativa PRA con empresa requerida; replicar su código.|Se recupera el booleano verdadero y se rechaza el duplicado.
ETP02|Alternativa|Actualizar requires_company a 2 mediante el constructor de consulta.|MySQL solo admite 0 y 1; se prueba el motor sin convertir 2 a verdadero en PHP.
ETP03|Alternativa|Actualizar is_active a 2 directamente en la consulta.|El CHECK del estado debe rechazar 2 independientemente del otro booleano.
ETP04|Empresa|Autor existente; empresa ficticia con NIT FIC-123 y una réplica.|La clave del NIT impide otra empresa con ese identificador.
ETP05|Etapa y empresa|Vincular la empresa a la etapa y eliminar lógicamente al autor común.|Matrícula, alternativa y empresa se recuperan; creación y activación conservan su autor.
ETP06|Etapa|Inicio 2026-02-01 y fin propuesto 2026-01-31.|MySQL rechaza el fin anterior al inicio.
BIT01|Bitácora|Crear la primera bitácora de la etapa para el 1–15 de febrero.|La etapa devuelve una bitácora con número 1.
BIT02|Bitácora|Cambiar el número de la primera bitácora a 0.|El límite inferior excluye el cero.
BIT03|Bitácora|Replicar el número 1 en la misma etapa.|Debe fallar el índice compuesto de etapa y número.
BIT04|Bitácora|Periodo iniciado el 2026-02-01 y fin propuesto 2026-01-31.|Debe fallar el CHECK de fechas, no el índice de numeración.
BIT05|Entrega y documento|Replicar la versión 1 como versión 2 con otro documento; borrar lógicamente al autor.|Deben coexistir las versiones 1 y 2 y recuperarse el documento y el autor histórico.
BIT06|Entrega|Cambiar la versión persistida de 1 a 0.|El CHECK rechaza la versión fuera del dominio.
BIT07|Entrega|Replicar la versión 1 de la misma bitácora con un documento nuevo.|El índice de versiones debe impedir la réplica aun con documento distinto.
BIT08|Entrega|Asignar versión 2 pero conservar el documento de la versión 1.|El índice del documento, no el de versión, impide la escritura.
BIT09|Revisión|Revisión APPROVED, cambio a CORRECTION_REQUIRED y borrado lógico del revisor.|Ambas decisiones deben persistirse y el autor debe seguir accesible.
BIT10|Revisión|Replicar la revisión de una entrega ya revisada.|Una entrega no admite segunda revisión.
BIT11|Revisión|Sustituir APPROVED por OTHER.|El catálogo cerrado debe rechazar OTHER.
VIS01|Visita|Crear INITIAL con documento, luego PARTIAL y FINAL en la misma etapa; borrar lógicamente al autor.|Se recuperan los tres tipos, el documento y el autor histórico.
VIS02|Visita|Cambiar INITIAL por EXTRA.|El CHECK debe impedir el tipo ajeno al catálogo.
VIS03|Visita|Replicar INITIAL en su etapa quitando el documento.|Se rechaza la combinación etapa y tipo sin interferencia de la unicidad documental.
VIS04|Visita|Replicar INITIAL como FINAL conservando el documento.|La base debe impedir que el mismo documento pertenezca a dos visitas.
NUB01|Cuenta central|Cuenta demo con referencia ficticia y autor eliminado lógicamente tras el alta.|La clave es 1, la referencia persiste pero no se serializa y el autor sigue disponible.
NUB02|Cuenta central|Replicar la cuenta con clave 2.|El CHECK específico de cuenta única rechaza el identificador distinto de 1.
NUB03|Cuenta central|Replicar la cuenta con clave 1.|Aunque satisface el CHECK, la clave primaria impide el duplicado.
NUB04|Documento|Crear dos documentos PENDING sin drive_item_id.|Ambos deben coexistir: un índice único anulable no prohíbe varios NULL.
NUB05|Documento|Replicar un documento con identificador remoto remoto-demo.|MySQL debe rechazar la segunda referencia remota no nula.
NUB06|Documento|Guardar ruta privada y mensaje ficticio; borrar lógicamente a quien subió el documento.|La autoría sigue disponible, pero ni la ruta ni el error aparecen en el arreglo serializado.
IMP01|Importación|Crear ejemplo.xlsx sin ficha y eliminar lógicamente al responsable.|La relación de ficha es nula y la autoría permanece consultable.
IMP02|Importación y ficha|Replicar una importación asociada a F-101 sin cambiar la huella de 64 caracteres.|Ambas importaciones deben pertenecer a la misma ficha y conservar su huella.
IMP03|Fila de importación|Hoja Aprendices, fila 1 y error de formato de correo en un arreglo anidado.|La recarga conserva la estructura JSON y la importación permite recuperar la fila.
IMP04|Fila de importación|Actualizar el número de fila de 1 a 0.|El CHECK de numeración rechaza cero.
IMP05|Fila de importación|Copiar la fila 1 a otra hoja y a otra importación; intentar además una copia exacta.|Las variantes deben persistir; solo la terna idéntica infringe el índice compuesto.
NOT01|Notificación|Aviso MAIL pendiente con destinatario existente y error ficticio no nulo.|Ambas relaciones recuperan el aviso; el error persiste pero no se serializa.
NOT02|Notificación|Replicar el aviso sin cambiar revisión, destinatario ni canal.|La terna duplicada debe rechazarse.
NOT03|Notificación|Replicar el aviso MAIL con canal APP.|Ambos canales deben persistir para el mismo destinatario y revisión."
#let runs = json("resultados/ejecuciones.json")
#for run in runs.filter(r => r.file.ends-with(".php")) {
  let source = read("../../tests/Feature/Database/" + run.file)
  for section in source.split("\ntest('").slice(1) {
    let name = section.split("', function").first()
    let id = name.split(" ").first()
    let row = catalogue.split("\n").find(s => s.starts-with(id + "|")).split("|")
    let code = "test('" + section.split("\n});").first() + "\n});"
    let negative = code.contains("assertMysqlRejection")
    let output = json("resultados/" + run.log)
    assert(output.result == "passed" and output.passed == output.tests)
    pagebreak(weak: true)
    heading(level: 2, name)
    table(columns: (1.15in, 1fr), stroke: 0.35pt, inset: 5pt,
      [*Identificador*], id, [*Entidad*], row.at(1),
      [*Objetivo*], [Comprobar que #name.slice(id.len() + 1).],
      [*Precondiciones*], [Destino verificado, esquema migrado y transacción propia. Preparación específica: #row.at(2)],
      [*Datos de entrada*], row.at(2), [*Regla y resultado esperado*], row.at(3),
      [*Procedimiento*], if negative [Preparar los registros válidos, efectuar la escritura indicada y contrastar código nativo y restricción con el diagnóstico de MySQL.] else [Persistir los registros indicados, realizar la operación y recuperar los datos o las relaciones que se comparan en el código.],
      [*Resultado obtenido*], if negative [La escritura inválida fue rechazada y el código y la restricción coincidieron con los indicados en la prueba.] else [Se cumplieron las comparaciones de persistencia, relación o serialización indicadas abajo.],
      [*Estado*], [Aprobado.],
      [*Evidencia*], raw("resultados/" + run.log),
      [*Observaciones*], [Pest informa el resultado agregado del archivo: #output.passed de #output.tests aprobadas. No se adjunta una traza SQL individual.])
    strong[ Código fuente del caso ]
    raw(code, lang: "php", block: true)
  }
}
