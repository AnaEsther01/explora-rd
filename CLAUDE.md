# Explora RD — Contexto del proyecto

Plataforma turística de República Dominicana. Proyecto escolar de Ana Esther Hernández Hernández
(5to A, Politécnico Cristiano James Davis, prof. Luis Margarin), pensado para venderse a una agencia de turismo.

**Objetivo:** que cualquier persona pueda descubrir destinos, encontrar excursiones y contactar
directamente con agencias turísticas desde un solo lugar, en computadora o celular.

## Cómo trabajar conmigo
- Soy estudiante: explica cada paso en español sencillo y di qué archivo se crea o se cambia y por qué.
- Trabaja por etapas (ver abajo). No adelantes etapas sin que yo lo pida.
- Pregunta antes de instalar paquetes nuevos o de borrar archivos.
- Al terminar cada etapa, dime cómo probarla (`php artisan serve` → http://127.0.0.1:8000).

## Tecnologías
- Laravel 13 (PHP 8.3), vistas con Blade.
- Servidor local: **WampServer** en Windows (Apache + MySQL + phpMyAdmin). Base de datos: `explora_rd`.
  - PHP 8.3 o más reciente seleccionado en WampServer y agregado al PATH de Windows (lo necesitan Composer y `php artisan`).
  - MySQL: usuario `root`, sin contraseña por defecto, puerto 3306 (WampServer también puede traer MariaDB en el 3307: usar MySQL).
  - El icono de WampServer debe estar en verde antes de trabajar.
- Bootstrap 5, HTML, CSS y JavaScript. Diseño adaptable (responsive) a celular, tableta y computadora.
- Mapa de destinos: Leaflet 1.9.4 + OpenStreetMap, cargados desde CDN (no se instala nada; necesitan internet).
- Python solo para funciones complementarias: reporte de estadísticas con matplotlib (Python 3.14 instalado; matplotlib ya estaba).
- Editor: Visual Studio Code. Control de versiones: Git y GitHub.

## Identidad visual
- Estilo: moderno, elegante y tropical.
- Colores: turquesa `#0E8A92`, azul oscuro `#0B3C49`, blanco `#FFFFFF`, arena `#F1E3C6`.
- Letras (Google Fonts): **Lora** para títulos y **Poppins** para textos y botones.
- Logo: una palmera dentro de un círculo turquesa junto al nombre «Explora RD».
- Imágenes: se guardan en `public/img`. Usa marcadores de posición hasta que yo ponga fotos propias o con permiso.
  - Ya hay fotos gratuitas de Unsplash y Pexels (descargadas con mi permiso). Cada foto nueva se anota en `public/img/CREDITOS.txt` (ruta, autor y enlace separados por dos o más espacios); la galería lee ese archivo.

## Referencias visuales (léelas antes de diseñar)
- `referencias/01` a `16`: el documento del proyecto con cómo debe verse y qué debe tener cada sección. **La página debe parecerse a esto.**
  - `02_pagina_principal_diseno.png` es el diseño de referencia de la página principal. Copia su estilo (portada con foto tropical, título grande con serifa, pestañas y buscador blanco flotante), pero con el nombre y el logo de Explora RD. No uses el nombre ni el logo de la página de ejemplo.
  - `07_espacio_agencias_panel.png` es la referencia del panel privado de las agencias, adaptado a excursiones y reservas.
- `referencias/17` a `20`: maqueta de la página principal y del inicio de sesión, boceto del panel de agencia y diagrama Entidad–Relación.
- Las fotos de las referencias son solo de ejemplo: no las copies al proyecto. Usa marcadores de posición en `public/img` hasta que yo ponga fotos propias o con permiso.
- `documentacion/`: los Pasos 1 al 6 del proyecto. Si hay dudas sobre requerimientos, tablas o pantallas, sigue lo que dicen esos documentos.

## Carpeta del proyecto
Esta carpeta ya contiene `CLAUDE.md`, `referencias/` y `documentacion/`. Para crear Laravel aquí, créalo en una subcarpeta temporal y mueve los archivos a esta carpeta, sin borrar ni sobrescribir esos tres elementos.

## Usuarios y roles
Hay una sola tabla `usuarios`, con un campo `rol` que puede ser `turista`, `agencia` o `administrador`.
- **Turista:** explora destinos, busca excursiones, ve fichas, contacta por WhatsApp y solicita reservas, asesorías o renta de vehículos.
- **Agencia:** edita su perfil (logo, presentación, fotos, videos, contacto, WhatsApp), publica excursiones y paquetes, y gestiona sus reservas.
- **Administrador:** administra usuarios, agencias, destinos y contenido general, y supervisa las reservas.
- Un middleware revisa el rol antes de abrir cada panel.

## Base de datos
Usa estos nombres en español, igual que en la documentación del proyecto.
- `usuarios`: id, nombre, correo (único), contrasena, telefono, rol. Si es agencia: nombre_comercial, logo, descripcion, whatsapp, direccion.
- `destinos`: id, nombre, provincia, descripcion, tipo (playa/montaña/ciudad), foto, latitud, longitud (para el mapa).
- `excursiones`: id, agencia_id (FK → usuarios), destino_id (FK → destinos), tipo (excursion/circuito/paquete), titulo, descripcion, precio DECIMAL(10,2), duracion, ubicacion, cupo_diario (máximo de personas por fecha; NULL = sin límite, agregado el 04/12/2026), descuento (% 1–90) y oferta_hasta (agregados el 05/12/2026), disponible.
- `reservas`: id, usuario_id (FK → usuarios), excursion_id (FK → excursiones), fecha, cantidad_personas, precio_persona (precio del día de la reserva, con oferta si había; NULL en las viejas, agregado el 05/12/2026), estado (pendiente/confirmada/cancelada), comentario.
- Tablas agregadas después del diseño del Paso 5:
  - `solicitudes`: id, usuario_id (FK → usuarios), servicio (asesoria/vehiculo), lugar, fecha_inicio, fecha_fin, cantidad_personas, tipo_vehiculo, telefono, mensaje, estado (pendiente/atendida/cancelada), respuesta. Las atiende el administrador.
  - `resenas`: id, usuario_id (FK → usuarios), excursion_id (FK → excursiones), estrellas (1 a 5), comentario, visible. Solo opina quien tiene una reserva confirmada con fecha pasada; una por turista y excursión.
  - `favoritos`: id, usuario_id (FK → usuarios), excursion_id (FK → excursiones). Tabla intermedia; una por turista y excursión.
  - `planes`: id, clave (mensual/anual), nombre, meses, precio DECIMAL(10,2), descripcion. La migración crea mensual RD$1,500 y anual RD$15,000; el administrador cambia los precios.
  - `pagos`: id, agencia_id (FK → usuarios), plan_id (FK → planes), monto, meses, referencia, comprobante (archivo privado en `storage/app/private/comprobantes`), estado (pendiente/aprobado/rechazado), nota, vigente_desde, vigente_hasta.
  - `usuarios.plan_vence`: último día que la agencia puede publicar. Al crearse, cada agencia recibe 30 días de prueba gratis (`Plan::DIAS_DE_PRUEBA`).
- Relaciones: una agencia tiene muchas excursiones (1:N), un destino tiene muchas excursiones (1:N), una excursión tiene muchas reservas y reseñas (1:N), un turista tiene muchas reservas, solicitudes y reseñas (1:N), turistas y excursiones se unen por `favoritos` (N:M), y una agencia tiene muchos pagos (1:N).
- Diagrama Entidad–Relación actualizado: `docs/diagrama_entidad_relacion.png` (y `.svg`). Si cambian las tablas, hay que actualizarlo.
- Datos de prueba (seeders): 20 destinos con fotos y coordenadas (entre ellos Jarabacoa, Bahía de las Águilas, Punta Cana y Santo Domingo; los 8 agregados el 11/12/2026 —Las Terrenas, Isla Saona, Bayahibe, Cabarete, Los Haitises, Lago Enriquillo, Pico Duarte y Salto del Limón— están completos en `DestinosNuevosSeeder`, y la migración `2026_12_11_000015` los agrega a las páginas ya publicadas; Pico Duarte aún sin foto), excursiones, reservas, solicitudes, reseñas y favoritos. Cuentas de prueba en `UsuarioSeeder.php`. Para la página publicada se usa `ProduccionSeeder` (solo destinos).

## Páginas
1. **Página principal:** logo, menú, idioma, botón Entrar, portada tropical con el título «Descubre República Dominicana», pestañas (Experiencias, Circuitos y paquetes, Asesorías, Renta de vehículos), buscador (destino, fechas, personas), destinos y excursiones destacados.
2. **Destinos:** cada destino tiene su página con fotos, descripción, actividades y excursiones.
3. **Excursiones y experiencias:** playas, montaña, catamarán, cultura, gastronomía, familia y aventura. Cada ficha muestra fotos, descripción, precio, duración, ubicación y contacto de la agencia.
4. **Perfil de agencia** (página pública) y **panel privado de la agencia**.
5. **Circuitos y paquetes:** por ejemplo, Ruta de aventura por Jarabacoa, Recorrido cultural por Santo Domingo y Playa en Samaná.
6. **Asesorías** y **Renta de vehículos**.
7. **Otras secciones:** Sobre nosotros, Por qué elegirnos, Galería, Preguntas frecuentes, Contacto y pie de página.
8. **Botón flotante de WhatsApp** (enlace `https://wa.me/`).
9. **Inicio de sesión y registro** (turista o agencia) y **panel del administrador**.
10. **Idiomas:** español por defecto; preparada para inglés y francés con la localización de Laravel.
    - Hecho: textos en `lang/en.json` y `lang/fr.json` (la clave es la frase en español). Toda frase nueva con `__('...')` en páginas públicas debe traducirse: la prueba `IdiomasTest` falla si falta alguna. Los paneles de agencia y administrador quedan en español.
11. **Agregado después:** reseñas con estrellas, favoritos (corazón), mapa de destinos (`/destinos` y cada destino), página de galería (`/galeria`, con créditos leídos de `public/img/CREDITOS.txt`) y páginas `/asesorias` y `/renta-de-vehiculos` con formulario.
12. **Planes de las agencias (02/12/2026):** «Mi plan» en el panel de la agencia (precios, cuenta del banco, enviar comprobante, historial) y «Pagos y planes» en el del administrador (aprobar/rechazar, ver comprobante, cambiar precios). Pago por transferencia que confirma el administrador; si el plan vence, `Excursion::publicas()` oculta sus excursiones (la agencia sigue entrando a su panel). Aviso 7 días antes. Pruebas en `PlanesTest`.
13. **Páginas legales (04/12/2026):** `/terminos-y-condiciones` y `/politica-de-privacidad` (`LegalController`). El texto está escrito en `resources/views/legal/textos/{es,en,fr}/` (no usa `__()`); si cambia algo de la página que afecte a los datos o a las reglas (pagos, cookies, servicios externos), actualizar los 3 idiomas y `LegalController::ACTUALIZADO`. Enlaces en el pie, el registro y el sitemap. Pruebas en `LegalTest`. Es un texto modelo: antes de usarla con clientes reales, que lo revise un abogado.
14. **Cupos por fecha (04/12/2026):** la agencia pone «Cupo por día» en cada excursión (vacío = sin límite). `Excursion::cuposLibres($fecha)` suma las reservas pendientes y confirmadas de ese día; `ReservaController::store` lo revisa dentro de una transacción con `lockForUpdate`. La ficha muestra el máximo y, al elegir la fecha, pregunta a `GET /excursiones/{slug}/cupos?fecha=` cuántos quedan. Pruebas en `CuposTest`.
15. **Precios en dólares y euros (04/12/2026):** botón RD$ / US$ / € en el menú (`/moneda/{codigo}`, se guarda en la sesión). `App\Support\Monedas` convierte y formatea; `Excursion::precioVisible()` en las páginas públicas (los paneles y el asistente siguen en RD$ con `precioFormateado()`). Las agencias cobran SIEMPRE en pesos; en US$/€ la ficha dice que es aproximado. Las tasas las escribe el administrador en «Pagos y planes» y se guardan en `storage/app/private/tasas.json` (si no existe, `config/explora.php` → `monedas`). Pruebas en `MonedasTest`.
16. **Cuenta de la dueña protegida (04/12/2026):** el correo de Ana va en `.env` → `EXPLORA_CORREO_DUENA` (nunca en el código: el repo es público). `Usuario::esDuena()`; esa cuenta no se puede borrar, suspender, quitarle el rol ni cambiarle el correo, y solo ella la edita (`UsuarioAdminController`). Además el modelo `Usuario` tiene un candado en `saving`/`deleting`. En la lista sale «👑 Dueña». Pruebas en `DuenaTest`.
17. **Ofertas y descuentos (05/12/2026):** la agencia pone «Descuento (%)» y «Válida hasta» en su excursión. `Excursion::enOferta()`, `precioFinal()`, `scopeEnOferta()`; `precioVisible()` ya usa el precio con descuento y `precioAntesVisible()` el de antes (tachado). Etiqueta «-15%» en las tarjetas y la ficha, sección «Ofertas especiales» en la portada y filtro `?ofertas=1` en el catálogo. Cada reserva guarda `precio_persona` al crearse, así `Reserva::total()` no cambia cuando la oferta termina. Pruebas en `OfertasTest`.

18. **Precios para unirse como agencia (10/12/2026):** `partials/precios-agencias.blade.php` muestra los planes (de la tabla `planes`) en la portada (sección «¿Tienes una agencia?»), en `/agencias` y, en versión corta, en el registro de agencia. El precio grande sale en la moneda elegida en el menú y debajo en la otra (en pesos → «≈ US$»; en US$/€ → «RD$», lo que se paga de verdad), con los 30 días gratis. Pruebas en `PreciosAgenciasTest`.

## Etapas de trabajo
1. Preparación del entorno (Laravel, MySQL, herramientas) ✅
2. Base de datos (migraciones, modelos, seeders) ✅
3. Diseño de la página principal ✅
4. Destinos y excursiones ✅
5. Registro e inicio de sesión con roles ✅
6. Panel de agencias ✅
7. Sistema de reservas ✅
8. Pruebas y publicación ✅ (pruebas hechas; la publicación en internet sigue `GUIA_PUBLICACION.md` cuando haya hosting)

Extras ya hechos: administrador completo, inglés y francés, asesorías y renta, reseñas, favoritos, mapa, galería y documentación actualizada (`README.md`, `PLAN_DE_PRUEBAS.md`, `docs/`).

Python (hecho): `python/reporte.py` crea el reporte de estadísticas con matplotlib a partir de `storage/app/reportes/datos.json`, que prepara `php artisan explora:reporte` (`app/Support/Estadisticas.php`). Se ve en el panel del administrador → «Reporte (Python)». Explicación en `python/LEEME.md`; pruebas con `python -m unittest discover -s python`. No instalar paquetes nuevos de Python sin preguntar.

Asistente con IA (hecho): chat «Pregúntale a Explora RD» en las páginas públicas (`partials/asistente.blade.php`, `public/js/asistente.js`, `POST /asistente`). Usa Claude Opus 5.5 con el paquete oficial `anthropic-ai/sdk` (`app/Support/Asistente/AsistenteClaude.php`) y solo la información real de la página (`ContextoTuristico.php`). El paquete ya está instalado (`anthropic-ai/sdk` ^1.11, 19/11/2026; la conexión con Anthropic se probó con una clave falsa: responde 401 como se espera). Decidí dejarlo como «Próximamente» (no voy a pagar la IA por ahora): sin `ANTHROPIC_API_KEY` en `.env` el botón dice «Asistente IA · Próximamente» y solo ofrece WhatsApp. Si algún día pongo la clave, se activa solo. Si Composer se queda pegado al final, es la revisión de seguridad por internet: usar `--no-audit`. Las pruebas usan un asistente falso (no gastan).

Publicar gratis (preparado): InfinityFree con subdominio gratis. `scripts\preparar-infinityfree.ps1` crea `publicar\` (archivos listos con `vendor` sin dev, `.htaccess` que manda todo a `public/`, `.env` de producción con `FOTOS_EN_PUBLIC=true` y `MAIL_MAILER=log`, y `base_de_datos.sql` con las tablas y los 20 destinos). Guía: `GUIA_INFINITYFREE.md`.
- **Publicada (25/11/2026):** https://explorard.freepage.cc (con dos «r»; PHP 8.4 en el servidor; el usuario de la cuenta está en la memoria privada de Claude, no en GitHub). `composer.json` fija `platform.php = 8.3.0` (Symfony 7) para que funcione en hostings con PHP 8.3.
- Lecciones: el FTP no crea carpetas vacías (por eso cada carpeta de `storage` lleva un `.gitignore`); curl no puede subir más de ~8000 archivos de una vez (`subir-ftp.ps1` sube por tandas, con `-Desde` y `-Lista`); el «Zip & Extract» del Gestor de archivos no extrajo los archivos de más de 1 MB (`vendor/composer/autoload_static.php` y `autoload_classmap.php`). Solución (01/12/2026): en `publicar\explora-rd` se rehízo el autoload sin optimizar (`composer dump-autoload --no-dev --no-scripts` con `optimize-autoloader` en false), así esos dos archivos pesan 32 KB y 11 KB; se subieron a mano a `htdocs/vendor/composer/`. Desde entonces `preparar-infinityfree.ps1` ya crea el autoload sin optimizar y avisa si queda algún archivo de más de 1 MB. Para revisar el servidor: `public/diagnostico3-bd94a395.php` lista esa carpeta (borrar los diagnósticos del servidor al terminar). Si el FTP de InfinityFree no responde, usar el Gestor de archivos web.

**Vercel + Supabase (05/12/2026, para que sea más rápida):** https://explorard.vercel.app. Proyecto «explorard» (plan Hobby) que se publica solo con cada `git push` a `main`, usando el contenedor `Dockerfile.vercel` (FrankenPHP, PHP 8.4). Base de datos PostgreSQL en Supabase («explorad-db», us-east-1), conectada con la integración de Vercel (variables `POSTGRES_*` y `SUPABASE_*`). Al arrancar corre `php artisan explora:preparar` (migraciones con un «turno» de PostgreSQL, 20 destinos si está vacía, y crea una sola vez los cajones `explorard-publico` y `explorard-privado`). Las fotos, comprobantes, tasas y reporte van a Supabase Storage (`App\Support\Fotos`, discos `supabase` y `supabase_privado`, paquete `league/flysystem-aws-s3-v3`) solo si en Vercel están `SUPABASE_S3_KEY` y `SUPABASE_S3_SECRET`; si faltan, se guardan dentro del contenedor (se pierden al reiniciar). Las llaves las copia Ana directo de Supabase a Vercel, nunca por el chat. Las búsquedas usan `whereTexto` (sin acentos, sirve en MySQL, SQLite y PostgreSQL). Lección: Vercel solo lee variables nuevas al construir otra vez (Redeploy o un `git push`). Pruebas en `NubeTest`.

Pendiente (solo si lo pido): decidir si se borran `resources/views/welcome.blade.php` y `database/database.sqlite` (no se usan).

## Pruebas
- `php artisan test` debe pasar completo antes de dar algo por terminado (207 pruebas de Laravel y 8 de Python al 11/12/2026). Usa SQLite en memoria: no toca `explora_rd`.
- Al agregar una función, agregar sus pruebas en `tests/Feature/` y actualizar `PLAN_DE_PRUEBAS.md`.
