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
header('Content-Type: application/pdf');
header('Content-Length: ' . strlen($pdf));
header('Content-Disposition: ' . (get_str('laden') === '1' ? 'attachment' : 'inline') . '; filename="' . einweisung_pdf_dateiname($e) . '"');
header('Cache-Control: no-store');
header('Content-Security-Policy: default-src \'none\'; object-src \'none\'');
echo $pdf;
