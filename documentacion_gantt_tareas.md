# Gantt de tareas por proyecto (una columna por proyecto)

Documentación del cambio en el **Diagrama de Gantt**: antes dibujaba **una barra por proyecto**; ahora muestra **un panel/columna por proyecto** y dentro el Gantt de **todas las tareas de ese proyecto** con sus fechas. El mismo Gantt aparece de forma **individual** en `views/verproyecto.php`.

---

## 0. Resumen

| Antes | Ahora |
|---|---|
| Un único gráfico con una barra por proyecto | Un panel por proyecto (rejilla de columnas) |
| El gráfico mostraba `fechai`/`fechat` del proyecto | El gráfico muestra **las tareas** del proyecto (`ifecha` → `tfecha`) |
| Sin detalle de tareas | Lista bajo cada gráfico con nombre, fechas y duración de cada tarea |
| No existía en "Ver proyecto" | `verproyecto.php` incluye el Gantt **individual** del proyecto |
| Barras con el color arcoíris del proyecto | Barras **verdes (completadas) y naranjas (pendientes)**, como en el resto de gráficos de la app; el color del proyecto queda como acento decorativo |

---

## 1. Componente reutilizable `views/components/gantttareas.php`

Único punto de lógica y de presentación del Gantt. Entradas:

- `$ganttProyectosCrudos` (array): proyectos con el mismo formato de `data/proyectos.json` (incluyen `tareas` anidadas).
- `$ganttRenderizar` (bool): `false` = solo calcular los datos (para usar `$datosGanttProyectos` y `$contadorTareasGantt` antes de pintar); `true` = calcular y pintar.
- `$ganttPrefijoIds` (string): prefijo de los `id` de los canvas (por defecto `gantttareas`).

Salidas calculadas:

- `$datosGanttProyectos`: un elemento por proyecto → `titulo`, `color`, `periodo` (fechas del proyecto) y `tareas` (`nombre`, `inicio`/`fin` en ms, `fechaInicio`, `fechaFin`, `duracion`, `completada`).
- `$contadorTareasGantt`: total de tareas con fechas válidas.

Reglas de validación (igual que el resto del proyecto):

- Fechas con `DateTimeImmutable::createFromFormat('!Y-m-d', ...)` y comprobación `format('Y-m-d') === $fecha`.
- Se descartan tareas con fecha inválida o `fin < inicio`.
- Las tareas se ordenan por fecha de inicio.
- Estado con `filter_var(..., FILTER_VALIDATE_BOOLEAN)`.

Render:

- Rejilla `.gt-columns` con `grid-template-columns: repeat(auto-fit, minmax(320px, 1fr))`: **5 proyectos = 5 columnas** en pantallas anchas (en móvil pasa a 1 columna).
- Cada tarjeta (`.gt-card`) tiene borde redondeado (16px), borde superior de 4px con el color del proyecto y elevación al pasar el cursor. La cabecera va a sangre con un degradado del color del proyecto (`--gt-accent` / `--gt-accent-soft` como variables CSS) y contiene el punto de color, el título, el periodo, el contador de tareas en badge tintado, el gráfico Chart.js y la lista de fechas de sus tareas.
- **Colores de las barras (semánticos, iguales al resto de la app):** verde `#36a269` = tarea completada, naranja `#ff6b00` (color de marca) = pendiente; borde blanco de 1,5px, esquinas redondeadas (7px) y tono más oscuro al pasar el cursor (`hoverBackgroundColor`: `#2c8a57` / `#e05d00`).
- **Paleta de acentos por proyecto** (solo decorativa: borde, cabecera, punto y badge): `['#ff6b00', '#3478c5', '#36a269', '#e0a526', '#9254a8', '#32a6a6', '#5c6bc0', '#d94f70']`, depurada respecto a la paleta multicolor de `graficaproyectos.php` (sin marrones ni verdes duplicados).
- Lista de tareas bajo el gráfico: cada fila es un chip con punto de estado (naranja = pendiente con fondo cálido `#fff7f0`, verde = completada con fondo `#f2faf6` y nombre tachado), fechas en cifras tabulares y badge de duración en días.
- Gráfico: `type: 'bar'` con `indexAxis: 'y'` (barras horizontales), una barra por tarea; eje X = fechas con formato compacto `08 oct 26`, eje Y = nombres de las tareas en negrita. Tooltip con `inicio → fin (n días)` y estado.
- La altura del canvas crece con el nº de tareas: `max(220, tareas * 46 + 70)` px.
- Leyenda al pie con las muestras verde/naranja (completada/pendiente).
- Chart.js solo se carga si aún no está (`$GLOBALS['chartJsCargado']`).

---

## 2. `views/graficagantt.php`

1. Lee `data/proyectos.json`.
2. Incluye el componente con `$ganttRenderizar = false` para calcular los datos y montar las tarjetas de resumen: **Proyectos**, **Tareas planificadas** y **Duración media (días)**.
3. Pinta el encabezado y vuelve a incluir el componente con `$ganttRenderizar = true` (una columna por proyecto).
4. Mantiene navbar + sidebar (`$active = 'gantt'`).

---

## 3. `views/verproyecto.php`

- Tras los avisos y antes de la lista de tareas incluye el componente con `$ganttProyectosCrudos = [$proyectoActual]`, es decir, el Gantt **solo de ese proyecto**.
- Al cargar el componente se carga Chart.js; por eso `views/resumen_graficos.php` ahora solo lo incluye si `$GLOBALS['chartJsCargado']` está vacío (evita duplicar la librería en la misma página).

---

## 4. Pruebas realizadas

- `php -l` sin errores en: `views/graficagantt.php`, `views/components/gantttareas.php`, `views/verproyecto.php`, `views/resumen_graficos.php`.
- Render con PHP (`display_errors=1`, sin avisos):

```
== graficagantt.php ==
gt-card: 8
canvas gantttareas-: 8
chart.js: 1
stats Tareas: SI
errores PHP: NO
proyectos en JSON: 8
  - Proyecto 1 [2026-10-08 → 2027-10-10]: 4 tareas
  - Proyecto 3 [2027-10-12 → 2028-10-13]: 4 tareas
  - Proyecto 2 [2028-12-11 → 2029-12-15]: 2 tareas
  - Proyecto 4 [2029-10-15 → 2030-11-02]: 2 tareas
  - Proyecto B [2030-11-11 → 2031-12-22]: 2 tareas
  - Proyecto? [2031-10-10 → 2032-11-26]: 2 tareas
  - Proyecto 6 [2030-10-03 → 2031-10-03]: 2 tareas
  - Proyecto P [2032-11-26 → 2033-11-08]: 2 tareas

== verproyecto.php (id=1790469961931) ==
gt-card: 1
seccion gantt-tareas: SI
chart.js: 1            (sin doble carga)
resumen charts: 3
errores PHP: NO
proyectos en JSON: 1
  - Proyecto 1: 4 tareas
      * Bajarte a una deidad (2026-09-11 -> 2026-09-15) OK
      * Refabricar el sentido comun (2026-09-20 -> 2026-10-20) OK
      * Crear Pan (2026-09-28 -> 2026-09-30) OK
      * Hacer un plan de contingencia (2026-10-10 -> 2026-11-07) OK
```

---

## 5. Cómo verlo

1. Entra a **Diagrama de Gantt** (`/views/graficagantt.php`): verás una columna por proyecto con el Gantt de sus tareas y, debajo, la lista de fechas de cada tarea.
2. Entra a un proyecto (`/views/verproyecto.php?id=...`): justo debajo de la ficha verás el mismo Gantt pero **solo con las tareas de ese proyecto**.
3. Pasa el cursor sobre las barras para ver `fecha inicio → fecha límite (duración)` y el estado de la tarea.

---

## 6. Archivos creados / modificados

**Creados**
- `views/components/gantttareas.php` — componente reutilizable del Gantt de tareas.
- `documentacion_gantt_tareas.md` — este documento.

**Modificados**
- `views/graficagantt.php` — reescrito: un panel por proyecto con el Gantt de sus tareas + tarjetas de resumen.
- `views/verproyecto.php` — incluye el Gantt individual del proyecto.
- `views/resumen_graficos.php` — carga Chart.js solo si aún no está cargado.
- `documentacion_estructura_y_funciones.md` — descripción actualizada de `graficagantt.php`.
- `documentacion_bloqueo_fechas.md` — sección de verificación del Gantt actualizada.

---

## 7. Notas y posibles mejoras

- El sidebar es estático (por diseño) y no consume `$extraLinks`; el Gantt se muestra en la propia página sin necesidad de enlace extra.
- Mejoras posibles: marcar "hoy" con una línea vertical, filtrar tareas completadas/pendientes, o permitir cambiar la escala de fechas (mes/año).
