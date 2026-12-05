# AGENTS.md

Portal público de tiendas de La Poción: sitio estático (HTML + CSS + JavaScript) que lee `datos/tiendas.xlsx` en el navegador y lo muestra con filtro por ciudad. Sin frameworks, build ni base de datos.

## Estructura
- `index.html`: documento completo y plantilla (`<template>`) de las tarjetas.
- `estilos.css`: todo el diseño.
- `js/app.js`: orquesta. Carga los datos, pinta las tarjetas y filtra. No debe crecer con lógica de Excel ni de limpieza.
- `js/excel.js`: descarga el Excel con `fetch` y lo abre con SheetJS. Devuelve filas.
- `js/tiendas.js`: recibe las filas sucias y devuelve tiendas limpias (reglas de datos).
- `vendor/xlsx.full.min.js`: SheetJS 0.20.3 guardado localmente. No lo cambies por un CDN: la CSP solo permite recursos propios.
- `datos/tiendas.xlsx`: fuente de datos. Es pública a propósito porque el navegador la descarga.
- `.htaccess`: cabeceras de seguridad y bloqueo de archivos ocultos/documentos; el `.xlsx` se permite.
- `marca/colores.md` manda en el diseño: fondo blanco, rosa para acciones, púrpura para piezas especiales, teal para datos/apoyo. No introduzcas otros colores.

## Prueba local
- Abre `index.html` con Live Server (extensión de VS Code).
- No hay build, tests ni linter: verifica en el navegador y revisa la consola.

## Reglas no obvias
- Los textos se insertan con `textContent` o `setAttribute`, nunca con `innerHTML`. Aunque el Excel se vea limpio, no imprimas valores crudos como HTML.
- Las decisiones sobre los datos están comentadas al inicio de `js/tiendas.js` (ciudades, estados, duplicados, coordenadas, teléfonos). Si cambias una regla, actualiza ese comentario.
- Ciudades ya unificadas en el Excel: "Santiago de Cali" = "Cali" y "Bogota" = "Bogotá". No las separes.
- El Excel ya no tiene duplicados (se eliminó T011); `tiendas.js` no deduplica. Si llega un archivo sucio, se corrige el Excel, no se agregan reglas nuevas al código.
- Las tiendas cerradas se muestran con la etiqueta "Cerrada" (decisión del cliente). No las ocultes: Pereira aparece en el filtro solo por una tienda cerrada.
- T007 no trae coordenadas; "Cómo llegar" debe seguir funcionando por dirección.
- El filtro es JavaScript en el cliente: no hay backend ni datos del visitante.
- Se usan módulos nativos (`import`/`export`): si agregas un archivo JS, impórtalo con `import` y carga el inicial con `<script type="module">`.
- Todos los textos de la interfaz van en español.
