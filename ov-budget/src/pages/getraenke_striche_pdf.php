<?php
declare(strict_types=1);

/** Abrechnung der Strichliste als PDF: mit id für eine Person, ohne für alle */
require_login();
if (!can('manage_getraenke')) {
    http_response_code(403);
    exit('Kein Zugriff.');
}
$person = get_int('id') ? strich_person_find(get_int('id')) : null;
if (get_int('id') && $person === null) {
    http_response_code(404);
    exit('Diese Person gibt es nicht (mehr).');
}
$pdf = $person !== null ? strich_pdf_person($person, strich_rechnung($person), strich_konto()) : strich_pdf_gesamt(strich_personen(), strich_tabelle(strich_offen()));
header('Content-Type: application/pdf');
header('Content-Length: ' . strlen($pdf));
header('Content-Disposition: inline; filename="Strichliste-' . date('Y-m-d') . '.pdf"');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; object-src 'none'");
echo $pdf;
