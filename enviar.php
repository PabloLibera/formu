<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Método no permitido.']);
}
// Campo trampa anti-spam: los visitantes reales lo dejan vacío.
if (!empty($_POST['website'] ?? '')) {
    respond(200, ['success' => true]);
}
function field(string $key): string {
    $value = $_POST[$key] ?? '';
    if (is_array($value)) return '';
    return trim(strip_tags((string)$value));
}
$apellido = field('apellido');
$nombres = field('nombres');
$madre = field('madre');
$padre = field('padre');
$correo = field('correo');

if ($apellido === '' || $nombres === '' || $madre === '' || $padre === '') {
    respond(422, ['success' => false, 'message' => 'Completá los campos obligatorios.']);
}
if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    respond(422, ['success' => false, 'message' => 'El correo electrónico no es válido.']);
}

$tipos = $_POST['tipo_documento'] ?? [];
if (!is_array($tipos)) $tipos = [];
$tipos = array_map(static fn($v) => trim(strip_tags((string)$v)), $tipos);

$labels = [
    'apellido' => 'Apellido/s',
    'nombres' => 'Nombre/s completos',
    'documento' => 'Documento Nº',
    'cuit_cuil' => 'Constancia de CUIT / CUIL Nº',
    'nacimiento_dia' => 'Día de nacimiento',
    'nacimiento_mes' => 'Mes de nacimiento',
    'nacimiento_anio' => 'Año de nacimiento',
    'edad' => 'Edad',
    'nacionalidad' => 'Nacionalidad',
    'profesion' => 'Profesión',
    'estado_civil' => 'Estado civil actual',
    'nupcias' => 'Nupcias',
    'conyuge' => 'Nombre/s y apellido del cónyuge',
    'calle' => 'Domicilio - calle',
    'numero' => 'Domicilio - Nº',
    'depto' => 'Domicilio - Dpto.',
    'partido' => 'Domicilio - Partido',
    'telefono' => 'Teléfono',
    'otro_telefono' => 'Otro teléfono',
    'celular' => 'Celular',
    'correo' => 'Correo electrónico',
    'madre' => 'Nombre/s y apellido/s de la madre',
    'padre' => 'Nombre/s y apellido/s del padre'
];

$body = "FICHA DE DATOS PERSONALES - MUÑOZ SERVICIOS INMOBILIARIOS\n\n";
foreach ($labels as $key => $label) {
    $value = field($key);
    if ($value !== '') $body .= $label . ': ' . $value . "\n";
}
if ($tipos) $body .= 'Tipo de documento: ' . implode(', ', $tipos) . "\n";

$to = 'liberapablo@gmail.com';
$subject = 'Nueva ficha de datos personales - ' . $apellido . ', ' . $nombres;
$subjectEncoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
$host = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$from = 'formularios@' . ($host ?: 'localhost');
$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Muñoz Servicios Inmobiliarios <' . $from . '>'
];
if ($correo !== '') {
    $headers[] = 'Reply-To: ' . $correo;
}
$sent = mail($to, $subjectEncoded, $body, implode("\r\n", $headers));
if (!$sent) {
    respond(500, ['success' => false, 'message' => 'El servidor no pudo enviar el correo. Revisá la configuración de correo/SMTP del hosting.']);
}
respond(200, ['success' => true]);
?>
