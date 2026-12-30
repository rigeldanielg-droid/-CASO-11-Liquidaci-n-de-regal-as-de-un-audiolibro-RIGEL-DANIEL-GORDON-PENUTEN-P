<?php // Con el servidor en 127.0.0.1:8000. ATENCION: reinicia la base de prueba.
chdir(dirname(__DIR__));
$db = new PDO('mysql:host=127.0.0.1', 'app', 'app', [PDO::ATTR_ERRMODE => 2, PDO::ATTR_DEFAULT_FETCH_MODE => 2]);
function reset_db(int $a = 900): void { global $db; exec('cat sql/01_esquema.sql sql/02_datos.sql | MYSQL_PWD=app mysql -h127.0.0.1 -uapp', $o, $rc); if ($rc) exit('No se pudo cargar la base'); $db->exec('USE regalias'); $db->exec("UPDATE obra SET anticipo=$a"); }
function sql(string $q): string { global $db; return json_encode($db->query($q)->fetchAll()); }
function curl(string $jar, string $r, ?array $post = null) { $h = curl_init("http://127.0.0.1:8000/?r=$r"); curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]); if ($post !== null) curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($post)); return $h; }
function req(array $s, string $r, ?array $post = null): array { $h = curl($s['jar'], $r, $post === null ? null : $post + ['csrf' => $s['csrf']]); $b = curl_exec($h); $c = curl_getinfo($h, CURLINFO_HTTP_CODE); curl_close($h); return [$c, $b]; }
function token(string $jar, string $r): string { $h = curl($jar, $r); $b = curl_exec($h); curl_close($h); preg_match('/name="csrf" value="(\w+)"/', $b, $m); return $m[1]; }
function login(string $u): array { $jar = tempnam('/tmp', 'c'); $t = token($jar, 'login'); req(['jar' => $jar, 'csrf' => $t], 'login', ['usuario' => $u, 'clave' => 'Clave123']); return ['jar' => $jar, 'csrf' => token($jar, 'inicio')]; }
function anota($id, $cuenta, $pasos, $entrada, $esperado, $real, bool $ok, $q) { global $res; $res[] = compact('id', 'cuenta', 'pasos', 'entrada', 'esperado', 'real', 'ok') + ['consulta' => $q, 'filas' => sql($q)]; echo ($ok ? 'OK  ' : 'FALLA ') . "$id $real\n"; }
$datos = ['id' => 1, 'version' => 1, 'clave' => 'clave-prueba-0001', 'nota' => ''];
$res = []; $q = 'SELECT bruto,aplicado,saldo,pago FROM confirmacion';
$nums = fn($q) => array_map('intval', array_values($db->query($q)->fetch() ?: []));
foreach ([['P01', 900, [1000, 900, 0, 100]], ['P02', 1200, [1000, 1000, 200, 0]], ['P04', 1000, [1000, 1000, 0, 0]]] as [$id, $a, $x]) {
    reset_db($a); $s = login('sup_centro'); [$http] = req($s, 'confirmar', $datos); $v = $nums($q);
    anota($id, 'sup_centro', 'Login, abrir expediente 1 y liquidar versión 1', "Anticipo $a; A 100x7; B 50x6", '303; bruto,aplicado,saldo,pago=' . implode(',', $x), "$http; " . implode(',', $v), $http == 303 && $v === $x, $q);
    if ($id === 'P02') {
        req(login('op_centro'), 'enviar', ['obra' => 1, 'periodo' => '2026-11', 'filas' => [['canal' => 'A', 'escuchas' => 30, 'tarifa' => 9]]]);
        req($s, 'confirmar', ['id' => 2, 'version' => 1, 'clave' => 'clave-variacion-01', 'nota' => '']);
        $q2 = "$q WHERE regalia_id=2"; $v = $nums($q2);
        anota('Variación', 'op_centro / sup_centro', 'Tras P02, enviar noviembre y liquidar', 'Saldo 200; 30x9', 'Predicción: bruto 270, aplicado 200, saldo 0, pago 70', implode(',', $v), $v === [270, 200, 0, 70], $q2);
    }
}
reset_db(); [$http] = req(login('op_centro'), 'enviar', ['obra' => 1, 'periodo' => '2026-12', 'filas' => [['canal' => 'A', 'escuchas' => 100, 'tarifa' => 7], ['canal' => 'A', 'escuchas' => 100, 'tarifa' => 7]]]);
$n = $db->query('SELECT COUNT(*) FROM regalia')->fetchColumn();
anota('P03', 'op_centro', 'Enviar canal A en dos filas', 'Período 2026-12', '409 y ningún cambio', "$http; expedientes=$n", $http == 409 && $n == 1, 'SELECT id,periodo,version FROM regalia');
reset_db(); $sur = login('sup_sur'); [$g] = req($sur, 'ver&id=1'); [$p] = req($sur, 'confirmar', $datos);
req(login('sup_centro'), 'confirmar', $datos); [$hc, $csv] = req(login('aud_sur'), 'csv');
anota('P05', 'sup_sur / aud_sur', 'GET detalle y POST directo; liquidar en Centro; exportar CSV desde Sur', 'Expediente 1 de Centro', '403, 403, CSV sin O7', "$g, $p, CSV $hc " . (str_contains($csv, 'O7') ? 'con O7' : 'sin O7'), $g == 403 && $p == 403 && $hc == 200 && !str_contains($csv, 'O7'), 'SELECT r.sede_id,c.pago FROM confirmacion c JOIN regalia r ON r.id=c.regalia_id');
reset_db(); $db->exec("CREATE TRIGGER falla BEFORE INSERT ON historial FOR EACH ROW SIGNAL SQLSTATE '45000'");
$s = login('sup_centro'); [$h1] = req($s, 'confirmar', $datos);
$mid = sql('SELECT (SELECT COUNT(*) FROM confirmacion) confirmaciones, anticipo, estado, version FROM obra JOIN regalia ON obra.id=obra_id');
$db->exec('DROP TRIGGER falla'); [$h2] = req($s, 'confirmar', $datos);
anota('P06', 'sup_centro', 'Trigger de prueba falla en historial (tras escribir); quitarlo y reintentar con la misma clave', 'Anticipo 900', '500 sin cambios; reintento 303', "$h1; tras fallo $mid; reintento $h2", $h1 == 500 && str_contains($mid, '900') && str_contains($mid, 'revision') && $h2 == 303, $q);
reset_db(); $s = login('sup_centro'); [$a] = req($s, 'confirmar', $datos); $antes = sql('SELECT * FROM confirmacion');
[$b] = req($s, 'confirmar', $datos); $igual = $antes === sql('SELECT * FROM confirmacion'); [$c] = req($s, 'confirmar', ['nota' => 'cambiada'] + $datos);
anota('P07', 'sup_centro', 'Liquidar, repetir idéntica y cambiar la nota con la misma clave', 'clave-prueba-0001', '303, 303 mismo comprobante, 409', "$a, $b " . ($igual ? '(mismo)' : '(distinto)') . ", $c", $a == 303 && $b == 303 && $igual && $c == 409, 'SELECT COUNT(*) n, SUM(pago) pago FROM confirmacion');
reset_db(); $m = curl_multi_init(); $hs = [];
foreach (['sup_centro', 'sup2_centro'] as $i => $u) { $s = login($u); $hs[] = $h = curl($s['jar'], 'confirmar', ['clave' => "clave-concurrente-$i", 'csrf' => $s['csrf']] + $datos); curl_multi_add_handle($m, $h); }
do { curl_multi_exec($m, $run); curl_multi_select($m); } while ($run);
$codes = array_map(fn($h) => curl_getinfo($h, CURLINFO_HTTP_CODE), $hs); sort($codes);
[, $csv] = req(login('aud_centro'), 'csv');
anota('P08', 'sup_centro y sup2_centro', 'Liquidar versión 1 a la vez con claves distintas; comparar CSV', 'Claves distintas', '303 y 409; CSV 1000/900/100', implode(' y ', $codes) . '; CSV ' . trim(explode("\n", $csv)[1] ?? ''), $codes === [303, 409] && str_contains($csv, '"O7","1","1000","900","100"'), 'SELECT COUNT(*) confirmaciones, MAX(version) version FROM confirmacion JOIN regalia ON regalia.id=regalia_id');
file_put_contents('pruebas/resultados.json', json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
reset_db();
