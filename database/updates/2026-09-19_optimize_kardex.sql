-- Accelerates monthly Kardex counts, ordering and page retrieval.
-- Apply once to existing installations.
ALTER TABLE inventario
    ADD INDEX idx_inventario_mes_producto (mes_inventario, idproducto);
