<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

function checkAdmin() {
    if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'admin') {
        echo json_encode(["status" => "error", "message" => "Acceso no autorizado."]);
        exit;
    }
}

if ($method === 'GET') {

    if ($action === 'get_viandas') {
        $search = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";
        $stmt = $conn->prepare("SELECT id_producto AS id, nombre AS name, descripcion AS description, categoria AS badge, precio_unitario AS price, imagen_url AS img, stock, disponible_hoy AS available FROM PRODUCTO WHERE nombre LIKE ? OR categoria LIKE ? ORDER BY id_producto DESC");
        $stmt->bind_param("ss", $search, $search);
        $stmt->execute();
        $result = $stmt->get_result();
        $viandas = [];
        while ($row = $result->fetch_assoc()) {
            $row['price'] = (float)$row['price'];
            $row['stock'] = (int)$row['stock'];
            $row['available'] = (bool)$row['available'];
            $viandas[] = $row;
        }
        echo json_encode(["status" => "success", "data" => $viandas]);
        exit;
    }

    if ($action === 'get_clientes') {
        checkAdmin();
        $result = $conn->query("SELECT id_cliente, nombre, apellido, dni, email, rol, localidad, telefono, es_socio FROM CLIENTE ORDER BY id_cliente DESC");
        $clientes = [];
        while ($row = $result->fetch_assoc()) {
            $clientes[] = $row;
        }
        echo json_encode(["status" => "success", "data" => $clientes]);
        exit;
    }

    if ($action === 'get_calendario') {
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $stmt = $conn->prepare("SELECT cm.id_calendario, cm.fecha, cm.notas, p.id_producto, p.nombre, p.precio_unitario, p.imagen_url
                                FROM CALENDARIO_MENU cm
                                JOIN PRODUCTO p ON cm.id_producto = p.id_producto
                                WHERE MONTH(cm.fecha) = ? AND YEAR(cm.fecha) = ?");
        $stmt->bind_param("ii", $month, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        $menu_fecha = [];
        while ($row = $result->fetch_assoc()) {
            $menu_fecha[] = $row;
        }
        echo json_encode(["status" => "success", "data" => $menu_fecha]);
        exit;
    }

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
        checkAdmin();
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
            "periodo" => ["desde" => $desde, "hasta" => $hasta],
            "resumen" => ["total_pedidos" => $total_menus, "total_recaudado" => $total_recaudado],
            "data" => $pedidos
        ]);
        exit;
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if ($action === 'login') {
        $email = $input['email'];
        $password = $input['password'];

        $stmt = $conn->prepare("SELECT id_cliente, nombre, apellido, dni, email, password, rol, localidad, telefono, es_socio FROM CLIENTE WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                unset($user['password']);
                $_SESSION['user'] = $user;
                echo json_encode(["status" => "success", "user" => $user]);
            } else {
                echo json_encode(["status" => "error", "message" => "Contraseña incorrecta."]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Correo no registrado."]);
        }
        exit;
    }

    if ($action === 'logout') {
        session_destroy();
        echo json_encode(["status" => "success"]);
        exit;
    }

    if ($action === 'register' || $action === 'save_cliente') {
        $id = isset($input['id_cliente']) ? (int)$input['id_cliente'] : 0;
        $nombre = $input['nombre'];
        $apellido = $input['apellido'];
        $dni = $input['dni'];
        $email = $input['email'];
        $localidad = isset($input['localidad']) ? $input['localidad'] : 'Bahía Blanca';
        $telefono = $input['telefono'];
        $rol = isset($input['rol']) ? $input['rol'] : 'cliente';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["status" => "error", "message" => "El correo electrónico no es válido."]);
            exit;
        }

        if ($id > 0) {
            checkAdmin();
            $stmt = $conn->prepare("UPDATE CLIENTE SET nombre=?, apellido=?, dni=?, email=?, localidad=?, telefono=?, rol=? WHERE id_cliente=?");
            $stmt->bind_param("sssssssi", $nombre, $apellido, $dni, $email, $localidad, $telefono, $rol, $id);
        } else {
            $hash_pass = password_hash($input['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO CLIENTE (nombre, apellido, dni, email, password, rol, localidad, telefono, es_socio) VALUES (?, ?, ?, ?, ?, ?, ?, ?, TRUE)");
            $stmt->bind_param("ssssssss", $nombre, $apellido, $dni, $email, $hash_pass, $rol, $localidad, $telefono);
        }

        if ($stmt->execute()) {
            if ($id === 0 && $action === 'register') {
                $user_id = $conn->insert_id;
                $user = ["id_cliente" => $user_id, "nombre" => $nombre, "apellido" => $apellido, "email" => $email, "rol" => "cliente"];
                $_SESSION['user'] = $user;
                echo json_encode(["status" => "success", "user" => $user]);
            } else {
                echo json_encode(["status" => "success"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "DNI o Email ya registrados."]);
        }
        exit;
    }

    if ($action === 'delete_cliente') {
        checkAdmin();
        $id = (int)$input['id_cliente'];
        $stmt = $conn->prepare("DELETE FROM CLIENTE WHERE id_cliente = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "No se pudo eliminar el cliente."]);
        }
        exit;
    }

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
            echo json_encode(["status" => "error", "message" => "La dirección y teléfono de contacto son obligatorios."]);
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
                    throw new Exception("Stock insuficiente para: " . ($prod ? $prod['nombre'] : "Producto ID " . $item['id']));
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

    if ($action === 'save_vianda') {
        checkAdmin();
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        $nombre = $input['name'];
        $descripcion = $input['description'];
        $categoria = $input['badge'];
        $precio = (float)$input['price'];
        $stock = (int)$input['stock'];
        $imagen = $input['img'];
        $disponible = $input['available'] ? 1 : 0;

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE PRODUCTO SET nombre=?, descripcion=?, categoria=?, precio_unitario=?, stock=?, imagen_url=?, disponible_hoy=? WHERE id_producto=?");
            $stmt->bind_param("sssdisii", $nombre, $descripcion, $categoria, $precio, $stock, $imagen, $disponible, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO PRODUCTO (nombre, descripcion, categoria, estacion, precio_unitario, stock, imagen_url, disponible_hoy) VALUES (?, ?, ?, 'Anual', ?, ?, ?, ?)");
            $stmt->bind_param("sssdisi", $nombre, $descripcion, $categoria, $precio, $stock, $imagen, $disponible);
        }

        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error al guardar el producto."]);
        }
        exit;
    }

    if ($action === 'delete_vianda') {
        checkAdmin();
        $id = (int)$input['id'];
        $stmt = $conn->prepare("DELETE FROM PRODUCTO WHERE id_producto = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "No se pudo eliminar el producto."]);
        }
        exit;
    }

    if ($action === 'toggle_availability') {
        checkAdmin();
        $id = (int)$input['id'];
        $status = $input['available'] ? 1 : 0;
        $stmt = $conn->prepare("UPDATE PRODUCTO SET disponible_hoy = ? WHERE id_producto = ?");
        $stmt->bind_param("ii", $status, $id);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error al cambiar disponibilidad."]);
        }
        exit;
    }

    if ($action === 'update_estado_pedido') {
        checkAdmin();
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

    if ($action === 'delete_cuenta') {
        if (!isset($_SESSION['user'])) {
            echo json_encode(["status" => "error", "message" => "Sesión inválida."]);
            exit;
        }
        $id_cliente = $_SESSION['user']['id_cliente'];
        $stmt = $conn->prepare("DELETE FROM CLIENTE WHERE id_cliente = ?");
        $stmt->bind_param("i", $id_cliente);
        if ($stmt->execute()) {
            session_destroy();
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "No se pudo eliminar la cuenta."]);
        }
        exit;
    }

    if ($action === 'save_calendario') {
        checkAdmin();
        $fecha = $input['fecha'];
        $id_producto = (int)$input['id_producto'];
        $notas = $input['notas'];

        $stmt = $conn->prepare("INSERT INTO CALENDARIO_MENU (fecha, id_producto, notas) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE notas=?");
        $stmt->bind_param("siss", $fecha, $id_producto, $notas, $notas);
        if ($stmt->execute()) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error en el calendario."]);
        }
        exit;
    }
}

$conn->close();
?>