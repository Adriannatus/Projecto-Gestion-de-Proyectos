# Documentación: Página de Reportes (PDF)

Documentación de la vista `views/reportes.php`: para qué sirve, cómo genera el PDF (sin librerías externas) y cómo usarla.

---

## 0. Resumen

La página de **Reportes** permite **ver y descargar en PDF** un resumen de un proyecto con:
- Datos generales (título, descripción, fechas).
- **Indicadores (KPIs)**: tareas totales, completadas y **faltantes**; horas totales, **cumplidas** y **faltantes**; y el **avance (%)**.
- **2 gráficos**: horas cumplidas vs. faltantes, y tareas completadas vs. faltantes.
- **Tabla** con todas las tareas (nombre, fechas, peso, horas y estado).

Todo con **PHP + HTML + CSS + JavaScript puro** (Chart.js, que ya se usaba). **No usa Composer, ni Dompdf, ni librerías de servidor, ni descargas.**

---

## 1. ¿Cómo se genera el PDF sin librerías?

Se usa el **diálogo de impresión del navegador**:

1. La página tiene un botón **🖨️ Guardar como PDF** que ejecuta `window.print()`.
2. El usuario elige **"Microsoft Print to PDF"** (Windows) o **"Guardar como PDF"** (Chrome/Edge).
3. Un bloque `@media print` en el CSS **oculta todo lo que no es el reporte** (header, sidebar, botón) y deja la hoja limpia en **A4**.

Así el PDF lo genera el propio navegador, sin instalar nada.

---

## 2. Flujo de uso

1. El usuario entra a **`reportes.php`** (menú lateral → "Reportes") **sin** `?id`.
2. Ve un **selector**: un `<select>` con todos los proyectos y una lista con enlaces "Ver reporte".
3. Elige un proyecto → la URL pasa a `reportes.php?id=123`.
4. Se muestra el **reporte**: KPIs + gráficos + tabla + botón de PDF.
5. Clic en **🖨️ Guardar como PDF** → se guarda el PDF.

---

## 3. Estructura de `reportes.php`

El archivo hace **dos cosas según haya o no `id`**:

```php
$id = (string) ($_GET['id'] ?? '');
$proyecto = /* busca el proyecto con ese id */;

if ($proyecto === null) {
    // Muestra el SELECTOR de proyectos
} else {
    // Muestra el REPORTE (KPIs, gráficos y tabla)
}
```

### Cálculo de métricas (igual que en las otras vistas)
```php
$tareas = $proyecto['tareas'];
$totalTareas = count($tareas);
foreach ($tareas as $t) {
    $h = (float) $t['timeslap'];
    $horasTotal += $h;
    if (filter_var($t['status'], FILTER_VALIDATE_BOOLEAN)) {  // tarea completada
        $completadas++;
        $horasCumplidas += $h;
    }
}
$pendientes      = $totalTareas - $completadas;
$horasPendientes = max(0, $horasTotal - $horasCumplidas);
$avance          = $horasTotal > 0 ? round($horasCumplidas / $horasTotal * 100, 1) : 0;
```

### Los gráficos
Se dibujan con **Chart.js** (ya está en el proyecto) como dos gráficos tipo **dona**:
- Horas: `[horasCumplidas, horasPendientes]` (verde / naranja).
- Tareas: `[completadas, pendientes]` (azul / ámbar).

> El script de Chart.js **solo se incluye cuando hay un proyecto** seleccionado (para no cargarlo de más en el selector).

---

## 4. El truco del PDF: `@media print`

```css
@media print {
    @page { size: A4 portrait; margin: 15mm; }
    header, .custom-sidebar, .no-print { display: none !important; }  /* oculta navbar, sidebar y botones */
    .d-flex.dashboard-layout { display: block !important; }
    main { padding: 0 !important; box-shadow: none !important; }
    .charts-row { display: flex; gap: 16px; }          /* gráficos en fila */
    .chart-box, .kpi-card, .table-wrap { break-inside: avoid; }  /* no cortar bloques */
}
```

- `header`, `.custom-sidebar` y lo que tenga `.no-print` → no salen en el PDF.
- El reporte se reacomoda a ancho completo.

---

## 5. El error que tenía antes (y cómo se arregló)

**Código anterior:**
```php
if ($proyecto === null) { header('Location: horasproyecto.php'); exit; }
```

**Problema:** cuando entrabas a `reportes.php` **sin** `?id` (por ejemplo al clicar "Reportes" en el sidebar), el proyecto siempre era `null` → **te redirigía a otra página**. Por eso parecía que "no hacía nada" o "te mandaba a la misma página".

**Solución:** ahora, si no hay proyecto (o el id no existe), **se muestra el selector** en lugar de redirigir. Además se agregó `session_start()` al inicio (antes se usaba `$_SESSION` sin iniciarla).

---

## 6. Cómo probarlo

1. Inicia sesión y entra a **`http://localhost/proyecto0063/views/reportes.php`**.
2. Debe salir la pantalla de **"Generar reporte"** con el `select` de proyectos (no redirige).
3. Elige un proyecto → **Ver reporte**.
4. Verás los **KPIs**, los **2 gráficos** y la **tabla de tareas**.
5. Clic en **🖨️ Guardar como PDF** → elige *Microsoft Print to PDF* / *Guardar como PDF* → **Guardar**.

### Pruebas automáticas que se hicieron
```
No syntax errors detected in views/reportes.php
OK   - Selector sin id
OK   - Formulario con select
OK   - Selector NO incluye graficos
OK   - No se ejecuta header(Location)
OK   - Aviso de proyecto inexistente
OK   - Boton Guardar como PDF
OK   - Ambos graficos
OK   - KPIs de horas
OK   - Tabla de tareas
```

---

## 7. Archivos

| Archivo | Rol |
| --- | --- |
| `views/reportes.php` | Vista del selector + reporte + botón PDF |
| `views/components/sidebar.php` | Tiene el enlace **"Reportes"** → `reportes.php` |
| `data/proyectos.json` | De donde se leen los proyectos y tareas |

> Se eliminó `views/generar_reportes.php` (la versión que dependía de **Dompdf/Composer**), porque el proyecto no debe usar librerías externas.

---

## 8. Notas y posibles mejoras

- **Sin dependencias**: no hay que instalar nada. Todo es navegador + lo que ya tenía el proyecto.
- El PDF depende del navegador (todos traen "Guardar como PDF").
- Si quieres que el PDF salga **automático al abrir el reporte**, puedes agregar en el reporte:
  ```html
  <script>window.onload = function(){ /* window.print(); */ };</script>
  ```
  (lo comentamos porque molesta al probar).
- Ideas para ampliar: incluir la **descripción larga** del proyecto, un logo, o un rango de fechas en el encabezado.

---

## 9. Resumen para la entrega (versión corta)

> La página de **Reportes** carga un proyecto desde `data/proyectos.json`, calcula cuántas tareas están completadas y cuántas faltan, las horas dedicadas (cumplidas), las horas faltantes y el avance. Muestra **dos gráficos** (Chart.js) y una **tabla** de tareas, y mediante un botón usa la **impresión del navegador** para **descargar el PDF**, sin necesidad de librerías externas.