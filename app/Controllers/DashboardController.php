<?php
class DashboardController extends Controller {
    public function dispatch(string $path): void {
        $db = Database::connection();
        $productos = (int) $db->query('SELECT COUNT(*) FROM productos WHERE activo=1')->fetchColumn();
        $almacenes = (int) $db->query('SELECT COUNT(*) FROM almacenes WHERE activo=1')->fetchColumn();
        $movimientos = (int) $db->query('SELECT COUNT(*) FROM movimientos')->fetchColumn();
        $bajo = (int) $db->query(
            'SELECT COUNT(*) FROM productos p WHERE p.stock_minimo > COALESCE((SELECT SUM(cantidad) FROM existencias e WHERE e.producto_id=p.id),0)'
        )->fetchColumn();

        $recent = $db->query(
            'SELECT m.*, p.nombre producto FROM movimientos m JOIN productos p ON p.id=m.producto_id ORDER BY m.created_at DESC LIMIT 8'
        )->fetchAll();

        $this->view('dashboard', compact('productos','almacenes','movimientos','bajo','recent','path'));
    }
}
