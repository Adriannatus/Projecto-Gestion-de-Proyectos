# Documentación general del proyecto GPE

Documento maestro que explica **qué es el proyecto, cómo está construido y cómo funciona** de principio a principio. Es el punto de partida recomendado; al final hay un mapa con la documentación específica de cada funcionalidad.

---

## 1. ¿Qué es GPE?

**GPE (Gestión de Proyectos y Equipos)** es una aplicación web para **gestionar proyectos y tareas**, hecha con:

- **PHP** para la lógica del servidor (sin frameworks).
- **JavaScript** (con módulos ES) para el lado del cliente.
- **JSON como base de datos** (archivos planos en `data/`, sin MySQL).
- **Bootstrap 5 + Chart.js** (por CDN) para la interfaz y las gráficas.
- Entorno típico: **XAMPP** (`C:\xampp\htdocs\proyecto0086`), Apache + PHP.

La aplicación tiene **dos roles**:

| Rol | `tipo` en la sesión | Dashboard de inicio |
| --- | --- | --- |
| Líder | `"0"` | `liderindex.php` |
| Seguidor (colaborador) | `"1"` | `seguidorindex.php` |

El **líder** crea proyectos y tareas, comparte acceso y edita; el **seguidor** ve los proyectos que el líder le compartió, puede marcar tareas y consultar gráficas/reportes.

---

## 2. Arquitectura y flujo general de datos

El patrón es una arquitectura **tipo MVC ligera** (no hay framework, pero hay separación):

```
NAVEGADOR:  views/*.php (HTML) + models/*.js (clases con fetch) + public/ (CSS/JS)

                      │  fetch() / POST con JSON
                      ▼
SERVIDOR:   controller/*.php  → validan sesión, roles, fechas y CSRF
            (acceso_proyectos.php = helpers de permisos reutilizados)
                      │  file_get_contents / file_put_contents (LOCK_EX)
                      ▼
ALMACÉN:    data/usuarios.json   data/proyectos.json   data/tareas.json
```

**Regla clave:** todo dato que se guarda pasa por un controlador PHP que valida antes de escribir en `data/*.json`. Las vistas casi nunca escriben directamente (excepción documentada: `verproyecto.php` al alternar el estado de una tarea, con las mismas validaciones de permisos).

---

## 3. Estructura del proyecto (árbol completo)

```
proyecto0086/
├── documentacion_*.md                    ← documentación (general y por tema)
│
├── controller/                           ← lógica del servidor
│   ├── acceso_proyectos.php              helpers de sesión/permisos (require común)
│   ├── pase.php                          login (POST desde index.php)
│   ├── controlleruser.php                registro de usuarios
│   ├── controllerproject.php             creación de proyectos (JSON)
│   ├── controllertarea.php               creación de tareas (JSON)
│   ├── controller_proyecto.php           prueba/demo de proyecto (formulario clásico)
│   ├── getproyectos.php                  devuelve proyectos editables (JSON)
│   ├── proyectos.php                     genera las tarjetas de proyectos (fragmento incluido)
│   ├── compartirproyecto.php             concede acceso a un colaborador
│   └── updateprofile.php                 actualiza perfil (nombre, correo, contraseña)
│
├── models/                               ← clases del cliente (JS modules)
│   ├── proyecto.js  │  tareas.js  │  usuario.js
│
├── data/                                 ← "base de datos" JSON
│   ├── usuarios.json  │  proyectos.json  │  tareas.json
│
├── public/
│   ├── styles.css                        hoja de estilos global
│   └── fechas.js                         enlaza fecha inicio → fin (bloquea fechas anteriores)
│
├── views/                                ← interfaces
│   ├── index.php (login)  │  register.php  │  registerror.php
│   ├── liderindex.php (dashboard líder)  │  seguidorindex.php (dashboard seguidor)
│   ├── createproject.php  │  creartarea.php  │  editar.php
│   ├── verproyecto.php  │  horasproyecto.php  │  perfil.php
│   ├── graficaproyectos.php  │  graficagantt.php  │  reportes.php
│   ├── nosotroscuando.php ("Quiénes somos")  │  footer.php
│   └── components/sidebar.php            barra lateral unificada
│
└── .vscode/                              configuración del editor
```

---

## 4. El modelo de datos (archivos JSON)

### 4.1 `data/usuarios.json`

Array de cuentas. Campos principales:

| Campo | Significado |
| --- | --- |
| `id` | identificador (timestamp) |
| `name` | nombre de usuario (se usa para el login) |
| `password` | contraseña: texto plano (registros antiguos) o hash con `password_hash` (al cambiarla desde el perfil) |
| `email` | correo (identidad para permisos) |
| `tipo` | `"0"` líder, `"1"` seguidor |
| `shared_by` | array de correos de líderes que le compartieron proyectos |
| `bio`, `role`, `avatar` | datos opcionales del perfil |

### 4.2 `data/proyectos.json`

Array de proyectos. Campos principales:

| Campo | Significado |
| --- | --- |
| `id` | identificador del proyecto |
| `titulo`, `descripcion` | datos generales |
| `fechai`, `fechat` | fechas `YYYY-MM-DD` (fin nunca puede ser anterior a inicio) |
| `status` | `true` solo si **todas** las tareas están completadas |
| `tareas[]` | tareas anidadas (cada una con `nombre`, `ifecha`, `tfecha`, `peso`, `timeslap` [horas], `status`, `project_id`) |
| `totalTareas` | contador recalculado al modificar tareas |
| `owner_email` | correo del líder dueño (se asigna en `controllerproject.php` desde la sesión) |

### 4.3 `data/tareas.json`

Registro **global** de tareas (todas, sin agrupar). Se mantiene en paralelo al array `tareas` de cada proyecto: al crear una tarea se guarda en ambos; al alternar su estado en `verproyecto.php` se sincronizan.

> **Convención de estado:** `status` se interpreta con `filter_var(..., FILTER_VALIDATE_BOOLEAN)`, por eso funciona igual con `true`, `"true"` o `"1"`.

---

## 5. Capa `models/` — clases del cliente

Son módulos ES (`import`/`export`) usados por las vistas para armar el JSON y enviarlo con `fetch`:

- **`usuario.js`** → `new usuario(name, password, email, tipo)`; `aJSON()` serializa; `guardarEnServidor()` hace `POST ../controller/controlleruser.php`.
- **`tareas.js`** → `new tareas(nombre, nombrep, ifecha, tfecha, peso, timeslap, status, projectId)`; incluye `terminartarea()` (marca `status = true`) y `guardarEnServidor()` → `POST controllertarea.php`.
- **`proyecto.js`** → `new proyecto(id, titulo, descripcion, fechai, fechat, status)`; `agregartarea()`, `Resumen()`, `aJSON()` y `guardarEnServidor()` → `POST controllerproject.php`.

> Nota: `proyecto.js` y `controller_proyecto.php` contienen pequeñas inconsistencias heredadas de pruebas (por ejemplo, `agregartarea` usa una variable `horas_esperadas` sin definir). No forman parte del flujo principal: la creación real de proyectos/tareas ocurre desde `createproject.php` y `creartarea.php` enviando JSON desde su JavaScript.

---

## 6. Capa `controller/` — lógica del servidor

### 6.1 `acceso_proyectos.php` (el común más importante)

Lo `require_once` casi todos los controladores y vistas. Inicia la sesión si hace falta y define los permisos:

| Función | Qué hace |
| --- | --- |
| `correoSesionProyecto()` | correo del usuario en sesión (minúsculas) |
| `esLiderSesionProyecto()` | `true` si `$_SESSION['tipo'] === '0'` |
| `proyectoPerteneceASesion()` | el proyecto es mío (`owner_email` = mi correo) |
| `proyectoVisibleParaSesion()` | es mío **o** su dueño me compartió (lee `shared_by` de mi usuario) |
| `proyectoEditableParaSesion()` | soy líder **y** el proyecto es visible para mí |
| `filtrarProyectosVisibles/Editables/Propios()` | filtran arrays de proyectos según lo anterior |
| `correosPropietariosCompartidos()` | lista (cacheada en la petición) de líderes que me compartieron proyectos |

### 6.2 `pase.php` — inicio de sesión

1. `session_start()` como **primera línea** (si hubiera salida antes, se rompe la sesión con "headers already sent").
2. Lee `username` y `password` del POST de `index.php`.
3. Recorre `usuarios.json` y compara: `password_verify()` si el registro tiene hash, o comparación segura (`hash_equals`) si es texto plano (compatibilidad con registros antiguos).
4. Si coincide, guarda `$_SESSION['tipo']`, `$_SESSION['user']` y `$_SESSION['email']`, y redirige: líder → `liderindex.php`, seguidor → `seguidorindex.php`.
5. Si no, redirige a `registerror.php`.

### 6.3 `controlleruser.php` — registro

Recibe JSON de `usuario.guardarEnServidor()`, crea la carpeta `data/` si no existe, añade el registro a `usuarios.json` y responde `{"status":"ok"}` (sin validaciones extra en el servidor más allá de lo que hace la vista).

### 6.4 `controllerproject.php` — crear proyecto

1. Exige sesión de **líder** (403 si no).
2. Decodifica el JSON enviado.
3. **Valida fechas**: formato `YYYY-MM-DD` y `fechat >= fechai` (422 si no).
4. Asigna `owner_email` = correo de la sesión.
5. Añade el proyecto al array de `proyectos.json` y escribe con `LOCK_EX`.
6. Responde `{"status":"ok", "proyecto": ...}`.

### 6.5 `controllertarea.php` — crear tarea

1. Exige sesión de **líder**.
2. Valida fechas de la tarea (`ifecha`/`tfecha`), igual que arriba.
3. Busca el proyecto por `project_id` **comprobando que sea editable para la sesión** y añade la tarea a su array `tareas`.
4. Recalcula `totalTareas` y `status` del proyecto (finalizado = todas las tareas en `true`).
5. Añade también la tarea a `tareas.json` (registro global).
6. Responde confirmación JSON.

### 6.6 `compartirproyecto.php` — dar acceso a un colaborador

1. Solo líder, solo POST, con **token CSRF** (`$_SESSION['csrf_compartir']` generado en `liderindex.php`).
2. Valida el correo (formato, que no sea el propio).
3. Busca la cuenta en `usuarios.json` (404 si no existe).
4. Agrega el correo del líder al array `shared_by` del colaborador (si aún no está) y guarda.
5. A partir de ese momento, el colaborador ve **todos los proyectos actuales y futuros** de ese líder (`proyectoVisibleParaSesion`).

### 6.7 `updateprofile.php` — actualizar perfil

1. Solo POST + **token CSRF** (`csrf_perfil`, generado en `perfil.php`) + sesión iniciada.
2. Valida nombre/correo, longitud de contraseña (8–12) y confirmación.
3. Si cambia el correo: actualiza `owner_email` en los proyectos y las referencias en `shared_by` de todos los usuarios (con estrategia de **rollback**: si falla la escritura, restaura el archivo anterior).
4. Si cambia la contraseña: la guarda con `password_hash(PASSWORD_DEFAULT)`.
5. Actualiza `$_SESSION` y responde OK.

### 6.8 `getproyectos.php`

Devuelve en JSON los proyectos **editables** para la sesión (para poblar selects/formularios).

### 6.9 `proyectos.php` (fragmento incluido por las vistas)

No es una página: es un **fragmento** que `liderindex.php` y `seguidorindex.php` incluyen con `include`. Filtra proyectos visibles, calcula tareas listas/faltantes y estado, y pinta cada tarjeta con un mini gráfico de líneas (Chart.js) de horas por tarea, más botones **VER / Horas / Editar** (Editar solo si es líder y puede editar).

### 6.10 `controller_proyecto.php`

Demo/prueba: recibe un formulario clásico (POST), muestra una página de resultado y construye un objeto `proyecto` en el cliente. No interviene en el flujo principal.



---

## 7. Capa `views/` — pantallas y flujos funcionales

### 7.1 Flujo de autenticación

```
index.php (login)  ──POST──►  pase.php  ──►  liderindex.php (tipo 0)
      ▲                            └──────►  seguidorindex.php (tipo 1)
      │                                       (si falla → registerror.php)
register.php ──fetch──► controlleruser.php ──► usuarios.json
```

Las vistas protegidas (`liderindex`, `seguidorindex`, `createproject`, `creartarea`, `perfil`, etc.) verifican al inicio `correoSesionProyecto() === ''` y redirigen al login; además redirigen si el rol no corresponde (un líder no entra a `seguidorindex.php` y viceversa).

### 7.2 Dashboards

- **`liderindex.php`**: navbar con botones **+ Añadir un Proyecto**, **+ Agregar usuario** (modal con formulario CSRF → `compartirproyecto.php`) y **Cerrar sesión**; sidebar unificado; área principal con las tarjetas de `controller/proyectos.php`.
- **`seguidorindex.php`**: misma estructura pero sin botones de creación/edición (`$mostrarEditar = false`).

### 7.3 Crear proyecto (`createproject.php`) y crear tarea (`creartarea.php`)

- Solo líder (redirigen al login si no).
- Formularios con campos de fecha (`fechai`/`fechat` en proyecto; `ifecha`/`tfecha` en tarea).
- Incluyen `public/fechas.js`, que **bloquea en vivo** las fechas anteriores a la de inicio (atributo `min` dinámico).
- El JavaScript arma el objeto y lo envía con `fetch` al controlador correspondiente; muestra el mensaje que devuelve el servidor.

### 7.4 Ver proyecto (`verproyecto.php?id=...`)

- Muestra el detalle del proyecto y su lista de tareas (solo si `proyectoVisibleParaSesion`).
- Permite **alternar el estado** de una tarea (completada/pendiente) vía POST, solo si `proyectoEditableParaSesion` (líder con derecho). Recalcula `status`/`totalTareas` del proyecto, sincroniza `tareas.json` y redirige con mensaje de confirmación.

### 7.5 Editar (`editar.php?id=...`)

- Formulario para editar los datos del proyecto y para editar/agregar tareas.
- Incluye `fechas.js` y validación de orden de fechas también en el servidor.

### 7.6 Horas (`horasproyecto.php`)

- Calcula por proyecto: horas totales, cumplidas (tareas `status=true`), faltantes y porcentaje; desglose por tarea. Acepta `?id=` para ver un proyecto concreto; sin `id` muestra el resumen general.

### 7.7 Gráficas

- **`graficaproyectos.php`** (Gráficas Generales): panel con tarjetas de resumen y **6 gráficos Chart.js**: estado de proyectos (dona), distribución total de horas (dona), horas por proyecto (barras apiladas), tareas por proyecto (apiladas), avance % (barras) y duración en días. Las métricas se calculan en PHP y se pasan a JS en un único objeto JSON.
- **`graficagantt.php`**: lee `fechai`/`fechat`, descarta fechas inválidas y dibuja una barra por proyecto (`indexAxis: 'y'`) con color propio y leyenda de duración.

### 7.8 Reportes (`reportes.php`)

- Sin `?id`: muestra un **selector** de proyectos. Con `?id`: muestra el reporte (KPIs, 2 donas de Chart.js y tabla de tareas).
- El **PDF** se genera con `window.print()` + `@media print` (oculta navbar/sidebar/botones, formato A4). Sin librerías externas.

### 7.9 Perfil (`perfil.php`)

- Muestra y edita nombre, correo, contraseña, bio y avatar; envía a `updateprofile.php` con token CSRF.

### 7.10 Sidebar (`components/sidebar.php`)

- Componente único incluido con una línea en todas las vistas: Proyectos, Crear Tarea, Gráficas Generales, Horas Cumplidas, Diagrama de Gantt, Reportes y Perfil.
- Resalta el enlace de la página actual, adapta "Proyectos" al rol según `$_SESSION['tipo']` y muestra el rol abajo; animación de entrada escalonada.

---

## 8. Capa `public/` — recursos

- **`styles.css`**: estilos globales (tema oscuro con acento naranja `#ff6b00`, navbar, sidebar, tarjetas, gráficos, auth, animaciones, `@media print`).
- **`fechas.js`**: script sin dependencias que, para los pares `fechai→fechat` y `ifecha→tfecha`, sincroniza el `min` de la fecha de fin con la de inicio (y corrige una fecha fin ya escrita que quede anterior). Soporta varios formularios en la misma página.



---

## 9. Validación y seguridad (resumen)

| Mecanismo | Dónde |
| --- | --- |
| Sesión PHP iniciada primero en cada archivo | todas las vistas y `pase.php` |
| Control de roles (líder/seguidor) | `acceso_proyectos.php` + redirecciones en vistas |
| Permisos por proyecto (`owner_email` / `shared_by`) | `filtrarProyectosVisibles/Editables` |
| Tokens CSRF | `compartirproyecto.php` (`csrf_compartir`), `updateprofile.php` (`csrf_perfil`) |
| Validación de fechas en servidor | `controllerproject.php`, `controllertarea.php`, `editar.php` |
| Contraseñas con hash | `updateprofile.php` (`password_hash`) + verificación en `pase.php` |
| Escrituras atómicas | `file_put_contents(..., LOCK_EX)` con restauración ante fallo en `updateprofile.php` |
| Escape de salida | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en vistas |

**Limitaciones conocidas (para mejorar):** contraseñas antiguas en texto plano, registro de usuarios sin validación fuerte en servidor, y uso de JSON como BD (sin transacciones reales entre archivos; apropiado solo para entornos pequeños/académicos).

---

## 10. Cómo ejecutar el proyecto

1. Activar **Apache** en **XAMPP** (MySQL no se usa).
2. Colocar la carpeta del proyecto en `C:\xampp\htdocs\proyecto0086`.
3. Abrir `http://localhost/proyecto0086/views/index.php`.
4. Iniciar sesión (hay cuentas de prueba documentadas en `documentacion_sidebar_unificado.md`, p. ej. líder `Admin`) o crear una cuenta desde **Crear cuenta**.
5. Con sesión de líder: **+ Añadir un Proyecto** → crear tareas → ver gráficas, Gantt, horas y reportes desde el sidebar.

**Requisitos:** PHP ≥ 7.4 (usa arrow functions `static fn`), permisos de escritura sobre `data/`, navegador moderno (Chrome/Edge/Firefox/Safari).

---

## 11. Mapa de la documentación existente

| Documento | Contenido |
| --- | --- |
| `documentacion_general.md` | **Este documento**: visión global y flujo general |
| `documentacion_estructura_y_funciones.md` | estructura de carpetas y utilidad de cada función |
| `documentacion_bloqueo_fechas.md` | bloqueo de fechas inválidas (`fechas.js`) y verificación del Gantt |
| `documentacion_graficas_generales.md` | panel de 6 gráficas de `graficaproyectos.php` |
| `documentacion_reportes.md` | página de reportes y generación de PDF sin librerías |
| `documentacion_sidebar_unificado.md` | sidebar unificado, roles y arreglo de la sesión en `pase.php` |

---

## 12. Conclusión

GPE es una aplicación de gestión de proyectos **simple pero completa**: separa claramente presentación (`views`), lógica de negocio (`controller`) y almacenamiento (`data`), con una capa de modelos en JavaScript que facilita el envío de datos al servidor. Los flujos principales son: **login → dashboard por rol → crear/compartir proyectos y tareas → visualizar (tarjetas, horas, gráficas, Gantt) → reportes PDF → perfil**, todo con validación de permisos, fechas y CSRF en el servidor.
