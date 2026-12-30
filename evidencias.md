# Evidencias de pruebas

Contraseña de todas las cuentas de prueba: Clave123. Los datos se restauran antes de cada prueba independiente (la variación continúa P02). P07 y P08 parten de los datos base.

## P01: CORRECTO

- Cuenta: sup_centro
- Pasos: Login, abrir expediente 1 y liquidar versión 1
- Datos: Anticipo 900; A 100x7; B 50x6
- Esperado: 303; bruto,aplicado,saldo,pago=1000,900,0,100
- Real: `303; 1000,900,0,100`
- Commit: `3db5f71`

```sql
SELECT bruto,aplicado,saldo,pago FROM confirmacion;
-- [{"bruto":1000,"aplicado":900,"saldo":0,"pago":100}]
```

## P02: CORRECTO

- Cuenta: sup_centro
- Pasos: Login, abrir expediente 1 y liquidar versión 1
- Datos: Anticipo 1200; A 100x7; B 50x6
- Esperado: 303; bruto,aplicado,saldo,pago=1000,1000,200,0
- Real: `303; 1000,1000,200,0`
- Commit: `3db5f71`

```sql
SELECT bruto,aplicado,saldo,pago FROM confirmacion;
-- [{"bruto":1000,"aplicado":1000,"saldo":200,"pago":0}]
```

## Variación: CORRECTO

- Cuenta: op_centro / sup_centro
- Pasos: Tras P02, enviar noviembre y liquidar
- Datos: Saldo 200; 30x9
- Esperado: Predicción: bruto 270, aplicado 200, saldo 0, pago 70
- Real: `270,200,0,70`
- Commit: `3db5f71`

```sql
SELECT bruto,aplicado,saldo,pago FROM confirmacion WHERE regalia_id=2;
-- [{"bruto":270,"aplicado":200,"saldo":0,"pago":70}]
```

## P04: CORRECTO

- Cuenta: sup_centro
- Pasos: Login, abrir expediente 1 y liquidar versión 1
- Datos: Anticipo 1000; A 100x7; B 50x6
- Esperado: 303; bruto,aplicado,saldo,pago=1000,1000,0,0
- Real: `303; 1000,1000,0,0`
- Commit: `3db5f71`

```sql
SELECT bruto,aplicado,saldo,pago FROM confirmacion;
-- [{"bruto":1000,"aplicado":1000,"saldo":0,"pago":0}]
```

## P03: CORRECTO

- Cuenta: op_centro
- Pasos: Enviar canal A en dos filas
- Datos: Período 2026-12
- Esperado: 409 y ningún cambio
- Real: `409; expedientes=1`
- Commit: `3db5f71`

```sql
SELECT id,periodo,version FROM regalia;
-- [{"id":1,"periodo":"2026-10","version":1}]
```

## P05: CORRECTO

- Cuenta: sup_sur / aud_sur
- Pasos: GET detalle y POST directo; liquidar en Centro; exportar CSV desde Sur
- Datos: Expediente 1 de Centro
- Esperado: 403, 403, CSV sin O7
- Real: `403, 403, CSV 200 sin O7`
- Commit: `3db5f71`

```sql
SELECT r.sede_id,c.pago FROM confirmacion c JOIN regalia r ON r.id=c.regalia_id;
-- [{"sede_id":1,"pago":100}]
```

## P06: CORRECTO

- Cuenta: sup_centro
- Pasos: Trigger de prueba falla en historial (tras escribir); quitarlo y reintentar con la misma clave
- Datos: Anticipo 900
- Esperado: 500 sin cambios; reintento 303
- Real: `500; tras fallo [{"confirmaciones":0,"anticipo":900,"estado":"revision","version":1}]; reintento 303`
- Commit: `3db5f71`

```sql
SELECT bruto,aplicado,saldo,pago FROM confirmacion;
-- [{"bruto":1000,"aplicado":900,"saldo":0,"pago":100}]
```

## P07: CORRECTO

- Cuenta: sup_centro
- Pasos: Liquidar, repetir idéntica y cambiar la nota con la misma clave
- Datos: clave-prueba-0001
- Esperado: 303, 303 mismo comprobante, 409
- Real: `303, 303 (mismo), 409`
- Commit: `3db5f71`

```sql
SELECT COUNT(*) n, SUM(pago) pago FROM confirmacion;
-- [{"n":1,"pago":"100"}]
```

## P08: CORRECTO

- Cuenta: sup_centro y sup2_centro
- Pasos: Liquidar versión 1 a la vez con claves distintas; comparar CSV
- Datos: Claves distintas
- Esperado: 303 y 409; CSV 1000/900/100
- Real: `303 y 409; CSV "O7","1","1000","900","100"`
- Commit: `3db5f71`

```sql
SELECT COUNT(*) confirmaciones, MAX(version) version FROM confirmacion JOIN regalia ON regalia.id=regalia_id;
-- [{"confirmaciones":1,"version":2}]
```
