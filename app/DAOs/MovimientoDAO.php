<?php
class MovimientoDAO {
    public function recent(int $limit = 8): array {
        $stmt = Database::connection()->prepare(
            'SELECT m.*,p.nombre AS producto FROM movimientos m
             JOIN productos p ON p.id=m.producto_id
             ORDER BY m.created_at DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
