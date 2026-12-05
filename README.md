# La Poción · Portal de tiendas

Aplicación web que muestra las tiendas de **La Poción** en Colombia. Lee las tiendas directamente de un archivo Excel en el navegador, las presenta en tarjetas que se adaptan al celular y al computador, permite filtrar por ciudad y abre en Google Maps la ruta hasta cada tienda.

Es un sitio estático hecho con HTML, CSS y JavaScript: no usa base de datos, no hay que compilar nada y no depende de servicios de pago.

## Sitio web desplegado

- https://lapocion.freehosting.dev/

## Tecnologías

| Tecnología | Uso |
|---|---|
| **HTML5** | Estructura y contenido de la página. |
| **CSS** | Diseño que se adapta a cualquier pantalla, sin frameworks, con los colores de `marca/colores.md`. |
| **JavaScript** | Módulos nativos: carga el Excel, limpia los datos, pinta las tarjetas y filtra por ciudad. |
| **SheetJS 0.20.3** | Librería local (`vendor/xlsx.full.min.js`) que abre el archivo Excel en el navegador. |
| **Excel (.xlsx)** | Archivo donde están los datos de las tiendas (`datos/tiendas.xlsx`). |

No se utilizan gestores de paquetes ni frameworks: SheetJS se incluye como un archivo local.

## Características

- **Directorio adaptable**: una columna en celular, dos en tablet y tres en computador.
- **Filtro por ciudad**: menú desplegable que solo ofrece ciudades donde hay tiendas.
- **Contador de resultados** que se actualiza al filtrar.
- **“Cómo llegar”**: abre la navegación en Google Maps con la ubicación exacta (coordenadas) de la tienda o, si no está disponible, con su dirección.
- **Tiendas cerradas visibles**: se muestran con la etiqueta “Cerrada” y el botón “Cómo llegar” desactivado.
- **Teléfonos que se pueden tocar para llamar** mediante enlaces `tel:`.
- **Lectura directa del Excel en el navegador**, sin backend ni archivo JSON intermedio.
- **Datos del Excel corregidos**: ciudades unificadas, sin tiendas repetidas, teléfonos con un mismo formato y observaciones sin HTML.
- **Texto seguro**: las tarjetas escriben el contenido con `textContent`, así el navegador nunca interpreta HTML aunque una celda lo traiga.
- **Accesibilidad**: se puede navegar con el teclado, se ve claramente en qué elemento estás y los campos tienen etiquetas.
- **Todos los textos de la página están en español.**

## Estructura del proyecto

```
.
├── index.html                    ← documento y plantilla de las tarjetas
├── estilos.css                   ← diseño
├── js/
│   ├── app.js                    ← arranca, pinta las tarjetas y filtra
│   ├── excel.js                  ← descarga y abre el Excel
│   └── tiendas.js                ← limpia las filas y aplica las reglas de datos
├── vendor/
│   └── xlsx.full.min.js          ← SheetJS (lectura de .xlsx)
├── datos/
│   └── tiendas.xlsx              ← datos de las tiendas
├── .htaccess                     ← reglas de Apache para el despliegue
├── marca/
│   └── colores.md                ← colores y tipografía de la marca
├── AGENTS.md                     ← notas para asistentes de IA
└── DECISIONES.md                 ← decisiones del proyecto
```

## Cómo ejecutarlo desde cero

Funciona igual en Windows, macOS o Linux. Solo necesitas VS Code, la extensión Live Server y un navegador moderno.

### Requisitos

- Visual Studio Code.
- La extensión **Live Server**, disponible en el marketplace de VS Code.
- Un navegador moderno (Chrome, Edge, Firefox o Safari).

No hace falta PHP, Node, Python ni una base de datos.

### SheetJS (lectura del Excel)

La librería ya está incluida en `vendor/xlsx.full.min.js` (SheetJS 0.20.3), así que **no hay que instalarla**.

Si el archivo falta o quieres restaurarlo:

1. Descarga <https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js>.
2. Guárdalo como `vendor/xlsx.full.min.js` (mismo nombre y carpeta).
3. Verifica que `index.html` cargue primero la librería y luego `js/app.js`:

   ```html
   <script src="vendor/xlsx.full.min.js"></script>
   <script type="module" src="js/app.js"></script>
   ```

No uses `npm install xlsx` (la versión de npm está desactualizada) ni cargues la librería desde un CDN: el `.htaccess` aplica una CSP que solo permite archivos del propio sitio.

### Pasos

1. Descarga o copia la carpeta completa del proyecto.
2. Abre la carpeta en VS Code (`Archivo → Abrir carpeta`).
3. Si no tienes Live Server, instálala desde la pestaña de extensiones.
4. Haz clic derecho sobre `index.html` y elige **“Open with Live Server”** (o pulsa **“Go Live”** en la barra inferior).
5. El navegador se abre solo en una dirección como <http://127.0.0.1:5500>.
6. Para detenerlo, haz clic de nuevo en **“Port: 5500”** o cierra la pestaña.

No hay que crear una base de datos ni configurar opciones adicionales. Si la página carga pero no muestra tiendas, revisa que existan `datos/tiendas.xlsx` y `vendor/xlsx.full.min.js`, y mira la consola del navegador.

## Los datos

El Excel tiene una hoja llamada `tiendas` con estas columnas: `id`, `nombre`, `pais`, `ciudad`, `direccion`, `latitud`, `longitud`, `telefono`, `horario`, `estado` y `observaciones`.

El archivo se dejó corregido para no acumular reglas en el código:

- **Ciudades escritas de distintas maneras**: se unificaron (“Santiago de Cali” → “Cali”, “Bogota” → “Bogotá”).
- **Tiendas repetidas**: se eliminó la fila duplicada T011.
- **Teléfonos con formatos distintos**: quedaron todos como “602 555 0101”.
- **Código HTML en las celdas**: se quitó el `<script>` de la observación de T010.
- **Coordenadas faltantes**: T007 no tiene ubicación; la app usa su dirección para “Cómo llegar”.
- **Tiendas cerradas**: se conservan y se muestran con la etiqueta “Cerrada”.

`js/tiendas.js` solo lee las columnas, arma cada tienda, valida coordenadas y ordena. Si el Excel vuelve a traer datos sucios, se corrigen en el archivo.

## Pruebas

No hay pruebas automatizadas. Para verificar un cambio:

1. Abre la página y prueba cada ciudad en el filtro.
2. Revisa la consola del navegador (sin errores).
3. Comprueba un enlace “Cómo llegar” y un teléfono.
4. Mira el diseño en una ventana de móvil y en escritorio.
