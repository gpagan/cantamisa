# CLAUDE.md — CantaMisa

> **CantaMisa.com — «Que cada acorde sea oración.»**
> Plataforma católica de cantos litúrgicos con letras, acordes y armonías **originales de sus autores**.
> Sucesora funcional de *Le Cantaré / Acorde de Fe*, reescrita desde cero con arquitectura limpia,
> diseño nuevo mobile‑first y una API REST lista para la futura app móvil.

Este archivo es la guía canónica para trabajar en el repositorio. **Léelo completo antes de escribir código.**
Todo el código, comentarios, mensajes y commits van **en español**.

> **Estado actual del repositorio:** este documento es el plan de arquitectura completo; **todavía no
> existe código** (sin `composer.json`, sin `app/`, sin `bin/cm`, sin migraciones, sin commits). Todo lo
> descrito en §1–§17 es el diseño objetivo, no infraestructura ya presente. Antes de asumir que un comando,
> archivo o carpeta existe, verifícalo (`ls`) — la primera tarea real suele ser andamiar la estructura de
> §2 y los cimientos de `app/Core/` descritos en §3.

---

## 0. Identidad y misión

### 0.1 Qué es CantaMisa
Un cantoral digital al servicio de la liturgia: músicos, coros, ministerios de música, catequistas,
sacerdotes y fieles encuentran el canto adecuado para cada momento de la Misa, con los acordes
**tal como el autor los compuso**, y pueden prepararlo, ensayarlo y tocarlo en vivo.

### 0.2 Los tres pilares (toda decisión de producto se evalúa contra ellos)
1. **Lo sagrado primero.** La música está al servicio del altar, no del espectáculo. Cada canto se
   clasifica por *momento litúrgico* y *tiempo litúrgico*; los cantos del Ordinario (Señor ten piedad,
   Gloria, Santo, Cordero) se marcan si respetan o no el texto litúrgico aprobado. Referencias:
   *Sacrosanctum Concilium* (cap. VI, nn. 112‑121), *Musicam Sacram* (1967), *Instrucción General del
   Misal Romano* (IGMR). La plataforma **educa** (guía litúrgica por momento) sin juzgar a nadie.
2. **Honrar al autor.** Cada canto muestra quién escribió la letra, la música, el arreglo y la traducción.
   Existe la **Versión Oficial del Autor** (acordes/armonía originales, verificada) separada de los
   arreglos de la comunidad. Los autores tienen perfil verificado, estadísticas y enlaces de apoyo
   (donación, discografía, plataformas oficiales). Se respeta la licencia de cada obra.
3. **Fácil de usar en el momento real.** Un músico con la guitarra en la mano, en un templo con poca
   señal y poca luz, debe llegar al canto en ≤ 3 toques y tocarlo sin que la pantalla se apague.

### 0.3 Eslogan y voz de marca
| Uso | Texto |
|---|---|
| **Eslogan principal** | **Que cada acorde sea oración.** |
| Secundario (tradición atribuida a San Agustín) | *Quien canta bien, ora dos veces.* |
| Home / hero | *Música sagrada al servicio del altar.* |
| Sección autores | *Del corazón del autor al corazón de la Misa.* |
| Llamado a donar | *Sostén esta obra: que la música de la Iglesia siga sonando.* |

**Tono:** cálido, reverente, sencillo, esperanzador. Tutea al usuario («tú»). Nada de lenguaje de
marketing agresivo, ni emojis en la interfaz (salvo ✝ ♪ en contextos puntuales). Saludos litúrgicos
opcionales en momentos clave («¡Bendiciones!», «Paz y bien»).

### 0.4 Glosario del dominio
| Término | Significado |
|---|---|
| **Canto / Obra** | La composición (título, autores, letra base). Tabla `cantos`. |
| **Versión** | Una forma concreta de tocar la obra: *oficial* (del autor) o *arreglo* (comunidad). Tabla `canto_versiones`. Guarda el ChordPro. |
| **Momento litúrgico** | Entrada, Acto penitencial, Gloria, Salmo, Aclamación, Ofertorio, Santo, Aclamación memorial, Cordero, Comunión, Acción de gracias, Salida… |
| **Tiempo litúrgico** | Adviento, Navidad, Tiempo Ordinario, Cuaresma, Triduo, Pascua, + solemnidades/fiestas marianas. |
| **Lista** | Unifica los antiguos *Cantorales* y *Misas Sugeridas*: un conjunto ordenado de versiones por momento. |
| **Ministerio** | Un coro/grupo de música parroquial con miembros y listas compartidas. |
| **Modo Escenario** | Vista de interpretación: pantalla completa, auto‑scroll, pantalla siempre encendida. |
| **Modo Asamblea** | Vista solo‑letra para los fieles (vía QR o proyector), sincronizada con el director. |

---

## 1. Stack y requisitos

| Elemento | Decisión |
|---|---|
| Backend | **PHP 8.2+ puro** (sin framework). `declare(strict_types=1);` en todos los archivos. Tipado de propiedades y retornos. |
| Autoload | Composer PSR‑4 (`CantaMisa\\` → `app/`). Composer **solo** para autoload y librerías puntuales. `vendor/` se versiona (ver §1.1). |
| Dependencias permitidas | `dompdf/dompdf` (PDF), `phpmailer/phpmailer` (SMTP), `endroid/qr-code` (QR). Dev: `phpunit/phpunit`, `phpstan/phpstan`. **No agregar otras sin justificarlo en el PR.** |
| Base de datos | MySQL 8.0+ / MariaDB 10.6+, InnoDB, `utf8mb4_unicode_ci`, PDO con prepared statements. |
| Frontend | **JavaScript vanilla** (ES modules, sin jQuery, sin frameworks, sin bundler obligatorio). |
| CSS | **Tailwind CSS v4** compilado con el **Standalone CLI** (binario, no requiere Node). Binario versionado en `bin/`. Prohibido cualquier CDN (ver §1.1). |
| Iconos | SVG inline propios en `resources/icons/` (set de línea 1.75px, estilo Lucide) vía helper `icon('nombre')`. |
| Tipografías | Autoalojadas en `public/assets/fonts/` (ver §4.3). Nunca Google Fonts. |
| Servidor | Apache (`.htaccess`) o Nginx. **Docroot = `public/`** (nunca la raíz del repo). |
| Zona horaria | `America/Tegucigalpa` por defecto; configurable por usuario (`usuarios.zona_horaria`). Guardar en BD en **UTC**. |
| PWA | Service Worker + manifest: uso **sin conexión** de cantos y listas guardadas. |

Comandos habituales:
```bash
# vendor/ ya viene en el repo; composer solo en desarrollo para actualizar dependencias
cp .env.example .env                  # configurar credenciales
php bin/cm migrate                    # ejecuta migraciones pendientes
php bin/cm seed                       # datos base (momentos, tiempos, países, acordes, admin)
./bin/tailwindcss -i resources/css/app.css -o public/assets/css/app.css --watch   # desarrollo
./bin/tailwindcss -i resources/css/app.css -o public/assets/css/app.css --minify  # producción
php -S localhost:8000 -t public       # servidor local
vendor/bin/phpunit && vendor/bin/phpstan analyse
```

### 1.1 REGLA INNEGOCIABLE: todo local, cero dependencias externas

> **CantaMisa no depende de ningún servidor de terceros para funcionar.** Todo el código, librerías,
> estilos, fuentes, iconos, imágenes, datos y herramientas viven **dentro del repositorio / del servidor**.
> Si Internet externo se cae, la plataforma sigue funcionando completa.

**Prohibido** (en vistas, JS, CSS, PHP y PDFs):
- CDNs de cualquier tipo: jsDelivr, unpkg, cdnjs, Cloudflare, `cdn.tailwindcss.com`, Bootstrap CDN, etc.
- Google Fonts, Adobe Fonts, Font Awesome kit, Gravatar, iconos remotos.
- Analítica o píxeles de terceros (Google Analytics, Meta Pixel, Hotjar). Las métricas son propias (tabla `busquedas`, contadores, `auditoria`).
- reCAPTCHA / hCaptcha → se usa honeypot + tiempo mínimo de envío + `api_rate_limits`.
- APIs externas en tiempo de ejecución para funciones del núcleo (calendario litúrgico, acordes, QR, PDF, búsqueda, traducciones).
- `<script src="http…">`, `<link href="http…">`, `@import url(http…)` o `fetch()` a dominios que no sean el propio.
- Instalar dependencias desde Internet en el servidor de producción.

**Cómo se cumple:**
| Tipo | Ubicación local | Nota |
|---|---|---|
| Librerías PHP | `vendor/` **versionado en el repositorio** (o incluido en el paquete de despliegue) junto con `composer.lock` | Producción nunca ejecuta `composer install` contra Internet |
| Binario Tailwind | `bin/tailwindcss` versionado (Linux x64 y el de desarrollo) + `bin/TAILWIND_VERSION` | El CSS final `public/assets/css/app.css` también se versiona |
| Librerías JS de terceros (si alguna vez hacen falta) | `public/assets/vendor/<nombre>-<versión>/` con su `LICENSE` | Registrar en `docs/dependencias.md`; preferir escribir código propio |
| Fuentes | `public/assets/fonts/` (WOFF2 de Montserrat, Source Sans 3, JetBrains Mono — licencia OFL incluida) | `@font-face` local con `font-display: swap` |
| Iconos | `resources/icons/*.svg` | Inline vía `icon()` |
| Calendario litúrgico | Cálculo propio en `app/Liturgy/` (o librería PHP copiada en `vendor/`), resultado en `calendario_liturgico` | Sin llamadas a APIs públicas |
| Diagramas de acordes | `resources/data/chords/*.json` | SVG generado en el navegador |
| QR y PDF | `endroid/qr-code` y `dompdf` en `vendor/` | Dompdf con `isRemoteEnabled = false`; imágenes y fuentes por ruta local |
| Imágenes (portadas, avatares, logos) | `storage/uploads/` servidas por `/media/{id}` | Portadas de YouTube/Spotify se **descargan y guardan** al registrar el enlace |
| Audio (pistas, guías, referencia) | `storage/uploads/audio/` | Reproductor HTML5 propio |

**Excepciones controladas** (no son dependencias de código, son servicios que por naturaleza viven fuera;
ninguna debe romper la página si falla):
1. **Pagos** (PayPal / Stripe): redirección y webhooks server‑to‑server, solo en el flujo de pago.
2. **Correo SMTP**: salida por la cola; si el SMTP falla, el correo queda en `email_cola` para reintento.
3. **Videos de YouTube/Spotify**: contenido del autor, **no** se cargan al abrir la página. Se muestra una
   fachada local (miniatura guardada en el servidor) y el iframe solo se inserta **cuando el usuario toca
   "Reproducir"**. Preferir siempre el audio subido al propio servidor.
4. **Fase 3** (push y login social de la app): se implementarán aislados detrás de interfaces y apagables por configuración.

Toda excepción nueva requiere aprobación explícita y quedar anotada aquí y en `docs/dependencias.md`.

**Verificación automática** (en CI y en `php bin/cm verificar:local`): buscar `https?://` en
`resources/views`, `public/assets/js`, `resources/css` y `app/`, y fallar si aparece un dominio que no sea
`APP_URL` o una excepción registrada. La `Content-Security-Policy` refuerza la regla con
`default-src 'self'` (ver §10).

---

## 2. Estructura de carpetas

```
cantamisa/
├── public/                     # ÚNICO directorio expuesto a la web
│   ├── index.php               # Front controller (web + API)
│   ├── .htaccess
│   ├── sw.js                   # Service Worker (PWA)
│   ├── manifest.webmanifest
│   └── assets/
│       ├── css/app.css         # generado por Tailwind (no editar a mano)
│       ├── js/                 # ES modules (ver §12.3)
│       ├── fonts/
│       └── img/brand/          # logo-cantamisa.svg/.png, isotipo, favicon, og-default.jpg
├── app/
│   ├── Core/                   # Kernel, Router, Request, Response, View, Database, Env, Session,
│   │                           # Csrf, Validator, Container, Middleware base, Exceptions
│   ├── Http/
│   │   ├── Controllers/Web/    # Devuelven HTML
│   │   ├── Controllers/Api/V1/ # Devuelven JSON
│   │   └── Middleware/         # Auth, ApiAuth, Role, Csrf, RateLimit, Cors, Maintenance, Locale
│   ├── Services/               # Lógica de negocio (compartida por Web y API)
│   ├── Repositories/           # Todo el SQL vive aquí
│   ├── Models/                 # Entidades/DTO simples (sin SQL)
│   ├── Music/                  # ChordPro parser, Transposer, ChordNormalizer, NashvilleConverter, KeyDetector
│   ├── Liturgy/                # CalendarioLiturgico, TiempoResolver, SugeridorDeCantos
│   ├── Support/                # helpers.php, Str, Slug, Uuid(ULID), Html(e), Paginator
│   └── Jobs/                   # Tareas de cola (emails, notificaciones, limpieza)
├── config/                     # app.php, database.php, mail.php, payments.php, roles.php, routes/
│   └── routes/web.php, api.php
├── resources/
│   ├── views/                  # Plantillas PHP (layouts/, components/, pages/, emails/, pdf/)
│   ├── css/app.css             # Entrada de Tailwind (@theme, @layer components)
│   ├── icons/
│   └── data/chords/            # Diccionario de digitaciones (guitarra, ukelele, piano) en JSON
├── database/
│   ├── migrations/             # 0001_crear_usuarios.php …
│   └── seeds/
├── storage/                    # FUERA del docroot: uploads/, cache/, logs/, pdf/
├── bin/cm                      # CLI (migrate, seed, queue:work, cache:clear, make:*)
├── tests/                      # Unit/, Feature/, fixtures/
├── docs/                       # openapi.yaml, decisiones (ADR), guía litúrgica editorial
├── .env.example
└── CLAUDE.md
```

Los archivos subidos se sirven **a través de PHP** (`/media/{id}`) o por un alias de solo lectura,
nunca ejecutando nada dentro de `storage/`. No dejar scripts sueltos en `public/`.

---

## 3. Arquitectura

### 3.1 Capas (MVC + Servicios)
```
Request → public/index.php → Kernel → Middleware → Router → Controller
                                                           ↓
                                                        Service  ← (reglas de negocio, transacciones)
                                                           ↓
                                                       Repository ← (SQL parametrizado)
                                                           ↓
                                                        Database (PDO)
Controller Web → View::render()  |  Controller Api → Response::json()
```
Reglas de oro:
- **Los controladores son delgados**: validan entrada, llaman a un Service, devuelven respuesta.
- **Web y API usan los mismos Services.** Nunca duplicar lógica entre `Web/` y `Api/V1/`.
- **El SQL solo vive en Repositories.** Ni en controladores ni en vistas.
- **Las vistas no consultan la BD** ni llaman servicios; reciben datos ya preparados.
- Inyección de dependencias con un `Container` mínimo (`app/Core/Container.php`), sin singletons globales
  salvo la conexión PDO que el contenedor administra.

### 3.2 Front controller y Kernel
`public/index.php` solo hace: cargar `vendor/autoload.php`, `Env::load()`, crear el `Kernel` y despacharlo.
El Kernel:
1. Configura errores según `APP_ENV` (en `production`: `display_errors=0`, log a `storage/logs/`).
2. Inicia sesión **solo para rutas web** (cookie `cantamisa_session`, `HttpOnly`, `Secure`, `SameSite=Lax`).
3. Aplica middleware global: `Maintenance` → `SecurityHeaders` → (web: `Csrf`, `Locale`) / (api: `Cors`, `RateLimit`, `ApiAuth`).
4. Resuelve la ruta y ejecuta el controlador; convierte excepciones a páginas de error o JSON de error.

### 3.3 Router
- Definición declarativa en `config/routes/web.php` y `config/routes/api.php`:
  ```php
  $r->get('/cantos/{slug}', [CantoController::class, 'show'])->name('canto.show');
  $r->group(['prefix' => '/mis-listas', 'middleware' => ['auth']], function ($r) { … });
  ```
- Placeholders con restricción: `{id:\d+}`, `{slug:[a-z0-9-]+}`, `{uuid:[0-9A-HJKMNP-TV-Z]{26}}`.
- Métodos HTTP reales (`GET/POST/PUT/PATCH/DELETE`); en formularios web se usa `_method` oculto.
- Rutas con nombre y helper `route('canto.show', ['slug' => …])`. **Nunca** construir URLs a mano.
- 404/405 manejados por el Router (HTML o JSON según el prefijo `/api`).

### 3.4 Configuración y entorno
- Secretos **solo** en `.env` (nunca en el código ni en Git). `Env::get('DB_NAME')`.
- `config/*.php` lee de `.env` y devuelve arrays; acceso con `config('app.name')`.
- **Un único nombre de BD** definido en `.env` (`DB_DATABASE=cantamisa`). Las migraciones **nunca**
  contienen `CREATE DATABASE` ni `USE`.
- Claves `.env` mínimas: `APP_NAME=CantaMisa`, `APP_URL`, `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `DB_*`,
  `MAIL_*`, `PAYPAL_*`, `STRIPE_*` (opcional), `API_TOKEN_TTL`, `API_REFRESH_TTL`, `CRON_TOKEN`.

### 3.5 Base de datos (`app/Core/Database.php`)
```php
$db->select($sql, $params): array
$db->first($sql, $params): ?array
$db->scalar($sql, $params): mixed
$db->execute($sql, $params): int          // filas afectadas
$db->insert($table, $data): int           // devuelve id
$db->transaction(fn() => …)               // commit/rollback automático
```
`PDO::ATTR_EMULATE_PREPARES = false`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`. **Prohibido interpolar variables en SQL.**
Para `ORDER BY`/columnas dinámicas usar listas blancas.

---

## 4. Sistema de diseño

### 4.1 Principios de diseño
- **Mobile‑first real**: se diseña para 360 px y se amplía. El 80 % del uso es un teléfono en el atril.
- **La letra y los acordes son la protagonista**: máximo contraste, tipografía grande, cero distracciones.
- **Reverencia visual**: mucho espacio en blanco, dorado como acento (nunca como fondo masivo), luz cálida.
- **Accesibilidad AA** mínima (contraste ≥ 4.5:1 en texto, objetivos táctiles ≥ 44 px, foco visible,
  navegación por teclado, `prefers-reduced-motion`, `lang="es"`).
- **Modo claro, modo oscuro y modo "templo"** (oscuro de muy bajo brillo con acordes dorados, para
  capillas y adoración nocturna).

### 4.2 Paleta (extraída del logo)
Definida en `resources/css/app.css` con `@theme`:
```css
@theme {
  --color-marino-50:  #EEF5FA;  --color-marino-100: #D5E6F2;  --color-marino-300: #6FA3C7;
  --color-marino-500: #0B5F8F;  --color-marino-600: #0A5078;  /* azul del logo (principal) */
  --color-marino-700: #073E5E;  --color-marino-900: #04263A;

  --color-oro-50:  #FDF7EA;  --color-oro-100: #FAEBC8;  --color-oro-300: #EFC06A;
  --color-oro-500: #D9921A;  /* dorado del logo (acento) */
  --color-oro-600: #C27F10;  --color-oro-700: #9A640C;

  --color-marfil:  #FBF6EC;  /* fondo cálido (la hostia del logo) */
  --color-carbon:  #22272B;  /* texto principal y ".COM" del logo */
  --color-piedra-50: #F7F8F9;   --color-piedra-100: #EDEFF1;  --color-piedra-200: #E5E7EB;
  --color-piedra-300: #D1D5DB;  --color-piedra-500: #6B7280;

  /* Colores litúrgicos (badges de tiempo litúrgico) */
  --color-lit-morado: #5B2A86;  --color-lit-blanco: #F5F1E6;  --color-lit-verde: #2F7D32;
  --color-lit-rojo:   #B3261E;  --color-lit-rosa:   #D77FA1;

  --font-display: "Montserrat", ui-sans-serif, system-ui, sans-serif;
  --font-sans:    "Source Sans 3", ui-sans-serif, system-ui, sans-serif;
  --font-letra:   "Source Sans 3", ui-sans-serif, sans-serif;
  --font-acorde:  "JetBrains Mono", ui-monospace, monospace;
}
```
Uso semántico (no usar hex sueltos en vistas):
| Rol | Claro | Oscuro |
|---|---|---|
| Fondo | `marfil` / blanco | `marino-900` / `#0E1418` |
| Texto | `carbon` | `#ECE7DC` |
| Primario (botones, enlaces) | `marino-600` | `marino-300` |
| Acento (acordes, destacados, "oficial") | `oro-600` | `oro-300` |
| Acordes en la letra | `oro-700` bold | `oro-300` bold |

El **color litúrgico del día** tiñe sutilmente una franja superior (4 px) y el badge del tiempo actual.

### 4.3 Tipografía
- **Montserrat** (700/800) para títulos y marca — coherente con el logotipo geométrico.
- **Source Sans 3** (400/600) para interfaz y letra de cantos — muy legible a distancia.
- **JetBrains Mono** (700) solo para acordes y cifrados.
- Escala de letra en el visor: 16 → 32 px ajustable por el usuario (A− / A+), persistida en `localStorage`.

### 4.4 Layout y navegación
- **Móvil**: barra superior compacta (isotipo + buscador expandible) y **barra inferior fija de 5 ítems**:
  `Inicio` · `Buscar` · `Misa de hoy` · `Mis listas` · `Perfil`.
- **Tablet/escritorio** (`lg:`): cabecera con logo completo, menú horizontal, buscador central,
  y en el visor de canto un **panel lateral** (acordes usados, herramientas, versiones).
- Contenedor máximo `max-w-6xl`; visor de canto `max-w-3xl` centrado.
- Footer con eslogan, enlaces institucionales, donar, redes y aviso de derechos.

### 4.5 Componentes (en `resources/views/components/`, clases en `@layer components`)
`btn` (primario/secundario/fantasma/peligro) · `card-canto` (título, autor con insignia verificada,
momento/tiempo, tono, badge *Oficial*) · `chip` (filtros) · `badge-liturgico` · `input`/`select`/`toggle` ·
`modal` y `sheet` inferior (móvil) · `toast` · `tabs` · `empty-state` (con ilustración y cita bíblica breve) ·
`skeleton` · `paginacion` · `avatar` · `autor-card` · `lista-item` (arrastrable) · `diagrama-acorde` (SVG) ·
`barra-herramientas-canto` · `reproductor` (YouTube/Spotify/audio).
Cada componente es un parcial PHP que recibe un array: `component('card-canto', ['canto' => $c])`.

### 4.6 Pantallas clave
1. **Inicio**: hero con eslogan y buscador grande; tarjeta **"Domingo que viene"** (celebración, color,
   lecturas referenciadas y cantos sugeridos por momento); "Tiempo litúrgico actual"; cantos recientes;
   autores destacados; listas públicas destacadas; bloque de donación.
2. **Buscar**: búsqueda instantánea (debounce 250 ms) por título, fragmento de letra, autor, tag;
   filtros en *chips*: momento, tiempo, tono, dificultad, idioma, "solo versión oficial", "con partitura",
   "con pista". Resultados agrupados y resaltados.
3. **Canto (visor)**: ver §6.2. Es la pantalla más importante: pulir al máximo.
4. **Misa de hoy / Calendario**: celebración del día y de los próximos domingos con sugerencias.
5. **Mis listas**: tarjetas por fecha; crear lista en 1 paso desde plantilla ("Misa dominical", "Hora Santa").
6. **Editor de lista**: momentos litúrgicos como secciones fijas, arrastrar y soltar, tono por canto.
7. **Autor**: foto, biografía, insignia verificada, obras, discografía, botón "Apoya a este autor".
8. **Editor de canto**: editor ChordPro con vista previa en vivo lado a lado (escritorio) o por pestañas (móvil).
9. **Panel de administración**: responsive, tablas con filtros, cola de revisión.

### 4.7 Reglas de implementación del diseño
- Solo clases de Tailwind y componentes de `@layer components`; nada de `style=""` salvo variables CSS dinámicas.
- Modo oscuro por clase `dark` en `<html>` (preferencia del usuario → sistema). Sin parpadeo: script inline mínimo en `<head>`.
- Animaciones cortas (150–250 ms) y desactivadas con `motion-reduce:`.
- Imágenes con `loading="lazy"`, `width/height` y formatos WebP/AVIF.

---

## 5. Roles y permisos

Definidos en `config/roles.php`. Jerárquicos por nivel + **permisos puntuales** (capabilities) para
roles no lineales como `autor` y `revisor`.

| Rol | Nivel | Alcance |
|---|---|---|
| `visitante` | 0 | Ver cantos publicados, buscar, calendario, listas públicas, modo asamblea. |
| `miembro` | 1 | + favoritos, "me gusta", comentarios, hasta **5 listas**, anotaciones personales, proponer cantos/arreglos, uso sin conexión de 20 cantos. |
| `pro` | 2 | + listas ilimitadas, PDF con plantillas, sin conexión ilimitado, Modo Director, crear **1 ministerio**. |
| `ministerio` (plan) | 2 | Plan de coro/parroquia: ministerios con miembros ilimitados, calendario de ensayos, listas compartidas. |
| `autor` | capacidad | Perfil de autor verificado: publica **Versiones Oficiales** de sus obras, ve estadísticas, gestiona licencias y enlaces de apoyo. |
| `revisor` | 3 | Revisión litúrgica y musical: aprueba/rechaza cantos y arreglos, marca fidelidad al texto litúrgico. |
| `editor` | 4 | + contenido editorial: listas sugeridas oficiales, guía litúrgica, autores, recursos, destacados. |
| `admin` | 5 | Todo: usuarios, roles, configuración, pagos, plantillas, mantenimiento. |

Aplicación **siempre por middleware** en la definición de rutas (`->middleware(['auth', 'role:revisor'])`)
o por `Gate::allows('canto.editar', $canto)` dentro del Service. **Nunca** chequeos inline de `$_SESSION`.
Las políticas de propiedad (quién edita qué) viven en `app/Services/Policies/`.

---

## 6. Módulos funcionales

> Leyenda: **[LC]** heredado de Le Cantaré (rediseñado) · **[NUEVO]** mejora basada en referencias del
> mercado (Canto Católico, CantoApp, OnSong, WorshipTools Charts, Planning Center, WorshipChordBook, SetMate).

### 6.1 Catálogo de cantos [LC]
- **Obra** (`cantos`) con múltiples **versiones** (`canto_versiones`): una puede ser `oficial` (del autor,
  verificada) y varias `arreglo` (comunidad). **[NUEVO]** selector de versión en el visor.
- **Créditos completos** **[NUEVO]**: `canto_creditos` con rol (`letra`, `musica`, `arreglo`, `traduccion`,
  `adaptacion`) → cada canto muestra "Letra y música: X · Arreglo: Y".
- Clasificación: momentos litúrgicos (N:M), tiempos litúrgicos (N:M), tags, idioma (español, latín,
  inglés, portugués…), dificultad, tono original, compás, BPM, capo sugerido.
- **Fidelidad litúrgica** **[NUEVO]**: para cantos del Ordinario, bandera `texto_liturgico`
  (`fiel` | `parafrasis` | `no_aplica`) asignada por un revisor, con nota explicativa.
- **Sección de patrimonio** **[NUEVO]**: gregoriano y polifonía en latín con traducción paralela.
- Estados de publicación: `borrador` → `en_revision` → `publicado` | `rechazado` | `archivado`
  (con motivo). Todo canto o arreglo de la comunidad pasa por revisión.
- Soft delete (`deleted_at`), historial de cambios por versión (`canto_version_historial`) **[NUEVO]**.

### 6.2 Visor de canto — pantalla estrella [LC + NUEVO]
Barra de herramientas (fija abajo en móvil, lateral en escritorio):
- **Transponer** ± semitono y selector de tono destino; **[NUEVO] capo**: indica traste y muestra las
  formas a tocar ("Suena en La · Capo 2 · Toca en Sol"); **[NUEVO] sugerencia de tono por registro de voz**
  (soprano/contralto/tenor/barítono).
- **Preferencia ♯/♭** automática según la tonalidad y conmutable.
- **[NUEVO] Notación**: acordes americanos (C D E), latinos (Do Re Mi) o **grados/Nashville** (1 4 5).
  El usuario elige su preferencia global. En Latinoamérica muchos músicos leen Do‑Re‑Mi: **soportarlo bien**.
- **[NUEVO] Simplificar acordes** (Cmaj7 → C, Dm9 → Dm) para principiantes.
- **[NUEVO] Diagramas de acordes** generados en **SVG** desde un diccionario JSON (guitarra, ukelele,
  piano; **modo zurdo**). Tocar un acorde en la letra abre su diagrama; panel "Acordes de este canto".
- Mostrar/ocultar acordes (reemplaza el antiguo campo duplicado "letra sin acordes").
- Tamaño de letra, columnas (1/2 en tablet horizontal), tema claro/oscuro/templo.
- **[NUEVO] Modo Escenario**: pantalla completa, **auto‑scroll** con velocidad ajustable (toque para pausar,
  deslizar para acelerar/frenar), velocidad calculada por BPM y duración, **Screen Wake Lock** para que la
  pantalla no se apague, navegación a la siguiente canción de la lista, soporte de **pedal Bluetooth**
  (teclas `PageDown/PageUp/Flechas`).
- **[NUEVO] Herramientas de ensayo**: metrónomo (Web Audio), afinador (micrófono), tap tempo, nota de
  referencia (diapasón) del tono actual.
- Medios: YouTube/Spotify **solo con fachada local** (miniatura guardada en el servidor; el iframe se inserta
  al tocar "Reproducir", ver §1.1), **[NUEVO] audio de referencia, pista sin
  voz (karaoke) y guías por voz (SATB)** subidas por el autor.
- Partitura PDF (visor integrado) [LC].
- **[NUEVO] Anotaciones personales** por versión (notas de rasgueo, dinámica, "entra el coro aquí"),
  privadas o compartidas con el ministerio.
- Acciones: favorito, me gusta, agregar a lista (sheet con listas recientes), compartir (enlace, WhatsApp,
  QR), PDF, imprimir (CSS de impresión limpio), reportar error, **reclamar autoría**.
- Presentación / proyección por estrofas [LC] con **[NUEVO] Modo Asamblea** (ver §6.6).
- Bloque "Sobre este canto": créditos, licencia, momento/tiempo, cita bíblica de inspiración, comentarios moderados.

### 6.3 Autores y derechos [LC + NUEVO]
- Página pública de autor [LC] con **[NUEVO] verificación**: el autor solicita el perfil
  (formulario + evidencia), un admin lo aprueba y se vincula `autores.usuario_id`.
- **Panel del autor** **[NUEVO]**: sus obras, visitas, veces agregado a listas, países, versiones de la
  comunidad sobre sus obras (puede **aprobar, pedir cambios o solicitar retiro**).
- **Licencia por versión** **[NUEVO]**: `todos_derechos_con_permiso`, `uso_liturgico_libre`,
  `cc_by_nc_nd`, `cc_by_sa`, `dominio_publico`. Se muestra en el visor y en el PDF.
- **Apoya al autor** **[NUEVO]**: enlaces a donación del autor, tienda, Spotify/YouTube oficiales; métrica de clics.
- **Reclamos de derechos** **[NUEVO]**: formulario público `/derechos/reclamo`; al recibirlo la versión se
  oculta preventivamente si el reclamante es autor verificado; flujo de resolución en admin.
- Regla: **no publicar letras o acordes sin permiso del titular** salvo dominio público o licencia libre.
  El editor debe registrar el origen del permiso (`permiso_origen`, `permiso_fecha`).

### 6.4 Liturgia [LC + NUEVO]
- **Calendario litúrgico** **[NUEVO: automático]**: se calcula el año litúrgico (Pascua por algoritmo,
  Adviento, Tiempo Ordinario, precedencias). Opción recomendada: generar con la librería PHP
  *LiturgicalCalendarAPI* **copiada en `vendor/`** o cálculo propio en `app/Liturgy/` (nunca consultar una API
  pública), y **guardar** en
  `calendario_liturgico` por año y país/conferencia episcopal. El admin puede sobrescribir días (fiestas
  patronales y nacionales, p. ej. Nuestra Señora de Suyapa, 3 de febrero en Honduras).
- **Ciclos**: dominical A/B/C y ferial I/II calculados.
- **Lecturas**: se guardan **solo las referencias bíblicas** (p. ej. `Is 9,1‑6`) y el tema del día; el texto
  del Leccionario tiene derechos de las conferencias episcopales → enlazar a fuentes oficiales, no copiar.
- **Sugeridor de cantos** **[NUEVO]**: para una fecha propone cantos por momento cruzando tiempo litúrgico,
  tags temáticos de las lecturas, popularidad y listas oficiales del editor.
- **Guía litúrgica por momento** **[NUEVO]**: texto breve editorial (qué función cumple el canto de
  Entrada, por qué el Salmo es responsorial, etc.) con citas del Magisterio.

### 6.5 Listas (unifica Cantorales + Misas Sugeridas) [LC]
- Tipos: `personal`, `ministerio`, `sugerida` (oficial del editor, reemplaza "Misas Sugeridas").
- Plantillas **[NUEVO]**: Misa dominical, Misa ferial, Hora Santa/Adoración, Bautizo, Primera Comunión,
  Confirmación, Matrimonio, Exequias, Retiro, Rosario cantado. Cada una trae sus momentos en orden.
- Por ítem: versión elegida, momento, **tono y capo propios**, notas, persona que lo canta **[NUEVO]**.
- Arrastrar y soltar (táctil y teclado, implementación propia con Pointer Events), duplicar lista,
  "usar esta lista como base", fecha y lugar de la celebración.
- Visibilidad: privada, por enlace, pública. Enlace corto + **código de 6 caracteres** + **QR** [LC].
- Vistas públicas con y sin acordes [LC]; PDF de la lista con índice, colores de marca y referencias de
  lecturas [LC]; **[NUEVO] exportar ChordPro/ZIP y a calendario (.ics)**.

### 6.6 Ministerios, ensayo y Modo Director [NUEVO]
- **Ministerio** (coro): nombre, parroquia, diócesis, país, logo; miembros con rol interno
  (`director`, `musico`, `voz`, `invitado`) e instrumento. Invitación por enlace o correo.
- **Agenda**: celebraciones y ensayos con lista asociada, confirmación de asistencia, recordatorios.
- **Modo Director (sincronización en vivo)**: el director abre la lista en vivo; los músicos conectados
  siguen automáticamente el canto y la sección actual. Transporte compatible con hosting compartido:
  **polling ligero cada 2 s con `ETag`/304** sobre `sesiones_vivo`; SSE opcional si el servidor lo permite.
- **Modo Asamblea**: pantalla solo‑letra, tipografía muy grande, alto contraste, sin acordes; los fieles
  entran escaneando un QR proyectado o impreso en la hoja parroquial. Sirve también para proyector (vista
  `/vivo/{codigo}/proyector` con fondo oscuro y estrofa actual).
- Notificaciones **[NUEVO]** (in‑app y correo; push web en fase 3): cambios en una lista, nueva
  celebración asignada, comentario aprobado, canto aprobado/rechazado.

### 6.7 Usuarios y cuenta [LC]
Registro con **verificación de correo** **[NUEVO]**, login, recuperación de contraseña (token de un solo uso,
hash en BD, 60 min), perfil público opcional, avatar, país, parroquia, instrumento(s) **[NUEVO]**,
preferencias (notación, tema, tamaño, zurdo, instrumento de diagramas), privacidad, eliminar cuenta y
exportar mis datos **[NUEVO]**. Login social Google/Apple en fase 3 (necesario para la app).

### 6.8 Planes, pagos y donaciones [LC]
- Planes: Gratis, Pro (anual) y Ministerio (anual). Precios en `configuraciones`, no en constantes.
- Pasarelas detrás de una interfaz `PaymentGateway` (`PayPalGateway` con webhooks verificados; Stripe opcional).
  Cada evento se guarda en `pagos` con payload crudo e idempotencia por `proveedor_evento_id`.
- `suscripciones` con fecha de inicio, vencimiento, estado y renovación; job diario que degrada al vencer.
- **Donaciones** a la plataforma (`/donar`) y enlaces de apoyo directo a autores.

### 6.9 Contenido y comunidad [LC]
Comentarios moderados, recursos descargables, patrocinadores (con seguimiento de clics),
**[NUEVO] blog/formación** ("Escuela de música litúrgica": artículos y tutoriales), **[NUEVO] solicitudes de
cantos** con votos de la comunidad, **[NUEVO] reportes de error** en acordes o letra.

### 6.10 Administración [LC]
Dashboard (métricas, actividad, cola de revisión, reclamos pendientes), usuarios (rol, estado, sesiones,
cierre remoto), cantos y versiones, revisión, autores y verificaciones, catálogos (momentos, tiempos, tags,
países), calendario litúrgico (sobrescrituras), listas sugeridas, recursos, patrocinadores, planes y pagos,
plantillas de correo y de PDF, configuración (marca, logos, colores, mantenimiento), **auditoría** de acciones.

### 6.11 PDF, QR, correo [LC]
- PDF con Dompdf: canto y lista, con/sin acordes, transposición aplicada, plantillas configurables
  (tamaño carta/A4/media carta, 1‑2 columnas, márgenes, fuentes), pie con créditos y licencia, QR al canto.
  **Cachear** PDFs en `storage/pdf/` por hash de (versión + opciones).
- QR con Endroid (logo centrado, corrección alta).
- Correo con PHPMailer + **cola en BD** procesada por `php bin/cm queue:work` vía cron cada minuto
  (con `CRON_TOKEN` aleatorio si se invoca por HTTP). Plantillas en BD con `{{variables}}`.

### 6.12 Modo mantenimiento y errores [LC]
Bandera en `configuraciones`; admin/editor pasan; `/login` siempre accesible; la API responde `503` con JSON.
Páginas 403/404/419 (CSRF)/429/500/503 con el diseño de la marca y un versículo breve.

---

## 7. Formato de canto y motor musical

### 7.1 Formato canónico: ChordPro
Cada versión guarda su contenido en **ChordPro** (`canto_versiones.contenido_chordpro`), el estándar que
usan OnSong, WorshipTools y otras apps → importación/exportación directa.
```
{title: Pescador de hombres}
{key: D}
{capo: 0}
{tempo: 72}
{start_of_verse: Estrofa 1}
[D]Tú has venido a la [Em]orilla,
no has bus[A]cado ni a sabios ni a [D]ricos…
{end_of_verse}
{start_of_chorus}
[D]Señor, me has mirado a los [G]ojos…
{end_of_chorus}
{comment: Repetir estribillo al final}
```
Secciones soportadas: `verse`, `chorus`, `bridge`, `intro`, `outro`, `instrumental`, `tab`, `grid`,
comentarios y directivas personalizadas `{x_cm_momento: …}`.
El **texto sin acordes se deriva automáticamente** (y se indexa en `letra_indexada` para búsqueda FULLTEXT).
Importar también formato "acordes encima de la letra" (detección automática y conversión a ChordPro).

### 7.2 Motor en dos lenguajes, un solo comportamiento
- `app/Music/` (PHP): parseo, transposición, normalización, Nashville, para **PDF y API**.
- `public/assets/js/music/` (JS): lo mismo para el **visor** (transposición instantánea sin recargar).
- **Paridad obligatoria**: ambos se prueban contra los mismos fixtures `tests/fixtures/acordes.json`
  (entrada → salida esperada). Cualquier cambio en uno exige el mismo cambio en el otro y en los fixtures.
- Gramática de acordes: raíz (`A–G` o `Do Re Mi Fa Sol La Si`) + alteración (`#`, `b`, `♯`, `♭`) +
  calidad (`m`, `min`, `-`, `maj`, `M`, `dim`, `°`, `aug`, `+`, `sus2`, `sus4`) + extensiones
  (`6 7 9 11 13`, `add9`, `b5 #5 b9 #9 #11 b13`) + bajo (`/X`). Normalizar a una forma canónica para
  buscar diagramas (p. ej. `Bm-9`, `Bminb9`, `Bmb9` → `Bmb9`).
- Transposición con ortografía correcta según la tonalidad destino (en `F` se escribe `Bb`, no `A#`).

### 7.3 Diagramas de acordes
`resources/data/chords/guitarra.json`, `ukelele.json`, `piano.json`: por acorde canónico, lista de
digitaciones (`trastes`, `dedos`, `cejilla`, `traste_base`). El componente JS dibuja SVG accesible
(`<title>` con el nombre). Ya no se usan imágenes por acorde (se elimina el problema de imágenes faltantes).

---

## 8. API REST v1 (para la futura app)

### 8.1 Convenciones
- Base: `/api/v1`. JSON UTF‑8. Nombres de campos en `snake_case`. Fechas ISO‑8601 UTC.
- Identificadores públicos: `id` = **ULID** (26 chars). Nunca exponer IDs autoincrementales.
- Sobre de respuesta:
  ```json
  { "data": { … }, "meta": { "page": 1, "per_page": 20, "total": 134, "next_cursor": null } }
  ```
  Error:
  ```json
  { "error": { "code": "VALIDATION_ERROR", "message": "Revisa los campos marcados.",
               "fields": { "titulo": ["Es obligatorio."] } } }
  ```
  Códigos: `400 BAD_REQUEST`, `401 UNAUTHENTICATED`, `403 FORBIDDEN`, `404 NOT_FOUND`, `409 CONFLICT`,
  `422 VALIDATION_ERROR`, `429 RATE_LIMITED`, `500 SERVER_ERROR`, `503 MAINTENANCE`.
- Paginación: `?page=&per_page=` (máx 100) en listados; cursor en feeds.
- Filtros: `?momento=entrada&tiempo=adviento&tono=D&oficial=1&q=pescador&sort=-popularidad`.
- `?include=creditos,medios,versiones` para expandir relaciones.
- Caché: `ETag` + `Cache-Control` en recursos públicos; `If-None-Match` → `304`.
- **Sincronización offline** para la app: `GET /api/v1/sync?since=<timestamp>` devuelve cambios
  (creados/actualizados/eliminados) de favoritos, listas y versiones guardadas.
- Especificación viva en `docs/openapi.yaml` — **actualizarla en el mismo PR que cambia un endpoint**.

### 8.2 Autenticación
- **Bearer tokens opacos**: `access_token` (60 min) + `refresh_token` (30 días, rotativo, un solo uso).
  Se guardan **hasheados (SHA‑256)** en `api_tokens` con nombre de dispositivo, `ultimo_uso`, `revocado_at`.
- Endpoints web usan sesión + CSRF; endpoints API usan token y **no** sesión (stateless).
- Rate limit por token/IP (`api_rate_limits`, ventana deslizante): 60 req/min anónimo, 300 req/min autenticado,
  5 intentos/min en login.
- CORS: lista blanca en `.env` (`API_CORS_ORIGINS`).

### 8.3 Endpoints
| Método | Ruta | Auth | Descripción |
|---|---|---|---|
| POST | `/auth/registro` · `/auth/login` · `/auth/refresh` · `/auth/logout` | — / token | Sesión de la app |
| POST | `/auth/recuperar` · `/auth/restablecer` · `/auth/verificar-correo` | — | Cuenta |
| GET | `/yo` · PATCH `/yo` · PATCH `/yo/preferencias` · DELETE `/yo` | token | Perfil propio |
| GET | `/cantos` · `/cantos/{id}` | — | Catálogo y detalle (con versiones) |
| GET | `/cantos/{id}/versiones/{vid}` | — | Versión con ChordPro; `?transponer=+2&notacion=latina` |
| POST/PATCH/DELETE | `/cantos` · `/cantos/{id}` · `/cantos/{id}/versiones` | token + rol | Proponer / editar |
| POST/DELETE | `/cantos/{id}/favorito` · `/cantos/{id}/me-gusta` | token | Reacciones |
| GET/POST | `/cantos/{id}/comentarios` | —/token | Comentarios |
| GET/PUT | `/versiones/{vid}/anotacion` | token | Anotación personal |
| GET | `/buscar?q=` · `/buscar/sugerencias?q=` | — | Búsqueda y autocompletado |
| GET | `/autores` · `/autores/{slug}` · `/autores/{slug}/cantos` | — | Autores |
| GET | `/catalogos/momentos` · `/catalogos/tiempos` · `/catalogos/tags` · `/paises` | — | Catálogos |
| GET | `/liturgia/hoy` · `/liturgia/{fecha}` · `/liturgia/proximos-domingos` | — | Calendario y referencias |
| GET | `/liturgia/{fecha}/sugerencias` | — | Cantos sugeridos por momento |
| GET/POST | `/listas` · GET/PATCH/DELETE `/listas/{id}` | token | Listas del usuario |
| POST/PATCH/DELETE | `/listas/{id}/items` · `/listas/{id}/items/{itemId}` · PUT `/listas/{id}/orden` | token | Ítems |
| GET | `/listas/publicas` · `/listas/codigo/{codigo}` | — | Listas compartidas |
| GET/POST | `/ministerios` · `/ministerios/{id}/miembros` · `/ministerios/{id}/eventos` | token | Ministerios |
| POST/GET/PATCH | `/vivo` · `/vivo/{codigo}` · `/vivo/{codigo}/estado` | token/— | Modo Director / Asamblea |
| GET | `/acordes/{instrumento}/{nombre}` | — | Digitaciones |
| GET | `/sync?since=` | token | Sincronización offline |
| GET | `/notificaciones` · POST `/notificaciones/{id}/leida` · POST `/dispositivos` | token | Notificaciones y push |

---

## 9. Base de datos

**Motor:** InnoDB · **Charset:** `utf8mb4_unicode_ci` · **Convenciones:** tablas en plural `snake_case`,
PK `id BIGINT UNSIGNED AUTO_INCREMENT`, identificador público `ulid CHAR(26) UNIQUE`, FKs
`fk_<tabla>_<columna>`, `created_at`/`updated_at` (`DATETIME` UTC), `deleted_at` para soft delete,
booleanos `TINYINT(1)` con prefijo `es_`/`tiene_`, estados como `ENUM` o tabla catálogo.

### 9.1 Identidad y acceso
| Tabla | Columnas principales |
|---|---|
| `usuarios` | `ulid`, `nombre`, `apellido`, `username` UNIQUE, `email` UNIQUE, `email_verificado_at`, `password` (Argon2id/bcrypt), `rol` ENUM(visitante…admin), `plan` ENUM(gratis,pro,ministerio), `pais_id` FK, `parroquia`, `diocesis`, `zona_horaria`, `avatar`, `bio`, `es_perfil_publico`, `preferencias` JSON (notación, tema, tamaño, zurdo, instrumento), `intentos_fallidos`, `bloqueado_hasta`, `ultimo_login_at`, timestamps, `deleted_at` |
| `usuario_instrumentos` | `usuario_id`, `instrumento` ENUM(guitarra,piano,teclado,bajo,ukelele,violin,flauta,bateria,voz,otro) |
| `password_resets` | `email`, `token_hash`, `expira_at`, `usado_at` |
| `verificaciones_email` | `usuario_id`, `token_hash`, `expira_at` |
| `sesiones_activas` | `usuario_id`, `session_id_hash`, `ip`, `user_agent`, `ultima_actividad` |
| `api_tokens` | `usuario_id`, `tipo` ENUM(access,refresh), `token_hash` UNIQUE, `dispositivo`, `expira_at`, `ultimo_uso_at`, `revocado_at` |
| `api_rate_limits` | `clave`, `ventana_inicio`, `conteo` |
| `login_logs` | `usuario_id`, `email`, `exito`, `motivo`, `ip`, `user_agent`, `created_at` |
| `auditoria` | `usuario_id`, `accion`, `entidad`, `entidad_id`, `antes` JSON, `despues` JSON, `ip`, `created_at` |

### 9.2 Catálogo musical
| Tabla | Columnas principales |
|---|---|
| `autores` | `ulid`, `nombre`, `slug` UNIQUE, `usuario_id` NULL FK (perfil verificado), `es_verificado`, `bio`, `foto`, `pais_id`, `sitio_web`, `enlace_donacion`, `enlaces` JSON (spotify, youtube, instagram, tienda), `es_publico`, timestamps, `deleted_at` |
| `cantos` | `ulid`, `titulo`, `slug` UNIQUE, `titulo_alternativo`, `primera_linea`, `idioma`, `texto_liturgico` ENUM(fiel,parafrasis,no_aplica), `nota_liturgica`, `cita_biblica`, `estado` ENUM(borrador,en_revision,publicado,rechazado,archivado), `motivo_estado`, `version_principal_id` FK, `total_vistas`, `total_favoritos`, `total_me_gusta`, `total_en_listas`, `creado_por`, `actualizado_por`, `publicado_at`, timestamps, `deleted_at` · FULLTEXT(`titulo`, `primera_linea`) |
| `canto_creditos` | `canto_id`, `autor_id`, `rol` ENUM(letra,musica,arreglo,traduccion,adaptacion), `orden` · UNIQUE(canto, autor, rol) |
| `canto_versiones` | `ulid`, `canto_id`, `tipo` ENUM(oficial,arreglo), `nombre` ("Versión coral", "Para principiantes"), `contenido_chordpro` MEDIUMTEXT, `letra_indexada` MEDIUMTEXT (FULLTEXT), `tono`, `capo`, `bpm`, `compas`, `dificultad` ENUM(facil,intermedio,avanzado), `licencia` ENUM(…§6.3), `permiso_origen`, `permiso_fecha`, `estado`, `es_verificada`, `creado_por`, `revisado_por`, `revisado_at`, timestamps, `deleted_at` |
| `canto_version_historial` | `version_id`, `contenido_chordpro`, `cambio_descripcion`, `usuario_id`, `created_at` |
| `canto_medios` | `canto_id`, `version_id` NULL, `tipo` ENUM(youtube,spotify,audio_referencia,pista,guia_voz,partitura_pdf,imagen_portada), `url` o `archivo_id`, `voz` ENUM(soprano,contralto,tenor,bajo) NULL, `portada_url`, `orden` |
| `archivos` | `ulid`, `ruta` (en storage), `mime`, `bytes`, `sha256`, `subido_por`, `created_at` |
| `momentos_liturgicos` | `nombre`, `slug`, `orden`, `descripcion_guia` (guía litúrgica), `es_ordinario` |
| `canto_momentos` | `canto_id`, `momento_id` · UNIQUE |
| `tiempos_liturgicos` | `nombre`, `slug`, `color` ENUM(morado,blanco,verde,rojo,rosa), `orden` (+ categorías: Mariano, Eucarístico, Espíritu Santo, Santos, Difuntos) |
| `canto_tiempos` | `canto_id`, `tiempo_id` · UNIQUE |
| `tags` / `canto_tags` | Temas: misericordia, envío, fe, Eucaristía, María, vocación, unidad… |
| `acordes` | `nombre_canonico` UNIQUE, `alias` JSON, `tipo`; digitaciones en `resources/data/chords/*.json` |

### 9.3 Comunidad
`favoritos` (usuario, canto — UNIQUE) · `me_gusta` (usuario, canto — UNIQUE) · `comentarios` (canto, usuario,
texto, `estado` ENUM(pendiente,aprobado,rechazado), `deleted_at`) · `anotaciones` (usuario, version, contenido,
`compartida_con_ministerio_id` NULL — UNIQUE usuario+version) · `reportes` (tipo ENUM(error_letra,
error_acordes,derechos,contenido_inapropiado), entidad, entidad_id, descripcion, reportado_por, email_contacto,
estado, resuelto_por, resolucion) · `solicitudes_cantos` (+ `solicitud_votos`) · `verificaciones_autor`
(usuario, autor, evidencia, estado).

### 9.4 Listas, ministerios y vivo
| Tabla | Columnas principales |
|---|---|
| `listas` | `ulid`, `usuario_id`, `ministerio_id` NULL, `tipo` ENUM(personal,ministerio,sugerida), `plantilla` (misa_dominical, hora_santa…), `titulo`, `descripcion`, `fecha_celebracion`, `hora`, `lugar`, `celebracion_liturgica_id` NULL, `visibilidad` ENUM(privada,enlace,publica), `codigo_corto` CHAR(6) UNIQUE, timestamps, `deleted_at` |
| `lista_items` | `lista_id`, `version_id`, `momento_id` NULL, `orden`, `tono`, `capo`, `notas`, `interprete` · índice (lista, orden) |
| `ministerios` | `ulid`, `nombre`, `slug`, `parroquia`, `diocesis`, `pais_id`, `logo`, `creado_por`, timestamps |
| `ministerio_miembros` | `ministerio_id`, `usuario_id`, `rol` ENUM(director,musico,voz,invitado), `instrumento`, `estado` ENUM(invitado,activo) · UNIQUE |
| `ministerio_invitaciones` | `ministerio_id`, `email`, `token_hash`, `expira_at` |
| `eventos` | `ministerio_id`, `tipo` ENUM(celebracion,ensayo), `titulo`, `inicio_at`, `fin_at`, `lugar`, `lista_id` NULL |
| `evento_asistencias` | `evento_id`, `usuario_id`, `respuesta` ENUM(si,no,tal_vez) |
| `sesiones_vivo` | `codigo` UNIQUE, `lista_id`, `director_id`, `item_actual_id`, `seccion_actual`, `version_estado` INT (para ETag), `activa`, `expira_at` |

### 9.5 Liturgia
`calendario_liturgico` (`fecha`, `pais_id` NULL, `celebracion`, `rango` ENUM(solemnidad,fiesta,memoria,
memoria_libre,feria,domingo), `tiempo_id`, `color`, `ciclo_dominical` ENUM(A,B,C), `ciclo_ferial` ENUM(I,II),
`semana`, `es_sobrescrito` — UNIQUE(fecha, pais_id)) · `lecturas_referencias` (`fecha`, `pais_id` NULL, `tipo`
ENUM(primera,salmo,segunda,aclamacion,evangelio), `cita`, `resumen`, `tags` JSON) · `guia_liturgica` (contenido editorial).

### 9.6 Plataforma
`configuraciones` (clave/valor tipado) · `planes` · `suscripciones` · `pagos` (`proveedor`, `proveedor_evento_id`
UNIQUE, monto, moneda, estado, payload JSON) · `donaciones` · `patrocinadores` (+ `patrocinador_clics`) ·
`recursos` · `articulos` (blog/formación) · `email_plantillas` · `email_cola` · `notificaciones` ·
`dispositivos` (tokens push) · `busquedas` (analítica anónima: término, resultados, fecha) · `migraciones`.

### 9.7 Relaciones principales
```
paises ─< usuarios ─┬─< listas ─< lista_items >─ canto_versiones >─ cantos
                    ├─< favoritos / me_gusta / comentarios >─ cantos
                    ├─< anotaciones >─ canto_versiones
                    ├─< ministerio_miembros >─ ministerios ─< eventos, listas
                    ├─< api_tokens, sesiones_activas, login_logs, auditoria
                    └─○ autores (usuario_id opcional = autor verificado)
autores ─< canto_creditos >─ cantos ─┬─< canto_versiones ─< canto_version_historial
                                     ├─< canto_medios >─ archivos
                                     ├─< canto_momentos >─ momentos_liturgicos
                                     ├─< canto_tiempos >─ tiempos_liturgicos
                                     └─< canto_tags >─ tags
calendario_liturgico >─ tiempos_liturgicos     lecturas_referencias (por fecha)
```

---

## 10. Seguridad (obligatorio, sin excepciones)

- **CSRF en TODO POST/PUT/PATCH/DELETE web** (middleware global, no opt‑in). Token por sesión en
  `<meta name="csrf-token">` y enviado como `X-CSRF-Token` en `fetch`.
- **Escapar toda salida** con `e($valor)`. El ChordPro se renderiza desde el parser (nunca `echo` de HTML
  del usuario). Las biografías/artículos con formato pasan por un sanitizador de lista blanca.
- Contraseñas con `password_hash(PASSWORD_ARGON2ID)` (fallback bcrypt 12). Mínimo 10 caracteres.
- Anti fuerza bruta: 5 intentos → bloqueo progresivo; registrar en `login_logs`.
- Regenerar `session_id` al iniciar sesión y al cambiar rol.
- Tokens (reset, verificación, API, invitaciones) **siempre aleatorios** (`random_bytes(32)`) y guardados
  **hasheados**. Nada derivado de fechas.
- Subidas: validar MIME real (`finfo`), extensión y tamaño; renombrar a ULID; guardar en `storage/`;
  imágenes re‑codificadas con GD para eliminar payloads/EXIF.
- Cabeceras: `Content-Security-Policy` con `default-src 'self'`, `script-src 'self'` (+ hash del script de
  tema), `style-src 'self'`, `font-src 'self'`, `img-src 'self' data:`, `connect-src 'self'`, `frame-src` solo
  YouTube/Spotify (excepción §1.1), `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` (micrófono solo
  para el afinador), HSTS en producción.
- Webhooks de pago verificados server‑to‑server y con idempotencia.
- **Ningún script de diagnóstico, instalación o prueba en `public/`.** Todo eso va en `bin/cm`.
- Datos personales: cumplir buenas prácticas de privacidad (exportar/eliminar cuenta, mínimo de datos,
  política de privacidad y términos visibles).

---

## 11. Rendimiento, PWA y SEO

- **Service Worker** (`public/sw.js`): *cache‑first* para assets versionados, *stale‑while‑revalidate* para
  cantos vistos, guardado explícito "Disponible sin conexión" para listas y favoritos (IndexedDB).
  Página offline con la marca. **Esto es crítico en templos rurales sin señal.**
- Manifest: nombre "CantaMisa", `theme_color #0A5078`, `background_color #FBF6EC`, iconos maskable del isotipo
  (cáliz + guitarra), `display: standalone`, accesos directos ("Misa de hoy", "Mis listas", "Buscar").
- Objetivos: LCP < 2 s en 4G, JS inicial < 60 KB gzip, CSS < 40 KB. Carga diferida de embeds (fachada con
  miniatura; el iframe solo al tocar).
- Caché de consultas pesadas (home, calendario, catálogos) en `storage/cache/` con invalidación por evento.
- Índices: FULLTEXT en títulos y letra; compuestos en `(estado, publicado_at)`, `(canto_id, tipo)`, `(lista_id, orden)`.
- **SEO**: URLs limpias en español (`/cantos/pescador-de-hombres`, `/autores/cesareo-gabarain`,
  `/liturgia/2026-12-25`), `<title>` y meta description por página, Open Graph + Twitter Card con imagen
  absoluta (vista previa de WhatsApp), `sitemap.xml` dinámico, `robots.txt`, datos estructurados
  **schema.org** (`MusicComposition`, `Person`, `ItemList`, `Event`), canonical, breadcrumbs.

---

## 12. Convenciones de código

### 12.1 PHP
- PSR‑12, `strict_types`, clases `final` por defecto, tipado completo, sin variables globales.
- Nombres de dominio **en español** (`CantoService`, `ListaRepository`, `transponer()`), sufijos técnicos
  en inglés aceptados (`Controller`, `Service`, `Repository`, `Middleware`).
- Validación con `app/Core/Validator.php` (reglas: `required|string|max:200|in:…|email|ulid`).
- Errores de negocio con excepciones propias (`NoEncontradoException`, `NoAutorizadoException`,
  `ValidacionException`) que el Kernel traduce a HTML/JSON.
- Sin `error_log("DEBUG …")` en el código comprometido; usar `Log::debug()` que respeta `APP_DEBUG`.

### 12.2 Vistas
- Plantillas PHP con layouts (`resources/views/layouts/app.php`, `auth.php`, `escenario.php`, `pdf.php`, `email.php`).
- `View::render('pages/cantos/show', [...])`; secciones con `$this->section('titulo')`.
- Solo lógica de presentación; siempre `e()` al imprimir.

### 12.3 JavaScript
- ES modules en `public/assets/js/`: `app.js` (arranque), `core/` (`http.js` con CSRF y manejo de errores,
  `dom.js`, `store.js` para `localStorage` con try/catch, `toast.js`), `music/` (`chordpro.js`, `transpose.js`,
  `notation.js`, `diagram.js`), `features/` (`viewer.js`, `stage-mode.js`, `autoscroll.js`, `metronome.js`,
  `tuner.js`, `list-editor.js`, `live-sync.js`, `search.js`, `offline.js`).
- Mejora progresiva: toda página funciona sin JS en lo esencial (leer un canto, buscar con submit).
- Inicialización por atributos: `<div data-module="viewer" data-version="01J…">`.
- Nada de `innerHTML` con datos del usuario; usar `textContent` o plantillas `<template>`.
- Preferencias del visor en `localStorage` (con respaldo en BD si el usuario inició sesión).

### 12.4 Git
Commits en español, imperativo y con prefijo: `feat:`, `fix:`, `refactor:`, `docs:`, `test:`, `chore:`.
Ramas `feat/<tema>`. Un PR = una unidad funcional + migración + tests + OpenAPI si aplica.

---

## 13. Migraciones y datos

- Migraciones numeradas en PHP (`database/migrations/0007_crear_listas.php`) con métodos `arriba()` y `abajo()`,
  ejecutadas por `php bin/cm migrate` y registradas en la tabla `migraciones`. **Nunca editar una migración ya
  ejecutada en producción**: crear una nueva.
- Seeds: momentos litúrgicos, tiempos y colores, países hispanos (con Honduras y toda Latinoamérica),
  diccionario de acordes, plantillas de lista, plantillas de correo, admin inicial (contraseña desde `.env`).
- **Importador desde Le Cantaré** (`php bin/cm importar:lecantare --dsn=…`): migra usuarios (conservando hash),
  autores, cantos (convierte `[Acorde]` inline a ChordPro; `letra_sin_acorde` se descarta), categorías →
  momentos/tiempos, cantorales y misas sugeridas → `listas`, favoritos, likes, comentarios aprobados,
  partituras → `archivos`. Idempotente y con reporte de inconsistencias.

---

## 14. Calidad y pruebas

- **PHPUnit**: unitarias para `app/Music/` (transposición, parser, Nashville, notación latina), `app/Liturgy/`
  (Pascua y tiempos de 2020‑2040 contra tabla conocida), Validator, Policies; de integración (Feature) para
  endpoints críticos de API y flujos de auth, listas y revisión, con BD de pruebas.
- **Pruebas JS** del motor musical ejecutadas en navegador (`tests/js/index.html`) contra los mismos fixtures.
- **PHPStan** nivel 6 mínimo. CI (GitHub Actions): lint, phpstan, phpunit, build de Tailwind.
- Revisión manual de accesibilidad y del visor en: iPhone SE, Android gama media, tablet horizontal, escritorio.

---

## 15. Lecciones de Le Cantaré — no repetir

| Problema en Le Cantaré | Cómo lo evita CantaMisa |
|---|---|
| Tres nombres de BD distintos; `USE` en migraciones | Un solo `DB_DATABASE` en `.env`; migraciones sin `CREATE DATABASE`/`USE` |
| Debug activo y `display_errors` en producción | Config por `APP_ENV`; log a archivo |
| Secretos en el código; tokens de cron predecibles | `.env` + tokens aleatorios hasheados |
| Rutas a controladores inexistentes | Router con rutas declarativas + test que verifica que cada ruta resuelve |
| Mezcla de marcas (Acorde de Fe, Cantarte, Le Cantaré) | Solo **CantaMisa**; nombre desde `config('app.name')` |
| Huecos de CSRF | CSRF global obligatorio |
| Guardas de acceso inconsistentes | Middleware + Policies, nunca `$_SESSION` inline |
| Consultas SQL en controladores gigantes (2 000–3 000 líneas) | Services + Repositories; controlador < 200 líneas |
| Código muerto y archivos `_old`/`backup` | Se borra; Git es el historial |
| Columnas usadas sin migración | Test que compara esquema vs. modelos; migraciones obligatorias |
| Scripts de diagnóstico accesibles por web | Docroot `public/` + CLI `bin/cm` |
| FKs duplicadas en varios `.sql` | Un sistema de migraciones único y ordenado |
| Letra con y sin acordes duplicada | ChordPro único, versión sin acordes derivada |
| Imágenes de acordes faltantes al transponer | Diagramas SVG generados desde JSON |
| Cantorales y Misas Sugeridas con código duplicado | Un solo módulo `listas` con tipos |
| Sin API real para app | API v1 con tokens, OpenAPI y sync offline |
| Sin tests | PHPUnit + fixtures compartidos + CI |
| Bootstrap, jQuery, FontAwesome y decenas de librerías en `assets/` sin control | JS propio; dependencias locales, versionadas y registradas (§1.1) |

---

## 16. Hoja de ruta

**Fase 1 — Fundamentos (MVP)**: núcleo MVC, auth con verificación, catálogo (cantos, versiones, créditos,
autores), visor completo (transponer, capo, notación, diagramas, modo escenario, auto‑scroll, wake lock),
búsqueda, listas personales con plantillas y PDF, calendario litúrgico + "Misa de hoy", revisión, admin
básico, PWA offline, importador de Le Cantaré, API v1 de lectura + auth.

**Fase 2 — Comunidad y autores**: verificación y panel de autores, licencias y reclamos, ministerios,
agenda y ensayos, Modo Director / Asamblea / proyector, anotaciones, sugeridor de cantos, planes y pagos,
API de escritura y `/sync`.

**Fase 3 — App y crecimiento**: app móvil sobre la API, notificaciones push, login social, pistas y guías
de voz, escuela de música litúrgica, i18n (portugués e inglés), estadísticas avanzadas para autores.

---

## 17. Checklists

### Nuevo endpoint (web o API)
1. Ruta con nombre en `config/routes/web.php` o `api.php`, con middleware de auth/rol.
2. Controlador delgado → Service → Repository (SQL parametrizado).
3. Validación con `Validator`; errores `422` con `fields`.
4. Autorización con Policy/Gate dentro del Service.
5. Si muta estado en web: CSRF (automático) y `auditoria` si es acción administrativa.
6. API: respuesta con sobre `data/meta`, ULID, paginación, y actualizar `docs/openapi.yaml`.
7. Tests Feature del caso feliz, validación y permisos.

### Nueva pantalla
1. Diseñar primero a 360 px; luego `md:` y `lg:`.
2. Usar componentes existentes y tokens de color semánticos; probar claro/oscuro/templo.
3. Estados: cargando (skeleton), vacío (empty‑state), error, sin conexión.
4. Accesibilidad: foco, etiquetas, contraste, objetivos táctiles.
5. Meta SEO/OG si es pública.
6. Cero recursos externos: ningún `http(s)://` ajeno al dominio; pasar `php bin/cm verificar:local`.

### Nueva dependencia
1. ¿Se puede escribir en código propio? Si sí, no se agrega.
2. Si se agrega: copiarla a `vendor/` o `public/assets/vendor/<nombre>-<versión>/` con su licencia.
3. Registrarla en `docs/dependencias.md` (nombre, versión, licencia, motivo).
4. Verificar que no haga llamadas externas en tiempo de ejecución.

### Cambio en el motor musical
1. Agregar casos a `tests/fixtures/acordes.json`.
2. Implementar en PHP **y** JS.
3. Pasar PHPUnit y `tests/js/`.

---

*«Cantad al Señor un cántico nuevo, cantad al Señor, toda la tierra.» — Salmo 96 (95), 1*
**CantaMisa — Que cada acorde sea oración.**
