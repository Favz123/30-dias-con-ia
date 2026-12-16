<?php
/**
 * Punto Bonito · catálogo en línea
 * Diseño y desarrollo: Favzstudio.com (https://favzstudio.com)
 */
declare(strict_types=1);

const APP_DIR = __DIR__;

/* ---------- Configuración ---------- */
$rutaConfig = __DIR__ . '/config.php';
if (!is_file($rutaConfig)) {
    http_response_code(500);
    exit('Falta app/config.php. Copia app/config.example.php como app/config.php y llena tus datos.');
}
$GLOBALS['CFG'] = require $rutaConfig;

/** WhatsApp de la tienda (52 + 10 dígitos). Se puede cambiar desde el panel: /admin/ajustes.php */
const WHATSAPP_TIENDA = '529813619343';

/** Código de verificación del dominio en Meta Business Suite (etiqueta facebook-domain-verification). */
const FACEBOOK_VERIFICACION = 'guclzurx879iem7cqavm01x4oku8pa';

function cfg(string $clave, $defecto = null)
{
    // Lo que se cambia desde el panel (Ajustes) manda sobre config.php.
    if ($clave === 'whatsapp') {
        return ajuste('whatsapp') ?: WHATSAPP_TIENDA;
    }
    if ($clave === 'mp_access_token') {
        return ajuste('mp_access_token') ?: ($GLOBALS['CFG'][$clave] ?? $defecto);
    }
    return $GLOBALS['CFG'][$clave] ?? $defecto;
}

date_default_timezone_set(cfg('zona_horaria', 'America/Merida'));

// En la tienda real los errores de PHP no se muestran en pantalla (dirían rutas y datos internos);
// quedan en el registro de errores de Hostinger.
if (PHP_SAPI !== 'cli' && !str_starts_with((string) cfg('sitio_url', ''), 'http://localhost')) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Las páginas cambian cuando un producto se aparta o se vende: el navegador
// debe volver a preguntar siempre (evita mostrar "vendida" cuando ya no lo está).
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-cache, must-revalidate');
}
mb_internal_encoding('UTF-8');

/* ---------- Categorías del catálogo ----------
 * Para agregar una categoría: copia una línea y cambia la clave (3 letras, en mayúsculas),
 * el slug (lo que aparece en la dirección: /categoria/bolsos), el nombre, el ícono y el color.
 * No cambies la clave de una categoría que ya tiene productos: es parte de su código (BOL-0001).
 * Colores disponibles: magenta, azul, naranja, amarillo, verde, morado, vino.
 * Para quitar una categoría que ya tuvo productos, no borres su línea: ponle 'oculta' => true.
 * Así deja de verse en la tienda y en el panel para productos nuevos, pero sus productos viejos
 * siguen abriendo en el panel (para cambiarlos de categoría o borrarlos). Y agrégala a SQL_VISIBLE.
 * La descripción aparece arriba de cada categoría y en Google (unos 120–155 caracteres).
 */
const CATEGORIAS = [
    'BOL' => ['slug' => 'bolsos',        'nombre' => 'Bolsos',        'singular' => 'Bolso',        'icono' => '👜', 'color' => 'magenta',
              'descripcion' => 'Bolsos de mano, tote, cruzados y de playa en colores alegres. Elige el tuyo y apártalo o cómpralo por WhatsApp.'],
    // Bolsos cristal pop y artesanales: salen dentro de Bolsos bonitos (ver SECCIONES).
    // 'palabras': otras palabras con las que la carga masiva reconoce la categoría en el nombre del archivo.
    'ART' => ['slug' => 'bolsos-artesanales', 'nombre' => 'Bolsos artesanales', 'singular' => 'Bolso artesanal', 'icono' => '🧺', 'color' => 'naranja',
              'palabras' => ['artesanal', 'artesanales'],
              'descripcion' => 'Bolsos artesanales hechos a mano, únicos y llenos de color. Elige el tuyo y apártalo o cómpralo por WhatsApp.'],
    'CRI' => ['slug' => 'bolsos-cristal-pop', 'nombre' => 'Bolsos cristal pop', 'singular' => 'Bolso cristal pop', 'icono' => '✨', 'color' => 'azul',
              'palabras' => ['cristal', 'cristalpop'],
              'descripcion' => 'Bolsos cristal pop transparentes y divertidos, en colores brillantes para lucir a la moda. Apártalo o cómpralo por WhatsApp.'],
    'MON' => ['slug' => 'monederos',     'nombre' => 'Monederos',     'singular' => 'Monedero',     'icono' => '👛', 'color' => 'azul',
              'descripcion' => 'Monederos y carteras pequeñas con cierre, prácticos y bonitos para llevar tus monedas, tarjetas y llaves.'],
    'COS' => ['slug' => 'cosmetiqueras', 'nombre' => 'Cosmetiqueras', 'singular' => 'Cosmetiquera', 'icono' => '💄', 'color' => 'naranja',
              'descripcion' => 'Cosmetiqueras y neceseres para tu maquillaje y artículos de viaje, en diseños coloridos y fáciles de limpiar.'],
    'CAR' => ['slug' => 'carteras',      'nombre' => 'Carteras',      'singular' => 'Cartera',      'icono' => '👝', 'color' => 'verde',
              'descripcion' => 'Carteras bonitas y prácticas para tus billetes, tarjetas y monedas, en colores y diseños para cada estilo.'],
    'LIB' => ['slug' => 'libros',        'nombre' => 'Libros',        'singular' => 'Libro',        'icono' => '📚', 'color' => 'azul',
              'descripcion' => 'Libros, libretas y lecturas bonitas para consentirte o regalar, con el estilo de Punto Bonito.'],
    'SEP' => ['slug' => 'separadores',   'nombre' => 'Separadores',   'singular' => 'Separador',    'icono' => '🔖', 'color' => 'morado',
              'descripcion' => 'Separadores de libros bonitos para marcar tu página favorita. Un detalle perfecto para regalar a quien ama leer.'],
    'LAP' => ['slug' => 'lapiceras',     'nombre' => 'Lapiceras',     'singular' => 'Lapicera',     'icono' => '✏️', 'color' => 'verde', 'oculta' => true,
              'descripcion' => 'Lapiceras y estuches escolares para guardar lápices, plumas y colores. Ideales para la escuela o la oficina.'],
    'TAZ' => ['slug' => 'tazas',         'nombre' => 'Tazas',         'singular' => 'Taza',         'icono' => '☕', 'color' => 'morado',
              'descripcion' => 'Tazas decorativas y personalizables para tu café o té, y para regalar en cumpleaños y fechas especiales.'],
    'TER' => ['slug' => 'termos',        'nombre' => 'Termos',        'singular' => 'Termo',        'icono' => '🧴', 'color' => 'amarillo',
              'descripcion' => 'Termos para mantener tus bebidas frías o calientes, en colores y diseños bonitos para llevar a todas partes.'],
    'VAS' => ['slug' => 'vasos',         'nombre' => 'Vasos',         'singular' => 'Vaso',         'icono' => '🥤', 'color' => 'vino', 'oculta' => true,
              'descripcion' => 'Vasos con tapa y popote, reutilizables y llenos de color, para tus bebidas de todos los días.'],
    'LLA' => ['slug' => 'llaveros',      'nombre' => 'Llaveros',      'singular' => 'Llavero',      'icono' => '🔑', 'color' => 'magenta',
              'descripcion' => 'Llaveros bonitos y originales para tus llaves, tu bolso o tu mochila. Un detalle perfecto para regalar.'],
    'PLU' => ['slug' => 'plumas',        'nombre' => 'Plumas',        'singular' => 'Pluma',        'icono' => '🖊️', 'color' => 'azul',
              'descripcion' => 'Plumas y bolígrafos decorativos para escribir con estilo, tomar apuntes o regalar.'],
    'ARE' => ['slug' => 'aretes',        'nombre' => 'Aretes',        'singular' => 'Aretes',       'icono' => '💎', 'color' => 'naranja',
              'descripcion' => 'Aretes bonitos y ligeros para todos los días y para ocasiones especiales, en muchos estilos y colores.'],
    'ESP' => ['slug' => 'espejos',       'nombre' => 'Espejos',       'singular' => 'Espejo',       'icono' => '🪞', 'color' => 'verde', 'oculta' => true,
              'descripcion' => 'Espejos de bolsillo y de mano, decorados y prácticos para retocarte donde estés.'],
    'PER' => ['slug' => 'perfumes',      'nombre' => 'Perfumes',      'singular' => 'Perfume',      'icono' => '🌸', 'color' => 'magenta',
              'descripcion' => 'Perfumes y fragancias con aromas que enamoran, para usar todos los días o regalar en una ocasión especial.'],
    'KIT' => ['slug' => 'kits-festivos', 'nombre' => 'Kits Festivos', 'singular' => 'Kit festivo',  'icono' => '🎁', 'color' => 'vino',
              'descripcion' => 'Kits navideños y festivos listos para regalar: combinaciones bonitas de tazas, termos, bolsos, libros y más. Aparta o compra por WhatsApp.'],
    // Mandiles se quitó de la tienda (2026-12): sus productos viejos siguen en el panel para moverlos o borrarlos.
    'MAN' => ['slug' => 'mandiles',      'nombre' => 'Mandiles',      'singular' => 'Mandil',       'icono' => '🧑‍🍳', 'color' => 'morado', 'oculta' => true,
              'descripcion' => 'Mandiles de cocina bonitos y resistentes, para cocinar, hornear o atender tu negocio con estilo.'],
];
const ESTADOS = ['disponible' => 'Disponible', 'apartado' => 'Apartado', 'vendido' => 'Vendido'];
// Cómo se ve cada estado en la tienda. "Agotado" sirve igual para una pieza que para varias.
const ESTADOS_TIENDA = ['disponible' => 'Disponible', 'apartado' => 'Apartado', 'vendido' => 'Agotado'];

/**
 * Piezas libres (que todavía se pueden comprar o apartar): las que hay en la tienda menos las apartadas.
 * Un producto agotado ("vendido") no tiene piezas, aunque conserve su última cantidad.
 */
function piezas_libres(array $p): int
{
    return $p['estado'] === 'vendido' ? 0 : max(0, $p['cantidad'] - $p['apartadas']);
}

/** Piezas que siguen en la tienda (libres + apartadas). */
function piezas_en_tienda(array $p): int
{
    return $p['estado'] === 'vendido' ? 0 : $p['cantidad'];
}

/** Texto de existencias para la tienda: "3 disponibles", "1 disponible". */
function texto_existencias(array $p): string
{
    $n = piezas_libres($p);
    return $n === 1 ? '1 disponible' : $n . ' disponibles';
}

/** Texto de apartadas para el panel: "1 apartada", "3 apartadas". */
function texto_apartadas(int $n): string
{
    return $n === 1 ? '1 apartada' : "$n apartadas";
}

/** "$18.50", "$120": costo de compra con centavos sólo si los tiene. */
function dinero(?float $v): string
{
    if ($v === null) {
        return '';
    }
    $signo = $v < 0 ? '−' : '';
    $v = abs(round($v, 2));
    return $signo . '$' . number_format($v, floor($v) == $v ? 0 : 2, '.', ',');
}

/** Lee un costo escrito a mano ("18.50", "$18,50", "120"). Devuelve null si está vacío o no se entiende. */
function leer_costo(string $texto): ?float
{
    $t = str_replace([' ', '$'], '', trim($texto));
    if ($t === '') {
        return null;
    }
    // "1,250.50" o "1,250" → miles con coma; "18,50" → coma decimal.
    if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $t)) {
        $t = str_replace(',', '', $t);
    } else {
        $t = str_replace(',', '.', $t);
    }
    return is_numeric($t) && (float) $t >= 0 && (float) $t <= 1000000 ? round((float) $t, 2) : null;
}

/**
 * Posibles productos repetidos: disponibles con el mismo nombre, categoría y precio.
 * Devuelve grupos ['nombre', 'categoria', 'precio', 'ids' => [..], 'piezas' => total].
 */
function productos_repetidos(): array
{
    $filas = db()->query("SELECT id, nombre, categoria, precio, cantidad FROM productos WHERE estado = 'disponible' ORDER BY id")->fetchAll();
    $grupos = [];
    foreach ($filas as $f) {
        $clave = mb_strtolower(trim(preg_replace('/\s+/', ' ', $f['nombre']))) . '|' . $f['categoria'] . '|' . ($f['precio'] ?? '');
        $grupos[$clave] ??= ['nombre' => $f['nombre'], 'categoria' => $f['categoria'], 'precio' => $f['precio'] === null ? null : (int) $f['precio'], 'ids' => [], 'piezas' => 0];
        $grupos[$clave]['ids'][] = (int) $f['id'];
        $grupos[$clave]['piezas'] += max(1, (int) $f['cantidad']);
    }
    return array_values(array_filter($grupos, fn ($g) => count($g['ids']) > 1));
}

function categoria_por_slug(string $slug): ?string
{
    foreach (categorias_activas() as $clave => $t) {
        if ($t['slug'] === $slug) {
            return $clave;
        }
    }
    return null;
}

/* ---------- Base de datos ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $c = cfg('db');
    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if ($c['driver'] === 'sqlite') {
        $dir = dirname($c['sqlite_ruta']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $c['sqlite_ruta'], null, null, $opciones);
        $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;');
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $c['host'], $c['nombre']);
        $pdo = new PDO($dsn, $c['usuario'], $c['clave'], $opciones);
    }
    crear_tablas($pdo, $c['driver']);
    return $pdo;
}

function crear_tablas(PDO $pdo, string $driver): void
{
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codigo TEXT UNIQUE,
            nombre TEXT NOT NULL,
            color TEXT NOT NULL DEFAULT '',
            categoria TEXT NOT NULL,
            precio INTEGER NULL,
            costo REAL NULL,
            cantidad INTEGER NOT NULL DEFAULT 1,
            apartadas INTEGER NOT NULL DEFAULT 0,
            vendidas INTEGER NOT NULL DEFAULT 0,
            detalle TEXT NOT NULL DEFAULT '',
            descripcion TEXT NOT NULL DEFAULT '',
            foto TEXT NOT NULL DEFAULT '',
            estado TEXT NOT NULL DEFAULT 'disponible',
            apartado_en TEXT NULL,
            vendido_en TEXT NULL,
            creado_en TEXT NOT NULL,
            actualizado_en TEXT NOT NULL
        )");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_productos_categoria ON productos (categoria)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_productos_estado ON productos (estado)');
        $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario TEXT UNIQUE NOT NULL,
            clave_hash TEXT NOT NULL,
            creado_en TEXT NOT NULL
        )");
        agregar_columnas($pdo, $driver);
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(12) NULL UNIQUE,
        nombre VARCHAR(120) NOT NULL,
        color VARCHAR(60) NOT NULL DEFAULT '',
        categoria VARCHAR(3) NOT NULL,
        precio INT UNSIGNED NULL,
        costo DECIMAL(10,2) NULL,
        cantidad INT UNSIGNED NOT NULL DEFAULT 1,
        apartadas INT UNSIGNED NOT NULL DEFAULT 0,
        vendidas INT UNSIGNED NOT NULL DEFAULT 0,
        detalle VARCHAR(60) NOT NULL DEFAULT '',
        descripcion TEXT NOT NULL,
        foto VARCHAR(60) NOT NULL DEFAULT '',
        estado VARCHAR(12) NOT NULL DEFAULT 'disponible',
        apartado_en DATETIME NULL,
        vendido_en DATETIME NULL,
        creado_en DATETIME NOT NULL,
        actualizado_en DATETIME NOT NULL,
        INDEX idx_productos_categoria (categoria),
        INDEX idx_productos_estado (estado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(60) NOT NULL UNIQUE,
        clave_hash VARCHAR(255) NOT NULL,
        creado_en DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    agregar_columnas($pdo, $driver);
}

/**
 * Columnas agregadas después de instalar el sitio: se crean solas la primera vez que
 * hacen falta, sin tocar los productos que ya existen (todos quedan con cantidad 1).
 */
function agregar_columnas(PDO $pdo, string $driver): void
{
    $columnas = $driver === 'sqlite'
        ? array_column($pdo->query('PRAGMA table_info(productos)')->fetchAll(), 'name')
        : $pdo->query('SHOW COLUMNS FROM productos')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('cantidad', $columnas, true)) {
        $pdo->exec($driver === 'sqlite'
            ? 'ALTER TABLE productos ADD COLUMN cantidad INTEGER NOT NULL DEFAULT 1'
            : 'ALTER TABLE productos ADD COLUMN cantidad INT UNSIGNED NOT NULL DEFAULT 1 AFTER precio');
    }
    // Piezas apartadas (de las que hay en la tienda). Lo que ya estaba "Apartado" queda con todas apartadas.
    if (!in_array('apartadas', $columnas, true)) {
        $pdo->exec($driver === 'sqlite'
            ? 'ALTER TABLE productos ADD COLUMN apartadas INTEGER NOT NULL DEFAULT 0'
            : 'ALTER TABLE productos ADD COLUMN apartadas INT UNSIGNED NOT NULL DEFAULT 0 AFTER cantidad');
        $pdo->exec("UPDATE productos SET apartadas = cantidad WHERE estado = 'apartado'");
    }
    // Piezas vendidas en total, para el inventario. Lo que ya estaba "Vendido" cuenta sus piezas.
    if (!in_array('vendidas', $columnas, true)) {
        $pdo->exec($driver === 'sqlite'
            ? 'ALTER TABLE productos ADD COLUMN vendidas INTEGER NOT NULL DEFAULT 0'
            : 'ALTER TABLE productos ADD COLUMN vendidas INT UNSIGNED NOT NULL DEFAULT 0 AFTER apartadas');
        $pdo->exec("UPDATE productos SET vendidas = cantidad WHERE estado = 'vendido'");
    }
    // Ajustes que se cambian desde el panel y pagos en línea (Mercado Pago).
    if ($driver === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS ajustes (clave TEXT PRIMARY KEY, valor TEXT NOT NULL)');
        $pdo->exec("CREATE TABLE IF NOT EXISTS pagos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pago_id TEXT UNIQUE NOT NULL,
            codigo TEXT NOT NULL,
            piezas INTEGER NOT NULL DEFAULT 1,
            monto REAL NOT NULL DEFAULT 0,
            estado TEXT NOT NULL,
            cliente TEXT NOT NULL DEFAULT '',
            creado_en TEXT NOT NULL,
            actualizado_en TEXT NOT NULL
        )");
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS ajustes (clave VARCHAR(40) PRIMARY KEY, valor TEXT NOT NULL)
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $pdo->exec("CREATE TABLE IF NOT EXISTS pagos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pago_id VARCHAR(40) NOT NULL UNIQUE,
            codigo VARCHAR(12) NOT NULL,
            piezas INT UNSIGNED NOT NULL DEFAULT 1,
            monto DECIMAL(10,2) NOT NULL DEFAULT 0,
            estado VARCHAR(20) NOT NULL,
            cliente VARCHAR(160) NOT NULL DEFAULT '',
            creado_en DATETIME NOT NULL,
            actualizado_en DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    // Datos de contacto que deja la clienta antes de pagar en línea (nombre y WhatsApp).
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            codigo TEXT NOT NULL,
            piezas INTEGER NOT NULL DEFAULT 1,
            nombre TEXT NOT NULL,
            telefono TEXT NOT NULL,
            nota TEXT NOT NULL DEFAULT '',
            creado_en TEXT NOT NULL
        )");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(12) NOT NULL,
            piezas INT UNSIGNED NOT NULL DEFAULT 1,
            nombre VARCHAR(80) NOT NULL,
            telefono VARCHAR(15) NOT NULL,
            nota VARCHAR(200) NOT NULL DEFAULT '',
            creado_en DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $colPedidos = $driver === 'sqlite'
        ? array_column($pdo->query('PRAGMA table_info(pedidos)')->fetchAll(), 'name')
        : $pdo->query('SHOW COLUMNS FROM pedidos')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('articulos', $colPedidos, true)) {   // carrito: [{"c":"BOL-0001","n":2}, …]
        $pdo->exec($driver === 'sqlite'
            ? "ALTER TABLE pedidos ADD COLUMN articulos TEXT NOT NULL DEFAULT ''"
            : 'ALTER TABLE pedidos ADD COLUMN articulos TEXT NULL');
    }
    $colPagos = $driver === 'sqlite'
        ? array_column($pdo->query('PRAGMA table_info(pagos)')->fetchAll(), 'name')
        : $pdo->query('SHOW COLUMNS FROM pagos')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('orden_id', $colPagos, true)) {   // "merchant order" de Mercado Pago
        $pdo->exec($driver === 'sqlite'
            ? "ALTER TABLE pagos ADD COLUMN orden_id TEXT NOT NULL DEFAULT ''"
            : "ALTER TABLE pagos ADD COLUMN orden_id VARCHAR(40) NOT NULL DEFAULT ''");
    }
    if (!in_array('pedido_id', $colPagos, true)) {
        $pdo->exec($driver === 'sqlite'
            ? 'ALTER TABLE pagos ADD COLUMN pedido_id INTEGER NULL'
            : 'ALTER TABLE pagos ADD COLUMN pedido_id INT UNSIGNED NULL AFTER pago_id');
    }
    // Enlace del artículo en el catálogo de WhatsApp (https://wa.me/p/…). Si lo tiene, Comprar y Más info lo abren.
    if (!in_array('whatsapp_catalogo', $columnas, true)) {
        $pdo->exec($driver === 'sqlite'
            ? "ALTER TABLE productos ADD COLUMN whatsapp_catalogo TEXT NOT NULL DEFAULT ''"
            : "ALTER TABLE productos ADD COLUMN whatsapp_catalogo VARCHAR(255) NOT NULL DEFAULT ''");
    }
    // Costo de compra por pieza (sólo se ve en el panel).
    if (!in_array('costo', $columnas, true)) {
        $pdo->exec($driver === 'sqlite'
            ? 'ALTER TABLE productos ADD COLUMN costo REAL NULL'
            : 'ALTER TABLE productos ADD COLUMN costo DECIMAL(10,2) NULL AFTER precio');
    }
    // Colecciones (Maestras, Enfermeras…): se crean en el panel. Un producto puede estar en varias
    // y sigue en su categoría de siempre.
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS colecciones (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE NOT NULL,
            nombre TEXT NOT NULL,
            descripcion TEXT NOT NULL DEFAULT '',
            icono TEXT NOT NULL DEFAULT '',
            foto TEXT NOT NULL DEFAULT '',
            orden INTEGER NOT NULL DEFAULT 0,
            creado_en TEXT NOT NULL
        )");
        $pdo->exec('CREATE TABLE IF NOT EXISTS producto_coleccion (
            producto_id INTEGER NOT NULL,
            coleccion_id INTEGER NOT NULL,
            PRIMARY KEY (producto_id, coleccion_id)
        )');
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS colecciones (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL UNIQUE,
            nombre VARCHAR(60) NOT NULL,
            descripcion VARCHAR(300) NOT NULL DEFAULT '',
            icono VARCHAR(16) NOT NULL DEFAULT '',
            foto VARCHAR(120) NOT NULL DEFAULT '',
            orden INT NOT NULL DEFAULT 0,
            creado_en DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec('CREATE TABLE IF NOT EXISTS producto_coleccion (
            producto_id INT UNSIGNED NOT NULL,
            coleccion_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (producto_id, coleccion_id),
            KEY coleccion (coleccion_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
}

function ahora(): string
{
    return date('Y-m-d H:i:s');
}

/** Fecha límite: las vendidas antes de esto ya no se muestran en el catálogo. */
function limite_vendidas(): string
{
    return date('Y-m-d H:i:s', time() - (int) cfg('dias_vendido', 3) * 86400);
}

/** Condición SQL para productos visibles en el catálogo público (sin las categorías ocultas). */
const SQL_VISIBLE = "(estado <> 'vendido' OR vendido_en >= :limite) AND categoria NOT IN ('LAP', 'MAN', 'VAS', 'ESP')";

/** Categorías que se muestran (sin las 'oculta'). $incluir conserva una oculta, p. ej. la del producto que se edita. */
function categorias_activas(?string $incluir = null): array
{
    return array_filter(CATEGORIAS, fn ($c, $clave) => empty($c['oculta']) || $clave === $incluir, ARRAY_FILTER_USE_BOTH);
}

/* ---------- Utilidades de salida ---------- */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return rtrim((string) cfg('sitio_url'), '/') . '/' . ltrim($ruta, '/');
}

function precio(?int $p): string
{
    return $p === null ? '' : '$' . number_format($p, 0, '.', ',');
}

function foto_url(array $p, bool $miniatura = false): string
{
    if ($p['foto'] === '') {
        return '/assets/img/logo.webp';
    }
    return '/uploads/' . ($miniatura ? str_replace('.webp', '-t.webp', $p['foto']) : $p['foto']);
}

function producto_url(array $p, bool $absoluta = false): string
{
    $ruta = '/producto/' . $p['codigo'];
    return $absoluta ? url($ruta) : $ruta;
}

/** ¿Es un enlace de WhatsApp de verdad? (wa.me o whatsapp.com, por https). */
function enlace_catalogo_valido(string $enlace): bool
{
    return strlen($enlace) <= 255
        && (bool) preg_match('#^https://(wa\.me|(api\.|www\.)?whatsapp\.com)/[^\s<>"]+$#', $enlace);
}

/**
 * Enlace de un botón de WhatsApp de un producto. Si el producto tiene su artículo en el catálogo de WhatsApp,
 * Comprar y Más info abren ese artículo; Apartar sigue mandando el mensaje ya escrito.
 */
function whatsapp_producto(array $p, string $tipo, int $piezas = 1): string
{
    $catalogo = (string) ($p['whatsapp_catalogo'] ?? '');
    if ($tipo !== 'apartar' && $catalogo !== '' && enlace_catalogo_valido($catalogo)) {
        return $catalogo;
    }
    return whatsapp_link(mensaje_producto($p, $tipo, $piezas));
}

function whatsapp_link(string $mensaje): string
{
    return 'https://wa.me/' . preg_replace('/\D/', '', (string) cfg('whatsapp')) . '?text=' . rawurlencode($mensaje);
}

/** " en Campeche" si se configuró la ciudad; vacío si no. Se usa en títulos y descripciones para Google. */
function en_ciudad(): string
{
    return cfg('ciudad') ? ' en ' . cfg('ciudad') : '';
}

/** ¿Ya se configuró el número de WhatsApp de la tienda? (52 + 10 dígitos) */
function whatsapp_configurado(): bool
{
    $tel = preg_replace('/\D/', '', (string) cfg('whatsapp'));
    return strlen($tel) === 12 && $tel !== '520000000000';
}

/** El número de WhatsApp para mostrarlo: "981 105 0953". */
function telefono_legible(): string
{
    $tel = substr(preg_replace('/\D/', '', (string) cfg('whatsapp')), -10);
    return substr($tel, 0, 3) . ' ' . substr($tel, 3, 3) . ' ' . substr($tel, 6);
}

/**
 * Mensaje de WhatsApp ya escrito para un producto.
 * $tipo: 'apartar', 'comprar' o 'info'. Los textos se pueden cambiar aquí.
 */
function mensaje_producto(array $p, string $tipo = 'info', int $piezas = 1): string
{
    // Con varias piezas: "Me gustaría *apartar 2 piezas* de este producto".
    // $piezas = 0 deja la marca {piezas} para que la ficha la cambie al elegir cuántas.
    $cuantas = $piezas === 0 ? '{piezas}' : ($piezas > 1 ? " $piezas piezas* de" : '*');
    $inicio = [
        'apartar' => '¡Hola, Punto Bonito! 💖 Me gustaría *apartar' . $cuantas . ' este producto:',
        'comprar' => '¡Hola, Punto Bonito! 🛍️ Quiero *comprar' . $cuantas . ' este producto:',
        'info'    => '¡Hola, Punto Bonito! 👋 Quisiera *más información* de este producto:',
    ][$tipo] ?? '¡Hola, Punto Bonito! Me interesa este producto:';
    $linea = sprintf('%s · %s (%s)', $p['nombre'], $p['codigo'], CATEGORIAS[$p['categoria']]['singular']);
    if ($p['precio'] !== null) {
        $linea .= ' · ' . precio((int) $p['precio']);
    }
    $final = [
        'apartar' => '¿Cómo lo aparto?',
        'comprar' => '¿Cuáles son las formas de pago y entrega?',
        'info'    => '¿Me pueden dar más detalles?',
    ][$tipo] ?? '';
    return $inicio . "\n" . $linea . "\n" . producto_url($p, true) . ($final !== '' ? "\n" . $final : '');
}

/**
 * Guarda las piezas de un producto y deja el estado al día:
 *  - sin piezas en la tienda → "vendido" (Agotado);
 *  - todas las piezas apartadas → "apartado";
 *  - si queda al menos una libre → "disponible".
 * $cantidad = piezas en la tienda (libres + apartadas), $vendidas = total vendido (para el inventario).
 */
function guardar_piezas(array $p, int $cantidad, int $apartadas, int $vendidas): void
{
    $ahora = ahora();
    $vendidas = max(0, $vendidas);
    if ($cantidad <= 0) {
        // Agotado: se conserva la cantidad en 1 para que "+ Llegó 1" lo reviva con una pieza.
        $estado = 'vendido';
        $cantidad = 1;
        $apartadas = 0;
    } else {
        $cantidad = min(CANTIDAD_MAXIMA, $cantidad);
        $apartadas = max(0, min($apartadas, $cantidad));
        $estado = $apartadas >= $cantidad ? 'apartado' : 'disponible';
    }
    $apartadoEn = $apartadas > 0 ? $p['apartado_en'] ?? $ahora : null;
    $vendidoEn = $estado === 'vendido' ? ($p['estado'] === 'vendido' ? $p['vendido_en'] : $ahora) : null;
    db()->prepare('UPDATE productos SET cantidad = :c, apartadas = :ap, vendidas = :v, estado = :e,
            apartado_en = :ape, vendido_en = :ve, actualizado_en = :a WHERE id = :id')
        ->execute([':c' => $cantidad, ':ap' => $apartadas, ':v' => $vendidas, ':e' => $estado,
            ':ape' => $apartadoEn, ':ve' => $vendidoEn, ':a' => $ahora, ':id' => $p['id']]);
}

/** Texto alternativo (alt) de la foto: qué es, color y categoría, para Google Imágenes y lectores de pantalla. */
function texto_alt(array $p): string
{
    $texto = $p['nombre'];
    if ($p['color'] !== '' && mb_stripos($texto, $p['color']) === false) {
        $texto .= ' ' . mb_strtolower($p['color']);
    }
    return $texto . ' · ' . CATEGORIAS[$p['categoria']]['nombre'] . ' en Punto Bonito';
}

/** Convierte un texto en una parte de URL o nombre de archivo: "Short Niké negro" → "short-nike-negro". */
function slug(string $texto, int $max = 40): string
{
    $t = mb_strtolower(trim($texto));
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $t = trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-');
    if (strlen($t) > $max) {
        // Corta en la última palabra completa que cabe.
        $t = substr($t, 0, $max + 1);
        $t = strpos($t, '-') !== false ? substr($t, 0, strrpos($t, '-')) : substr($t, 0, $max);
    }
    return $t;
}

function hace(string $fecha): string
{
    $dias = (int) floor((time() - strtotime($fecha)) / 86400);
    if ($dias <= 0) {
        return 'hoy';
    }
    return $dias === 1 ? 'hace 1 día' : "hace $dias días";
}

function normaliza_producto(array $p): array
{
    $p['precio'] = $p['precio'] === null ? null : (int) $p['precio'];
    $p['id'] = (int) $p['id'];
    $p['cantidad'] = max(0, (int) ($p['cantidad'] ?? 1));
    $p['apartadas'] = min($p['cantidad'], max(0, (int) ($p['apartadas'] ?? 0)));
    $p['vendidas'] = max(0, (int) ($p['vendidas'] ?? 0));
    $p['costo'] = isset($p['costo']) && $p['costo'] !== '' ? (float) $p['costo'] : null;
    return $p;
}

/* ---------- Sesión, CSRF y avisos (panel) ---------- */
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $duracion = 60 * 60 * 24 * 30; // 30 días: la dueña no tiene que iniciar sesión a cada rato
    ini_set('session.gc_maxlifetime', (string) $duracion);
    session_name('puntobonito_admin');
    session_set_cookie_params([
        'lifetime' => $duracion,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    iniciar_sesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    iniciar_sesion();
    $enviado = (string) ($_POST['csrf'] ?? '');
    if ($enviado === '' || !hash_equals($_SESSION['csrf'] ?? '', $enviado)) {
        http_response_code(400);
        exit('La sesión expiró. Regresa y vuelve a intentarlo.');
    }
}

function aviso(string $texto, string $tipo = 'ok'): void
{
    iniciar_sesion();
    $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
}

function tomar_aviso(): ?array
{
    iniciar_sesion();
    $a = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $a;
}

function redirigir(string $ruta): void
{
    header('Location: ' . $ruta, true, 303);
    exit;
}

function usuario_actual(): ?array
{
    iniciar_sesion();
    return $_SESSION['usuario'] ?? null;
}

/** Huella corta de la contraseña: si la contraseña cambia, las sesiones viejas dejan de valer. */
function huella_clave(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 16);
}

/** Guarda en la sesión al usuario que acaba de entrar. */
function abrir_sesion(int $id, string $usuario, string $hash): void
{
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['usuario'] = ['id' => $id, 'usuario' => $usuario, 'huella' => huella_clave($hash)];
}

function requiere_login(): void
{
    $u = usuario_actual();
    if ($u) {
        // La cuenta debe seguir existiendo y con la misma contraseña con la que se entró.
        $st = db()->prepare('SELECT usuario, clave_hash FROM usuarios WHERE id = :id');
        $st->execute([':id' => $u['id']]);
        $fila = $st->fetch();
        if ($fila && !isset($u['huella'])) {
            // Sesiones abiertas antes de esta función: se adoptan una sola vez.
            $_SESSION['usuario']['huella'] = huella_clave($fila['clave_hash']);
            return;
        }
        if ($fila && hash_equals($u['huella'], huella_clave($fila['clave_hash']))) {
            return;
        }
        unset($_SESSION['usuario']);
        aviso('Tu contraseña cambió o tu cuenta ya no existe. Vuelve a entrar.', 'error');
        redirigir('/admin/entrar.php');
    }
    $total = (int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    redirigir($total === 0 ? '/admin/instalar.php' : '/admin/entrar.php');
}

/* ---------- Contraseñas y usuarios ---------- */
function validar_usuario_nuevo(string $usuario): array
{
    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $usuario)) {
        return ['El usuario debe tener de 3 a 40 letras o números, sin espacios.'];
    }
    $st = db()->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = :u');
    $st->execute([':u' => $usuario]);
    return (int) $st->fetchColumn() > 0 ? ['Ese usuario ya existe.'] : [];
}

function validar_clave_nueva(string $clave, string $confirmacion): array
{
    if (mb_strlen($clave) < 8) {
        return ['La contraseña nueva debe tener al menos 8 caracteres.'];
    }
    if (mb_strlen($clave) > 200) {
        return ['La contraseña nueva es demasiado larga.'];
    }
    if ($clave !== $confirmacion) {
        return ['Las dos contraseñas nuevas no coinciden.'];
    }
    return [];
}

/** Cambia la contraseña y devuelve el hash nuevo. */
function cambiar_clave(int $id, string $clave): string
{
    $hash = password_hash($clave, PASSWORD_DEFAULT);
    db()->prepare('UPDATE usuarios SET clave_hash = :h WHERE id = :id')->execute([':h' => $hash, ':id' => $id]);
    return $hash;
}

function crear_usuario(string $usuario, string $clave): int
{
    $hash = password_hash($clave, PASSWORD_DEFAULT);
    db()->prepare('INSERT INTO usuarios (usuario, clave_hash, creado_en) VALUES (:u, :h, :f)')
        ->execute([':u' => $usuario, ':h' => $hash, ':f' => ahora()]);
    return (int) db()->lastInsertId();
}

/** Freno contra quien intente adivinar: 5 fallos seguidos = 60 s de espera. Devuelve segundos por esperar. */
/*
 * Freno contra quien intenta adivinar contraseñas: 5 fallos seguidos = 1 minuto de espera (10 = 15 minutos).
 * Se cuenta por dirección de internet (IP) en la base de datos, no sólo en la sesión,
 * porque un programa puede borrar su cookie en cada intento y así se saltaría el freno.
 */
function llave_intentos(string $clave): string
{
    return 'f_' . substr($clave, 0, 10) . '_' . substr(hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16);
}

/** [fallos, bloqueado hasta (timestamp)] de esta IP. */
function leer_intentos(string $clave): array
{
    $v = explode('|', (string) ajuste(llave_intentos($clave)));
    $fallos = (int) ($v[0] ?? 0);
    $hasta = (int) ($v[1] ?? 0);
    $ultimo = (int) ($v[2] ?? 0);
    if ($ultimo < time() - 3600) {
        return [0, 0];   // pasó una hora sin fallos: se empieza de cero
    }
    return [$fallos, $hasta];
}

function espera_intentos(string $clave): int
{
    iniciar_sesion();
    [, $hasta] = leer_intentos($clave);
    return max(0, (int) ($_SESSION['bloqueo'][$clave] ?? 0) - time(), $hasta - time());
}

function registrar_fallo(string $clave): void
{
    sleep(1);
    $_SESSION['fallos'][$clave] = (int) ($_SESSION['fallos'][$clave] ?? 0) + 1;
    if ($_SESSION['fallos'][$clave] >= 5) {
        $_SESSION['bloqueo'][$clave] = time() + 60;
        $_SESSION['fallos'][$clave] = 0;
    }
    [$fallos] = leer_intentos($clave);
    $fallos++;
    $hasta = $fallos % 5 === 0 ? time() + ($fallos >= 10 ? 900 : 60) : 0;
    guardar_ajuste(llave_intentos($clave), $fallos . '|' . $hasta . '|' . time());
    // Limpia los registros viejos de otras IP para que la tabla no crezca.
    if (random_int(1, 20) === 1) {
        foreach (db()->query("SELECT clave, valor FROM ajustes WHERE clave LIKE 'f!_%' ESCAPE '!'")->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
            if ((int) (explode('|', (string) $v)[2] ?? 0) < time() - 3600) {
                guardar_ajuste((string) $k, '');
            }
        }
    }
}

function limpiar_intentos(string $clave): void
{
    unset($_SESSION['fallos'][$clave], $_SESSION['bloqueo'][$clave]);
    guardar_ajuste(llave_intentos($clave), '');
}

/* ---------- Fotos ---------- */
/**
 * Convierte la foto subida a WebP (grande y miniatura), corrige la rotación
 * y elimina los metadatos. Devuelve el nombre del archivo grande.
 */
function guardar_foto(string $tmp, string $codigo, string $descripcion = ''): string
{
    @ini_set('memory_limit', '384M');
    $info = @getimagesize($tmp);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        throw new RuntimeException('La foto debe ser JPG, PNG o WebP. Si usas iPhone, envíala como JPG.');
    }
    $img = @imagecreatefromstring((string) file_get_contents($tmp));
    if (!$img) {
        throw new RuntimeException('No se pudo leer la foto. Intenta con otra.');
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        $giro = ['3' => 180, '6' => -90, '8' => 90][(string) ($exif['Orientation'] ?? '')] ?? 0;
        if ($giro) {
            $img = imagerotate($img, $giro, 0);
        }
    }

    $carpeta = rtrim((string) cfg('carpeta_fotos'), '/');
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0775, true);
    }
    // Nombre descriptivo para Google Imágenes: "short-nike-negro-ch-0012-a1b2c3.webp" (cabe en 60 caracteres).
    $prefijo = slug($descripcion, 30);
    $nombre = ($prefijo !== '' ? $prefijo . '-' : '') . strtolower($codigo) . '-' . bin2hex(random_bytes(3)) . '.webp';
    guardar_redimensionada($img, 1200, $carpeta . '/' . $nombre, 80);
    guardar_redimensionada($img, 600, $carpeta . '/' . str_replace('.webp', '-t.webp', $nombre), 76);
    imagedestroy($img);
    return $nombre;
}

function guardar_redimensionada($img, int $max, string $destino, int $calidad): void
{
    $w = imagesx($img);
    $h = imagesy($img);
    $escala = min(1, $max / max($w, $h));
    $nw = (int) round($w * $escala);
    $nh = (int) round($h * $escala);
    $lienzo = imagecreatetruecolor($nw, $nh);
    imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
    imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagewebp($lienzo, $destino, $calidad);
    imagedestroy($lienzo);
}

function borrar_foto(string $nombre): void
{
    if ($nombre === '' || !preg_match('/^[a-z0-9-]+\.webp$/', $nombre)) {
        return;
    }
    $carpeta = rtrim((string) cfg('carpeta_fotos'), '/');
    @unlink($carpeta . '/' . $nombre);
    @unlink($carpeta . '/' . str_replace('.webp', '-t.webp', $nombre));
}

/* ---------- Contenido fijo ---------- */
/**
 * Preguntas frecuentes: [pregunta, respuesta en HTML]. Se usan en la página y en los datos para Google.
 * Son respuestas generales: ajústalas a las reglas reales de la tienda (montos, plazos, envíos).
 */
function preguntas_frecuentes(): array
{
    return [
        ['¿Cómo compro un producto?',
            '<p>Toca <strong>“Comprar”</strong> en el producto que te guste. Se abre WhatsApp con un mensaje listo que incluye el nombre y el código del producto; sólo envíalo y te respondemos para acordar el pago y la entrega.</p>'],
        ['¿Puedo apartar un producto?',
            '<p><strong>Sí.</strong> Toca <strong>“Apartar”</strong> y escríbenos por WhatsApp. Te confirmamos el anticipo y el plazo para liquidar. Mientras esté apartado, el producto aparece con la etiqueta <em>Apartado</em>.</p>'],
        ['¿Qué métodos de pago aceptan?',
            '<p>' . (mp_configurado() ? 'Puedes pagar en línea con tarjeta por <strong>Mercado Pago</strong> (botón “Pagar en línea”). ' : '') . 'También puedes preguntarnos por WhatsApp las otras formas de pago y te damos los datos.</p>'],
        ['¿Hacen envíos?',
            '<p><strong>Sí, en Campeche.</strong> Los envíos a domicilio los hace <strong>Mandaditos</strong>, una empresa de la ciudad, y el costo depende de la distancia. Escríbenos por WhatsApp tu dirección y te lo cotizamos. Si prefieres, recoge en la tienda.</p>'],
        ['¿Cuál es su horario?',
            '<p>' . e(horario_legible('. ')) . '. Domingo cerrado. Estamos en ' . e(TIENDA_DIRECCION . ', ' . TIENDA_COLONIA) . ', ' . e(TIENDA_REFERENCIAS) . '.</p>'],
        ['¿Los productos de las fotos son los que recibo?',
            '<p>Sí, las fotos son de nuestros productos. Si quieres ver otro ángulo, otro color o más detalles, toca <strong>“Más información”</strong> y te mandamos más fotos.</p>'],
    ];
}

function jsonld_tienda(): array
{
    $tienda = [
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        '@id' => url('/#tienda'),
        'name' => 'Punto Bonito',
        'url' => url('/'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => url('/assets/img/logo-512.png'),
            'caption' => 'Logo de Punto Bonito',
        ],
        'image' => [url('/assets/img/logo-512.png')],
        'description' => 'Bolsos, monederos, carteras, cosmetiqueras, libros, separadores, tazas, termos, llaveros, plumas, aretes, perfumes y kits festivos. Aparta o compra por WhatsApp.',
        'currenciesAccepted' => 'MXN',
        'areaServed' => 'MX',
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Catálogo de Punto Bonito',
            'itemListElement' => array_values(array_map(fn ($c) => [
                '@type' => 'OfferCatalog',
                'name' => $c['nombre'],
                'url' => url('/categoria/' . $c['slug']),
            ], categorias_activas())),
        ],
    ];
    $tienda['sameAs'] = array_values(TIENDA_REDES);
    $tienda['priceRange'] = '$';
    $tienda['openingHoursSpecification'] = array_map(fn ($f) => [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => $f[0],
        'opens' => $f[2],
        'closes' => $f[3],
    ], TIENDA_HORARIO);
    $tienda['hasMap'] = TIENDA_UBICACION;
    $tienda['address'] = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => TIENDA_DIRECCION . ', ' . TIENDA_COLONIA,
        'postalCode' => TIENDA_CP,
        'addressLocality' => (string) (cfg('ciudad') ?: 'San Francisco de Campeche'),
        'addressRegion' => (string) (cfg('estado') ?: 'Campeche'),
        'addressCountry' => 'MX',
    ]);
    $tel = preg_replace('/\D/', '', (string) cfg('whatsapp'));
    if (whatsapp_configurado()) {
        $tienda['telephone'] = '+' . $tel;
    }
    return $tienda;
}

/** Nombre del sitio para Google (el que aparece arriba de cada resultado). */
function jsonld_sitio(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'Punto Bonito',
        'url' => url('/'),
        'inLanguage' => 'es-MX',
        'publisher' => ['@id' => url('/#tienda')],
        'creator' => ['@type' => 'Organization', 'name' => 'Favzstudio', 'url' => 'https://favzstudio.com'],
    ];
}

/** Lista de los productos que muestra una página (categorías y búsqueda). */
function jsonld_lista(array $productos, string $nombre): array
{
    $items = [];
    foreach (array_values($productos) as $i => $p) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => producto_url($p, true), 'name' => $p['nombre']];
    }
    return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $nombre, 'itemListElement' => $items];
}

function jsonld_preguntas(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags(str_replace('</p>', ' ', $f[1])))],
        ], preguntas_frecuentes()),
    ];
}

/* ---------- Consultas del catálogo público ---------- */
const SQL_ORDEN_PUBLICO = "CASE estado WHEN 'disponible' THEN 0 WHEN 'apartado' THEN 1 ELSE 2 END, creado_en DESC, id DESC";

function like(string $texto): string
{
    // "!" es el carácter de escape (ESCAPE '!'): funciona igual en MySQL y SQLite.
    // Una diagonal invertida no sirve: MySQL la toma como escape dentro de las comillas.
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto) . '%';
}

/** Cantidad de productos visibles por categoría, p. ej. ['BOL' => 12, 'TAZ' => 4, ...]. */
function contar_por_categoria(): array
{
    $st = db()->prepare('SELECT categoria, COUNT(*) AS n FROM productos WHERE ' . SQL_VISIBLE . ' GROUP BY categoria');
    $st->execute([':limite' => limite_vendidas()]);
    $conteo = array_fill_keys(array_keys(CATEGORIAS), 0);
    foreach ($st as $fila) {
        if (isset($conteo[$fila['categoria']])) {
            $conteo[$fila['categoria']] = (int) $fila['n'];
        }
    }
    return $conteo;
}

function colores_visibles(?string $categoria = null): array
{
    $sql = "SELECT DISTINCT color FROM productos WHERE color <> '' AND " . SQL_VISIBLE;
    $params = [':limite' => limite_vendidas()];
    if ($categoria) {
        $sql .= ' AND categoria = :categoria';
        $params[':categoria'] = $categoria;
    }
    $st = db()->prepare($sql . ' ORDER BY color');
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

const ORDENES = [
    'nuevos' => 'Más nuevos',
    'menor' => 'Precio: menor a mayor',
    'mayor' => 'Precio: mayor a menor',
];

/** Búsqueda paginada. $categoria puede ser una clave ('BOL') o varias (['BOL', 'ART']). Devuelve [lista de productos, total]. */
function buscar_productos(string|array|null $categoria, string $q, string $color, int $pagina, int $porPagina, string $orden = 'nuevos'): array
{
    $where = [SQL_VISIBLE];
    $params = [':limite' => limite_vendidas()];
    if (is_array($categoria) && count($categoria) === 1) {
        $categoria = $categoria[0];
    }
    if (is_array($categoria) && $categoria) {
        $marcas = [];
        foreach (array_values($categoria) as $i => $c) {
            $marcas[] = ':cat' . $i;
            $params[':cat' . $i] = $c;
        }
        $where[] = 'categoria IN (' . implode(', ', $marcas) . ')';
    } elseif (is_string($categoria) && $categoria !== '') {
        $where[] = 'categoria = :categoria';
        $params[':categoria'] = $categoria;
    }
    if ($color !== '') {
        $where[] = 'color = :color';
        $params[':color'] = $color;
    }
    if ($q !== '') {
        // "bolso", "Bolsos" o "taza" también encuentran todo lo de esa categoría.
        $enCategorias = [];
        $qSimple = slug($q);
        foreach (categorias_activas() as $clave => $c) {
            if (strlen($qSimple) >= 3 && (str_starts_with($c['slug'], $qSimple) || str_starts_with(slug($c['singular']), $qSimple))) {
                $enCategorias[] = $clave;
            }
        }
        $porCategoria = $enCategorias ? " OR categoria IN ('" . implode("','", $enCategorias) . "')" : '';
        $where[] = "(nombre LIKE :q1 ESCAPE '!' OR color LIKE :q2 ESCAPE '!' OR codigo LIKE :q3 ESCAPE '!' OR descripcion LIKE :q4 ESCAPE '!'$porCategoria)";
        $params[':q1'] = $params[':q2'] = $params[':q3'] = $params[':q4'] = like($q);
    }
    $condicion = implode(' AND ', $where);

    $st = db()->prepare("SELECT COUNT(*) FROM productos WHERE $condicion");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $offset = max(0, ($pagina - 1) * $porPagina);
    $st = db()->prepare("SELECT * FROM productos WHERE $condicion ORDER BY " . orden_sql($orden) . " LIMIT $porPagina OFFSET $offset");
    $st->execute($params);
    return [array_map('normaliza_producto', $st->fetchAll()), $total];
}

/** Orden del catálogo: primero lo disponible; después, lo que eligió la clienta. Los productos sin precio van al final. */
function orden_sql(string $orden): string
{
    $estado = "CASE estado WHEN 'disponible' THEN 0 WHEN 'apartado' THEN 1 ELSE 2 END";
    if ($orden === 'menor') {
        return "$estado, CASE WHEN precio IS NULL THEN 1 ELSE 0 END, precio ASC, id DESC";
    }
    if ($orden === 'mayor') {
        return "$estado, CASE WHEN precio IS NULL THEN 1 ELSE 0 END, precio DESC, id DESC";
    }
    return SQL_ORDEN_PUBLICO;
}

/** ¿Es nuevo? (subido en los últimos días de 'dias_nuevo'). */
function es_nuevo(array $p): bool
{
    return $p['estado'] === 'disponible' && strtotime($p['creado_en']) >= time() - (int) cfg('dias_nuevo', 7) * 86400;
}

/**
 * Busca un producto por su código. Si el código se cambió en el panel, también lo encuentra
 * con el código viejo (enlaces compartidos, carritos guardados, pagos en curso).
 */
function producto_por_codigo(string $codigo): ?array
{
    $codigo = strtoupper($codigo);
    $st = db()->prepare('SELECT * FROM productos WHERE codigo = :c');
    $st->execute([':c' => $codigo]);
    $p = $st->fetch();
    if (!$p && ($nuevo = ajuste('sku_' . $codigo)) !== null && $nuevo !== $codigo) {
        $st->execute([':c' => $nuevo]);
        $p = $st->fetch();
    }
    return $p ? normaliza_producto($p) : null;
}

/** Formato de los códigos: 1 a 3 letras, guion y número (BOL-0001). */
function codigo_valido(string $codigo): bool
{
    return preg_match('/^[A-Z]{1,3}-\d{1,6}$/', $codigo) === 1;
}

/**
 * Cambia el código (SKU) de un producto y lo pasa a todo lo que ya lo usa: pagos, pedidos
 * y carritos registrados, para no perder el historial. El código viejo queda apuntando al
 * nuevo, así los enlaces que ya se compartieron siguen funcionando.
 * Lanza RuntimeException con un mensaje para la usuaria si no se puede.
 */
function cambiar_codigo(int $id, string $nuevo): string
{
    $nuevo = strtoupper(trim($nuevo));
    if (!codigo_valido($nuevo)) {
        throw new RuntimeException('El código debe tener letras, un guion y número, por ejemplo BOL-0012.');
    }
    $pdo = db();
    $st = $pdo->prepare('SELECT id, codigo FROM productos WHERE id = :id');
    $st->execute([':id' => $id]);
    $viejo = (string) ($st->fetch()['codigo'] ?? '');
    if ($viejo === '' || $viejo === $nuevo) {
        return $viejo;
    }
    $st = $pdo->prepare('SELECT id FROM productos WHERE codigo = :c AND id <> :id');
    $st->execute([':c' => $nuevo, ':id' => $id]);
    if ($st->fetch()) {
        throw new RuntimeException("El código $nuevo ya lo tiene otro producto. Elige otro.");
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE productos SET codigo = :n, actualizado_en = :a WHERE id = :id')
            ->execute([':n' => $nuevo, ':a' => ahora(), ':id' => $id]);
        $pdo->prepare('UPDATE pagos SET codigo = :n WHERE codigo = :v')->execute([':n' => $nuevo, ':v' => $viejo]);
        $pdo->prepare('UPDATE pedidos SET codigo = :n WHERE codigo = :v')->execute([':n' => $nuevo, ':v' => $viejo]);
        // Pedidos del carrito: la lista de artículos guarda [{"c":"BOL-0001","n":2}, …].
        $st = $pdo->prepare('SELECT id, articulos FROM pedidos WHERE articulos LIKE :q');
        $st->execute([':q' => '%"' . $viejo . '"%']);
        $upd = $pdo->prepare('UPDATE pedidos SET articulos = :ar WHERE id = :id');
        foreach ($st->fetchAll() as $ped) {
            $lista = json_decode((string) $ped['articulos'], true);
            if (!is_array($lista)) {
                continue;
            }
            foreach ($lista as &$a) {
                if (strtoupper((string) ($a['c'] ?? '')) === $viejo) {
                    $a['c'] = $nuevo;
                }
            }
            unset($a);
            $upd->execute([':ar' => json_encode($lista), ':id' => $ped['id']]);
        }
        // El código viejo (y los que ya apuntaban a él) llevan al nuevo; el nuevo deja de ser un alias.
        $pdo->prepare("UPDATE ajustes SET valor = :n WHERE valor = :v AND clave LIKE :p ESCAPE '!'")
            ->execute([':n' => $nuevo, ':v' => $viejo, ':p' => 'sku!_%']);
        $pdo->prepare('DELETE FROM ajustes WHERE clave = :c')->execute([':c' => 'sku_' . $nuevo]);
        $pdo->prepare('DELETE FROM ajustes WHERE clave = :c')->execute([':c' => 'sku_' . $viejo]);
        $pdo->prepare('INSERT INTO ajustes (clave, valor) VALUES (:c, :v)')->execute([':c' => 'sku_' . $viejo, ':v' => $nuevo]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    unset($GLOBALS['AJUSTES']);
    return $viejo;
}

function producto_visible(array $p): bool
{
    if (!empty(CATEGORIAS[$p['categoria']]['oculta'])) {
        return false;
    }
    return $p['estado'] !== 'vendido' || ($p['vendido_en'] !== null && $p['vendido_en'] >= limite_vendidas());
}

/* ---------- Alta y validación de productos (formulario y carga masiva) ---------- */
const CAMPOS_PRODUCTO = ['nombre', 'color', 'categoria', 'precio', 'costo', 'cantidad', 'vendidas', 'detalle', 'descripcion', 'whatsapp_catalogo'];
const CANTIDAD_MAXIMA = 999;

function leer_campos_producto(array $src): array
{
    $f = [];
    foreach (CAMPOS_PRODUCTO as $campo) {
        $f[$campo] = trim((string) ($src[$campo] ?? ''));
    }
    $f['categoria'] = strtoupper($f['categoria']);
    $f['precio'] = preg_replace('/[^\d]/', '', $f['precio']);
    $f['cantidad'] = preg_replace('/[^\d]/', '', $f['cantidad']);
    $f['cantidad'] = $f['cantidad'] === '' ? '1' : $f['cantidad'];
    $f['vendidas'] = (string) min(99999, (int) preg_replace('/[^\d]/', '', $f['vendidas']));
    return $f;
}

function validar_producto(array $f): array
{
    $errores = [];
    if ($f['nombre'] === '' || mb_strlen($f['nombre']) > 120) {
        $errores[] = 'Escribe el nombre del producto (máximo 120 letras).';
    }
    if (!isset(CATEGORIAS[$f['categoria']])) {
        $errores[] = 'Elige la categoría.';
    }
    if (mb_strlen($f['color']) > 60 || mb_strlen($f['detalle']) > 60) {
        $errores[] = 'El color y el detalle deben ser cortos (máximo 60 letras).';
    }
    if (mb_strlen($f['descripcion']) > 1000) {
        $errores[] = 'La descripción es muy larga (máximo 1000 letras).';
    }
    if ((int) $f['cantidad'] < 1 || (int) $f['cantidad'] > CANTIDAD_MAXIMA) {
        $errores[] = 'La cantidad debe ser de 1 a ' . CANTIDAD_MAXIMA . ' piezas.';
    }
    if ($f['costo'] !== '' && leer_costo($f['costo']) === null) {
        $errores[] = 'Revisa el costo de compra: escribe sólo el número, por ejemplo 85 o 18.50.';
    }
    if ($f['precio'] !== '' && (int) $f['precio'] > 1000000) {
        $errores[] = 'Revisa el precio.';
    }
    if ($f['whatsapp_catalogo'] !== '' && !enlace_catalogo_valido($f['whatsapp_catalogo'])) {
        $errores[] = 'El enlace del catálogo de WhatsApp debe empezar con https://wa.me/p/ (cópialo con “Compartir” desde el artículo en WhatsApp Business).';
    }
    return $errores;
}

/** Revisa la foto subida. Devuelve [hay foto (bool), lista de errores]. */
function validar_archivo_foto(?array $archivo, bool $obligatoria): array
{
    $hayFoto = $archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $errores = [];
    if ($hayFoto && $archivo['error'] !== UPLOAD_ERR_OK) {
        $errores[] = in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'La foto pesa demasiado. Intenta con otra.'
            : 'No se pudo subir la foto. Intenta de nuevo.';
    } elseif ($hayFoto && !is_uploaded_file($archivo['tmp_name'])) {
        $errores[] = 'No se pudo subir la foto. Intenta de nuevo.';
    }
    if ($obligatoria && !$hayFoto) {
        $errores[] = 'Agrega la foto del producto.';
    }
    return [$hayFoto, $errores];
}

/**
 * Da de alta un producto nuevo: lo guarda, le asigna código (BOL-0001) y procesa la foto.
 * Devuelve el código. Lanza RuntimeException (mensaje para la usuaria) o PDOException.
 */
function crear_producto(array $f, string $rutaFoto): string
{
    $pdo = db();
    $ahora = ahora();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO productos (nombre, color, categoria, precio, costo, cantidad, detalle, descripcion, whatsapp_catalogo, foto, estado, creado_en, actualizado_en)
            VALUES (:nombre, :color, :categoria, :precio, :costo, :cantidad, :detalle, :descripcion, :wacat, '', 'disponible', :creado, :act)")->execute([
            ':nombre' => $f['nombre'],
            ':color' => $f['color'],
            ':categoria' => $f['categoria'],
            ':precio' => $f['precio'] === '' ? null : (int) $f['precio'],
            ':costo' => leer_costo($f['costo'] ?? ''),
            ':cantidad' => (int) $f['cantidad'],
            ':detalle' => $f['detalle'],
            ':descripcion' => $f['descripcion'],
            ':wacat' => $f['whatsapp_catalogo'] ?? '',
            ':creado' => $ahora,
            ':act' => $ahora,
        ]);
        $id = (int) $pdo->lastInsertId();
        $codigo = sprintf('%s-%04d', $f['categoria'], $id);
        $foto = guardar_foto($rutaFoto, $codigo, $f['nombre']);
        $pdo->prepare('UPDATE productos SET codigo = :c, foto = :f WHERE id = :id')
            ->execute([':c' => $codigo, ':f' => $foto, ':id' => $id]);
        $pdo->commit();
        return $codigo;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (isset($foto)) {
            borrar_foto($foto);
        }
        throw $ex;
    }
}

function colores_sugeridos(): array
{
    return array_values(array_unique(array_merge(
        db()->query("SELECT DISTINCT color FROM productos WHERE color <> '' ORDER BY color")->fetchAll(PDO::FETCH_COLUMN),
        ['Rosa', 'Fucsia', 'Rojo', 'Vino', 'Naranja', 'Amarillo', 'Verde', 'Menta', 'Azul', 'Azul marino', 'Turquesa', 'Morado', 'Lila', 'Negro', 'Blanco', 'Beige', 'Café', 'Dorado', 'Plateado', 'Multicolor', 'Floral', 'Estampado']
    )));
}

/* ---------- "¿Quizás buscabas…?" en el buscador ---------- */
/**
 * Errores comunes al escribir → palabra correcta. Se pueden agregar más aquí (todo en minúsculas, sin acentos).
 */
const CORRECCIONES_BUSQUEDA = [
    'tasa' => 'taza', 'tasas' => 'tazas', 'tazza' => 'taza',
    'stanly' => 'stanley', 'stanli' => 'stanley', 'stenley' => 'stanley', 'estanley' => 'stanley', 'standley' => 'stanley', 'stanlei' => 'stanley',
    'dizney' => 'disney', 'disny' => 'disney', 'disnei' => 'disney', 'disnay' => 'disney', 'dysney' => 'disney',
    'llabero' => 'llavero', 'llaberos' => 'llaveros', 'yavero' => 'llavero', 'yaveros' => 'llaveros', 'llavro' => 'llavero',
    'bolza' => 'bolsa', 'bolzo' => 'bolso', 'volso' => 'bolso', 'volsa' => 'bolsa',
    'cosmeticera' => 'cosmetiquera', 'cosmetikera' => 'cosmetiquera', 'cosmetiqera' => 'cosmetiquera',
    'monedera' => 'monedero', 'kartera' => 'cartera',
    'vazo' => 'vaso', 'vazos' => 'vasos', 'thermo' => 'termo', 'thermos' => 'termos',
    'aretez' => 'aretes', 'espeho' => 'espejo',
    'cerapador' => 'separador', 'seperador' => 'separador', 'saparador' => 'separador', 'marcapaginas' => 'separador',
    'jello' => 'hello', 'kiti' => 'kitty', 'kity' => 'kitty', 'cinamoroll' => 'cinnamoroll', 'cinamorol' => 'cinnamoroll',
];

/** Distancia entre dos palabras (letras distintas), con soporte de acentos y ñ. */
function distancia_palabras(string $a, string $b): int
{
    $a = preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY);
    $b = preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY);
    $prev = range(0, count($b));
    foreach ($a as $i => $ca) {
        $act = [$i + 1];
        foreach ($b as $j => $cb) {
            $act[] = min($prev[$j + 1] + 1, $act[$j] + 1, $prev[$j] + ($ca === $cb ? 0 : 1));
        }
        $prev = $act;
    }
    return end($prev);
}

/**
 * Si la búsqueda parece tener un error de escritura, devuelve la búsqueda corregida; si no, null.
 * - Primero revisa la lista CORRECCIONES_BUSQUEDA (siempre).
 * - Si $sinResultados, compara cada palabra con las de las categorías y los nombres de los productos.
 */
function sugerir_busqueda(string $q, bool $sinResultados): ?string
{
    $palabras = preg_split('/\s+/u', mb_strtolower(trim($q)), -1, PREG_SPLIT_NO_EMPTY);
    if (!$palabras) {
        return null;
    }
    $vocabulario = null;
    $cambio = false;
    foreach ($palabras as $i => $w) {
        $simple = str_replace('-', '', slug($w));
        if (isset(CORRECCIONES_BUSQUEDA[$simple]) && CORRECCIONES_BUSQUEDA[$simple] !== $simple) {
            $palabras[$i] = CORRECCIONES_BUSQUEDA[$simple];
            $cambio = true;
            continue;
        }
        if (!$sinResultados || mb_strlen($simple) < 4) {
            continue;
        }
        if ($vocabulario === null) {
            $vocabulario = [];
            foreach (categorias_activas() as $c) {
                $vocabulario[slug($c['slug'])] = true;
                $vocabulario[slug($c['singular'])] = true;
            }
            $st = db()->prepare('SELECT nombre FROM productos WHERE ' . SQL_VISIBLE);
            $st->execute([':limite' => limite_vendidas()]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $nombre) {
                foreach (explode('-', slug((string) $nombre, 200)) as $v) {
                    if (strlen($v) >= 4) {
                        $vocabulario[$v] = true;
                    }
                }
            }
        }
        if (isset($vocabulario[$simple])) {
            continue;
        }
        $mejor = null;
        $tope = mb_strlen($simple) <= 5 ? 1 : 2;
        foreach (array_keys($vocabulario) as $v) {
            $d = distancia_palabras($simple, (string) $v);
            if ($d <= $tope && ($mejor === null || $d < $mejor[1])) {
                $mejor = [(string) $v, $d];
            }
        }
        if ($mejor) {
            $palabras[$i] = $mejor[0];
            $cambio = true;
        }
    }
    return $cambio ? implode(' ', $palabras) : null;
}

/* ---------- Ajustes que se cambian desde el panel ---------- */
function ajuste(string $clave): ?string
{
    if (!array_key_exists('AJUSTES', $GLOBALS)) {
        $GLOBALS['AJUSTES'] = [];
        try {
            $GLOBALS['AJUSTES'] = db()->query('SELECT clave, valor FROM ajustes')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            // Sin base de datos todavía: se usan los valores de config.php.
        }
    }
    $v = $GLOBALS['AJUSTES'][$clave] ?? null;
    return $v === null || $v === '' ? null : (string) $v;
}

function guardar_ajuste(string $clave, string $valor): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM ajustes WHERE clave = :c')->execute([':c' => $clave]);
    if ($valor !== '') {
        $pdo->prepare('INSERT INTO ajustes (clave, valor) VALUES (:c, :v)')->execute([':c' => $clave, ':v' => $valor]);
    }
    unset($GLOBALS['AJUSTES']);
}

/* ---------- Pagos en línea con Mercado Pago (Checkout Pro) ----------
 * Se activa solo cuando en el panel (Ajustes) se guarda el Access Token de producción.
 * Flujo: botón "Pagar en línea" → /pagar.php crea la orden en Mercado Pago y manda a la clienta a pagar →
 * Mercado Pago avisa a /mp-aviso.php → si el pago está aprobado, se apartan las piezas pagadas y
 * el pago aparece en /admin/pagos.php. La entrega se coordina por WhatsApp como siempre.
 */
function mp_configurado(): bool
{
    if ((string) cfg('mp_access_token', '') === '') {
        return false;
    }
    // En modo prueba el botón "Pagar en línea" solo lo ve la dueña con su sesión del panel abierta.
    return !mp_modo_prueba() || mp_ve_admin();
}

/* ---------- Google Analytics (GA4) ----------
 * Se activa cuando en el panel (Ajustes) se pega el ID de medición (G-XXXXXXX).
 * /ga.php carga Google Analytics y cuenta los clics a WhatsApp, al carrito y a Mercado Pago.
 * Las visitas de quien tiene abierto el panel no se cuentan, para no inflar las estadísticas.
 */
function ga_id(): ?string
{
    $id = strtoupper(trim((string) ajuste('ga_id')));
    return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : null;
}

function ga_activo(): bool
{
    return ga_id() !== null && !mp_ve_admin();
}

/** ¿Está conectado Mercado Pago con credenciales de prueba? */
function mp_modo_prueba(): bool
{
    return (string) cfg('mp_access_token', '') !== '' && ajuste('mp_modo') === 'prueba';
}

/** ¿Quien ve la página tiene abierta la sesión del panel? (sin crear sesión para las demás visitas) */
function mp_ve_admin(): bool
{
    static $ve = null;   // se calcula una vez, antes de mandar la página (la sesión necesita encabezados)
    return $ve ??= isset($_COOKIE['puntobonito_admin']) && usuario_actual() !== null;
}

/** Llama a la API de Mercado Pago. Devuelve [código HTTP, respuesta como arreglo]. */
function mp_api(string $metodo, string $ruta, ?array $datos = null): array
{
    $url = 'https://api.mercadopago.com' . $ruta;
    $cabeceras = [
        'Authorization: Bearer ' . cfg('mp_access_token', ''),
        'Content-Type: application/json',
    ];
    if ($metodo === 'POST') {
        $cabeceras[] = 'X-Idempotency-Key: ' . bin2hex(random_bytes(16));
    }
    $cuerpo = $datos !== null ? json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $cabeceras,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($cuerpo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $cuerpo);
        }
        $resp = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => $metodo, 'header' => implode("\r\n", $cabeceras), 'content' => (string) $cuerpo,
            'timeout' => 20, 'ignore_errors' => true,
        ]]);
        $resp = @file_get_contents($url, false, $ctx);
        $codigo = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 0;
    }
    $json = is_string($resp) ? json_decode($resp, true) : null;
    return [$codigo, is_array($json) ? $json : []];
}

/** Crea la orden de pago de un producto y devuelve la liga de pago (o null si falla). */
function mp_crear_pago(array $p, int $piezas, ?array $pedido = null): ?string
{
    $cat = CATEGORIAS[$p['categoria']];
    [$codigo, $r] = mp_api('POST', '/checkout/preferences', [
        'items' => [[
            'id' => $p['codigo'],
            'title' => mb_substr($p['nombre'], 0, 200),
            'description' => $cat['singular'] . ' · Punto Bonito · ' . $p['codigo'],
            'picture_url' => url(foto_url($p)),
            'category_id' => 'others',
            'quantity' => $piezas,
            'currency_id' => 'MXN',
            'unit_price' => (float) $p['precio'],
        ]],
        'external_reference' => $p['codigo'] . '*' . $piezas . ($pedido ? '*' . $pedido['id'] : ''),
        ...($pedido && !mp_modo_prueba() ? ['payer' => [
            'name' => $pedido['nombre'],
            'phone' => ['area_code' => '52', 'number' => $pedido['telefono']],
        ]] : []),
        'statement_descriptor' => 'PUNTO BONITO',
        'back_urls' => [
            'success' => url('/pago.php?r=aprobado'),
            'pending' => url('/pago.php?r=pendiente'),
            'failure' => url('/pago.php?r=fallido'),
        ],
        'auto_return' => 'approved',
        'notification_url' => url('/mp-aviso.php'),
    ]);
    if ($codigo < 200 || $codigo >= 300) {
        mp_anotar_error('crear el pago', $codigo, $r);
        return null;
    }
    // Con tokens TEST- Mercado Pago usa la página de pago de pruebas (sandbox).
    if (str_starts_with((string) cfg('mp_access_token', ''), 'TEST-') && !empty($r['sandbox_init_point'])) {
        return $r['sandbox_init_point'];
    }
    return $r['init_point'] ?? null;
}

/**
 * Revisa un pago con Mercado Pago (nunca se confía en lo que llega en el aviso) y lo guarda.
 * Si está aprobado por primera vez, aparta las piezas pagadas. Devuelve el pago guardado o null.
 */
function mp_registrar_pago(string $pagoId): ?array
{
    if (!preg_match('/^\d{1,30}$/', $pagoId) || (string) cfg('mp_access_token', '') === '') {
        return null;
    }
    [$codigo, $r] = mp_api('GET', '/v1/payments/' . $pagoId);
    if ($codigo !== 200 || empty($r['id'])) {
        mp_anotar_error('consultar el pago ' . $pagoId, $codigo, $r);
        return null;
    }
    $ref = (string) ($r['external_reference'] ?? '');
    $articulos = [];   // [[codigo, piezas], …] que se apartan al aprobarse
    if (preg_match('/^PED-(\d{1,10})$/', $ref, $m)) {
        // Pago del carrito: los productos vienen del pedido guardado.
        $pedidoId = (int) $m[1];
        $pedido = pedido_por_id($pedidoId);
        if (!$pedido) {
            guardar_ajuste('mp_ultimo_error', date('d/m/Y H:i') . " · El pago $pagoId es del pedido $pedidoId, pero ese pedido no existe en la tienda");
            return null;
        }
        foreach (articulos_pedido($pedido) as [$c, $n]) {
            $articulos[] = [$c, $n];
        }
        [$codigoProd, $piezas] = ['VARIOS', array_sum(array_column($articulos, 1))];
    } elseif (preg_match('/^PRUEBA-\d{1,12}$/', $ref)) {
        // Cobro de revisión de Ajustes: se registra y avisa por correo, pero no aparta nada.
        [$codigoProd, $piezas, $pedidoId] = ['PRUEBA', 1, null];
    } elseif (preg_match('/^([A-Za-z]{1,3}-\d{1,6})\*(\d{1,3})(?:\*(\d{1,10}))?$/', $ref, $m)) {
        [$codigoProd, $piezas] = [strtoupper($m[1]), max(1, (int) $m[2])];
        $pedidoId = !empty($m[3]) ? (int) $m[3] : null;
        $articulos[] = [$codigoProd, $piezas];
    } else {
        return null;   // pago que no es de la tienda (por ejemplo, un cobro hecho desde la app)
    }
    $estado = (string) ($r['status'] ?? 'desconocido');
    $cliente = trim(((string) ($r['payer']['first_name'] ?? '')) . ' ' . ((string) ($r['payer']['last_name'] ?? '')));
    $correo = (string) ($r['payer']['email'] ?? '');
    $cliente = mb_substr(trim($cliente . ($correo !== '' ? ' · ' . $correo : '')), 0, 160);
    $monto = (float) ($r['transaction_amount'] ?? 0);
    $ordenId = preg_replace('/\D/', '', (string) ($r['order']['id'] ?? ''));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM pagos WHERE pago_id = :id');
        $st->execute([':id' => (string) $r['id']]);
        $antes = $st->fetch();
        $ahora = ahora();
        if ($antes) {
            $pdo->prepare('UPDATE pagos SET estado = :e, cliente = :cl, monto = :m, pedido_id = :pe, orden_id = :o, actualizado_en = :a WHERE id = :id')
                ->execute([':e' => $estado, ':cl' => $cliente, ':m' => $monto, ':pe' => $pedidoId, ':o' => $ordenId, ':a' => $ahora, ':id' => $antes['id']]);
        } else {
            $pdo->prepare('INSERT INTO pagos (pago_id, pedido_id, orden_id, codigo, piezas, monto, estado, cliente, creado_en, actualizado_en)
                    VALUES (:id, :pe, :o, :c, :p, :m, :e, :cl, :a, :a2)')
                ->execute([':id' => (string) $r['id'], ':pe' => $pedidoId, ':o' => $ordenId, ':c' => $codigoProd, ':p' => $piezas, ':m' => $monto,
                    ':e' => $estado, ':cl' => $cliente, ':a' => $ahora, ':a2' => $ahora]);
        }
        // Se apartan las piezas una sola vez: cuando el pago pasa a "approved".
        $recienAprobado = $estado === 'approved' && (!$antes || $antes['estado'] !== 'approved');
        if ($recienAprobado) {
            foreach ($articulos as [$c, $n]) {
                $prod = producto_por_codigo($c);
                if ($prod && $prod['estado'] !== 'vendido') {
                    guardar_piezas($prod, $prod['cantidad'], min($prod['cantidad'], $prod['apartadas'] + $n), $prod['vendidas']);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('Mercado Pago: no se pudo guardar el pago ' . $pagoId . ': ' . $e->getMessage());
        guardar_ajuste('mp_ultimo_error', date('d/m/Y H:i') . " · No se pudo guardar el pago $pagoId: " . mb_substr($e->getMessage(), 0, 200));
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM pagos WHERE pago_id = :id');
    $st->execute([':id' => (string) $r['id']]);
    $guardado = $st->fetch() ?: null;
    if ($guardado && $recienAprobado) {
        avisar_pago_por_correo($guardado);   // una sola vez por pago
    }
    return $guardado;
}

/** Guarda el último error de Mercado Pago para verlo en Ajustes (y en el log del servidor). */
function mp_anotar_error(string $que, int $codigo, array $r): void
{
    $detalle = (string) ($r['message'] ?? $r['error'] ?? '');
    if (!empty($r['cause'][0]['description'])) {
        $detalle .= ' · ' . $r['cause'][0]['description'];
    }
    error_log('Mercado Pago: no se pudo ' . $que . ' (' . $codigo . ') ' . json_encode($r));
    guardar_ajuste('mp_ultimo_error', date('d/m/Y H:i') . " · No se pudo $que (código $codigo)" . ($detalle !== '' ? ': ' . mb_substr($detalle, 0, 200) : ''));
}

/* ---------- Aviso por correo de cada venta en línea ---------- */

/** Manda un correo de texto con mail() del hosting. Devuelve true si el servidor lo aceptó. */
function enviar_correo(string $para, string $asunto, string $texto): bool
{
    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $host = parse_url((string) cfg('sitio_url'), PHP_URL_HOST) ?: 'puntobonito.store';
    $host = preg_replace('/^www\./', '', (string) $host);
    $de = 'avisos@' . $host;
    $cabeceras = implode("\r\n", [
        'From: ' . mb_encode_mimeheader('Punto Bonito', 'UTF-8') . ' <' . $de . '>',
        'Reply-To: ' . $de,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);
    try {
        return @mail($para, mb_encode_mimeheader($asunto, 'UTF-8'), $texto, $cabeceras, '-f' . $de);
    } catch (Throwable $e) {
        error_log('No se pudo mandar el correo: ' . $e->getMessage());
        return false;
    }
}

/** Correo a la dueña cuando se aprueba un pago: productos, total y datos de quien compró. */
function avisar_pago_por_correo(array $pago): bool
{
    $para = (string) ajuste('correo_avisos');
    if ($para === '') {
        return false;
    }
    $pedido = pedido_por_id($pago['pedido_id'] !== null ? (int) $pago['pedido_id'] : null);
    $lineas = [];
    foreach ($pedido ? articulos_pedido($pedido) : [[$pago['codigo'], (int) $pago['piezas']]] as [$c, $n]) {
        if ($c === 'PRUEBA') {
            $lineas[] = '• Cobro de prueba de $10 (Revisar la conexión, en Ajustes)';
            continue;
        }
        $pr = producto_por_codigo($c);
        $lineas[] = '• ' . $n . ' × ' . ($pr ? $pr['nombre'] : 'Producto') . ' (' . $c . ')'
            . ($pr && $pr['precio'] !== null ? ' · ' . precio((int) round($pr['precio'] * $n)) : '');
    }
    $texto = 'Hola, tienes una nueva venta en línea en Punto Bonito.' . "\n\n"
        . "Productos:\n" . implode("\n", $lineas) . "\n\n"
        . 'Total pagado: ' . precio((int) round((float) $pago['monto'])) . "\n"
        . 'Operación de Mercado Pago: ' . $pago['pago_id'] . (mp_modo_prueba() ? ' (PAGO DE PRUEBA)' : '') . "\n\n";
    if ($pedido) {
        $texto .= 'Nombre: ' . $pedido['nombre'] . "\n"
            . 'WhatsApp: ' . telefono_bonito($pedido['telefono']) . "\n"
            . ($pedido['nota'] !== '' ? 'Nota: ' . $pedido['nota'] . "\n" : '')
            . 'Escribirle por WhatsApp: https://wa.me/52' . $pedido['telefono'] . "\n";
    }
    if ($pago['cliente'] !== '') {
        $texto .= 'Datos en Mercado Pago: ' . $pago['cliente'] . "\n";
    }
    $texto .= "\n" . ($pago['codigo'] === 'PRUEBA' ? '' : 'Las piezas ya quedaron apartadas. ') . 'Ver todos los pagos: ' . url('/admin/pagos.php') . "\n";
    $asunto = (mp_modo_prueba() ? '[Prueba] ' : '') . 'Nueva venta en Punto Bonito' . ($pedido ? ' - ' . $pedido['nombre'] : '');
    $ok = enviar_correo($para, $asunto, $texto);
    guardar_ajuste('correo_ultimo', date('d/m/Y H:i') . ' · ' . ($ok ? 'enviado' : 'NO se pudo enviar') . ' el aviso del pago ' . $pago['pago_id'] . ' a ' . $para);
    return $ok;
}

/** Busca en Mercado Pago los pagos de los últimos días y registra los de la tienda (por si algún aviso no llegó). */
function mp_buscar_pagos_recientes(int $dias = 7): int
{
    $desde = gmdate('Y-m-d\TH:i:s.000\Z', time() - $dias * 86400);
    $hasta = gmdate('Y-m-d\TH:i:s.000\Z', time() + 3600);
    [$cod, $r] = mp_api('GET', '/v1/payments/search?' . http_build_query([
        'sort' => 'date_created', 'criteria' => 'desc', 'range' => 'date_created',
        'begin_date' => $desde, 'end_date' => $hasta, 'limit' => 50,
    ]));
    if ($cod !== 200) {
        mp_anotar_error('buscar pagos recientes', $cod, $r);
        return -1;
    }
    $n = 0;
    foreach ((array) ($r['results'] ?? []) as $pg) {
        $ref = (string) ($pg['external_reference'] ?? '');
        if ($ref !== '' && preg_match('/^(PED-\d+|PRUEBA-\d+|[A-Za-z]{1,3}-\d{1,6}\*\d{1,3}(\*\d+)?)$/', $ref) && mp_registrar_pago((string) ($pg['id'] ?? ''))) {
            $n++;
        }
    }
    return $n;
}

/* ---------- Carrito ----------
 * El carrito vive en el navegador de la clienta (localStorage) como "BOL-0001*2,TAZ-0003*1".
 * El servidor siempre vuelve a revisar precios y piezas libres antes de cobrar.
 */
const CARRITO_MAX = 30;

/** ¿Se muestra el carrito? A todas si la dueña lo activó en Ajustes; si no, solo a ella (vista previa). */
/** Efectos de temporada que caen sobre la tienda (Panel → Ajustes). Uno a la vez. */
const EFECTOS = [
    'nieve'     => '❄️ Nieve (Navidad)',
    'dorado'    => '✨ Confeti dorado (Año Nuevo)',
    'corazones' => '💖 Corazones (San Valentín)',
    'treboles'  => '☘️ Tréboles (San Patricio)',
    'ajolotes'  => '🩷 Ajolotes rosas',
    'burbujas'  => '🫧 Burbujas de colores',
    'confeti'   => '🎉 Confeti de colores',
    'hojas'     => '🍂 Hojas de otoño',
    'calabazas' => '🎃 Calabazas (Halloween)',
];

/** Efecto que se muestra ahora ('' = apagado). Sin elegir, sale la nieve. */
function efecto_actual(): string
{
    $e = ajuste('efecto') ?? 'nieve';
    return isset(EFECTOS[$e]) ? $e : '';
}

function carrito_visible(): bool
{
    return ajuste('carrito') === 'publico' || mp_ve_admin();
}

/** Lee "BOL-0001*2,TAZ-0003*1" y devuelve [['p' => producto, 'n' => piezas, 'ok' => bool, 'motivo' => ''], …]. */
function leer_carrito(string $texto): array
{
    $lineas = [];
    foreach (array_slice(explode(',', $texto), 0, CARRITO_MAX) as $parte) {
        if (!preg_match('/^([A-Za-z]{1,3}-\d{1,6})\*(\d{1,2})$/', trim($parte), $m)) {
            continue;
        }
        $codigo = strtoupper($m[1]);
        if (isset($lineas[$codigo])) {
            continue;
        }
        $p = producto_por_codigo($codigo);
        if (!$p || !producto_visible($p)) {
            continue;
        }
        $libres = piezas_libres($p);
        $n = max(1, min((int) $m[2], 10));
        $motivo = '';
        if ($p['estado'] !== 'disponible' || $libres < 1) {
            $motivo = 'Ya no está disponible';
        } elseif ($n > $libres) {
            $n = $libres;
            $motivo = $libres === 1 ? 'Solo queda 1' : "Solo quedan $libres";
        }
        $lineas[$codigo] = ['p' => $p, 'n' => $n, 'ok' => $p['estado'] === 'disponible' && $libres > 0, 'motivo' => $motivo];
    }
    return array_values($lineas);
}

/** Texto del carrito para guardarlo o enviarlo: "BOL-0001*2,TAZ-0003*1" (solo lo disponible). */
function carrito_texto(array $lineas): string
{
    return implode(',', array_map(fn ($l) => $l['p']['codigo'] . '*' . $l['n'], array_filter($lineas, fn ($l) => $l['ok'])));
}

/** Mensaje de WhatsApp con todo el pedido del carrito. */
function mensaje_carrito(array $lineas, string $nombre = ''): string
{
    $txt = '¡Hola, Punto Bonito! 🛍️ Quiero hacer este *pedido*' . ($nombre !== '' ? ' (soy ' . $nombre . ')' : '') . ":\n";
    $total = 0;
    $sinPrecio = false;
    foreach ($lineas as $l) {
        if (!$l['ok']) {
            continue;
        }
        $p = $l['p'];
        $txt .= '• ' . $l['n'] . ' × ' . $p['nombre'] . ' (' . $p['codigo'] . ')';
        if ($p['precio'] !== null) {
            $txt .= ' · ' . precio((int) round($p['precio'] * $l['n']));
            $total += $p['precio'] * $l['n'];
        } else {
            $sinPrecio = true;
        }
        $txt .= "\n";
    }
    $txt .= 'Total: ' . precio((int) round($total)) . ($sinPrecio ? ' + productos con precio por confirmar' : '') . "\n";
    return $txt . '¿Cómo lo aparto o pago y cómo es la entrega?';
}

/** Revisa nombre y WhatsApp. Devuelve [nombre, telefono a 10 dígitos, errores]. */
function validar_contacto(string $nombre, string $telefono): array
{
    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
    $tel = preg_replace('/\D/', '', $telefono);
    if (strlen($tel) === 12 && str_starts_with($tel, '52')) {
        $tel = substr($tel, 2);
    }
    $errores = [];
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) {
        $errores[] = 'Escribe tu nombre (como aparece en WhatsApp está bien).';
    }
    if (strlen($tel) !== 10) {
        $errores[] = 'Escribe tu número de WhatsApp a 10 dígitos, por ejemplo 981 123 4567.';
    }
    return [$nombre, $tel, $errores];
}

/** Guarda el pedido del carrito con los datos de contacto. */
function crear_pedido_carrito(array $lineas, string $nombre, string $telefono, string $nota): array
{
    [$nombre, $tel, $errores] = validar_contacto($nombre, $telefono);
    if ($errores) {
        return ['errores' => $errores];
    }
    $articulos = array_values(array_map(fn ($l) => ['c' => $l['p']['codigo'], 'n' => $l['n']], array_filter($lineas, fn ($l) => $l['ok'])));
    $pdo = db();
    $pdo->prepare('INSERT INTO pedidos (codigo, piezas, nombre, telefono, nota, articulos, creado_en) VALUES (:c, :p, :n, :t, :o, :ar, :a)')
        ->execute([':c' => 'VARIOS', ':p' => array_sum(array_column($articulos, 'n')), ':n' => $nombre, ':t' => $tel,
            ':o' => mb_substr(trim($nota), 0, 200), ':ar' => json_encode($articulos), ':a' => ahora()]);
    return ['id' => (int) $pdo->lastInsertId(), 'nombre' => $nombre, 'telefono' => $tel];
}

/** Productos de un pedido: [[codigo, piezas], …]. Los pedidos de un solo producto también funcionan. */
function articulos_pedido(array $pedido): array
{
    $lista = json_decode((string) ($pedido['articulos'] ?? ''), true);
    if (is_array($lista) && $lista) {
        return array_values(array_filter(array_map(fn ($a) => [strtoupper((string) ($a['c'] ?? '')), max(1, (int) ($a['n'] ?? 1))], $lista),
            fn ($a) => preg_match('/^[A-Z]{1,3}-\d{1,6}$/', $a[0]) === 1));
    }
    return [[$pedido['codigo'], (int) $pedido['piezas']]];
}

/** Crea la orden de Mercado Pago con todos los productos del carrito. Devuelve la liga para pagar. */
function mp_crear_pago_carrito(array $lineas, array $pedido): ?string
{
    $items = [];
    foreach ($lineas as $l) {
        if (!$l['ok'] || $l['p']['precio'] === null) {
            continue;
        }
        $p = $l['p'];
        $items[] = [
            'id' => $p['codigo'],
            'title' => mb_substr($p['nombre'], 0, 200),
            'description' => CATEGORIAS[$p['categoria']]['singular'] . ' · Punto Bonito · ' . $p['codigo'],
            'picture_url' => url(foto_url($p)),
            'category_id' => 'others',
            'quantity' => $l['n'],
            'currency_id' => 'MXN',
            'unit_price' => (float) $p['precio'],
        ];
    }
    if (!$items) {
        return null;
    }
    [$codigo, $r] = mp_api('POST', '/checkout/preferences', [
        'items' => $items,
        'external_reference' => 'PED-' . $pedido['id'],
        // En modo prueba no se mandan datos del comprador: Mercado Pago usa los del comprador de prueba.
        ...(!mp_modo_prueba() ? ['payer' => ['name' => $pedido['nombre'], 'phone' => ['area_code' => '52', 'number' => $pedido['telefono']]]] : []),
        'statement_descriptor' => 'PUNTO BONITO',
        'back_urls' => [
            'success' => url('/pago.php?r=aprobado'),
            'pending' => url('/pago.php?r=pendiente'),
            'failure' => url('/pago.php?r=fallido'),
        ],
        'auto_return' => 'approved',
        'notification_url' => url('/mp-aviso.php'),
    ]);
    if ($codigo < 200 || $codigo >= 300) {
        mp_anotar_error('crear el pago del carrito', $codigo, $r);
        return null;
    }
    if (str_starts_with((string) cfg('mp_access_token', ''), 'TEST-') && !empty($r['sandbox_init_point'])) {
        return $r['sandbox_init_point'];
    }
    return $r['init_point'] ?? null;
}

/** Guarda nombre y WhatsApp de quien va a pagar en línea. Devuelve el pedido o la lista de errores. */
function crear_pedido(array $p, int $piezas, string $nombre, string $telefono, string $nota): array
{
    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
    $tel = preg_replace('/\D/', '', $telefono);
    if (strlen($tel) === 12 && str_starts_with($tel, '52')) {
        $tel = substr($tel, 2);
    }
    $errores = [];
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) {
        $errores[] = 'Escribe tu nombre (como aparece en WhatsApp está bien).';
    }
    if (strlen($tel) !== 10) {
        $errores[] = 'Escribe tu número de WhatsApp a 10 dígitos, por ejemplo 981 123 4567.';
    }
    if ($errores) {
        return ['errores' => $errores];
    }
    $pdo = db();
    $pdo->prepare('INSERT INTO pedidos (codigo, piezas, nombre, telefono, nota, creado_en) VALUES (:c, :p, :n, :t, :o, :a)')
        ->execute([':c' => $p['codigo'], ':p' => $piezas, ':n' => $nombre, ':t' => $tel,
            ':o' => mb_substr(trim($nota), 0, 200), ':a' => ahora()]);
    return ['id' => (int) $pdo->lastInsertId(), 'nombre' => $nombre, 'telefono' => $tel];
}

function pedido_por_id(?int $id): ?array
{
    if (!$id) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM pedidos WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

/** "9811234567" → "981 123 4567". */
function telefono_bonito(string $tel): string
{
    return substr($tel, 0, 3) . ' ' . substr($tel, 3, 3) . ' ' . substr($tel, 6);
}

const ESTADOS_PAGO = [
    'approved' => 'Pagado', 'pending' => 'Pendiente', 'in_process' => 'En revisión', 'authorized' => 'Autorizado',
    'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', 'refunded' => 'Devuelto', 'charged_back' => 'Contracargo',
];

/* ---------- Colecciones ----------
 * Grupos que arma Esti desde el panel (/admin/colecciones.php), p. ej. "Para maestras".
 * Un producto puede estar en varias colecciones y sigue saliendo en su categoría.
 * Se ven en /coleccion/<slug> y como tarjetas en la portada (sólo las que tienen productos a la vista).
 */

/** Todas las colecciones, en el orden elegido. Con $conConteo agrega 'n' (productos a la vista). */
function colecciones(bool $conConteo = false): array
{
    $lista = db()->query('SELECT * FROM colecciones ORDER BY orden, nombre')->fetchAll();
    if ($conConteo && $lista) {
        $st = db()->prepare('SELECT pc.coleccion_id, COUNT(*) AS n FROM producto_coleccion pc
            JOIN productos ON productos.id = pc.producto_id WHERE ' . SQL_VISIBLE . ' GROUP BY pc.coleccion_id');
        $st->execute([':limite' => limite_vendidas()]);
        $n = array_column($st->fetchAll(), 'n', 'coleccion_id');
        foreach ($lista as &$c) {
            $c['n'] = (int) ($n[$c['id']] ?? 0);
        }
        unset($c);
    }
    return $lista;
}

function coleccion_por_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM colecciones WHERE slug = :s');
    $st->execute([':s' => $slug]);
    return $st->fetch() ?: null;
}

function coleccion_url(array $c): string
{
    return '/coleccion/' . $c['slug'];
}

/** Foto de la tarjeta de la colección (o null si no tiene). */
function coleccion_foto(array $c, bool $miniatura = true): ?string
{
    return $c['foto'] === '' ? null : foto_url(['foto' => $c['foto']], $miniatura);
}

/** Ids de las colecciones de un producto. */
function colecciones_de_producto(int $productoId): array
{
    $st = db()->prepare('SELECT coleccion_id FROM producto_coleccion WHERE producto_id = :p');
    $st->execute([':p' => $productoId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Colecciones de un producto, completas (para la ficha: "También en…"). */
function colecciones_del_producto(int $productoId): array
{
    $st = db()->prepare('SELECT c.* FROM colecciones c JOIN producto_coleccion pc ON pc.coleccion_id = c.id
        WHERE pc.producto_id = :p ORDER BY c.orden, c.nombre');
    $st->execute([':p' => $productoId]);
    return $st->fetchAll();
}

/** Deja al producto exactamente en estas colecciones. */
function guardar_colecciones_producto(int $productoId, array $ids): void
{
    $validos = array_column(colecciones(), 'id');
    $ids = array_values(array_intersect(array_map('intval', $ids), array_map('intval', $validos)));
    $pdo = db();
    $pdo->prepare('DELETE FROM producto_coleccion WHERE producto_id = :p')->execute([':p' => $productoId]);
    $ins = $pdo->prepare('INSERT INTO producto_coleccion (producto_id, coleccion_id) VALUES (:p, :c)');
    foreach (array_unique($ids) as $c) {
        $ins->execute([':p' => $productoId, ':c' => $c]);
    }
}

/** Productos a la vista de una colección, paginados. Devuelve [lista, total]. */
function productos_de_coleccion(int $coleccionId, int $pagina, int $porPagina): array
{
    $condicion = SQL_VISIBLE . ' AND id IN (SELECT producto_id FROM producto_coleccion WHERE coleccion_id = :col)';
    $params = [':limite' => limite_vendidas(), ':col' => $coleccionId];
    $st = db()->prepare("SELECT COUNT(*) FROM productos WHERE $condicion");
    $st->execute($params);
    $total = (int) $st->fetchColumn();
    $offset = max(0, ($pagina - 1) * $porPagina);
    $st = db()->prepare("SELECT * FROM productos WHERE $condicion ORDER BY " . SQL_ORDEN_PUBLICO . " LIMIT $porPagina OFFSET $offset");
    $st->execute($params);
    return [array_map('normaliza_producto', $st->fetchAll()), $total];
}

/* ---------- Secciones del menú de la tienda ----------
 * El menú tiene "conjuntos bonitos" que se abren como desplegable ('desplegable' => true) y juntan varias
 * categorías en /seccion/<slug>. Cada categoría tiene su propia sección dentro ('dentro' => conjunto),
 * en /categoria/<slug> (sale en el desplegable, en los chips "Ver solo" y en las migas del producto).
 * Kits Festivos va sola en el menú (sin desplegable).
 */
const SECCIONES = [
    'bolsos-bonitos'   => ['nombre' => 'Bolsos bonitos',   'cats' => ['BOL', 'CRI', 'ART'], 'desplegable' => true,
                           'descripcion' => 'Bolsos de mano, tote y cruzados, bolsos cristal pop y bolsos artesanales en colores alegres. Aparta o compra por WhatsApp en Punto Bonito.'],
    'bolsos'           => ['nombre' => 'Bolsos',           'cats' => ['BOL'], 'dentro' => 'bolsos-bonitos'],
    'bolsos-cristal-pop' => ['nombre' => 'Bolsos cristal pop', 'cats' => ['CRI'], 'dentro' => 'bolsos-bonitos'],
    'bolsos-artesanales' => ['nombre' => 'Bolsos artesanales', 'cats' => ['ART'], 'dentro' => 'bolsos-bonitos'],
    'tocador-bonito'   => ['nombre' => 'Tocador bonito',   'cats' => ['COS', 'PER', 'ARE'], 'desplegable' => true,
                           'descripcion' => 'Cosmetiqueras, perfumes y aretes para tu tocador: detalles bonitos para arreglarte o regalar. Aparta o compra por WhatsApp en Punto Bonito.'],
    'cosmetiqueras'    => ['nombre' => 'Cosmetiqueras',    'cats' => ['COS'], 'dentro' => 'tocador-bonito'],
    'perfumes'         => ['nombre' => 'Perfumes',         'cats' => ['PER'], 'dentro' => 'tocador-bonito'],
    'aretes'           => ['nombre' => 'Aretes',           'cats' => ['ARE'], 'dentro' => 'tocador-bonito'],
    'cafe-bonito'      => ['nombre' => 'Café bonito',      'cats' => ['TAZ', 'TER'], 'desplegable' => true,
                           'descripcion' => 'Tazas y termos bonitos para tu café, té o agua de todos los días, y para regalar. Aparta o compra por WhatsApp en Punto Bonito.'],
    'tazas'            => ['nombre' => 'Tazas',            'cats' => ['TAZ'], 'dentro' => 'cafe-bonito'],
    'termos'           => ['nombre' => 'Termos',           'cats' => ['TER'], 'dentro' => 'cafe-bonito'],
    'letras-bonitas'   => ['nombre' => 'Letras bonitas',   'cats' => ['PLU', 'SEP', 'LIB'], 'desplegable' => true,
                           'descripcion' => 'Plumas, separadores y libros bonitos para escribir, leer y regalar a quien ama las letras. Aparta o compra por WhatsApp en Punto Bonito.'],
    'plumas'           => ['nombre' => 'Plumas',           'cats' => ['PLU'], 'dentro' => 'letras-bonitas'],
    'separadores'      => ['nombre' => 'Separadores',      'cats' => ['SEP'], 'dentro' => 'letras-bonitas'],
    'libros'           => ['nombre' => 'Libros',           'cats' => ['LIB'], 'dentro' => 'letras-bonitas'],
    'detalles-bonitos' => ['nombre' => 'Detalles bonitos', 'cats' => ['MON', 'LLA', 'CAR'], 'desplegable' => true,
                           'descripcion' => 'Monederos, llaveros y carteras bonitos y prácticos para llevar contigo o regalar. Aparta o compra por WhatsApp en Punto Bonito.'],
    'monederos'        => ['nombre' => 'Monederos',        'cats' => ['MON'], 'dentro' => 'detalles-bonitos'],
    'llaveros'         => ['nombre' => 'Llaveros',         'cats' => ['LLA'], 'dentro' => 'detalles-bonitos'],
    'carteras'         => ['nombre' => 'Carteras',         'cats' => ['CAR'], 'dentro' => 'detalles-bonitos'],
    'kits-festivos'    => ['nombre' => 'Kits Festivos',    'cats' => ['KIT']],
];

/** Secciones que ya no existen y a dónde se manda a quien llegue a su dirección vieja (Google, enlaces guardados). */
const SECCIONES_VIEJAS = [
    'accesorios'     => 'detalles-bonitos',
    'tazas-y-termos' => 'cafe-bonito',
];

function seccion_url(string $slug): string
{
    $s = SECCIONES[$slug] ?? null;
    if ($s && count($s['cats']) === 1) {
        return '/categoria/' . CATEGORIAS[$s['cats'][0]]['slug'];
    }
    return categoria_por_slug($slug) !== null ? '/categoria/' . $slug : '/seccion/' . $slug;
}

/** La sección de una categoría (para las migas de la ficha del producto). */
function seccion_de_categoria(string $clave): string
{
    foreach (SECCIONES as $slug => $s) {
        if ($s['cats'] === [$clave]) {
            return $slug;
        }
    }
    return CATEGORIAS[$clave]['slug'];
}

/** Datos de la tienda que salen arriba y en el pie. */
const TIENDA_DIRECCION = 'Av. Luis Donaldo Colosio Murrieta 27';
const TIENDA_REFERENCIAS = 'A un lado de Tortillerías Kilo y de En Busca de Closet, justo enfrente de Mimikal World';
const TIENDA_UBICACION = 'https://share.google/JwAinq6QfcLP03lUG';
const TIENDA_COLONIA = 'Col. San Arturo';
const TIENDA_CP = '24035';
/** Horario de la tienda: [días para Google, días como se leen, abre, cierra]. Domingo cerrado. */
const TIENDA_HORARIO = [
    [['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'Lunes a viernes', '11:00', '19:00'],
    [['Saturday'], 'Sábados', '10:00', '18:00'],
];

/** "Lunes a viernes de 11 am a 7 pm · Sábados de 10 am a 6 pm" */
function horario_legible(string $separador = ' · '): string
{
    $hora = function (string $h): string {
        $n = (int) substr($h, 0, 2);
        $m = substr($h, 3, 2);
        return ($n % 12 ?: 12) . ($m !== '00' ? ':' . $m : '') . ($n < 12 ? ' am' : ' pm');
    };
    return implode($separador, array_map(fn ($f) => $f[1] . ' de ' . $hora($f[2]) . ' a ' . $hora($f[3]), TIENDA_HORARIO));
}
const TIENDA_REDES = [
    'tiktok'    => 'https://www.tiktok.com/@punto.bonito.campe',
    'facebook'  => 'https://www.facebook.com/share/1CQhB8N7kL/',
    'instagram' => 'https://www.instagram.com/puntobonitocampeche/',
];

