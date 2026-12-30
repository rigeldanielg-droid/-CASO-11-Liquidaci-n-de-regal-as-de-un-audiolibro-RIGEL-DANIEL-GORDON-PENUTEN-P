<?php namespace App;
use DomainException as Rechazo;
class ServicioRegalia {
    function __construct(public RepositorioPDO $repo) {}
    function validarAlcance(array $c, ?array $e, string $accion): void {
        if (!$e) throw new Rechazo('No existe', 404);
        $roles = $accion === 'ver' ? ['operador', 'supervisor'] : ['supervisor'];
        if (!in_array($c['rol'], $roles, true) || $c['sede_id'] != $e['sede_id']) throw new Rechazo('Sin permiso', 403);
        if ($accion !== 'ver' && $c['id'] == $e['autor_id']) throw new Rechazo('No puede resolver su propia solicitud', 403);
    }
    static function resolverRama(int $bruto, int $anticipo): array {
        $aplicado = min($bruto, $anticipo);
        return ['bruto' => $bruto, 'aplicado' => $aplicado, 'saldo' => $anticipo - $aplicado, 'pago' => $bruto - $aplicado];
    }
    private function transaccion(callable $f): mixed {
        $db = $this->repo->db; $db->beginTransaction();
        try { $x = $f(); $db->commit(); return $x; }
        catch (\Throwable $ex) {
            $db->rollBack();
            if ($ex instanceof \PDOException && $ex->getCode() === '23000') throw new Rechazo('Registro duplicado', 409);
            throw $ex;
        }
    }
    function enviar(array $c, int $obra, string $periodo, array $filas): int {
        if ($c['rol'] !== 'operador') throw new Rechazo('Sin permiso', 403);
        $ok = [];
        foreach ($filas as $f) {
            [$canal, $n, $t] = [strtoupper(trim($f['canal'] ?? '')), (string)($f['escuchas'] ?? ''), (string)($f['tarifa'] ?? '')];
            if ($canal . $n . $t === '') continue;
            if ($canal === '' || strlen($canal) > 20 || !preg_match('/^\d{1,6}$/D', $n) || !preg_match('/^\d{1,3}$/D', $t)) throw new Rechazo('Fila inválida: enteros no negativos (escuchas hasta 999999, tarifa hasta 999)', 409);
            if (isset($ok[$canal])) throw new Rechazo("Canal $canal repetido", 409);
            $ok[$canal] = ['canal' => $canal, 'escuchas' => (int)$n, 'tarifa' => (int)$t];
        }
        if (!$ok || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $periodo)) throw new Rechazo('Falta un canal o el período es inválido', 409);
        return $this->transaccion(function () use ($c, $obra, $periodo, $ok) {
            $r = $this->repo;
            $o = $r->uno('SELECT * FROM obra WHERE id=? FOR UPDATE', [$obra]);
            if (!$o || $o['sede_id'] != $c['sede_id']) throw new Rechazo('Sin permiso', 403);
            $e = $r->uno('SELECT * FROM regalia WHERE obra_id=? AND periodo=? FOR UPDATE', [$obra, $periodo]);
            if ($e) {
                if ($e['estado'] !== 'devuelta') throw new Rechazo('El período ya está registrado', 409);
                if ($e['autor_id'] != $c['id']) throw new Rechazo('Solo el autor reenvía', 403);
                [$id, $v] = [$e['id'], $e['version'] + 1];
                $r->q("UPDATE regalia SET estado='revision',version=? WHERE id=?", [$v, $id]);
                $r->q('DELETE FROM detalle WHERE regalia_id=?', [$id]);
            } else {
                $r->q("INSERT INTO regalia(obra_id,sede_id,autor_id,periodo,estado,version) VALUES (?,?,?,?,'revision',1)", [$obra, $o['sede_id'], $c['id'], $periodo]);
                [$id, $v] = [(int)$r->db->lastInsertId(), 1];
            }
            foreach ($ok as $f) $r->q('INSERT INTO detalle(regalia_id,canal,escuchas,tarifa) VALUES (?,?,?,?)', [$id, $f['canal'], $f['escuchas'], $f['tarifa']]);
            $r->historial($id, $v, 'enviar', array_values($ok), $c['id']);
            return $id;
        });
    }
    function confirmar(array $c, int $id, int $version, string $clave, string $nota): array {
        $this->validarAlcance($c, $this->repo->expediente($id), 'confirmar');
        if (!preg_match('/^[\w-]{8,64}$/D', $clave)) throw new Rechazo('Clave inválida', 409);
        return $this->transaccion(function () use ($c, $id, $version, $clave, $nota) {
            $e = $this->repo->bloquear($id);
            $c = $this->repo->cuenta($c['id']);
            $this->validarAlcance($c, $e, 'confirmar');
            $huella = hash('sha256', json_encode([$id, $version, $nota]));
            if ($p = $this->repo->buscarClave($clave)) {
                if ($p['cuenta_id'] == $c['id'] && $p['regalia_id'] == $id && hash_equals($p['huella'], $huella)) return $p;
                throw new Rechazo('Clave reutilizada con otros datos', 409);
            }
            if ($e['estado'] !== 'revision' || $e['version'] != $version) throw new Rechazo('Versión antigua o estado no permitido', 409);
            if (!$e['filas']) throw new Rechazo('Sin detalle', 409);
            $bruto = (int)array_sum(array_column($e['filas'], 'bruto'));
            $this->repo->guardar(self::resolverRama($bruto, (int)$e['anticipo']) + ['clave' => $clave, 'huella' => $huella, 'id' => $id, 'cuenta' => $c['id'], 'obra_id' => $e['obra_id'], 'version' => $version, 'filas' => $e['filas']]);
            return $this->repo->buscarClave($clave);
        });
    }
    function devolver(array $c, int $id, int $version, string $motivo): void {
        $this->validarAlcance($c, $this->repo->expediente($id), 'devolver');
        if (trim($motivo) === '') throw new Rechazo('Indique el motivo', 409);
        $this->transaccion(function () use ($c, $id, $version, $motivo) {
            $e = $this->repo->bloquear($id);
            $this->validarAlcance($this->repo->cuenta($c['id']), $e, 'devolver');
            if ($e['estado'] !== 'revision' || $e['version'] != $version) throw new Rechazo('Versión antigua o estado no permitido', 409);
            $this->repo->q("UPDATE regalia SET estado='devuelta' WHERE id=?", [$id]);
            $this->repo->historial($id, $version, 'devolver', ['motivo' => $motivo], $c['id']);
        });
    }
}
