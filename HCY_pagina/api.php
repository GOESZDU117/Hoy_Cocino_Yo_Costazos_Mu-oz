<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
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
        $result = $conn->query("SELECT id_cliente, nombre, apellido, dni, email, rol, localidad, telefono FROM CLIENTE ORDER BY id_cliente DESC");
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
        
        $stmt = $conn->prepare("SELECT cm.id_calendario, cm.fecha, cm.notas, p.id_producto, p.nombre, p.precio_unitario
                                FROM CALENDARIO_MENU cm JOIN PRODUCTO p ON cm.id_producto = p.id_producto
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
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if ($action === 'login') {
        $email = $input['email'];
        $password = $input['password'];

        $stmt = $conn->prepare("SELECT id_cliente, nombre, apellido, dni, email, password, rol, localidad, telefono FROM CLIENTE WHERE email = ?");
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

    if ($action === 'register') {
        $nombre = $input['nombre'];
        $apellido = $input['apellido'];
        $dni = $input['dni'];
        $email = $input['email'];
        $localidad = $input['localidad'];
        $telefono = $input['telefono'];
        $hash_pass = password_hash($input['password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO CLIENTE (nombre, apellido, dni, email, password, rol, localidad, telefono, es_socio) VALUES (?, ?, ?, ?, ?, 'cliente', ?, ?, TRUE)");
        $stmt->bind_param("sssssss", $nombre, $apellido, $dni, $email, $hash_pass, $localidad, $telefono);

        if ($stmt->execute()) {
            $user = ["id_cliente" => $conn->insert_id, "nombre" => $nombre, "apellido" => $apellido, "dni" => $dni, "email" => $email, "localidad" => $localidad, "telefono" => $telefono, "rol" => "cliente"];
            $_SESSION['user'] = $user;
            echo json_encode(["status" => "success", "user" => $user]);
        } else {
            echo json_encode(["status" => "error", "message" => "DNI o Email ya registrados."]);
        }
        exit;
    }

    if ($action === 'update_mi_perfil') {
        if (!isset($_SESSION['user'])) {
            echo json_encode(["status" => "error", "message" => "No has iniciado sesión."]);
            exit;
        }
        $id_cliente = $_SESSION['user']['id_cliente'];
        $nombre = trim($input['nombre']);
        $apellido = trim($input['apellido']);
        $localidad = trim($input['localidad']);
        $telefono = trim($input['telefono']);

        $stmt = $conn->prepare("UPDATE CLIENTE SET nombre=?, apellido=?, localidad=?, telefono=? WHERE id_cliente=?");
        $stmt->bind_param("ssssi", $nombre, $apellido, $localidad, $telefono, $id_cliente);

        if ($stmt->execute()) {
            $_SESSION['user']['nombre'] = $nombre;
            $_SESSION['user']['apellido'] = $apellido;
            $_SESSION['user']['localidad'] = $localidad;
            $_SESSION['user']['telefono'] = $telefono;
            echo json_encode(["status" => "success", "user" => $_SESSION['user']]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error al actualizar perfil."]);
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

    if ($action === 'save_cliente') {
        checkAdmin();
        $stmt = $conn->prepare("UPDATE CLIENTE SET nombre=?, apellido=?, dni=?, email=?, localidad=?, telefono=?, rol=? WHERE id_cliente=?");
        $stmt->bind_param("sssssssi", $input['nombre'], $input['apellido'], $input['dni'], $input['email'], $input['localidad'], $input['telefono'], $input['rol'], $input['id_cliente']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    if ($action === 'delete_cliente') {
        checkAdmin();
        $stmt = $conn->prepare("DELETE FROM CLIENTE WHERE id_cliente = ?");
        $stmt->bind_param("i", $input['id_cliente']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    if ($action === 'save_vianda') {
        checkAdmin();
        $id = (int)$input['id'];
        $disp = $input['available'] ? 1 : 0;
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE PRODUCTO SET nombre=?, descripcion=?, categoria=?, precio_unitario=?, stock=?, imagen_url=?, disponible_hoy=? WHERE id_producto=?");
            $stmt->bind_param("sssdisii", $input['name'], $input['description'], $input['badge'], $input['price'], $input['stock'], $input['img'], $disp, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO PRODUCTO (nombre, descripcion, categoria, estacion, precio_unitario, stock, imagen_url, disponible_hoy) VALUES (?, ?, ?, 'Anual', ?, ?, ?, ?)");
            $stmt->bind_param("sssdisi", $input['name'], $input['description'], $input['badge'], $input['price'], $input['stock'], $input['img'], $disp);
        }
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    if ($action === 'delete_vianda') {
        checkAdmin();
        $stmt = $conn->prepare("DELETE FROM PRODUCTO WHERE id_producto = ?");
        $stmt->bind_param("i", $input['id']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }

    if ($action === 'save_calendario') {
        checkAdmin();
        $stmt = $conn->prepare("INSERT INTO CALENDARIO_MENU (fecha, id_producto, notas) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE notas=?");
        $stmt->bind_param("siss", $input['fecha'], $input['id_producto'], $input['notas'], $input['notas']);
        $stmt->execute();
        echo json_encode(["status" => "success"]);
        exit;
    }
}
$conn->close();
?>