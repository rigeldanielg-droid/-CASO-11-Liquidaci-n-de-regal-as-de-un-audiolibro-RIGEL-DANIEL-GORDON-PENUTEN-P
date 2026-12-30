<?php namespace App;
class ReporteCSV extends Reporte {
    function renderizar(array $filas): string {
        $s = "obra,confirmaciones,bruto,aplicado,pago\n";
        foreach ($filas as $f) $s .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', preg_replace('/^[=+\-@]/', "'$0", (string)$v)) . '"', $f)) . "\n";
        return $s;
    }
}
