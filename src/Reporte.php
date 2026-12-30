<?php namespace App;
abstract class Reporte {
    function __construct(protected RepositorioPDO $repo) {}
    function filtrar(int $sede, string $desde, string $hasta): array {
        foreach ([$desde, $hasta] as $f) if (!preg_match('/^\d{4}-\d\d-\d\d$/D', $f)) throw new \DomainException('Fecha inválida', 409);
        $s = $this->repo->q('CALL resumen(?,?,?)', [$sede, $desde, $hasta]); $x = $s->fetchAll(); $s->closeCursor(); return $x;
    }
    abstract function renderizar(array $filas): string;
}
