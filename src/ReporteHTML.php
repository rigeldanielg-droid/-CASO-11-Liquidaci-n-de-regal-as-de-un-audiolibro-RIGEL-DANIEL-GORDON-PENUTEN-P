<?php namespace App;
class ReporteHTML extends Reporte {
    function renderizar(array $filas): string {
        $h = '<table><tr><th>Obra</th><th>Confirmaciones</th><th>Bruto</th><th>Anticipo aplicado</th><th>Pago</th></tr>';
        foreach ($filas as $f) $h .= '<tr><td>' . implode('</td><td>', array_map(fn($v) => htmlspecialchars((string)$v), $f)) . '</td></tr>';
        return $h . '</table><p>Importes en céntimos.</p>';
    }
}
