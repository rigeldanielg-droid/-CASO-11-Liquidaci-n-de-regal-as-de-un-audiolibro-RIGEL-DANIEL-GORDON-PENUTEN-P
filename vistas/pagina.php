<?php
function h($v): string { return htmlspecialchars((string)$v); }
function tabla(array $f): string {
    if (!$f) return '<p>Sin registros.</p>';
    $s = '<table><tr><th>' . implode('</th><th>', array_keys($f[0])) . '</th></tr>';
    foreach ($f as $x) $s .= '<tr><td>' . implode('</td><td>', array_map('h', $x)) . '</td></tr>';
    return $s . '</table>';
}
function vista(string $v, array $d = []): void {
    extract($d); $t = '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf'] ?? '') . '">';
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Regalías</title><style>body{font:15px system-ui;max-width:850px;margin:auto;padding:16px;background:#fff;color:#123}h1{color:#075e50}table{border-collapse:collapse;width:100%;margin:8px 0}th,td{border:1px solid #bcd;padding:6px;text-align:left;font-size:13px}th{background:#e8f4f1}input,select,button{padding:7px;margin:3px}button{background:#075e50;color:#fff;border:0;border-radius:4px}</style><h1>Regalías de audiolibros</h1>';
    if (isset($c)) echo '<p><a href="?r=inicio">Inicio</a> · ' . h($c['usuario']) . ' (' . h($c['rol']) . ', ' . ($c['sede_id'] == 1 ? 'Centro' : 'Sur') . ')</p><form method="post" action="?r=salir">' . $t . '<button>Salir</button></form>';
    if ($v === 'error') echo '<h2>' . h($m) . '</h2><a href="?r=inicio">Volver</a>';
    if ($v === 'login') echo '<form method="post">' . $t . '<input name="usuario" placeholder="Usuario" required><input type="password" name="clave" placeholder="Clave" required><button>Entrar</button></form>';
    if ($v === 'inicio') {
        foreach ($lista as $x) echo '<p><a href="?r=ver&id=' . (int)$x['id'] . '">' . h("{$x['codigo']} · {$x['periodo']} · {$x['estado']} · v{$x['version']}") . '</a></p>';
        if ($c['rol'] === 'operador') echo '<a href="?r=enviar">Nueva solicitud / reenviar</a>';
        if ($c['rol'] === 'auditoria') echo '<a href="?r=resumen">Pago por obra</a>';
    }
    if ($v === 'enviar') {
        echo '<h2>Enviar a revisión</h2><form method="post">' . $t . '<select name="obra">';
        foreach ($obras as $o) echo '<option value="' . (int)$o['id'] . '">' . h($o['codigo']) . '</option>';
        echo '</select><input type="month" name="periodo" required>';
        for ($i = 0; $i < 4; $i++) echo "<div><input name='filas[$i][canal]' placeholder='Canal'><input type='number' min='0' name='filas[$i][escuchas]' placeholder='Escuchas'><input type='number' min='0' name='filas[$i][tarifa]' placeholder='Tarifa (céntimos)'></div>";
        echo '<button>Enviar</button></form>';
    }
    if ($v === 'ver' || $v === 'resultado') {
        echo '<h2>' . h("Expediente {$e['codigo']} · {$e['periodo']} · {$e['estado']} · versión {$e['version']}") . '</h2><p>Anticipo pendiente de la obra: ' . h($e['anticipo']) . ' céntimos</p>' . tabla($filas);
        if ($conf) echo '<h3>Comprobante: ' . ($conf['pago'] > 0 ? 'Con regalía' : 'Sin pago') . '</h3>' . tabla([$conf]);
        echo '<h3>Historial de versiones</h3>' . tabla($hist);
        if ($c['rol'] === 'supervisor' && $e['estado'] === 'revision' && $c['id'] != $e['autor_id']) {
            $b = $t . '<input type="hidden" name="id" value="' . (int)$e['id'] . '"><input type="hidden" name="version" value="' . (int)$e['version'] . '">';
            echo '<form method="post" action="?r=confirmar">' . $b . '<input type="hidden" name="clave" value="' . bin2hex(random_bytes(16)) . '"><input name="nota" placeholder="Nota"><button>Liquidar</button></form><form method="post" action="?r=devolver">' . $b . '<input name="motivo" placeholder="Motivo" required><button>Devolver</button></form>';
        }
    }
    if ($v === 'resumen') echo '<h2>Pago por obra</h2><form><input type="hidden" name="r" value="resumen"><input type="date" name="desde" value="' . h($desde) . '"><input type="date" name="hasta" value="' . h($hasta) . '"><button>Filtrar</button></form>' . $tabla . '<a href="?r=csv&desde=' . h($desde) . '&hasta=' . h($hasta) . '">Exportar CSV</a>';
}
