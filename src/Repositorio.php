<?php namespace App;
interface Repositorio { function bloquear(int $id): ?array; function buscarClave(string $clave): ?array; function guardar(array $r): void; }
