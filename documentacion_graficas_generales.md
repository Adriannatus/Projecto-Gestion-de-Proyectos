# Panel de Gráficas Generales (varios gráficos)

Documentación del nuevo **panel de gráficas generales** de `views/graficaproyectos.php`, donde se agregaron varios gráficos con información de los proyectos.

---

## 0. Resumen

Antes la vista mostraba **un solo gráfico** (horas estimadas por proyecto). Ahora es un panel con:

1. **Estado de los proyectos** — dona (Finalizado / En curso / Sin tareas).
2. **Distribución total de horas** — dona (cumplidas vs. pendientes).
3. **Horas por proyecto** — barras horizontales apiladas (cumplidas + pendientes).
4. **Tareas por proyecto** — barras apiladas (completadas + pendientes).
5. **Avance por proyecto (%)** — barras horizontales de 0 a 100.
6. **Duración planificada por proyecto** — barras en días.

Además se añadió **navbar + barra lateral** (para moverse igual que en el resto de la app) y **tarjetas de resumen**.

---

## 1. Paso 1 — Cálculo de métricas en PHP

Se recorre `data/proyectos.json` y por cada proyecto se calcula:

- **Horas**: `horasTotales`, `horasCumplidas` (tareas con `status = true`) y `horasPendientes`.
- **Tareas**: total, completadas y pendientes.
- **Avance (%)**: `horasCumplidas / horasTotales * 100`; si el proyecto no tiene horas, se usa `tareasCompletadas / tareasTotales`.
- **Duración (días)**: de `fechai` a `fechat` con `DateTimeImmutable` (solo si las fechas son válidas).
- **Estado**: `Sin tareas` (0 tareas), `Finalizado` (todas completadas) o `En curso`.

Las horas se leen con `is_numeric($tarea['timeslap'])` (igual que en el resto del proyecto) y el estado con `filter_var(..., FILTER_VALIDATE_BOOLEAN)`.

Al final se arma un único objeto `$datosGraficas` que se entrega a JavaScript:

```php
$datosGraficas = json_encode([
    'labels' => $labels, 'horasTotales' => ..., 'horasCumplidas' => ...,
    'horasPendientes' => ..., 'tareasTotales' => ...,
    'tareasCompletadas' => ..., 'tareasPendientes' => ...,
    'avance' => ..., 'duracion' => ..., 'estado' => ..., 'totalesHoras' => ...,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
```

---

## 2. Paso 2 — Estructura visual

Se replicó el layout del resto de la aplicación:

```
<body class="bg-dark text-white">
  <header>... navbar ...</header>
  <div class="d-flex dashboard-layout">
     <aside class="custom-sidebar"> ... enlaces ... </aside>
     <main class="bg-white text-dark rounded">
        <div class="charts-wrap">
           <div class="charts-head"> título + subtítulo </div>
           <div class="charts-stats"> tarjetas de resumen </div>
           <div class="charts-grid"> 6 paneles (.chart-panel) </div>
        </div>
     </main>
  </div>
</body>
```

- **Sidebar**: Proyectos, Crear Tarea (solo líder), **Gráficas Generales** (activo), Horas Cumplidas, Diagrama de Gantt y Perfil.
- **Tarjetas de resumen**: Proyectos, Finalizados, En curso, Sin tareas, Horas cumplidas y Horas pendientes.
- **Grid**: 2 columnas en escritorio (1 en móvil); los paneles largos usan `.span-2`.
- **Estilo de panel**: fondo con degradado, bordes redondeados y sombra (`.chart-panel`).

---

## 3. Paso 3 — Los 6 gráficos (Chart.js)

Todos usan `responsive: true` y `maintainAspectRatio: false` (para que la altura la controle el CSS del panel), una paleta de 10 colores y un tooltip oscuro común.

1. **Estado de los proyectos** (`#estadoChart`, tipo `doughnut`)
   - Datos: `Object.values(data.estado)` (Finalizado, En curso, Sin tareas).
   - Colores: verde `#36a269`, naranja `#ff6b00`, gris `#adb5bd`.
   - Tooltip con el conteo y el porcentaje.

2. **Distribución total de horas** (`#horasDonut`, tipo `doughnut`)
   - Datos: `[data.totalesHoras.cumplidas, data.totalesHoras.pendientes]`.

3. **Horas por proyecto** (`#horasChart`, `bar` horizontal apilado)
   - Dos datasets con `stack: 'horas'`: "Cumplidas" y "Pendientes".
   - `indexAxis: 'y'` y `scales.x/y.stacked: true`.

4. **Tareas por proyecto** (`#tareasChart`, `bar` apilado vertical)
   - Dos datasets con `stack: 'tareas'`: "Completadas" (`#3478c5`) y "Pendientes" (`#e0a526`).

5. **Avance por proyecto (%)** (`#avanceChart`, `bar` horizontal)
   - Eje X de 0 a 100 con `ticks` en `%`.
   - El color de cada barra cambia según el avance: verde si `>= 100`, ámbar si `>= 50`, naranja si es menor.

6. **Duración planificada por proyecto** (`#duracionChart`, `bar`)
   - Un color de la paleta por barra (con borde más intenso y relleno semitransparente `+ 'cc'`).

---

## 4. Prueba realizada

- `php -l` sin errores en `views/graficaproyectos.php`.
- Render con PHP de la vista comprobando: navbar, sidebar, enlace activo, tarjetas de resumen, los 6 `<canvas>` y el objeto `data`.

Salida de ejemplo (con los datos actuales):

```
OK - Sidebar / Navbar / Enlace activo / Enlace a Gantt
OK - Tarjetas resumen (>=6)
OK - Canvas estado / horasDonut / horas / tareas / avance / duracion
Proyectos: 8
estado: {"Finalizado":5,"En curso":2,"Sin tareas":1}
totalesHoras: {"cumplidas":198,"pendientes":24}
avance: [100,100,100,0,100,100,0,0]
duracion: [368,368,370,384,407,414,13,745]
```

---

## 5. Cómo verlo

1. Inicia sesión y entra a la opción **Gráficas Generales** del menú lateral (`/views/graficaproyectos.php`).
2. Verás las tarjetas de resumen arriba y los 6 gráficos en una rejilla de 2 columnas (1 columna en móvil).
3. Pasa el cursor sobre las barras y las donas para ver los tooltips con el detalle.

---

## 6. Archivos modificados

- `views/graficaproyectos.php` — reescrito como panel de 6 gráficos con navbar, sidebar y tarjetas de resumen.
- `documentacion_estructura_y_funciones.md` — actualizada la descripción de `graficaproyectos.php`.

## 7. Notas y posibles mejoras

- Los colores de las barras de horas/tareas son fijos (verde/cumplidas, naranja·ámbar/pendientes) para que sean fáciles de leer; el resto usa la paleta multicolor.
- Si un proyecto no tiene tareas, su avance es 0% y cuenta como "Sin tareas" (no entra en "Finalizado").
- Ideas para ampliar: gráfico de líneas de "proyectos que inician por mes", filtro por estado, o exportar las gráficas a PDF.

