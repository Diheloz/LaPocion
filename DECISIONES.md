# Decisiones del proyecto

Registro de las decisiones tomadas por la persona dueña del proyecto
y aplicadas en el código.

## 1. Mostrar las tiendas cerradas

**Decisión:** no ocultar las tiendas con estado "Cerrada"; mostrarlas
en el directorio con una etiqueta "Cerrada" ya que puede ser util para que el usuario este enterado de la actualidad de las tiendas.

**Antes:** el portal solo publicaba tiendas activas.

**Ahora:** se publican las 11 tiendas del Excel (9 activas y 2 cerradas).
Las cerradas conservan su información y su botón "Cómo llegar", con un
estilo más discreto. Dentro de cada ciudad, las activas aparecen primero.

**Consecuencia:** Pereira aparece en el filtro de ciudades, porque su
única tienda está cerrada.

## 2. Organizar el código en MVC

**Decisión:** dejar de mezclar HTML y lógica en un solo `index.php` y
separar el proyecto en modelo, vista y controlador.

**Antes:** un único `api/index.php` con la lectura del Excel, las reglas
de datos y todo el HTML.

**Ahora:**
- `api/index.php`: punto de entrada.
- `api/src/`: lectura del Excel, modelo, controlador y utilidades.
- `api/vistas/`: HTML separado en parciales.
- `api/config/`: rutas del proyecto.

**Consecuencia:** hay más archivos, pero cada uno tiene una
responsabilidad clara. No se añadieron frameworks ni dependencias.
