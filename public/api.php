<?php
header('Content-Type: application/json; charset=UTF-8');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db = Database::connection();

function jsonUtf8(array $data): void {
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function dbRow(PDO $db, string $sql, array $params = []): array {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

try {
    if ($action === 'dashboard' && $method === 'GET') {
        jsonUtf8([
            'productos' => (int) $db->query('SELECT COUNT(*) FROM productos')->fetchColumn(),
            'almacenes' => (int) $db->query('SELECT COUNT(*) FROM almacenes')->fetchColumn(),
            'movimientos' => (int) $db->query('SELECT COUNT(*) FROM movimientos')->fetchColumn()
        ]);
    } elseif ($action === 'catalogos' && $method === 'GET') {
        $tipo = $_GET['tipo'] ?? 'productos';
        $allowed = ['productos','categorias','almacenes'];
        if (!in_array($tipo, $allowed, true)) throw new RuntimeException('Catálogo inválido');
        jsonUtf8(dbRow($db, 'SELECT * FROM ' . $tipo . ' ORDER BY id DESC'));
    } elseif ($action === 'catalogo_save' && $method === 'POST') {
        if (!Auth::hasPermission('catalogos.editar')) throw new RuntimeException('Sin permiso');
        $tipo = $_POST['tipo'] ?? '';
        if ($tipo === 'categorias') {
            $stmt = $db->prepare('INSERT INTO categorias(nombre,descripcion) VALUES(:nombre,:descripcion)');
            $stmt->execute(['nombre'=>trim($_POST['nombre']),'descripcion'=>trim($_POST['descripcion']??'')]);
        } elseif ($tipo === 'almacenes') {
            $stmt = $db->prepare('INSERT INTO almacenes(nombre,ubicacion) VALUES(:nombre,:ubicacion)');
            $stmt->execute(['nombre'=>trim($_POST['nombre']),'ubicacion'=>trim($_POST['ubicacion']??'')]);
        } elseif ($tipo === 'productos') {
            $stmt = $db->prepare('INSERT INTO productos(sku,nombre,categoria_id,precio,costo,stock_minimo) VALUES(:sku,:nombre,:categoria,:precio,:costo,:minimo)');
            $stmt->execute([
                'sku'=>trim($_POST['sku']),'nombre'=>trim($_POST['nombre']),'categoria'=>(int)$_POST['categoria_id'],
                'precio'=>(float)$_POST['precio'],'costo'=>(float)$_POST['costo'],'minimo'=>(int)$_POST['stock_minimo']
            ]);
        } else throw new RuntimeException('Catálogo inválido');
        jsonUtf8(['ok'=>true]);
    } elseif ($action === 'movimiento' && $method === 'POST') {
        if (!Auth::hasPermission('movimientos.crear')) throw new RuntimeException('Sin permiso');
        $tipo = $_POST['tipo'];
        $producto = (int) $_POST['producto_id'];
        $cantidad = (float) $_POST['cantidad'];
        $origen = (int) ($_POST['almacen_origen_id'] ?? 0);
        $destino = (int) ($_POST['almacen_destino_id'] ?? 0);
        if ($cantidad <= 0) throw new RuntimeException('La cantidad debe ser mayor a cero');
        $db->beginTransaction();
        if ($tipo === 'entrada') {
            $stmt = $db->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES(:producto,:almacen,:cantidad)
                                  ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)');
            $stmt->execute(['producto'=>$producto,'almacen'=>$destino,'cantidad'=>$cantidad]);
        } elseif ($tipo === 'salida') {
            $actual = $db->prepare('SELECT cantidad FROM existencias WHERE producto_id=:producto AND almacen_id=:almacen');
            $actual->execute(['producto'=>$producto,'almacen'=>$origen]);
            $stock = (float) ($actual->fetchColumn() ?: 0);
            if ($stock < $cantidad) throw new RuntimeException('Existencias insuficientes');
            $db->prepare('UPDATE existencias SET cantidad=cantidad-:cantidad WHERE producto_id=:producto AND almacen_id=:almacen')
               ->execute(['cantidad'=>$cantidad,'producto'=>$producto,'almacen'=>$origen]);
        } elseif ($tipo === 'transferencia') {
            if ($origen === $destino) throw new RuntimeException('Los almacenes deben ser diferentes');
            $actual = $db->prepare('SELECT cantidad FROM existencias WHERE producto_id=:producto AND almacen_id=:almacen');
            $actual->execute(['producto'=>$producto,'almacen'=>$origen]);
            $stock = (float) ($actual->fetchColumn() ?: 0);
            if ($stock < $cantidad) throw new RuntimeException('Existencias insuficientes');
            $db->prepare('UPDATE existencias SET cantidad=cantidad-:cantidad WHERE producto_id=:producto AND almacen_id=:almacen')
               ->execute(['cantidad'=>$cantidad,'producto'=>$producto,'almacen'=>$origen]);
            $add = $db->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES(:producto,:almacen,:cantidad)
                                 ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)');
            $add->execute(['producto'=>$producto,'almacen'=>$destino,'cantidad'=>$cantidad]);
        } else throw new RuntimeException('Tipo de movimiento inválido');
        $stmt = $db->prepare('INSERT INTO movimientos(tipo,producto_id,almacen_origen_id,almacen_destino_id,cantidad,referencia,notas,usuario_id)
                              VALUES(:tipo,:producto,:origen,:destino,:cantidad,:referencia,:notas,:usuario)');
        $stmt->execute([
            'tipo'=>$tipo,'producto'=>$producto,'origen'=>$origen ?: null,'destino'=>$destino ?: null,
            'cantidad'=>$cantidad,'referencia'=>trim($_POST['referencia']??''),'notas'=>trim($_POST['notas']??''),
            'usuario'=>Auth::user()['id'] ?? null
        ]);
        $db->commit();
        jsonUtf8(['ok'=>true]);
    } elseif ($action === 'usuarios' && $method === 'GET') {
        if (!Auth::hasPermission('usuarios.gestionar')) throw new RuntimeException('Sin permiso');
        jsonUtf8(dbRow($db,'SELECT u.id,u.nombre,u.email,u.activo,r.nombre rol,u.rol_id FROM usuarios u JOIN roles r ON r.id=u.rol_id ORDER BY u.id'));
    } elseif ($action === 'usuario_save' && $method === 'POST') {
        if (!Auth::hasPermission('usuarios.gestionar')) throw new RuntimeException('Sin permiso');
        $stmt = $db->prepare('INSERT INTO usuarios(nombre,email,password,rol_id,activo) VALUES(:nombre,:email,:password,:rol,:activo)');
        $stmt->execute([
            'nombre'=>trim($_POST['nombre']),'email'=>trim($_POST['email']),
            'password'=>password_hash((string)($_POST['password']??'temporal123'),PASSWORD_DEFAULT),
            'rol'=>(int)$_POST['rol_id'],'activo'=>(int)($_POST['activo']??1)
        ]);
        jsonUtf8(['ok'=>true]);
    } elseif ($action === 'roles' && $method === 'GET') {
        jsonUtf8(dbRow($db,'SELECT * FROM roles ORDER BY id'));
    } elseif ($action === 'evidencias' && $method === 'GET') {
        require_once __DIR__ . '/../app/Core/FtpManager.php';
        $ftp = new FtpManager();
        $ftp->connect();
        jsonUtf8($ftp->list());
        $ftp->close();
    } elseif ($action === 'evidencia_upload' && $method === 'POST') {
        if (!Auth::hasPermission('evidencias.gestionar')) throw new RuntimeException('Sin permiso');
        if (empty($_FILES['archivo']['tmp_name'])) throw new RuntimeException('Seleccione un archivo');
        $name = basename($_FILES['archivo']['name']);
        require_once __DIR__ . '/../app/Core/FtpManager.php';
        $ftp = new FtpManager();
        $ftp->connect();
        if (!$ftp->upload($_FILES['archivo']['tmp_name'],$name)) throw new RuntimeException('No se pudo subir');
        $ftp->close();
        jsonUtf8(['ok'=>true,'name'=>$name]);
    } elseif ($action === 'evidencia_delete' && $method === 'POST') {
        $name = basename((string)($_POST['name']??''));
        require_once __DIR__ . '/../app/Core/FtpManager.php';
        $ftp = new FtpManager();
        $ftp->connect();
        if (!$name || !$ftp->delete($name)) throw new RuntimeException('Archivo no encontrado');
        $ftp->close();
        jsonUtf8(['ok'=>true]);
    } elseif (in_array($action,['evidencia_mkdir','evidencia_rmdir'],true) && $method === 'POST') {
        require_once __DIR__ . '/../app/Core/FtpManager.php';
        $name = basename((string)($_POST['name']??''));
        $ftp = new FtpManager();
        $ftp->connect();
        $ok = $action === 'evidencia_mkdir' ? $ftp->mkdir($name) : $ftp->rmdir($name);
        $ftp->close();
        if (!$ok) throw new RuntimeException('No se pudo gestionar el directorio');
        jsonUtf8(['ok'=>true]);
    } elseif ($action === 'export') {
        $format = $_GET['format'] ?? 'csv';
        $rows = dbRow($db,
            'SELECT p.sku,p.nombre,c.nombre categoria,
                    COALESCE(SUM(e.cantidad),0) stock,p.stock_minimo
             FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id
             LEFT JOIN existencias e ON e.producto_id=p.id GROUP BY p.id'
        );
        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="inventario.csv"');
            echo "SKU,Nombre,Categoria,Existencia,Minimo\n";
            foreach ($rows as $r) echo implode(',', array_map(fn($v)=>'"'.str_replace('"','""',(string)$v).'"',$r))."\n";
        } elseif ($format === 'excel') {
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="inventario.xls"');
            echo "SKU\tNombre\tCategoría\tExistencia\tMínimo\n";
            foreach ($rows as $r) echo implode("\t",$r)."\n";
        } else {
            header('Content-Type: text/html');
            echo '<html><body><h1>Reporte de inventario</h1><table border="1"><tr><th>SKU</th><th>Nombre</th><th>Existencia</th></tr>';
            foreach ($rows as $r) echo '<tr><td>'.$r['sku'].'</td><td>'.esc($r['nombre']).'</td><td>'.$r['stock'].'</td></tr>';
            echo '</table><script>window.print()</script></body></html>';
        }
    } else {
        http_response_code(404);
        jsonUtf8(['error'=>'Acción no encontrada']);
    }
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    http_response_code(400);
    jsonUtf8(['error'=>$e->getMessage()]);
}
