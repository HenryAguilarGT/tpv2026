-- Match the search parameter to the collation used by the legacy product
-- columns. Without this, MySQL 8 raises error 1267 for the LIKE expressions.

DROP PROCEDURE IF EXISTS `sp_search_producto_venta`;

DELIMITER $$

CREATE PROCEDURE `sp_search_producto_venta`(
    IN `p_search` VARCHAR(175) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
)
BEGIN
    SELECT *
    FROM view_productos_venta
    WHERE codigo_barra LIKE CONCAT('%', p_search, '%')
       OR nombre_producto LIKE CONCAT('%', p_search, '%')
       OR codigo_interno LIKE CONCAT('%', p_search, '%')
    ORDER BY idproducto DESC;
END$$

DELIMITER ;
