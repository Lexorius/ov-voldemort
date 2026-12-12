<?php
declare(strict_types=1);

/** Vordruck einer gemeldeten Einweisung als PDF – im Browser ansehen und drucken oder herunterladen */
$user = require_login();
if (!can('manage_vehicles')) {
    http_response_code(403);
    exit('Kein Zugriff.');
}
$e = einweisung_find(get_int('id'));
if (!$e) {
    http_response_code(404);
    exit('Einweisung nicht gefunden.');
}
$pdf = einweisung_pdf($e);
$name = 'Einweisung-' . (preg_replace('/[^A-Za-z0-9]+/', '-', (string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$e['helfer'])) ?: 'Helfer')
    . '-' . substr((string)$e['gemeldet_am'], 0, 10) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Length: ' . strlen($pdf));
header('Content-Disposition: ' . (get_str('laden') === '1' ? 'attachment' : 'inline') . '; filename="' . trim($name, '-') . '"');
header('Cache-Control: no-store');
header('Content-Security-Policy: default-src \'none\'; object-src \'none\'');
echo $pdf;
