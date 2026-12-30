<?php // Consulta MySQLi de solo lectura: php pruebas/consulta_mysqli.php 1
$db = new mysqli('127.0.0.1', 'app', 'app', 'regalias');
$db->query('SET SESSION TRANSACTION READ ONLY');
$s = $db->prepare('SELECT r.id, c.bruto, c.aplicado, c.pago, c.saldo FROM confirmacion c JOIN regalia r ON r.id=c.regalia_id WHERE r.sede_id=?');
$sede = (int)($argv[1] ?? 1); $s->bind_param('i', $sede); $s->execute();
foreach ($s->get_result() as $f) echo json_encode($f), PHP_EOL;
