# Documentación: Barra lateral (sidebar) y sus cambios

Documentación del componente de **barra lateral** de GPE, cómo está hecho, cómo se usa en cada vista y las animaciones que se le agregaron.

---

## 0. Resumen

Antes, cada vista tenía su **propio sidebar copiado y pegado**, con enlaces distintos, distinto orden y condicionales por rol (`lider`/`seguidor`). Eso causaba que en algunas vistas **aparecían o desaparecían enlaces**.

**Ahora** existe **un solo componente**: `views/components/sidebar.php`, que:
- Muestra **siempre los mismos enlaces** en todas las vistas.
- **No pide parámetros** ni valida sesión (no revienta si no hay sesión).
- Tiene **animaciones** de entrada y de hover.

---

## 1. ¿Dónde está y cómo se incluye?

El componente vive en:

```
views/components/sidebar.php
```

En cada vista se incluye con **una sola línea** (dentro de `<div class="d-flex dashboard-layout">`):

```php
<?php include __DIR__ . '/components/sidebar.php'; ?>
```

Vistas que lo usan:
`liderindex.php`, `seguidorindex.php`, `graficaproyectos.php`, `graficagantt.php`,
`horasproyecto.php`, `verproyecto.php`, `editar.php`, `reportes.php`.

---

## 2. Estructura del componente (código)

Archivo completo `views/components/sidebar.php`:

```php
<?php
/**
 * Sidebar ESTÁTICO.
 * - No pide $urlInicio, $tipoLider, $active, $projectId, $extraLinks.
 * - No valida sesión, no hace trigger_error.
 * - Muestra TODOS los enlaces siempre.
 */
$escapar = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Fallback simple para el enlace "Proyectos"
$urlInicio = isset($_SESSION['tipo']) && (string)$_SESSION['tipo'] === '0' ? 'liderindex.php' : 'seguidorindex.php';
?>
<aside class="custom-sidebar">
    <div class="nav nav-pills flex-column sidebar-nav" role="navigation" aria-label="Menú principal">
        <a href="<?= $escapar($urlInicio) ?>" class="nav-link" data-sidebar-item>Proyectos</a>
        <a href="creartarea.php" class="nav-link" data-sidebar-item>Crear Tarea</a>
        <a href="graficaproyectos.php" class="nav-link" data-sidebar-item>Gráficas Generales</a>
        <a href="horasproyecto.php" class="nav-link" data-sidebar-item>Horas Cumplidas</a>
        <a href="graficagantt.php" class="nav-link" data-sidebar-item>Diagrama de Gantt</a>
        <a href="reportes.php" class="nav-link" data-sidebar-item>Reportes</a>
    </div>
    <div class="sidebar-footer">
        <div class="sidebar-divider"></div>
        <a href="#" class="nav-link d-flex justify-content-between align-items-center" data-sidebar-item>
            <span>Perfil</span><span style="color:#ff6b00">➔</span>
        </a>
    </div>
</aside>
```

---

## 3. Menú (enlaces siempre visibles)

| Enlace | Destino | Descripción |
| --- | --- | --- |
| Proyectos | `liderindex.php` / `seguidorindex.php` | Inicio del dashboard |
| Crear Tarea | `creartarea.php` | Formulario para crear tarea |
| Gráficas Generales | `graficaproyectos.php` | Panel de gráficos |
| Horas Cumplidas | `horasproyecto.php` | Horas cumplidas/faltantes |
| Diagrama de Gantt | `graficagantt.php` | Diagrama de tiempos |
| Reportes | `reportes.php` | Generar reporte PDF |
| Perfil | `#` | (placeholder) |

> **Nota:** como pediste, **todos los enlaces se muestran siempre**, sin importar el tipo de usuario (líder o seguidor).

---

## 4. Animaciones

Se agregaron **dos animaciones**:

### a) Entrada escalonada (stagger) — al cargar la página
El script al final del componente recorre los `.nav-link` con `data-sidebar-item` y les da un **retardo incremental** (50 ms) y luego la clase `.visible`:

```html
<script>
(function(){
    const items = document.querySelectorAll('.sidebar-nav .nav-link[data-sidebar-item]');
    items.forEach((el,i)=> el.style.transitionDelay = (i*50)+'ms');
    requestAnimationFrame(()=> items.forEach(el=>el.classList.add('visible')));
})();
</script>
```

### b) Hover / Focus — al pasar el ratón o usar teclado
En `public/styles.css`:

```css
.custom-sidebar .nav-link {
  transition: background-color 0.18s ease, color 0.18s ease, transform 0.18s ease;
}
.custom-sidebar .nav-link:hover {
  background-color: #2c3036 !important;
  color: #ff6b00 !important;
  transform: translateX(4px);   /* se desliza 4px a la derecha */
}
.custom-sidebar .nav-link:focus-visible {
  outline: 2px solid #ff6b00;   /* anillo de foco (accesibilidad) */
  outline-offset: 2px;
}
/* Estado inicial de la animación de entrada */
.sidebar-nav .nav-link[data-sidebar-item] {
  opacity: 0;
  transform: translateX(-12px);
}
/* Estado final */
.sidebar-nav .nav-link[data-sidebar-item].visible {
  opacity: 1;
  transform: translateX(0);
  transition: opacity 0.3s ease, transform 0.3s ease;
}
```

---

## 5. Problemas que resolvió

| Problema anterior | Solución |
| --- | --- |
| Cada vista tenía su propio sidebar (copiado/pegado) | **Un único componente** reutilizable |
| En algunas vistas faltaban enlaces o estaban en otro orden | **Mismo menú** en todas las vistas |
| "Crear Tarea" aparecía/desaparecía según el rol o la vista | Ahora se muestra **siempre** |
| El componente anterior pedía `$urlInicio`, `$tipoLider`, `$active` y hacía `trigger_error` si faltaban | Ya **no pide nada** → no revienta en `verproyecto.php` ni similares |
| No había animación | Se agregó **entrada escalonada** + **hover slide** + **focus visible** |

---

## 6. Cómo probarlo

1. Abre cualquier vista con sesión iniciada, por ejemplo `http://localhost/proyecto0063/views/liderindex.php`.
2. **Recarga** la página → los enlaces del menú aparecen uno a uno (fade + slide desde la izquierda).
3. **Pasa el ratón** sobre un enlace → se desliza 4 px y se pone naranja.
4. **Presiona `Tab`** → el foco se ve con un anillo naranja.
5. Entra a `reportes.php`, `graficagantt.php`, `horasproyecto.php`… → el **mismo menú** aparece en todas.
6. Entra a `verproyecto.php` → **ya no aparece** el `Fatal error` de “sidebar.php requiere …”.

---

## 7. Notas

- El enlace **"Proyectos"** apunta a `liderindex.php` si en la sesión hay `tipo === '0'`; si no, a `seguidorindex.php` (fallback simple). Si la sesión viene vacía, usa `seguidorindex.php`.
- La animación de entrada se ejecuta **en cada carga de página** (no hay SPA). Si se quisiera que “recuerde” el estado, habría que guardar algo en `localStorage` o convertirlo en SPA (no necesario para el proyecto).
- Para añadir un enlace nuevo, basta con agregar una línea `<a href="..." class="nav-link" data-sidebar-item>...</a>` dentro del componente y aparecerá en **todas** las vistas.

---

## 8. Archivos afectados

**Creado**
- `views/components/sidebar.php` — el componente.

**Modificados (ahora solo incluyen el componente)**
- `views/liderindex.php`
- `views/seguidorindex.php`
- `views/graficaproyectos.php`
- `views/graficagantt.php`
- `views/horasproyecto.php`
- `views/verproyecto.php`
- `views/editar.php`
- `views/reportes.php`
- `public/styles.css` — transiciones, hover, focus y animación de entrada.

---

## 9. Validación del tipo de usuario (cómo funciona "de verdad")

El sidebar lee **`$_SESSION['tipo']`** (que guarda el login):

| `$_SESSION['tipo']` | Rol | Enlace "Proyectos" |
| --- | --- | --- |
| `"0"` | Líder | `liderindex.php` |
| `"1"` | Seguidor | `seguidorindex.php` |
| (sin sesión) | — | `seguidorindex.php` (por defecto) |

Código dentro de `sidebar.php`:

```php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$tipoUsuario = isset($_SESSION['tipo']) ? trim((string) $_SESSION['tipo']) : '';
$esLider = ($tipoUsuario === '0');
$urlInicio = $esLider ? 'liderindex.php' : 'seguidorindex.php';
```

Además:
- **Resalta** el enlace de la página actual (comparando con `basename($_SERVER['PHP_SELF'])`).
- Muestra el rol en **"Perfil (Líder)"** o **"Perfil (Seguidor)"**.

---

## 10. Login (`pase.php`): el error que rompía la sesión

El archivo tenía **dos líneas en blanco ANTES de `<?php`**. Cualquier salida (aunque sea un espacio) antes de `session_start()` provoca el error **"headers already sent"**, y como consecuencia:

- La **sesión no se guardaba** (`$_SESSION['tipo']` se perdía).
- El `header('Location: ...')` de la redirección **fallaba**.

Por eso, aunque el sidebar tuviera la lógica del tipo de usuario, **nunca la recibía**.

**Arreglado:** `pase.php` ahora **empieza en la línea 1 con `<?php`**, llama a `session_start()` primero y luego:
1. Lee usuario y contraseña.
2. Los busca en `data/usuarios.json`.
3. Guarda `$_SESSION['tipo']` y `$_SESSION['user']`.
4. Redirige a `liderindex.php` (líder) o `seguidorindex.php` (seguidor).

> **Regla de oro:** en **cada vista**, `session_start()` debe ser **lo primero** (antes de cualquier HTML). Todas las vistas del proyecto ya lo cumplen.

---

## 11. Cómo probarlo (login + rol)

1. Entra a `http://localhost/proyecto0063/views/index.php`.
2. Inicia sesión con un usuario **líder** (por ejemplo `Admin` / `12345678`, que en `usuarios.json` tiene `tipo: "0"`).
   - Debe ir a `liderindex.php`.
   - El sidebar: "Proyectos" → `liderindex.php` y abajo dice **"Perfil (Líder)"**.
3. Cierra sesión y entra con un **seguidor** (por ejemplo `paco` / `elfalco12345`, `tipo: "1"`).
   - Debe ir a `seguidorindex.php`.
   - El sidebar: "Proyectos" → `seguidorindex.php` y abajo **"Perfil (Seguidor)"**.

### Pruebas automáticas que se hicieron
```
No syntax errors detected in controller/pase.php
No syntax errors detected in views/components/sidebar.php
OK   - Lider -> Proyectos apunta a liderindex.php
OK   - Lider -> muestra rol Líder
OK   - Lider -> resalta enlace activo
OK   - Lider -> NO apunta a seguidorindex
OK   - Seguidor -> Proyectos apunta a seguidorindex.php
OK   - Seguidor -> muestra rol Seguidor
OK   - Seguidor -> resalta enlace activo
OK   - Sin sesion -> fallback seguidorindex.php
OK   - Sin sesion -> reportes queda activo
OK   - Tiene sidebar-nav
OK   - Muestra todos los enlaces
```