USE regalias;
INSERT INTO cuenta VALUES (1,'op_centro','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','operador',1),(2,'sup_centro','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','supervisor',1),(3,'sup2_centro','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','supervisor',1),(4,'aud_centro','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','auditoria',1),(5,'sup_sur','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','supervisor',2),(6,'aud_sur','$2y$10$IMiReB76ie//VJy8qCbtYumAKaRDMxUEJHYJBRUatbm.h.rttLHjq','auditoria',2);
INSERT INTO obra VALUES (1,'O7',1,900);
INSERT INTO regalia VALUES (1,1,1,1,'2026-10','revision',1);
INSERT INTO detalle(regalia_id,canal,escuchas,tarifa) VALUES (1,'A',100,7),(1,'B',50,6);
INSERT INTO historial(regalia_id,version,accion,datos,cuenta_id) VALUES (1,1,'enviar','[{"canal":"A","escuchas":100,"tarifa":7},{"canal":"B","escuchas":50,"tarifa":6}]',1);
