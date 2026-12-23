# 📋 Proyecto Gestión de Proyectos

Sistema web de gestión de proyectos desarrollado en **PHP**. Permite crear, editar y visualizar proyectos, asignar tareas, generar reportes y gráficos, y gestionar usuarios con diferentes roles.

## 📁 Estructura del proyecto

```
GPE/
├── controller/       # Lógica de controladores PHP
├── models/           # Modelos de datos
├── views/            # Vistas e interfaces (HTML/PHP)
├── public/           # Recursos públicos (CSS, JS, imágenes)
├── data/             # Almacenamiento en archivos JSON
└── *.md              # Documentación técnica del proyecto
```

## 🙌 Agradecimientos

Queremos dar las gracias especiales a:

- **Aiton Parra** — por su gran ayuda y colaboración en el desarrollo de este proyecto.
- **Gabriel Reina** — por su apoyo, aportes y dedicación bastante importantes para llevar el proyecto a cabo.

Sin su contribución, este proyecto no habría sido posible.

## 🛠️ Requisitos previos

Para ejecutar este proyecto en tu computadora necesitas instalar **XAMPP**, que incluye:

- Apache (servidor web)
- PHP
- MySQL / MariaDB
- phpMyAdmin

## 🚀 Cómo instalar XAMPP y ver el proyecto (paso a paso)

### Paso 1: Descargar XAMPP

1. Ve al sitio oficial: [https://www.apachefriends.org](https://www.apachefriends.org)
2. Descarga la versión de XAMPP para **Windows** que incluya PHP (versión 7 o superior recomendada).
3. Ejecuta el instalador descargado y sigue las instrucciones del asistente de instalación.
4. Al finalizar, deja marcada la opción para iniciar el **Panel de Control de XAMPP**.

### Paso 2: Iniciar los servicios

1. Abre el **XAMPP Control Panel**.
2. Haz clic en **Start** junto a **Apache**.
3. (Opcional) Si tu proyecto usa base de datos, inicia también **MySQL**.  
   _Nota: este proyecto almacena la información en archivos JSON dentro de la carpeta `data/`, por lo que no es obligatorio crear una base de datos manualmente para ponerlo en marcha._

### Paso 3: Colocar el proyecto en el servidor

1. Copia la carpeta completa `GPE`.
2. Pégala dentro del directorio de htdocs de XAMPP, por ejemplo:

   ```
   C:\xampp\htdocs\GPE
   ```

3. Asegúrate de que la ruta quede exactamente así para que las rutas internas del proyecto funcionen correctamente.

### Paso 4: Ver el proyecto en el navegador

1. Abre tu navegador web (Chrome, Firefox, Edge, etc.).
2. Escribe en la barra de direcciones:

   ```
   http://localhost/GPE/views/index.php
   ```

3. Presiona **Enter** y deberías ver la página de inicio del sistema.

> Si deseas acceder desde otra computadora en la misma red, usa la dirección IP de tu máquina en lugar de `localhost`, por ejemplo: `http://192.168.x.x/GPE/views/index.php`.

## 📄 Documentación incluida

El proyecto incluye varios archivos de documentación Markdown que explican en detalle su funcionamiento:

- `documentacion_general.md` — descripción general del sistema.
- `documentacion_estructura_y_funciones.md` — estructura y funciones principales.
- `documentacion_bloqueo_fechas.md` — manejo de bloqueo de fechas.
- `documentacion_graficas_generales.md` — gráficos del sistema.
- `documentacion_reportes.md` — generación de reportes.
- `documentacion_sidebar_unificado.md` — barra lateral unificada.

## 🧑‍💻 Tecnologías utilizadas

- PHP
- HTML / CSS / JavaScript
- JSON (almacenamiento de datos)
- Apache (vía XAMPP)

## 📝 Notas

- Si el proyecto no carga, verifica que Apache esté iniciado en el Panel de Control de XAMPP.
- Asegúrate de que la carpeta `data/` tenga permisos de lectura y escritura para que el sistema pueda guardar la información en los archivos JSON.
- Para modificar el proyecto, edita los archivos PHP correspondientes en `controller/`, `models/` y `views/`.

---

Desarrollado con ❤️ para la gestión de proyectos académicos.
