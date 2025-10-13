

| ID | HU001 |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TÍTULO | Registro de servicios |  |  |  |  |  |
| FECHA CREACIÓN | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero gestionar los servicios API (endpoints) para  que puedan ser consumidos en la plataforma. |  |  |  |  |  |
| CÓMO FUNCIONA | El publicador de autentifica, ingresa al módulo Se registra el endpoint con lo siguiente Nombre Descripción (corta) URL Tipo de consulta Estado inicial Versión Si tiene algún tipo de Autentificación Registra datos para la documentación (semi-automatizado) Validaciones Manejo de errores Parámetros Configurar métricas de sus servicios ofrecidos (opcional) Acepta las condiciones de publicación Espera la aprobación del usuario administrador Finaliza con la aprobación de la publicación del servicio |  |  |  |  |  |
| RESULTADO ESPERADO | CRUD de endpoints, configurable de servicios ofrecidos |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que todos los servicios publicados sean versionados CA2: Que se exija documentación para poder publicar CA3: Que la gestión de claves, tokens sea configurable CA4: El servicio debe esperar la aprobación de un administrador para entrar en funcionamiento. CA5: Cada servicio puede tener varias versiones  y pueden pueden funcionar al mismo tiempo CA5: El usuario publicador puede configurar si su servicio tiene demo o no No deben existir dos endpoints con el mismo nombre |  |  |  |  |  |

	

| ID | HU002 (\*\*hecho|revisar) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TÍTULO | Registro de servicios |  |  |  |  |  |
| FECHA CREACIÓN | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCIÓN DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero gestionar los servicios API (endpoints) para  que puedan ser consumidos en la plataforma. |  |  |  |  |  |
| CÓMO FUNCIONA | **Flujo técnico / pasos:** **Ingreso al módulo de servicios** Accede al dashboard de gestión de servicios. Se cargan los endpoints existentes y opciones de registro de nuevo endpoint. **Registro de endpoint** Campos obligatorios: Nombre Descripción (corta URL Campos técnicos: Tipo de consulta (GET, POST, etc.) Estado inicial (activo/inactivo) Versión del endpoint **Configuración de autenticación** Define si el endpoint requiere autenticación. Tipos de autenticación soportados: token, API key, OAuth. **Documentación semi-automatizada** Captura parámetros de entrada y salida, descripciones, reglas de validación y errores esperados. Permite generar documentación parcial automáticamente para cada endpoint. **Validaciones de entrada y reglas de negocio** Define qué datos son obligatorios, rangos de valores y restricciones de formato. **Manejo de errores** Configura códigos HTTP de error, mensajes amigables y logs de errores para cada endpoint. **Parámetros del endpoint** Lista de parámetros requeridos y opcionales. Tipos de datos, valores por defecto y posibles valores válidos. **Métricas opcionales** Configura métricas de uso, número de llamadas y rendimiento del endpoint. Esta configuración es opcional y puede activarse o desactivarse por el publicador. **Aceptación de condiciones de publicación** El publicador confirma conformidad con las políticas de la plataforma. **Aprobación del administrador** El endpoint queda en estado pendiente hasta que un administrador lo revise. Sistema notifica al administrador y permite aprobación o rechazo. **Publicación del servicio** Tras la aprobación, el endpoint se activa y queda disponible según roles y permisos configurados. Se mantiene versionado y documentado para futuras modificaciones. |  |  |  |  |  |
| RESULTADO ESPERADO | CRUD de endpoints, configurable de servicios ofrecidos |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que todos los servicios publicados sean versionados CA2: Que se exija documentación para poder publicar CA3: Que la gestión de claves, tokens sea configurable CA4: El servicio debe esperar la aprobación de un administrador para entrar en funcionamiento. CA5: Cada servicio puede tener varias versiones  y pueden pueden funcionar al mismo tiempo CA5: El usuario publicador puede configurar si su servicio tiene demo o no No deben existir dos endpoints con el mismo nombre |  |  |  |  |  |

| ID | HU003 (\*\*hecho|revisar) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | ***Documentación de servicios*** |  |  |  |  |  |
| FECHA CREACION | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero que todos los servicios publicados tengan una documentación parecida Swagger/OpenAPI para que los servicios sean entendidos y utilizados por  los usuarios. |  |  |  |  |  |
| CÓMO FUNCIONA | **Flujo técnico / pasos: Acceso al módulo de servicios** El publicador se autentifica y accede al listado de servicios registrados. Se cargan los endpoints existentes con información básica. **Agregar documentación a un servicio** Mediante un botón “Agregar documentación” se abre un formulario para el endpoint seleccionado. **Completar formulario de documentación** Campos a llenar: Validaciones: reglas de negocio y restricciones de parámetros. Manejo de errores: códigos HTTP, mensajes y logs. Parámetros: nombre, tipo de dato, obligatorio/opcional, valores por defecto. Respuestas: formato de respuesta, ejemplos y posibles códigos de error. **Publicación de documentación** La información ingresada se publica en el **endpoint de documentación de servicios**. El sistema genera la documentación en formato compatible OpenAPI. **Visualización de documentación** Los usuarios pueden acceder al endpoint de documentación para ver todos los detalles del servicio. La documentación refleja la versión activa de cada endpoint. **Control de acceso** Diferentes roles tienen permisos específicos: Administrador: acceso completo para ver y editar documentación. Publicador: puede agregar y actualizar documentación de sus propios servicios. Consumidor: puede visualizar documentación de servicios disponibles para su rol. |  |  |  |  |  |
| RESULTADO ESPERADO | Visualización de documentación en el endpoint de servicios Que facilite la utilización de los servicios. |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Documentación mostrada debe ser de a cuerdo de la versión y formato  CA2: Acceso para Administrador, Publicador, Consumidor |  |  |  |  |  |

| ID | HU004 (\*\*hecho|revisa) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | ***Configuración de servicio para su publicación***  |  |  |  |  |  |
| FECHA CREACION | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma requiero que el usuario publicador pueda gestionar horarios de atención, limites de consulta… |  |  |  |  |  |
| CÓMO FUNCIONA | **Flujo técnico / pasos: Acceso a lista de servicios** El publicador se autentifica y entra al módulo de servicios. Se muestran todos los servicios registrados y sus configuraciones actuales. **Seleccionar servicio a configurar** El publicador selecciona un servicio y abre el formulario de configuración. **Modificar horarios y límites de consultas** Puede usar horarios personalizados o plantillas predefinidas. Limitar número de consultas por día, hora o por usuario/endpoint. **Configuración de columnas de servicio** Determina qué columnas de información estarán disponibles para los consumidores del servicio. **Configurar tipo de consulta** Definir si la respuesta devuelve un array, objeto personalizado u otro formato según el endpoint. **Definir comportamiento del servicio** Determinar reglas sobre cómo funcionará el endpoint según horarios, límites y roles.  |  |  |  |  |  |
| RESULTADO ESPERADO | Configuración aplicables,  |  |  |  |  |  |
| CRITERIOS DE ACEPTACIÓN | CA1: Que limites de consulta deben estar parametrados por SS:MM:HH  DD:MM CA2: Notificar cambios en horario y límite de consultas CA3: Visibles para usuário para administradores, publicadores, consumidores |  |  |  |  |  |

| ID | HU005 (hecho|revisar\*\*) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | ***Aceptación de solicitudes de servicio*** |  |  |  |  |  |
| FECHA CREACION | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero que el usuario publicador pueda gestionar las solicitudes del uso de servicio para mejorar la eficiencia operativa y garantizar el control y transparencia del uso de servicio |  |  |  |  |  |
| CÓMO FUNCIONA | **Acceso a lista de solicitudes** El módulo de solicitudes válida la sesión del publicador. Recupera desde la base de datos todas las solicitudes pendientes asociadas a los servicios que administra el publicador. Devuelve un objeto/lista de solicitudes para mostrar en el frontend. **Seleccionar solicitud a atender** Se instancia la solicitud seleccionada como objeto en memoria (`Solicitud`). Se cargan los atributos necesarios: usuario solicitante, servicio, parámetros, estado actual. **Configurar la solicitud** Se actualizan propiedades del objeto `Solicitud`: `limite_consultas responsable_servicio horario_disponibilidad columnas_acceso token_activacion` Estas configuraciones se validan antes de guardar. **Persistencia de cambios** Se llama al módulo de repositorio/DAO para actualizar la base de datos con los cambios realizados en la solicitud. **Notificación al usuario consumidor** Se dispara un evento (`SolicitudActualizada`) que genera notificaciones o emails al usuario consumidor indicando aceptación, rechazo o comentarios. **Aplicar restricciones adicionales** Se configuran reglas de acceso adicionales en el servicio: Limitar por endpoint. Limitar por IP. Esto se implementa como propiedades en la entidad `Servicio` o reglas del middleware de acceso.  |  |  |  |  |  |
| RESULTADO ESPERADO | Usuario publicador pueda aceptar solicitudes según las configuraciones solicitadas o modificadas por el usuario publicador Que el usuario consumidor pueda usar el servicio de acuerdo a las configuraciones hechas por el publcador |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que llegue notificación al usuario consumidor con la información del servicio, restricciones y otros. |  |  |  |  |  |

| ID | HU006 (hecho | revisar\*\*) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | ***Auditoria*** |  |  |  |  |  |
| FECHA CREACION | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador  |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero que el usuario publicador  pueda revisar el historial detallado del uso de servicios para garantizar la transparencia y detectar posibles usos indebidos  |  |  |  |  |  |
| CÓMO FUNCIONA | **Acceso al módulo de auditoría** El publicador inicia sesión y accede al módulo de auditoría. El sistema valida roles y permisos, asegurando que solo puede ver los logs de sus propios servicios. **Recuperación de registros de uso** El módulo de auditoría consulta la base de datos o el log store los registros de uso de los endpoints. Cada registro incluye: Usuario que realizó la consulta Servicio y endpoint utilizado Método invocado IP de origen Parámetros enviados Respuesta devuelta Timestamp de la consulta Estado de éxito o error **Filtrado de registros** Se implementan filtros sobre los registros por: Usuario Servicio Fecha o rango de fechas Éxito o error de la operación **Visualización de logs** Los registros filtrados se transforman en objetos que el frontend puede renderizar en tablas dinámicas o gráficas. **Exportación de registros** El módulo permite exportar los logs a XLS. El sistema convierte los registros filtrados a formato Excel respetando las columnas: Usuario, Servicio, Método, Endpoint, IP, Parámetros, Respuesta, Timestamp, Estado. **Restricciones de modificación** Los registros son de solo lectura. Se implementa en el backend mediante restricciones de permisos y control de acceso, garantizando integridad de los datos.  |  |  |  |  |  |
| RESULTADO ESPERADO | Lista de uso de servicio  |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Modulo de vista donde se muestre el uso que se le da al servicio CA2: Se debe poder filtrar por usuario servico, fechas, exito, error CA3: Los registros no deben poder ser modificados CA4: Se debe poder exportar xsl . CA5: El publicador solo puede ver logs de sus servicios CA6: Al menos debe incluir: Usuario, servicio, método , endpoint ip respuesta que da el servidor, consulta que se hizo y el ip de consulta.  |  |  |  |  |  |

| ID | HU007 (hecho|revisar\*\*) |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | *Dashboard* |  |  |  |  |  |
| FECHA CREACION | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Como responsable de la plataforma quiero disponer al usuario publicador un dashboard centralizado que le permita ver métricas, estados y estadísticas clave de los servicios para tomar decisiones rápidas, hacer seguimiento y garantizar un control operativo eficiente. |  |  |  |  |  |
| CÓMO FUNCIONA | **Acceso al módulo Dashboard** El publicador inicia sesión y accede al Dashboard desde el menú principal. El sistema valida token y permisos para mostrar únicamente información de los servicios que administra. **Recuperación de métricas en tiempo real** El backend consulta la base de datos o servicios de métricas para obtener: Número total de servicios registrados. Estado de los servicios: activos, pendientes, rechazados, inactivos. Solicitudes recibidas, aceptadas y denegadas. Uso de endpoints por día/semana/mes. Alertas de errores o fallas en endpoints. Historial resumido de auditoría (últimas actividades). **Procesamiento y agregación de datos** Los datos se agregan en objetos y estructuras que permitan: Gráficas de barras o líneas. Tablas dinámicas con filtros por usuario, servicio, fecha y estado. **Renderizado en el frontend** Se muestran las métricas en tiempo real mediante componentes visuales: Contadores de servicios y solicitudes. Gráficas de uso de endpoints. Alertas de errores o incidencias. **Aplicación de filtros y segmentación** El publicador puede filtrar información por: Usuario Servicio Rango de fechas Estado del servicio Los filtros se aplican en backend para reducir carga de datos y mejorar rendimiento. **Exportación de métricas** Se permite exportar reportes a XLS o PDF, aplicando restricciones según rol y permisos. **Actualización y sincronización en tiempo real** Se implementan websockets o polling periódico para actualizar métricas en vivo sin recargar la página. Opción de exportar métricas a XLS o PDF. (bajo restricción)   |  |  |  |  |  |
| RESULTADO ESPERADO | Que el usuario visualice de forma clara y ordenada la información clave de la plataforma. Que pueda tomar decisiones rápidas en base a métricas y notificaciones. Que el dashboard sirva como punto único de entrada para entender el estado de los servicios. |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que todos los servicios publicados sean versionados CA2: Que se exija documentación para poder publicar CA3: Que la gestión de claves, tokens sea configurable CA4: El servicio debe esperar la aprobación de un administrador para entrar en funcionamiento. |  |  |  |  |  |

1. **APROBACIONES**.

| \[Firma del Área Usuaria\] \_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_ \[Indicar nombres y apellidos\] \[Indicar cargo e identificación\] \[REPRESENTARE ÁREA USUARIA\] | \[Firma del Jefe de Proyecto\] \_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_ \[Indicar nombres y apellidos\] \[Indicar cargo e identificación\] JEFE DEL PROYECTO |
| :---: | :---: |

2. **INFORMACION GENERAL**

| ID | HU001 |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TITULO | **Módulo de distribución** |  |  |  |  |  |
| FECHA CREACION | 08/27/2025 |  |  |  |  |  |
| PRIORIDAD | Alta | X | Media  |  | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Administrador de sistema |  |  |  |  |  |
| DESCRIPCION | Como administrador de sistema, quiero un módulo que distribuya a los postulantes en grupos de 40 según criterios configurables, para garantizar un proceso ordenado, transparente y auditable en la asignación de salones. |  |  |  |  |  |
| COMO | El administrador puede seleccionar una o varias columnas de los datos y definir condiciones de filtrado. El sistema debe ordenar a los postulantes según los criterios establecidos. Se debe revisar la existencia de mellizos, gemelos o familiares para evitar asignaciones erróneas. El sistema debe permitir imprimir listas de distribución. |  |  |  |  |  |
| RESULTADO ESPERADO | Documento de distribución de salones. Documento resumen con los parámetros usados en la distribución. |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: El sistema permite filtrar grupos de acuerdo a cualquier columna de los datos del postulante. CA2: El administrador puede modificar y reubicar postulantes manualmente mediante una interfaz gráfica. CA3: El sistema permite exportar la distribución en PDF y Excel. CA4: La distribución queda almacenada y puede consultarse en cualquier momento. |  |  |  |  |  |

| ID | HU009999? |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TÍTULO | **Notificaciones automáticas de alertas cuando se alcance cierto umbral de uso (Iker)** |  |  |  |  |  |
|  |  |  |  |  |  |  |
| FECHA CREACIÓN | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta |  | Media  | x | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Consumidor |  |  |  |  |  |
| DESCRIPCION | Permitir que las entidades consumidoras reciban alertas automáticas cuando estén cerca de alcanzar sus cuotas de uso (por ejemplo al 80 % o 90 %), para que puedan anticipar ajustes o evitar interrupciones en su operación. |  |  |  |  |  |
| CÓMO FUNCIONA | Definir niveles de umbral (por ejemplo 70 %, 80 %, 90 %) como porcentajes de la cuota asignada. Monitorear en tiempo real el uso de cada entidad en cada servicio. Cuando el uso alcanza uno de esos umbrales definidos, disparar una notificación (por correo electrónico, dashboard, mensaje push, etc.) al responsable de la entidad consumidora. El mensaje de alerta incluye información: servicio, porcentaje usado, número de peticiones restantes, periodo (hora/día). Si se supera la cuota, además de rechazar peticiones, también puede dispararse una notificación adicional indicando que se ha alcanzado el límite. En la interfaz administrativa, mostrar histórico de alertas enviadas, y permitir modificar los niveles umbral para cada entidad o servicio.  |  |  |  |  |  |
| RESULTADO ESPERADO | CRUD de endpoints, configurable de servicios ofrecidos |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que **existan niveles de umbral configurables** (ej. 70%, 80%, 90%) aplicables por entidad y por servicio. CA2: Que **cuando se alcance un umbral, el sistema dispare una notificación automática** al responsable de la entidad (correo electrónico y/o notificación en dashboard). CA3: Que la notificación incluya datos clave: servicio, porcentaje usado, peticiones restantes, periodo (hora/día) y timestamp. **CA4: Que sea posible modificar los niveles de umbral por entidad/servicio desde la interfaz administrativa. CA5: Que se mantenga un historial de alertas enviadas con filtros por fecha/servicio/entidad y posibilidad de exportar.** CA6: Que al superar la cuota el sistema dispare una alerta adicional informando bloqueo por límite alcanzado. **CA7: Que el responsable pueda habilitar/deshabilitar canales de notificación (email/push/SMS) para su entidad.** |  |  |  |  |  |

| ID | HU009999? |  |  |  |  |  |
| :---- | :---- | :---: | :---- | :---- | :---- | :---- |
| TÍTULO | **Control de tasa de uso / cuota de consumo (Iker)** |  |  |  |  |  |
|  |  |  |  |  |  |  |
| FECHA CREACIÓN | 17/09/2025 |  |  |  |  |  |
| PRIORIDAD | Alta |  | Media  | x | Baja |  |
| DESCRIPCION DE HISTORIA |  |  |  |  |  |  |
| TIPO DE USUARIO | Publicador |  |  |  |  |  |
| DESCRIPCION | Establecer un mecanismo que limite la cantidad de peticiones que cada entidad consumidora puede hacer a un servicio en ***{nombre del servicio}*** durante un intervalo de tiempo (por minuto, hora, día). Esto asegura que ninguna entidad sobrecargue el servicio, mejora la estabilidad del sistema y permite distribuir recursos equitativamente. |  |  |  |  |  |
| CÓMO FUNCIONA | Al habilitar una entidad consumidora para usar un servicio, se le asigna una **cuota máxima** (por ejemplo, 1000 peticiones/hora, 20,000 peticiones/día). Cada vez que la entidad realiza una petición al servicio, se registra el consumo (contador) contra su cuota. Si la entidad está dentro del límite, la solicitud se procesa normalmente. Si la entidad excede su cuota, el servicio responde con un error estándar (por ejemplo HTTP 429 “Too Many Requests”) o un mensaje de “límite alcanzado”, negando la petición adicional. Opcionalmente, el sistema podría permitir “burst” pequeño (picos momentáneos) siempre que no supere un límite agregado. Los contadores de uso se reinician al comenzar el nuevo intervalo (por minuto, hora, día). Existe una interfaz administrativa para ajustar cuotas, monitorear consumos, y reactivar entidades cuyas cuotas fueron suspendidas.  |  |  |  |  |  |
| RESULTADO ESPERADO | CRUD de endpoints, configurable de servicios ofrecidos |  |  |  |  |  |
| CRITERIOS DE ACEPTACION | CA1: Que cada entidad consumidora tenga una cuota configurable (por minuto/hora/día) asignada por servicio. **CA2: Que las solicitudes que excedan la cuota sean rechazadas con un código estándar (p. ej. HTTP 429 “Too Many Requests”) y mensaje claro.** CA3: Que exista una interfaz administrativa para gestionar cuotas: crear/editar/eliminar cuotas por entidad y por servicio. CA4: Que el sistema soporte burst control (picos temporales controlados) para permitir ráfagas pequeñas sin consumir cuota acumulada. **CA5: Que los contadores de consumo se reinicien automáticamente al inicio del nuevo intervalo (minuto/hora/día) y existan logs de uso. CA6: Que exista exportación de métricas/histórico de consumo (CSV/XLS) para auditoría y análisis.** CA7: Que se permita configurar cuotas diferenciadas por versión de servicio (p. ej. v1 vs v2). CA8: Que el sistema devuelva en la respuesta información útil sobre la cuota restante (headers o body) cuando aplique. |  |  |  |  |  |

3. **APROBACIONES**.

| \[Firma del Área Usuaria\] \_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_ \[Indicar nombres y apellidos\] \[Indicar cargo e identificación\] \[REPRESENTARE ÁREA USUARIA\] | \[Firma del Jefe de Proyecto\] \_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_ \[Indicar nombres y apellidos\] \[Indicar cargo e identificación\] JEFE DEL PROYECTO |
| :---: | :---: |

