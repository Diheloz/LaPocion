# Decisiones del proyecto

Registro de las decisiones tomadas por Diego Alejandro Herrera Lozano y aplicadas en el código.

## 1. Mostrar las tiendas cerradas

**Decisión:** no ocultar las tiendas con estado "Cerrada"; mostrarlas
en el directorio con una etiqueta "Cerrada" ya que puede ser útil para
que el usuario esté enterado de la actualidad de las tiendas.

**Ahora:** se publican las 11 tiendas del Excel (9 activas y 2 cerradas).
Las cerradas conservan su información, pero el botón "Cómo llegar"
queda desactivado. Dentro de cada ciudad, las activas aparecen primero.

**Consecuencia:** Pereira aparece en el filtro de ciudades, porque su
única tienda está cerrada.

## 2. Sitio estático con JavaScript y CSS

**Decisión:** servir la web como archivos estáticos: `index.html`,
`estilos.css` y módulos JavaScript en `js/`.

**Ahora:** no hay backend. La página se puede alojar en cualquier
hosting estático y se puede leer y entender archivo por archivo.

**Consecuencia:** el Excel debe ser accesible desde el navegador, así
que deja de ser privado. No se usa base de datos.

## 3. Leer el Excel directamente en el navegador

**Decisión:** usar la librería SheetJS (guardada en `vendor/`) para abrir
`datos/tiendas.xlsx`, en lugar de convertir el Excel a JSON.

**Ahora:** `js/excel.js` lee el Excel y `js/tiendas.js` aplica las reglas
de limpieza. `js/app.js` solo pinta y filtra.

**Consecuencia:** se actualiza el Excel y listo, sin pasos intermedios.
La librería pesa ~930 KB y el Excel queda público; no debe contener
datos privados.

## 4. Corregir los datos en el Excel

**Decisión:** arreglar en `datos/tiendas.xlsx` las ciudades escritas
distinto, la tienda duplicada, los teléfonos y el HTML, en vez de sumar
reglas a `tiendas.js`.

**Ahora:** el Excel tiene 11 tiendas, ciudades unificadas, teléfonos con
un mismo formato y observaciones limpias. `tiendas.js` solo arma las
tiendas, valida coordenadas y las ordena.

**Consecuencia:** el código es más corto y fácil de entender. Si llega
otro Excel sucio, hay que corregirlo en el archivo.

## 5. Decisiones relevantes

- Se dicidio simplificar el archivo de excel corrigiendo a mano los errores que tenia (codigo javascript en observaciones, ciudades iguales con diferente nombre, tiendas repetidas, y codificacion de los telefonos), se tomo esta decision con base a que es un archivo que contiene poca informacion.

- La mejor opcion seria almacenar toda la informacion de las tiendas en una base de datos SQL con restricciones y reglas para evitar los errores mencionados en el punto anterior.

- A su vez, para mayor seguridad, la informacion dentro de un backend y aplicando diferentes tipos de seguridad (logueo, roles de acceso, middlewares, consultas preparadas, etc) quedaria mas segura y no quedaria expuesta en el navegador, evitando acciones malintencionadas.

- Si en un futuro hubiesen 2000 o mas tiendas en diferentes paises, diseñaria una base de datos en la cual almacenar la informacion de las tiendas en lugar de en un archivo de excel, esto permitira tener mas robustez, seguridad, y acceso a la informacion de una manera organizada y clara.