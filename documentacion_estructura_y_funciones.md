# Documentación del proyecto GPE

## 1. Estructura general del proyecto

El proyecto está organizado en varias carpetas con funciones bien definidas:

### 1.1 Carpeta `controller/`
Esta carpeta contiene los controladores PHP que reciben los datos enviados desde el frontend y los procesan.

- `controllerproject.php`: guarda un proyecto en `data/proyectos.json`.
- `controllertarea.php`: guarda tareas en `data/tareas.json` y las vincula con el proyecto correspondiente.
- `controlleruser.php`: guarda usuarios en `data/usuarios.json`.
- `pase.php`: valida el inicio de sesión y redirige según el tipo de usuario.
- `getproyectos.php`: devuelve los proyectos en formato JSON para cargar listas o selects.
- `proyectos.php`: lee los proyectos y genera la vista principal con tarjetas, estado y gráficos.
- `acceso_proyectos.php`: filtra proyectos según el correo de sesión y las colaboraciones registradas.
- `compartirproyecto.php`: concede a una cuenta registrada acceso a los proyectos del líder; las cuentas con rol de líder pueden editarlos y eliminarlos.
- `updateprofile.php`: actualiza los datos de la cuenta; al cambiar el correo, sincroniza propietarios y colaboraciones, y almacena la nueva contraseña protegida con hash.

### 1.2 Carpeta `models/`
Aquí se encuentran los modelos del lado cliente, creados en JavaScript.

- `proyecto.js`: define la clase `proyecto`, con sus propiedades y métodos para crear proyectos.
- `tareas.js`: define la clase `tareas`, con la lógica para crear, actualizar y guardar tareas.
- `usuario.js`: define la clase `usuario`, usada para registrar usuarios.

Estos modelos permiten crear objetos con estructura definida y enviarlos al backend.

### 1.3 Carpeta `data/`
Es la capa de almacenamiento del proyecto.

- `proyectos.json`: almacena los proyectos.
- `tareas.json`: almacena todas las tareas.
- `usuarios.json`: almacena los usuarios registrados.

Cada proyecto nuevo guarda `owner_email` con el correo del líder autenticado. Al compartir, se agrega el correo del líder a `shared_by` en la cuenta colaboradora, para que pueda ver los proyectos actuales y futuros de ese líder.

El proyecto usa JSON como base de datos ligera para un entorno pequeño.

### 1.4 Carpeta `views/`
Contiene todas las interfaces de usuario.

- `index.php`: pantalla de login.
- `register.php`: formulario de registro.
- `liderindex.php`: dashboard para usuarios líderes.
- `seguidorindex.php`: dashboard para usuarios seguidores.
- `createproject.php`: formulario para crear proyectos.
- `creartarea.php`: formulario para crear tareas.
- `verproyecto.php`: detalle del proyecto y listado de tareas.
- `horasproyecto.php`: horas cumplidas y faltantes por proyecto.
- `graficaproyectos.php`: panel de gráficas generales (estado, horas, tareas, avance y duración).
- `graficagantt.php`: diagrama de Gantt con barra lateral de navegación y un color por proyecto.
- `footer.php`: pie de página reutilizable.

### 1.5 Carpeta `public/`
Aquí se guarda el estilo visual del sistema.

- `styles.css`: hoja de estilos global del proyecto.
- `fechas.js`: enlaza las fechas de inicio y fin para impedir una fecha final anterior a la inicial.

---

## 3. Utilidad de las funciones principales

### 3.1 Funciones del modelo `proyecto`
En [models/proyecto.js](models/proyecto.js):

- `constructor(...)`: crea un proyecto con id, título, descripción, fechas y estado inicial.
- `agregartarea(...)`: añade una tarea al proyecto.
- `Resumen()`: devuelve un resumen del proyecto para mostrarlo o probarlo.
- `aJSON()`: convierte el proyecto a JSON para enviar al controlador PHP.
- `guardarEnServidor()`: envía el proyecto al backend usando `fetch()`.

Utilidad general: representar un proyecto de forma organizada y poder guardarlo en disco.

### 3.2 Funciones del modelo `tareas`
En [models/tareas.js](models/tareas.js):

- `constructor(...)`: crea una tarea con nombre, fechas, peso, horas y estado.
- `terminartarea()`: marca una tarea como completada.
- `ResumenTareas()`: genera un objeto con los datos esenciales de la tarea.
- `aJSON()`: serializa la tarea para enviarla al servidor.
- `guardarEnServidor()`: manda la tarea al controlador correspondiente.

Utilidad general: administrar el trabajo dentro de cada proyecto y controlarlo por estado.

### 3.3 Funciones del modelo `usuario`
En [models/usuario.js](models/usuario.js):

- `constructor(...)`: crea un usuario con nombre, contraseña, email y tipo.
- `aJSON()`: convierte el usuario a JSON.
- `guardarEnServidor()`: envía los datos para registrar al usuario.

Utilidad general: manejar el registro y la autenticación de usuarios.

### 3.4 Funciones de los controladores PHP

#### `controllerproject.php`
- Recibe datos JSON.
- Verifica la carpeta de datos.
- Guarda los proyectos en un archivo JSON.
- Valida que la fecha de finalización no sea anterior a la de inicio.
- Responde con un mensaje de confirmación.

Utilidad: persistir los proyectos en el sistema.

#### `controllertarea.php`
- Valida si la tarea fue enviada correctamente.
- Guarda la tarea en `tareas.json`.
- Busca el proyecto por nombre.
- Añade la tarea al array del proyecto y recalcula el estado.
- Valida que la fecha límite no sea anterior a la de inicio.

Utilidad: relacionar tareas con proyectos y actualizar datos de seguimiento.

#### `pase.php`
- Lee usuario y contraseña recibidos por formulario.
- Busca coincidencias en `usuarios.json`.
- Redirige según el tipo de cuenta (líder o seguidor).

Utilidad: implementar la lógica de inicio de sesión.

#### `getproyectos.php`
- Lee el archivo JSON de proyectos.
- Devuelve los resultados en formato JSON para el frontend.

Utilidad: cargar proyectos dinámicamente en formularios y pantallas.

### 3.5 Funciones de la vista `proyectos.php`
En [controller/proyectos.php](controller/proyectos.php):

- Carga los proyectos desde el archivo JSON.
- Calcula cuántas tareas están terminadas y cuántas faltan.
- Decide si un proyecto está finalizado.
- Genera cada tarjeta con información del proyecto.
- Crea gráficos con Chart.js mostrando horas por tarea.

Utilidad: mostrar el estado general del proyecto de una forma visual y entendible.

### 3.6 Funciones de las vistas de gráficos
En [views/graficaproyectos.php](views/graficaproyectos.php):

- Lee los proyectos y calcula por cada uno: horas totales/cumplidas/pendientes, tareas totales/completadas/pendientes, avance (%) y duración planificada (días).
- Agrupa el estado de los proyectos (finalizado, en curso, sin tareas).
- Dibuja 6 gráficos con Chart.js: estado (dona), distribución de horas (dona), horas por proyecto, tareas por proyecto, avance (%) y duración (días).
- Incluye navbar, barra lateral y tarjetas de resumen.

En [views/graficagantt.php](views/graficagantt.php):

- Obtiene fechas de inicio y fin.
- Verifica que las fechas sean válidas.
- Genera un gráfico tipo Gantt para visualizar la duración de cada proyecto.
- Asigna un color distinto a cada proyecto y muestra una leyenda con su duración en días.
- Incluye la barra lateral de navegación (navbar + sidebar) igual que el resto de la aplicación.

Utilidad: representar visualmente el avance y la planificación del trabajo.

---

## Conclusión

El proyecto GPE está estructurado como una aplicación simple de gestión de proyectos, con separación clara entre:

- la lógica del negocio,
- la presentación,
- y el almacenamiento de datos.

Las funciones principales tienen una utilidad directa: crear, guardar, buscar, mostrar y visualizar la información de proyectos, tareas y usuarios de manera ordenada y funcional.
