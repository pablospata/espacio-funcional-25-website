<?php
/* Espacio Funcional 25 · contador de visitas
   main.js avisa acá una vez por visita (?t=v) y cada toque a un botón de WhatsApp (?t=wa), con el origen (?o=).
   Se guarda solo la cuenta por día y por origen: sin IP, sin cookies, sin datos de la persona.
   El archivo vive fuera de la carpeta pública (EF25_VISITAS en .htaccess) y lo lee el tablero de Nicolás. */

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

const ORIGENES = ['instagram', 'whatsapp', 'google', 'facebook', 'otro', 'directo'];
const DIAS_GUARDADOS = 400;

$tipo = $_GET['t'] ?? '';
$origen = $_GET['o'] ?? '';
if (!in_array($tipo, ['v', 'wa'], true) || !in_array($origen, ORIGENES, true)) { http_response_code(400); exit; }
// los robots que ejecutan JavaScript no cuentan
if (preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) { http_response_code(204); exit; }

$dir = getenv('EF25_VISITAS') ?: __DIR__ . '/.visitas';
if (!is_dir($dir)) @mkdir($dir, 0700, true);
$fp = @fopen($dir . '/visitas.json', 'c+');
if (!$fp || !flock($fp, LOCK_EX)) { http_response_code(500); exit; }
$datos = json_decode((string) stream_get_contents($fp), true);
if (!is_array($datos) || !is_array($datos['dias'] ?? null)) $datos = ['dias' => []];

date_default_timezone_set('America/Argentina/Buenos_Aires');
$hoy = date('Y-m-d');
$d = $datos['dias'][$hoy] ?? ['visitas' => 0, 'whatsapp' => 0, 'origen' => []];
if ($tipo === 'v') {
  $d['visitas']++;
  $d['origen'][$origen] = ($d['origen'][$origen] ?? 0) + 1;
} else {
  $d['whatsapp']++;
}
$datos['dias'][$hoy] = $d;
ksort($datos['dias']);
$datos['dias'] = array_slice($datos['dias'], -DIAS_GUARDADOS, null, true);

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($datos));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);
http_response_code(204);
