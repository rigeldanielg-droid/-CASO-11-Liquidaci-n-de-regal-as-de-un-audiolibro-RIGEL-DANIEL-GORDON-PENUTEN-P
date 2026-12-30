<?php namespace App;
use DomainException as Rechazo;
class Controlador {
    function __construct(private ServicioRegalia $servicio) {}
    function despachar(string $r): void {
        $repo = $this->servicio->repo; $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) throw new Rechazo('Formulario vencido', 403);
        if ($r === 'login') {
            if ($post) {
                $u = $repo->uno('SELECT * FROM cuenta WHERE usuario=?', [(string)($_POST['usuario'] ?? '')]);
                if ($u && password_verify((string)($_POST['clave'] ?? ''), $u['hash'])) { session_regenerate_id(true); $_SESSION['id'] = $u['id']; $this->ir('inicio'); }
            }
            vista('login'); return;
        }
        $c = isset($_SESSION['id']) ? $repo->cuenta($_SESSION['id']) : null;
        if (!$c) $this->ir('login');
        if (!$post && in_array($r, ['confirmar', 'devolver', 'salir'])) { http_response_code(405); return; }
        $id = (int)($_REQUEST['id'] ?? 0);
        switch ($r) {
            case 'salir': session_destroy(); $this->ir('login');
            case 'enviar':
                if ($post) $this->enviar($c);
                if ($c['rol'] !== 'operador') throw new Rechazo('Sin permiso', 403);
                vista('enviar', ['c' => $c, 'obras' => $repo->q('SELECT * FROM obra WHERE sede_id=?', [$c['sede_id']])->fetchAll()]); break;
            case 'confirmar': $this->confirmar($c, $id);
            case 'devolver': $this->servicio->devolver($c, $id, (int)$_POST['version'], (string)$_POST['motivo']); $this->ir("ver&id=$id");
            case 'ver': case 'resultado': $this->verResultado($c, $id, $r); break;
            case 'resumen': case 'csv':
                if ($c['rol'] !== 'auditoria') throw new Rechazo('Sin permiso', 403);
                $d = (string)($_GET['desde'] ?? '2026-01-01'); $h = (string)($_GET['hasta'] ?? date('Y-m-d'));
                $rep = $r === 'csv' ? new ReporteCSV($repo) : new ReporteHTML($repo);
                $salida = $rep->renderizar($rep->filtrar($c['sede_id'], $d, $h));
                if ($r === 'csv') { header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=resumen.csv'); echo $salida; }
                else vista('resumen', ['c' => $c, 'tabla' => $salida, 'desde' => $d, 'hasta' => $h]);
                break;
            default: vista('inicio', ['c' => $c, 'lista' => $c['rol'] === 'auditoria' ? [] : $repo->q('SELECT r.*,o.codigo FROM regalia r JOIN obra o ON o.id=r.obra_id WHERE r.sede_id=?', [$c['sede_id']])->fetchAll()]);
        }
    }
    function enviar(array $c): never { $id = $this->servicio->enviar($c, (int)$_POST['obra'], (string)$_POST['periodo'], (array)$_POST['filas']); $this->ir("ver&id=$id"); }
    function confirmar(array $c, int $id): never {
        $this->servicio->confirmar($c, $id, (int)$_POST['version'], (string)$_POST['clave'], (string)($_POST['nota'] ?? ''));
        $this->ir("resultado&id=$id");
    }
    function verResultado(array $c, int $id, string $r): void {
        $repo = $this->servicio->repo; $e = $repo->expediente($id);
        $this->servicio->validarAlcance($c, $e, 'ver');
        vista($r, ['c' => $c, 'e' => $e, 'filas' => $repo->detalle($id),
            'hist' => $repo->q('SELECT h.version,h.accion,u.usuario cuenta,h.fecha,h.datos FROM historial h JOIN cuenta u ON u.id=h.cuenta_id WHERE regalia_id=? ORDER BY h.id', [$id])->fetchAll(),
            'conf' => $repo->uno('SELECT bruto,aplicado,saldo,pago,fecha FROM confirmacion WHERE regalia_id=?', [$id])]);
    }
    private function ir(string $r): never { header("Location: ?r=$r", true, 303); exit; }
}
