-- Keep the login procedure compatible with the legacy usuario columns.
-- MySQL 8 creates routine parameters with the database's default collation
-- unless one is specified.  The imported usuario table uses
-- utf8mb4_general_ci, so an unqualified comparison can raise error 1267.

DROP PROCEDURE IF EXISTS `sp_login_usuario`;

DELIMITER $$

CREATE PROCEDURE `sp_login_usuario`(
    IN `p_usuario` VARCHAR(70) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
    IN `p_contrasena` VARCHAR(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
)
BEGIN
    SELECT *
    FROM view_usuarios
    WHERE usuario = p_usuario
      AND contrasena = p_contrasena
      AND estado = 1;

    CALL sp_cerrar_inventario();
    CALL sp_sacar_vencidos();
    CALL sp_devolver_productos_apartados();
END$$

DELIMITER ;
