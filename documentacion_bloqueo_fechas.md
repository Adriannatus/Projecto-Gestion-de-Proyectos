# Bloqueo de fechas inválidas y verificación del diagrama de Gantt

Documentación del cambio que evita que se guarde una **fecha de fin anterior a la fecha de inicio** (en proyectos y tareas) y de la verificación del **diagrama de Gantt**.

---

## 0. Resumen

**Petición:**
1. En las vistas de crear proyecto, crear tarea y editar (proyecto y tareas), al elegir una fecha de inicio (por ejemplo hoy), la fecha de terminación debe tener bloqueadas las fechas anteriores.
2. Verificar que los proyectos aparezcan bien en el diagrama de Gantt.

**Resultado:**
- Se creó el script reutilizable `public/fechas.js` que enlaza fecha-inicio y fecha-fin en vivo.
- Se incluyó en `createproject.php`, `creartarea.php` y `editar.php`.
- Se añadió **validación en el servidor** (por si el navegador tiene el JavaScript desactivado) en `editar.php`, `controllerproject.php` y `controllertarea.php`.
- Se verificó el diagrama de Gantt: los 8 proyectos con fechas válidas se muestran correctamente.

---

## 1. ¿Es posible bloquear las fechas anteriores?

**Sí.** Los campos de fecha (`<input type="date">`) aceptan el atributo **`min`**, y el navegador deshabilita (y marca como inválidas) todas las fechas anteriores a ese mínimo.

El problema es que `min` es **estático** en el HTML: no puede "leer" la fecha de inicio por sí solo. Por eso se usa un poco de JavaScript que, cuando cambia la fecha de inicio, actualiza el `min` de la fecha de fin.

```html
<input type="date" name="fechai">  <!-- inicio -->
<input type="date" name="fechat" min="2026-10-08"> <!-- fin: bloquea antes de inicio -->
```

Además de bloquear la selección, si el usuario escribe una fecha anterior, el navegador la marca inválida y el `form` no se envía (por el `required`).

---

## 2. Paso 1 — Script reutilizable `public/fechas.js`

Se creó un único script (sin dependencias) que se encarga de todos los pares de fechas:

```js
var PARES = [
  { inicio: 'fechai', fin: 'fechat' }, // Proyecto
  { inicio: 'ifecha', fin: 'tfecha' }  // Tarea
];
```

Cómo funciona, paso a paso:

1. Al cargar la página (`DOMContentLoaded`) recorre los pares anteriores.
2. Para cada pareja, busca el input de inicio (`name="fechai"` o `name="ifecha"`).
3. Busca su fecha de fin **dentro del mismo `<form>`** (`inicio.form`), para soportar varias tareas con formularios separados en la misma página.
4. `sincronizar()` hace el trabajo real:
   - Si hay fecha de inicio: pone `fin.min = inicio.value` (bloquea las anteriores).
   - Si la fecha de fin ya estaba puesta y quedó antes que la de inicio, la ajusta al mismo día de inicio.
   - Si se borra la fecha de inicio, quita el `min` (`removeAttribute`).
5. Escucha los eventos `change` e `input` de la fecha de inicio para actualizar el mínimo en vivo.

El script es "no invasivo": no necesita marcar nada en el HTML, solo que los campos se llamen `name="fechai"/"fechat"` o `name="ifecha"/"tfecha"`.

---

## 3. Paso 2 — Incluir el script en las vistas

Se agregó una línea antes del `footer` en las tres vistas:

```html
<script src="../public/fechas.js"></script>
```

| Vista | Contiene |
| --- | --- |
| `views/createproject.php` | fechas del proyecto (`fechai` / `fechat`) |
| `views/creartarea.php` | fechas de la tarea (`ifecha` / `tfecha`) |
| `views/editar.php` | formulario de proyecto + editar/agregar tarea |

También se mejoró el mensaje de error de `createproject.php` para mostrar el texto que devuelve el servidor en lugar de un mensaje genérico.

---

## 4. Paso 3 — Validación en el servidor

El bloqueo del navegador se puede saltar (JavaScript desactivado, herramientas de desarrollo, etc.). Para que los datos nunca queden "torcidos", se valida también en PHP comparando las fechas como texto en formato `YYYY-MM-DD` (en ese formato, comparar con `<` funciona porque es un orden alfabético = orden cronológico).

### 4.1 `views/editar.php`
En el bloque de **editar proyecto** se añadió un `elseif`:

```php
} elseif ($fechaFin < $fechaInicio) {
    $mensajeError = 'La fecha límite no puede ser anterior a la fecha de inicio del proyecto.';
}
```

Y en el bloque de **agregar/editar tarea**:

```php
} elseif ($fechaFin < $fechaInicio) {
    $mensajeError = 'La fecha límite de la tarea no puede ser anterior a su fecha de inicio.';
}
```

Como están después de las comprobaciones de formato con `preg_match`, la comparación solo se evalúa cuando las fechas ya son válidas.

### 4.2 `controller/controllerproject.php` (crear proyecto)
Antes de guardar en `data/proyectos.json`:

```php
$fechaInicio = is_array($datos) ? (string) ($datos['fechai'] ?? '') : '';
$fechaFin    = is_array($datos) ? (string) ($datos['fechat'] ?? '') : '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || $fechaFin < $fechaInicio) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'mensaje' => 'La fecha de finalización no puede ser anterior a la fecha de inicio del proyecto.']);
    exit();
}
```

Si falla, responde con `status: error` y **no guarda**. El JavaScript de `createproject.php` ya contempla ese caso y muestra el mensaje.

### 4.3 `controller/controllertarea.php` (crear tarea)
Igual, pero con `ifecha` / `tfecha`:

```php
$fechaInicio = (string) ($nuevaTarea['ifecha'] ?? '');
$fechaFin    = (string) ($nuevaTarea['tfecha'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) || $fechaFin < $fechaInicio) {
    echo json_encode(['status' => 'error', 'mensaje' => 'La fecha límite no puede ser anterior a la fecha de inicio de la tarea.']);
    exit();
}
```

---

## 5. Paso 4 — Verificación del diagrama de Gantt

La vista `views/graficagantt.php` (con el componente `views/components/gantttareas.php`) hace lo siguiente:

1. Lee `data/proyectos.json`.
2. Por cada proyecto toma `fechai` y `fechat` y las convierte a fecha con `DateTimeImmutable::createFromFormat('!Y-m-d', ...)` para mostrar el periodo en la cabecera del panel.
3. Recorre las tareas del proyecto y **descarta** las que tengan fechas inválidas o `fin < inicio` (justamente el caso que ahora impedimos al guardar).
4. Pinta **un panel por proyecto** (columnas en la rejilla) con el Gantt de **sus tareas**: el eje X muestra las fechas y el eje Y los nombres de las tareas. Debajo de cada gráfico se listan las tareas con sus fechas exactas.
5. Envía los datos a Chart.js (`gantttareasData`) y dibuja una barra por tarea con `indexAxis: 'y'`.

**Prueba realizada:** se renderizó la vista con PHP y se leyó el JSON `gantttareasData`.

Resultado:
```
== graficagantt.php ==
gt-card: 8
canvas gantttareas-: 8
proyectos en JSON: 8
  - Proyecto 1 [2026-10-08 → 2027-10-10]: 4 tareas
  - Proyecto 3 [2027-10-12 → 2028-10-13]: 4 tareas
  - Proyecto 2 [2028-12-11 → 2029-12-15]: 2 tareas
  - Proyecto 4 [2029-10-15 → 2030-11-02]: 2 tareas
  - Proyecto B [2030-11-11 → 2031-12-22]: 2 tareas
  - Proyecto? [2031-10-10 → 2032-11-26]: 2 tareas
  - Proyecto 6 [2030-10-03 → 2031-10-03]: 2 tareas
  - Proyecto P [2032-11-26 → 2033-11-08]: 2 tareas
```

Conclusión: cada proyecto aparece en su propio panel con el Gantt de todas sus tareas y sus fechas.

---

## 6. Pruebas realizadas

- `php -l` (lint) sin errores en: `views/editar.php`, `views/createproject.php`, `views/creartarea.php`, `controller/controllerproject.php`, `controller/controllertarea.php`.
- Render del Gantt: los 8 proyectos aparecen en su propio panel con el Gantt de sus tareas (ver sección 5).
- El script `public/fechas.js` usa solo JavaScript estándar (bucle clásico, `addEventListener`, `querySelectorAll`), compatible con Chrome, Edge, Firefox y Safari modernos.

---

## 7. Cómo probarlo manualmente

1. Abre el proyecto con Apache en XAMPP.
2. Entra a **Crear tarea** (`/views/creartarea.php`):
   - Elige una **Fecha de inicio** (por ejemplo hoy).
   - Abre la **Fecha de finalizacion esperada**: las fechas anteriores aparecen bloqueadas.
3. Entra a **Crear proyecto** (`/views/createproject.php`) y haz lo mismo con las fechas del proyecto.
4. Entra a un proyecto -> **Editar** (`/views/editar.php?id=...`): prueba en "Editar proyecto", en "Editar tarea" y en "Agregar tarea".
5. Prueba el respaldo del servidor: si con las herramientas del navegador fuerzas una fecha fin anterior a la de inicio y envías el formulario, verás un mensaje de error y **no se guardará**.
6. Abre **Diagrama de Gantt** (`/views/graficagantt.php`) y confirma que hay un panel por proyecto con el Gantt de todas sus tareas.

---

## 8. Archivos creados / modificados

**Creados**
- `public/fechas.js` — enlace en vivo de fecha inicio -> fin.

**Modificados**
- `views/createproject.php` — incluye `fechas.js` y mejora el mensaje de error.
- `views/creartarea.php` — incluye `fechas.js`.
- `views/editar.php` — incluye `fechas.js` y valida el orden de fechas (proyecto y tarea).
- `controller/controllerproject.php` — valida las fechas antes de guardar.
- `controller/controllertarea.php` — valida las fechas antes de guardar.
- `documentacion_estructura_y_funciones.md` — se documenta `public/fechas.js`.

