<?php
// Sólo para pruebas locales: imita las reglas de .htaccess con el servidor de PHP.
//   php -S localhost:8000 -t public_html tools/router.php
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$raiz = realpath(__DIR__ . '/../public_html');

if (preg_match('#^/categoria/([a-z-]+)/?$#', $ruta, $m)) {
    $_GET['categoria'] = $m[1];
    require $raiz . '/index.php';
    return true;
}
if (preg_match('#^/seccion/([a-z-]+)/?$#', $ruta, $m)) {
    $_GET['seccion'] = $m[1];
    require $raiz . '/index.php';
    return true;
}
if (preg_match('#^/coleccion/([a-z0-9-]+)/?$#', $ruta, $m)) {
    $_GET['coleccion'] = $m[1];
    require $raiz . '/index.php';
    return true;
}
if (preg_match('#^/producto/([A-Za-z]{1,3}-[0-9]+)/?$#', $ruta, $m)) {
    $_GET['c'] = $m[1];
    require $raiz . '/producto.php';
    return true;
}
if ($ruta === '/catalogo-facebook.csv') {
    require $raiz . '/catalogo-facebook.php';
    return true;
}
if (preg_match('#^/catalogo-facebook/foto/([A-Za-z]{1,3}-[0-9]+)\.jpg$#', $ruta, $m)) {
    $_GET['c'] = $m[1];
    require $raiz . '/catalogo-facebook-foto.php';
    return true;
}
if ($ruta === '/enlaces.html') {
    header('Location: /enlaces', true, 301);
    return true;
}
if ($ruta === '/enlaces' || $ruta === '/enlaces/') {
    readfile($raiz . '/enlaces.html');
    return true;
}
if ($ruta === '/sitemap.xml') {
    require $raiz . '/sitemap.php';
    return true;
}
if ($ruta === '/admin' ) {
    header('Location: /admin/');
    return true;
}
$archivo = $raiz . $ruta;
if (is_dir($archivo)) {
    $archivo = rtrim($archivo, '/') . '/index.php';
}
if (is_file($archivo)) {
    if (str_ends_with($archivo, '.php')) {
        chdir(dirname($archivo));
        require $archivo;
        return true;
    }
    return false; // archivos estáticos
}
http_response_code(404);
require $raiz . '/producto.php';
return true;
