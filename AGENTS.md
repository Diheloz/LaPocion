# AGENTS.md

Portal público de tiendas de La Poción: una página en PHP que lee `datos/tiendas.xlsx` y la muestra con filtro por ciudad. Sin frameworks, librerías, build ni base de datos.

## Estructura
- `api/` es la raíz web, sin dependencias ni build. `index.php` es el front controller: carga `config/rutas.php`, las clases de `src/` y ejecuta `ControladorTiendas`.
- `src/` tiene una separación MVC simple: `LectorExcel` lee el .xlsx, `RepositorioTiendas` es el modelo con las reglas de datos y `ControladorTiendas` prepara los datos y llama a la vista. `Texto` y `Html` son utilidades.
- `vistas/` es PHP plano: `pagina.php` arma el documento y `parciales/` guarda cabecera, portada, directorio, ficha y pie. No hay motor de plantillas.
- `config/rutas.php` define `RUTA_API` y `RUTA_TIENDAS`: el Excel vive en `../datos/tiendas.xlsx` respecto a `api/`, así que sirve o despliega con `api/` como document root y `datos/` como carpeta hermana. No copies los datos dentro del código.
- `marca/colores.md` manda en el diseño: fondo blanco, rosa para acciones, púrpura para piezas especiales, teal para datos/apoyo. No introduzcas otros colores.

## Reglas no obvias
- Todo valor del Excel se limpia con `limpiarTexto()` y se imprime con `e()`. El archivo trae HTML real (T010 tiene un `<script>` en observaciones): nunca imprimas un valor crudo.
- Las decisiones sobre los datos están comentadas al inicio de `src/RepositorioTiendas.php` (ciudades, estados, duplicados, coordenadas, teléfonos). Si cambias una regla, actualiza ese comentario.
- Ciudades ya unificadas: "Santiago de Cali" = "Cali" y "Bogota" = "Bogotá". No las separes.
- T001 y T011 son la misma tienda; T011 se descarta por nombre + coordenadas. No "corrijas" el Excel.
- Las tiendas cerradas se muestran con la etiqueta "Cerrada" (decisión del cliente). No las ocultes: Pereira aparece en el filtro solo por una tienda cerrada.
- T007 no trae coordenadas; "Cómo llegar" debe seguir funcionando por dirección.
- El filtro es JavaScript en el cliente y PHP no recibe datos del visitante.
- No hay autoloader: si agregas una clase o vista, inclúyela con `require` desde `index.php` o desde la vista que la use.
- Todos los textos de la interfaz van en español.
