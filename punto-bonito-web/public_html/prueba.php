<?php
declare(strict_types=1);
// La página de prueba ya es la tienda: los enlaces viejos llevan a la página nueva equivalente.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$s = (string) ($_GET['seccion'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
$s = SECCIONES_VIEJAS[$s] ?? $s;
$destino = isset(SECCIONES[$s]) ? seccion_url($s) : ($q !== '' ? '/?' . http_build_query(['q' => mb_substr($q, 0, 60)]) : '/');
header('Location: ' . $destino, true, 301);
