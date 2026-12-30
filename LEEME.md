# Liquidación de regalías de un audiolibro

Rigel Daniel Gordon Puente. Actividad 07, Caso 11.

## Instalación

Requisitos: PHP 8.1 o superior (pdo_mysql, mysqli, curl), MySQL 8 y Composer.

1. `composer install`
2. En MySQL como administrador: `CREATE USER 'app'@'%' IDENTIFIED BY 'app'; GRANT ALL ON regalias.* TO 'app'@'%';`
3. Cargar `sql/01_esquema.sql` (borra y crea la base `regalias`) y luego `sql/02_datos.sql`.
4. Copiar `config/ejemplo.php` como `config/config.php` si cambia las credenciales.
5. `php -S 127.0.0.1:8000 -t public` y abrir http://127.0.0.1:8000
6. Pruebas (reinician la base): con el servidor activo, `php pruebas/pruebas.php`. Para P08 el servidor necesita varios procesos: `PHP_CLI_SERVER_WORKERS=4` (Linux o macOS).
7. El disparador de P06 requiere el registro binario desactivado (`--skip-log-bin`) o `log_bin_trust_function_creators=1`.

Las pruebas y la consulta MySQLi usan `app/app` en 127.0.0.1.

Cuentas (clave Clave123): op_centro, sup_centro, sup2_centro, aud_centro, sup_sur, aud_sur.

## Publicar en Git

`git remote add origin URL_DE_TU_REPOSITORIO` y `git push -u origin main`
