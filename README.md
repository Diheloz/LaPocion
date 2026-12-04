# La Poción · Portal de tiendas

Aplicación web que muestra las tiendas de **La Poción** en Colombia. La aplicación toma las tiendas directamente de un archivo Excel, las presenta en tarjetas que se adaptan al celular y al computador, permite filtrar por ciudad y abre en Google Maps la ruta hasta cada tienda.

Es un proyecto sin librerías externas: no usa base de datos, no hay que compilar nada y no depende de servicios de pago.

## Tecnologías

| Tecnología | Uso |
|---|---|
| **PHP 8+** | Arma la página en el servidor y lee el Excel usando herramientas incluidas en PHP (`ZipArchive` y `DOMDocument`). |
| **HTML5** | Estructura y contenido de la página. |
| **CSS** | Diseño que se adapta a cualquier pantalla, sin frameworks, con los colores de `marca/colores.md`. |
| **JavaScript** | Filtro por ciudad que funciona en el navegador, sin librerías. |
| **Excel (.xlsx)** | Archivo donde están los datos de las tiendas (`datos/tiendas.xlsx`). |

No se utilizan herramientas para instalar librerías (Composer o npm) ni frameworks (bases de código prefabricadas).

## Características

- **Directorio adaptable**: una columna en celular, dos en tablet y tres en computador.
- **Filtro por ciudad**: menú desplegable que solo ofrece ciudades donde hay tiendas.
- **Contador de resultados** que se actualiza al filtrar.
- **“Cómo llegar”**: abre la navegación en Google Maps con la ubicación exacta (coordenadas) de la tienda o, si no está disponible, con su dirección.
- **Tiendas cerradas visibles**: se muestran con la etiqueta “Cerrada” en vez de ocultarse.
- **Teléfonos que se pueden tocar para llamar** mediante enlaces `tel:`.
- **Lectura directa del Excel**, sin convertir el archivo a mano ni usar base de datos.
- **Datos ordenados y unificados**: ciudades con el mismo nombre agrupadas, tiendas repetidas eliminadas, teléfonos con un mismo formato y ubicaciones verificadas.
- **Texto seguro**: si el Excel trae HTML o scripts, se eliminan; todo el texto se neutraliza antes de mostrarse en la página.
- **Protecciones que envía el servidor**: reglas que limitan qué contenido puede cargar la página y cómo se comparte la información (CSP, `nosniff` y política de referrer).
- **Accesibilidad**: se puede navegar con el teclado, se ve claramente en qué elemento estás y los campos tienen etiquetas.
- **Todos los textos de la página están en español.**

## Estructura del proyecto

```
.
├── api/                          ← carpeta pública del sitio
│   ├── index.php                 ← punto de entrada
│   ├── config/rutas.php          ← ubicación de los archivos del proyecto
│   ├── src/
│   │   ├── LectorExcel.php       ← lectura del Excel
│   │   ├── RepositorioTiendas.php← datos y reglas de las tiendas
│   │   ├── ControladorTiendas.php← une los datos con la vista
│   │   ├── Texto.php             ← herramientas para texto
│   │   └── Html.php              ← conversión segura de texto a HTML
│   ├── vistas/
│   │   ├── pagina.php
│   │   └── parciales/            ← partes de la página: cabecera, portada, lista de tiendas, tarjeta, pie
│   ├── estilos.css
│   └── app.js
├── datos/tiendas.xlsx            ← datos de las tiendas
├── marca/colores.md              ← colores y tipografía de la marca
└── AGENTS.md                     ← notas para asistentes de IA que trabajen en el proyecto
```

## Cómo ejecutarlo desde cero

### Requisitos

- **PHP 8.0 o superior** con los módulos (extensiones) `zip`, `dom` y `libxml`.
- No hace falta instalar nada más: no hay librerías de Composer ni de npm.

Cómo verificar que PHP tiene lo necesario:

```bash
php -v
php -m
```

Al ejecutar `php -m` deben aparecer `zip` y `dom` en la lista.

### Pasos

1. Descarga o copia la carpeta completa del proyecto.
2. Abre una terminal en la carpeta principal del proyecto (la que contiene `api/` y `datos/`).
3. Inicia un servidor local de prueba con PHP:

   ```bash
   php -S localhost:8000 -t api
   ```

4. Abre en el navegador: <http://localhost:8000>
5. Para detener el servidor, pulsa `Ctrl + C`.

No hay que crear una base de datos, configurar variables de entorno ni ejecutar migraciones (actualizaciones preparadas de la base de datos). La aplicación solo necesita permiso de lectura sobre `datos/tiendas.xlsx`.

### Puesta en producción

- Configura el servidor web (Apache, Nginx, etc.) para que la carpeta pública del sitio sea `api/`.
- Mantén `datos/` fuera de esa carpeta pública: el Excel no debe poder descargarse desde internet. `api/index.php` lo lee desde `../datos/tiendas.xlsx`.

## Los datos

El Excel tiene una hoja llamada `tiendas` con estas columnas: `id`, `nombre`, `pais`, `ciudad`, `direccion`, `latitud`, `longitud`, `telefono`, `horario`, `estado` y `observaciones`.

Como es un archivo exportado de un sistema real, trae errores e inconsistencias que la aplicación resuelve:

- **Ciudades escritas de distintas maneras**: “Santiago de Cali” se agrupa con “Cali” y “Bogota” con “Bogotá”.
- **Tiendas repetidas**: si dos filas tienen el mismo nombre y la misma ubicación, se conserva una sola.
- **Tiendas cerradas**: se publican con la etiqueta “Cerrada”.
- **Ubicación faltante**: “Cómo llegar” usa la dirección escrita.
- **Teléfonos escritos de distintas formas**: se muestran todos igual.
- **Código HTML o scripts dentro de las celdas**: se eliminan antes de mostrarse.