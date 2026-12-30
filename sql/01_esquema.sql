DROP DATABASE IF EXISTS regalias; CREATE DATABASE regalias CHARACTER SET utf8mb4; USE regalias;
CREATE TABLE cuenta(id INT AUTO_INCREMENT PRIMARY KEY, usuario VARCHAR(30) NOT NULL UNIQUE, hash VARCHAR(255) NOT NULL, rol ENUM('operador','supervisor','auditoria') NOT NULL, sede_id TINYINT NOT NULL) ENGINE=InnoDB;
CREATE TABLE obra(id INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL UNIQUE, sede_id TINYINT NOT NULL, anticipo INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TABLE regalia(id INT AUTO_INCREMENT PRIMARY KEY, obra_id INT NOT NULL, sede_id TINYINT NOT NULL, autor_id INT NOT NULL, periodo CHAR(7) NOT NULL, estado ENUM('revision','devuelta','liquidada') NOT NULL, version INT NOT NULL,
 UNIQUE(obra_id,periodo), FOREIGN KEY(obra_id) REFERENCES obra(id), FOREIGN KEY(autor_id) REFERENCES cuenta(id)) ENGINE=InnoDB;
CREATE TABLE detalle(id INT AUTO_INCREMENT PRIMARY KEY, regalia_id INT NOT NULL, canal VARCHAR(20) NOT NULL, escuchas INT UNSIGNED NOT NULL, tarifa INT UNSIGNED NOT NULL, UNIQUE(regalia_id,canal), FOREIGN KEY(regalia_id) REFERENCES regalia(id)) ENGINE=InnoDB;
CREATE TABLE historial(id INT AUTO_INCREMENT PRIMARY KEY, regalia_id INT NOT NULL, version INT NOT NULL, accion VARCHAR(20) NOT NULL, datos JSON NOT NULL, cuenta_id INT NOT NULL, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(regalia_id) REFERENCES regalia(id)) ENGINE=InnoDB;
CREATE TABLE confirmacion(id INT AUTO_INCREMENT PRIMARY KEY, clave VARCHAR(64) NOT NULL UNIQUE, huella CHAR(64) NOT NULL, regalia_id INT NOT NULL UNIQUE, cuenta_id INT NOT NULL,
 bruto INT UNSIGNED NOT NULL, aplicado INT UNSIGNED NOT NULL, saldo INT UNSIGNED NOT NULL, pago INT UNSIGNED NOT NULL, detalle JSON NOT NULL, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(regalia_id) REFERENCES regalia(id)) ENGINE=InnoDB;
DELIMITER //
CREATE PROCEDURE resumen(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
SELECT o.codigo obra, COUNT(*) confirmaciones, SUM(c.bruto) bruto, SUM(c.aplicado) aplicado, SUM(c.pago) pago
FROM confirmacion c JOIN regalia r ON r.id=c.regalia_id JOIN obra o ON o.id=r.obra_id
WHERE r.sede_id=p_sede AND c.fecha>=p_desde AND c.fecha<p_hasta+INTERVAL 1 DAY GROUP BY o.codigo ORDER BY o.codigo//
DELIMITER ;
