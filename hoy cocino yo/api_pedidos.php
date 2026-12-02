<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'GET') {
    if ($action === 'get_mis_pedidos') {
        if (!isset($_SESSION['user'])) {
            echo json_encode(["status" => "error", "message" => "No has iniciado sesión."]);
            exit;
        }
        $id_cliente = $_SESSION['user']['id_cliente'];
        $filtro_desc = isset($_GET['filtro_desc']) ? $_GET['filtro_desc'] : '';
        
        $sql = "SELECT p.id_pedido, p.fecha_hora, p.tipo_menu, p.monto_total, p.forma_pago, p.referencia_ubicacion, p.estado 
                FROM PEDIDO p WHERE p.id_cliente = ?";
        if ($filtro_desc === '20') {
            $sql .= " AND p.tipo_menu LIKE '%20% OFF%'";
        }
        $sql .= " ORDER BY p.fecha_hora DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        $pedidos = [];
        while ($row = $result->fetch_assoc()) {
            $row['monto_total'] = (float)$row['monto_total'];
            $pedidos[] = $row;
        }
        echo json_encode(["status" => "success", "data" => $pedidos]);
        exit;
    }

    if ($action === 'get_reporte_pedidos') {
        if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'admin') {
            echo json_encode(["status" => "error", "message" => "Acceso no autorizado."]);
            exit;
        }
        $desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : date('Y-m-01');
        $hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : date('Y-m-d');
        $hasta_full = $hasta . " 23:59:59";

        $stmt = $conn->prepare("SELECT p.id_pedido, p.fecha_hora, p.tipo_menu, p.monto_total, p.forma_pago, p.estado, p.referencia_ubicacion AS direccion, p.telefono_contacto AS telefono,
                                       c.nombre AS cliente_nombre, c.apellido AS cliente_apellido, c.email
                                FROM PEDIDO p JOIN CLIENTE c ON p.id_cliente = c.id_cliente
                                WHERE p.fecha_hora BETWEEN ? AND ? ORDER BY p.fecha_hora DESC");
        $stmt->bind_param("ss", $desde, $hasta_full);
        $stmt->execute();
        $result = $stmt->get_result();
        $pedidos = [];
        $total_recaudado = 0;
        $total_menus = 0;

        while ($row = $result->fetch_assoc()) {
            $row['monto_total'] = (float)$row['monto_total'];
            $total_recaudado += $row['monto_total'];
            $total_menus++;
            $pedidos[] = $row;
        }

        echo json_encode([
            "status" => "success",
            "resumen" => ["total_pedidos" => $total_menus, "total_recaudado" => $total_recaudado],
            "data" => $pedidos
        ]);
        exit;
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if ($action === 'crear_pedido') {
        if (!isset($_SESSION['user'])) {
            echo json_encode(["status" => "error", "message" => "Debes iniciar sesión para realizar un pedido."]);
            exit;
        }

        $id_cliente = $_SESSION['user']['id_cliente'];
        $direccion = trim($input['direccion']);
        $telefono = trim($input['telefono']);
        $forma_pago = $input['forma_pago'];
        $items = $input['items'];

        if (empty($direccion) || empty($telefono)) {
            echo json_encode(["status" => "error", "message" => "Dirección y teléfono obligatorios."]);
            exit;
        }

        $conn->begin_transaction();
        try {
            $monto_total_servidor = 0;
            $tienePlato = false; $tienePostre = false; $tieneBebida = false;
            $items_procesados = [];

            foreach ($items as $item) {
                $stmt = $conn->prepare("SELECT id_producto, nombre, categoria, precio_unitario, stock FROM PRODUCTO WHERE id_producto = ? FOR UPDATE");
                $stmt->bind_param("i", $item['id']);
                $stmt->execute();
                $prod = $stmt->get_result()->fetch_assoc();

                if (!$prod || $prod['stock'] < $item['cant']) {
                    throw new Exception("Stock insuficiente para: " . ($prod ? $prod['nombre'] : "Producto"));
                }

                if ($prod['categoria'] === 'Plato Principal') $tienePlato = true;
                if ($prod['categoria'] === 'Postre') $tienePostre = true;
                if ($prod['categoria'] === 'Bebida') $tieneBebida = true;

                $subt = $prod['precio_unitario'] * $item['cant'];
                $monto_total_servidor += $subt;
                $items_procesados[] = ["id" => $prod['id_producto'], "cant" => $item['cant'], "subtotal" => $subt];
            }

            $stmt_prom = $conn->prepare("SELECT p.porcentaje_descuento FROM CLIENTE_PROMOCION cp JOIN PROMOCION p ON cp.id_promocion = p.id_promocion WHERE cp.id_cliente = ?");
            $stmt_prom->bind_param("i", $id_cliente);
            $stmt_prom->execute();
            $prom_res = $stmt_prom->get_result()->fetch_assoc();

            $descuento = 0;
            $tipo_menu = "Pedido Individual";

            if ($prom_res) {
                $porcentaje = (float)$prom_res['porcentaje_descuento'];
                $descuento = $monto_total_servidor * ($porcentaje / 100);
                $tipo_menu = "Promoción del {$porcentaje}% OFF";
            } elseif ($tienePlato && $tienePostre && $tieneBebida) {
                $descuento = $monto_total_servidor * 0.10;
                $tipo_menu = "Combo Completo (10% OFF)";
            }

            $monto_final = $monto_total_servidor - $descuento;

            $stmt_ped = $conn->prepare("INSERT INTO PEDIDO (id_cliente, tipo_menu, referencia_ubicacion, telefono_contacto, forma_pago, estado, monto_total) VALUES (?, ?, ?, ?, ?, 'Pendiente', ?)");
            $stmt_ped->bind_param("issssd", $id_cliente, $tipo_menu, $direccion, $telefono, $forma_pago, $monto_final);
            $stmt_ped->execute();
            $id_pedido = $conn->insert_id;

            foreach ($items_procesados as $ip) {
                $stmt_det = $conn->prepare("INSERT INTO DETALLE_PEDIDO (id_pedido, id_producto, cantidad, subtotal) VALUES (?, ?, ?, ?)");
                $stmt_det->bind_param("iiid", $id_pedido, $ip['id'], $ip['cant'], $ip['subtotal']);
                $stmt_det->execute();

                $stmt_stk = $conn->prepare("UPDATE PRODUCTO SET stock = stock - ? WHERE id_producto = ?");
                $stmt_stk->bind_param("ii", $ip['cant'], $ip['id']);
                $stmt_stk->execute();
            }

            $conn->commit();
            echo json_encode(["status" => "success", "id_pedido" => $id_pedido]);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'update_estado_pedido') {
        if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'admin') {
            echo json_encode(["status" => "error", "message" => "Acceso no autorizado."]);
            exit;
        }
        $id_pedido = (int)$input['id_pedido'];
        $estado = $input['estado'];
        $stmt = $conn->prepare("UPDATE PEDIDO SET estado = ? WHERE id_pedido = ?");
        $stmt->bind_param("si", $estado, $id_pedido);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error al actualizar estado."]);
        }
        exit;
    }
}
$conn->close();
?>