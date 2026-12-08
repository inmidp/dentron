<?php
class ProductoDAO {
    public function all(): array {
        $stmt = Database::connection()->prepare('SELECT * FROM productos WHERE activo=1 ORDER BY nombre');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): bool {
        $stmt = Database::connection()->prepare(
            'INSERT INTO productos(sku,nombre,categoria_id,precio,costo,stock_minimo)
             VALUES(:sku,:nombre,:categoria_id,:precio,:costo,:stock_minimo)'
        );
        return $stmt->execute($data);
    }
}
