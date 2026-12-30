<?php namespace App;
class RepositorioPDO implements Repositorio {
    function __construct(public \PDO $db) {}
    function q(string $sql, array $p = []): \PDOStatement { $s = $this->db->prepare($sql); $s->execute($p); return $s; }
    function uno(string $sql, array $p = []): ?array { return $this->q($sql, $p)->fetch() ?: null; }
    function cuenta(int $id): ?array { return $this->uno('SELECT * FROM cuenta WHERE id=?', [$id]); }
    function expediente(int $id): ?array { return $this->uno('SELECT r.*,o.codigo,o.anticipo FROM regalia r JOIN obra o ON o.id=r.obra_id WHERE r.id=?', [$id]); }
    function detalle(int $id, string $extra = ''): array { return $this->q("SELECT canal,escuchas,tarifa,escuchas*tarifa bruto FROM detalle WHERE regalia_id=? ORDER BY canal $extra", [$id])->fetchAll(); }
    // AQUI SE BLOQUEA: expediente, obra (anticipo compartido) y detalle
    function bloquear(int $id): ?array {
        $r = $this->uno('SELECT * FROM regalia WHERE id=? FOR UPDATE', [$id]);
        if (!$r) return null;
        $o = $this->uno('SELECT codigo,anticipo FROM obra WHERE id=? FOR UPDATE', [$r['obra_id']]);
        return $r + $o + ['filas' => $this->detalle($id, 'FOR UPDATE')];
    }
    function buscarClave(string $clave): ?array { return $this->uno('SELECT * FROM confirmacion WHERE clave=?', [$clave]); }
    function historial(int $id, int $v, string $accion, mixed $datos, int $cuenta): void {
        $this->q('INSERT INTO historial(regalia_id,version,accion,datos,cuenta_id) VALUES (?,?,?,?,?)', [$id, $v, $accion, json_encode($datos), $cuenta]);
    }
    function guardar(array $r): void {
        $this->q('INSERT INTO confirmacion(clave,huella,regalia_id,cuenta_id,bruto,aplicado,saldo,pago,detalle) VALUES (?,?,?,?,?,?,?,?,?)',
            [$r['clave'], $r['huella'], $r['id'], $r['cuenta'], $r['bruto'], $r['aplicado'], $r['saldo'], $r['pago'], json_encode($r['filas'])]);
        $this->q('UPDATE obra SET anticipo=? WHERE id=?', [$r['saldo'], $r['obra_id']]);
        $this->q("UPDATE regalia SET estado='liquidada',version=version+1 WHERE id=?", [$r['id']]);
        $this->historial($r['id'], $r['version'] + 1, 'liquidar', $r['filas'], $r['cuenta']);
    }
}
