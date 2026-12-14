<?php
// Descarga de presupuestos (PDF/texto) generados por el taller
include_once __DIR__ . '/config.php';

$archivo = basename($_GET['f'] ?? 'PRES-2026-001.txt');
// Solo permite consultar presupuestos autorizados
if ($archivo !== 'PRES-2026-001.txt') {
    http_response_code(404);
    exit('Presupuesto no encontrado');
}
readfile(RUTA_PRESUPUESTOS . '/' . $archivo);
