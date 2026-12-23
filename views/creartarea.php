<?php
require_once __DIR__ . '/../controller/acceso_proyectos.php';
if (correoSesionProyecto() === '' || !esLiderSesionProyecto()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear tarea - GPE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      color-scheme: dark;
      --gpe-orange: #ff6b00;
      --gpe-dark: #212529;
      --gpe-border: #3b4046;
      --gpe-muted: #cbd5e1;
    }

    * {
      box-sizing: border-box;
    }

    body {
      min-height: 100vh;
      margin: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 2rem;
      color: #e0e0e0;
      background:
        linear-gradient(90deg, rgba(15, 19, 22, 0.74), rgba(15, 19, 22, 0.86)),
        url('https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=2000&q=85') center / cover fixed;
      font-family: Arial, sans-serif;
    }
    .task-layout {
      width: min(100%, 1020px);
      display: grid;
      grid-template-columns: minmax(0, 0.9fr) minmax(360px, 1.1fr);
      align-items: center;
      gap: clamp(2rem, 7vw, 6rem);
    }

    .page-context {
      max-width: 390px;
    }

    .brand {
      margin-bottom: 2.5rem;
      color: #ffe3cf;
      font-size: 2rem;
      font-weight: 700;
    }

    .eyebrow {
      margin-bottom: 0.75rem;
      color: var(--gpe-orange);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
    }

    .page-context h1 {
      margin-bottom: 1rem;
      color: #fff;
      font-size: clamp(2rem, 4vw, 3.25rem);
      font-weight: 700;
      line-height: 1.08;
    }

    .page-context p {
      max-width: 340px;
      margin-bottom: 0;
      color: #d0d3d5;
      line-height: 1.65;
    }

    .task-card {
      padding: clamp(1.5rem, 4vw, 2.5rem);
      border: 1px solid var(--gpe-border);
      border-radius: 12px;
      background: rgba(33, 37, 41, 0.96);
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.38);
      backdrop-filter: blur(8px);
    }

    .task-card h2 {
      margin-bottom: 0.4rem;
      color: #fff;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .form-intro {
      margin-bottom: 1.75rem;
      color: #aeb5bc;
      font-size: 0.92rem;
    }

    .form-label {
      margin-bottom: 0.5rem;
      color: var(--gpe-muted);
      font-size: 0.9rem;
      font-weight: 500;
    }

    .form-control {
      min-height: 48px;
      border: 1px solid var(--gpe-border);
      background-color: #343a40;
      color: #fff;
    }

    .form-control::placeholder {
      color: #adb5bd;
    }

    .form-control:focus {
      border-color: var(--gpe-orange);
      background-color: #343a40;
      color: #fff;
      box-shadow: 0 0 0 0.2rem rgba(255, 107, 0, 0.2);
    }

    .form-control::-webkit-calendar-picker-indicator {
      cursor: pointer;
      filter: invert(1);
    }

    .btn-orange {
      min-height: 48px;
      border: 0;
      background-color: var(--gpe-orange);
      color: #fff;
      font-weight: 700;
      transition: background-color 0.2s ease;
    }

    .btn-orange:hover,
    .btn-orange:focus-visible {
      background-color: #e05d00;
      color: #fff;
    }

    .back-link {
      display: inline-block;
      margin-top: 1.25rem;
      color: #cbd5e1;
      font-size: 0.9rem;
      text-decoration: none;
    }

    .back-link:hover {
      color: #fff;
      text-decoration: underline;
    }

    @media (max-width: 760px) {
      body {
        padding: 1.25rem;
        background-attachment: scroll;
      }

      .task-layout {
        max-width: 520px;
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }

      .brand {
        margin-bottom: 1rem;
      }

      .page-context h1 {
        font-size: 2rem;
      }

      .page-context p {
        display: none;
      }
    }
  </style>
</head>
<body>
  <main class="task-layout">
    <section class="page-context" aria-labelledby="page-title">
      <div class="brand">GPE</div>
      <div class="eyebrow">Gestión de proyectos</div>
      <h1 id="page-title">Termina tus tareas para un mejor desarrollo!!!</h1>
      <p>Define el trabajo y el periodo previsto para esta Tarea.</p>
    </section>

    <section class="task-card" aria-labelledby="form-title">
      <h2 id="form-title">Crear Tarea</h2>
      <p class="form-intro">Completa los datos de la tarea del proyecto.</p>

      <form action="" method="post">

        <div class="mb-2">
          <label for="nombre" class="form-label">Nombre de la tarea</label>
          <input type="text" class="form-control" id="nombre" required name="nombre" placeholder="Ej. Preparar el plan de trabajo" required autocomplete="off">
        </div>

        <div class="mb-2">
          <label for="nombrep" class="form-label">Selecciona el Proyecto</label>
          <select class="form-control" id="nombrep" name="nombrep" required>
            <option value="" disabled selected>Cargando proyectos...</option>
          </select>
        </div>

        <div class="mb-2">
          <label for="nombre" class="form-label">Fecha de inicio</label>
          <input type="date" class="form-control" id="ifecha" required name="ifecha" required autocomplete="off">
        </div>

        <div class="mb-2">
            <label for="peso" class="form-label">Peso de la actividad (1 - 5)</label>
            <input type="number" class="form-control" id="peso" name="peso" min="1" max="5" step="1" placeholder="Ej. 3" required autocomplete="off">
        </div>

        <div class="mb-2">
            <label for="tiempo" class="form-label">Tiempo estimado (Horas)</label>
            <input type="number" class="form-control" id="timeslap" name="timeslap" min="1" max="120" step="1" placeholder="Ej. 8" required autocomplete="off">
        </div>


        <div class="mb-4">
          <label for="nombre" class="form-label">Fecha de finalizacion esperada</label>
          <input type="date" class="form-control" id="tfecha" required name="tfecha" required autocomplete="off">
        </div>

        <button type="submit" class="btn btn-orange w-100">Guardar tarea</button>
      </form>

      <a class="back-link" href="liderindex.php">Volver a proyectos</a>
    </section>
  </main>

  <script type="module">
      import { tareas } from '../models/tareas.js';

      const selectProyectos = document.getElementById('nombrep');
      const form = document.querySelector('form');

      async function cargarProyectos() {
      try {
          const respuesta = await fetch('../controller/getproyectos.php');
          const proyectos = await respuesta.json();

          // Limpiamos el select
          selectProyectos.innerHTML = '';

          if (proyectos.length === 0) {
              selectProyectos.innerHTML = '<option value="" disabled selected>No hay proyectos creados aún</option>';
              return;
          }

          // Agregamos una opción por defecto
          selectProyectos.innerHTML = '<option value="" disabled selected>Selecciona un proyecto...</option>';

          // Recorremos los proyectos y agregamos sus opciones
          proyectos.forEach(proy => {
              const option = document.createElement('option');
              option.value = proy.id;
              option.textContent = proy.titulo;
              selectProyectos.appendChild(option);
          });
      } catch (error) {
          console.error('Error cargando los proyectos:', error);
          selectProyectos.innerHTML = '<option value="" disabled selected>Error al cargar proyectos</option>';
      }
  }

      // Ejecutamos la función apenas cargue la vista
      cargarProyectos();

      form.addEventListener('submit', async (event) => {
          event.preventDefault();

          const nombre = document.getElementById('nombre').value;
          const proyectoSeleccionado = selectProyectos.selectedOptions[0];
          const nombrep = proyectoSeleccionado.textContent;
          const ifecha = document.getElementById('ifecha').value;
          const peso = document.getElementById('peso').value;
          const timeslap = document.getElementById('timeslap').value;
          const tfecha = document.getElementById('tfecha').value;

          // Crear instancia limpia de tarea
          const newTareas = new tareas(nombre, nombrep, ifecha, tfecha, peso, timeslap, false, selectProyectos.value);

          try {
              // Enviar los datos al controlador PHP
              const respuesta = await fetch('../controller/controllertarea.php', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: newTareas.aJSON()
              });

              const resultado = await respuesta.json();

              if (resultado.status === 'ok') {
                  window.location.href = 'liderindex.php';
              } else {
                  alert('Error del servidor: ' + resultado.mensaje);
              }
          } catch (error) {
              console.error('Error enviando la tarea:', error);
          }
      }); 
  </script>
  <script src="../public/fechas.js"></script>

  <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
