<?php
// ============================================================
// index.php - TaskFlow (PHP + PostgreSQL)
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ---------- CONFIGURACIÓN ----------
$host = 'localhost';
$port = '5432';
$dbname = 'taskflow';
$user = 'taskflow';
$password = 'taskflow123';

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

session_start();

// ---------- MENSAJES FLASH ----------
$mensaje = $_SESSION['mensaje'] ?? '';
$error   = $_SESSION['error'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['error']);

// ---------- FUNCIONES DE AUTENTICACIÓN ----------
function usuarioLogueado() {
    return isset($_SESSION['usuario_id']);
}

function login($email, $password, $pdo) {
    $stmt = $pdo->prepare("SELECT id_usuario, nombre, contrasena_hash FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();
    if ($usuario && password_verify($password, $usuario['contrasena_hash'])) {
        $_SESSION['usuario_id'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        // Actualizar último acceso
        $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?")->execute([$usuario['id_usuario']]);
        return true;
    }
    return false;
}

function registrar($nombre, $email, $password, $pdo) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, contrasena_hash) VALUES (?, ?, ?)");
        $stmt->execute([$nombre, $email, $hash]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function logout() {
    session_destroy();
}

// ---------- FUNCIONES DE LOGS ----------
function registrarLog($id_usuario, $accion, $tabla, $id_registro, $descripcion = null, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO logs (id_usuario, accion, tabla_afectada, id_registro, descripcion) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$id_usuario, $accion, $tabla, $id_registro, $descripcion]);
}

// ---------- FUNCIONES CRUD TAREAS ----------
function obtenerTareas($id_usuario, $filtro = 'todas', $pdo) {
    $sql = "SELECT t.id_tarea, t.titulo, t.descripcion, t.fecha_vencimiento, t.estado, t.prioridad,
                   c.id_categoria, c.nombre AS categoria_nombre, c.color_hex,
                   (SELECT COUNT(*) FROM recordatorios r WHERE r.id_tarea = t.id_tarea AND r.enviado = false) AS recordatorios_pendientes
            FROM tareas t
            LEFT JOIN categorias c ON t.id_categoria = c.id_categoria
            WHERE t.id_usuario = ?";
    $params = [$id_usuario];

    if ($filtro === 'pendientes') {
        $sql .= " AND t.estado = 'pendiente'";
    } elseif ($filtro === 'completadas') {
        $sql .= " AND t.estado = 'completada'";
    } elseif ($filtro === 'vencidas') {
        $sql .= " AND t.estado != 'completada' AND t.fecha_vencimiento < CURRENT_DATE";
    }
    $sql .= " ORDER BY t.fecha_vencimiento ASC NULLS LAST, t.prioridad DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtenerCategorias($id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT id_categoria, nombre, descripcion, color_hex FROM categorias WHERE id_usuario = ? ORDER BY nombre");
    $stmt->execute([$id_usuario]);
    return $stmt->fetchAll();
}

function crearTarea($titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO tareas (titulo, descripcion, fecha_vencimiento, prioridad, id_categoria, id_usuario)
                           VALUES (?, ?, ?, ?, ?, ?)");
    $ok = $stmt->execute([$titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario]);
    if ($ok) {
        $id = $pdo->lastInsertId();
        registrarLog($id_usuario, 'crear', 'tareas', $id, "Tarea: $titulo", $pdo);
    }
    return $ok;
}

function actualizarTarea($id_tarea, $titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $estado, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("UPDATE tareas SET titulo=?, descripcion=?, fecha_vencimiento=?, prioridad=?, id_categoria=?, estado=?
                           WHERE id_tarea=? AND id_usuario=?");
    $ok = $stmt->execute([$titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $estado, $id_tarea, $id_usuario]);
    if ($ok) {
        registrarLog($id_usuario, 'editar', 'tareas', $id_tarea, "Tarea: $titulo", $pdo);
    }
    return $ok;
}

function eliminarTarea($id_tarea, $id_usuario, $pdo) {
    // Obtener título para el log
    $stmt = $pdo->prepare("SELECT titulo FROM tareas WHERE id_tarea=? AND id_usuario=?");
    $stmt->execute([$id_tarea, $id_usuario]);
    $tarea = $stmt->fetch();
    if ($tarea) {
        $ok = $pdo->prepare("DELETE FROM tareas WHERE id_tarea=? AND id_usuario=?")->execute([$id_tarea, $id_usuario]);
        if ($ok) {
            registrarLog($id_usuario, 'eliminar', 'tareas', $id_tarea, "Tarea: " . $tarea['titulo'], $pdo);
        }
        return $ok;
    }
    return false;
}

function obtenerTarea($id_tarea, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM tareas WHERE id_tarea=? AND id_usuario=?");
    $stmt->execute([$id_tarea, $id_usuario]);
    return $stmt->fetch();
}

function cambiarEstadoTarea($id_tarea, $nuevo_estado, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("UPDATE tareas SET estado = ? WHERE id_tarea = ? AND id_usuario = ?");
    $ok = $stmt->execute([$nuevo_estado, $id_tarea, $id_usuario]);
    if ($ok) {
        registrarLog($id_usuario, 'cambiar_estado', 'tareas', $id_tarea, "Nuevo estado: $nuevo_estado", $pdo);
    }
    return $ok;
}

// ---------- FUNCIONES CRUD CATEGORÍAS ----------
function crearCategoria($nombre, $descripcion, $color_hex, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, color_hex, id_usuario) VALUES (?, ?, ?, ?)");
    $ok = $stmt->execute([$nombre, $descripcion, $color_hex, $id_usuario]);
    if ($ok) {
        $id = $pdo->lastInsertId();
        registrarLog($id_usuario, 'crear', 'categorias', $id, "Categoría: $nombre", $pdo);
    }
    return $ok;
}

function actualizarCategoria($id_categoria, $nombre, $descripcion, $color_hex, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("UPDATE categorias SET nombre=?, descripcion=?, color_hex=? WHERE id_categoria=? AND id_usuario=?");
    $ok = $stmt->execute([$nombre, $descripcion, $color_hex, $id_categoria, $id_usuario]);
    if ($ok) {
        registrarLog($id_usuario, 'editar', 'categorias', $id_categoria, "Categoría: $nombre", $pdo);
    }
    return $ok;
}

function eliminarCategoria($id_categoria, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT nombre FROM categorias WHERE id_categoria=? AND id_usuario=?");
    $stmt->execute([$id_categoria, $id_usuario]);
    $cat = $stmt->fetch();
    if ($cat) {
        $ok = $pdo->prepare("DELETE FROM categorias WHERE id_categoria=? AND id_usuario=?")->execute([$id_categoria, $id_usuario]);
        if ($ok) {
            registrarLog($id_usuario, 'eliminar', 'categorias', $id_categoria, "Categoría: " . $cat['nombre'], $pdo);
        }
        return $ok;
    }
    return false;
}

function obtenerCategoria($id_categoria, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria=? AND id_usuario=?");
    $stmt->execute([$id_categoria, $id_usuario]);
    return $stmt->fetch();
}

// ---------- FUNCIONES RECORDATORIOS ----------
function crearRecordatorio($id_tarea, $fecha_hora, $mensaje, $tipo, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO recordatorios (id_tarea, fecha_hora, mensaje, tipo) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$id_tarea, $fecha_hora, $mensaje, $tipo]);
}

function obtenerRecordatorios($filtro = 'todos', $id_usuario = null, $pdo) {
    $sql = "SELECT r.*, t.titulo AS tarea_titulo, t.id_usuario 
            FROM recordatorios r 
            JOIN tareas t ON r.id_tarea = t.id_tarea";
    $params = [];
    if ($id_usuario) {
        $sql .= " WHERE t.id_usuario = ?";
        $params[] = $id_usuario;
    }
    if ($filtro === 'pendientes') {
        $sql .= ($id_usuario ? " AND" : " WHERE") . " r.enviado = false";
    } elseif ($filtro === 'enviados') {
        $sql .= ($id_usuario ? " AND" : " WHERE") . " r.enviado = true";
    }
    $sql .= " ORDER BY r.fecha_hora ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function marcarRecordatorioEnviado($id_recordatorio, $pdo) {
    $stmt = $pdo->prepare("UPDATE recordatorios SET enviado = true WHERE id_recordatorio = ?");
    return $stmt->execute([$id_recordatorio]);
}

function eliminarRecordatorio($id_recordatorio, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM recordatorios WHERE id_recordatorio = ?");
    return $stmt->execute([$id_recordatorio]);
}

// ---------- FUNCIONES LOGS ----------
function obtenerLogs($id_usuario, $limite = 50, $pdo) {
    $stmt = $pdo->prepare("SELECT l.*, u.nombre AS usuario_nombre 
                           FROM logs l 
                           JOIN usuarios u ON l.id_usuario = u.id_usuario 
                           WHERE l.id_usuario = ? 
                           ORDER BY l.fecha DESC 
                           LIMIT ?");
    $stmt->execute([$id_usuario, $limite]);
    return $stmt->fetchAll();
}

// ---------- FUNCIÓN CALENDARIO ----------
function obtenerTareasPorMes($id_usuario, $mes, $anio, $pdo) {
    $inicio = "$anio-$mes-01";
    $fin = date('Y-m-t', strtotime($inicio));
    $stmt = $pdo->prepare("SELECT id_tarea, titulo, fecha_vencimiento, estado 
                           FROM tareas 
                           WHERE id_usuario = ? AND fecha_vencimiento BETWEEN ? AND ? 
                           ORDER BY fecha_vencimiento");
    $stmt->execute([$id_usuario, $inicio, $fin]);
    return $stmt->fetchAll();
}

// ---------- MANEJO DE ACCIONES ----------
if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // Acciones de autenticación
    if ($action === 'registro') {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        if (registrar($nombre, $email, $password, $pdo)) {
            $_SESSION['mensaje'] = "Registro exitoso. Ahora inicia sesión.";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Error al registrar. El email puede estar duplicado.";
            header('Location: index.php');
            exit;
        }
    }

    if ($action === 'login') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        if (login($email, $password, $pdo)) {
            header('Location: index.php');
            exit;
        } else {
            $error = "Credenciales incorrectas.";
        }
    }

    if ($action === 'logout') {
        logout();
        header('Location: index.php');
        exit;
    }

    // Acciones protegidas (requieren login)
    if (usuarioLogueado()) {
        $id_usuario = $_SESSION['usuario_id'];

        // ---- TAREAS ----
        if ($action === 'crear_tarea') {
            $titulo = trim($_POST['titulo']);
            $descripcion = trim($_POST['descripcion']);
            $fecha_vencimiento = $_POST['fecha_vencimiento'] ?: null;
            $prioridad = (int)$_POST['prioridad'];
            $id_categoria = $_POST['id_categoria'] ?: null;

            if (crearTarea($titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario, $pdo)) {
                $id_tarea = $pdo->lastInsertId();
                if (!empty($_POST['recordatorio_fecha']) && !empty($_POST['recordatorio_hora'])) {
                    $fecha_hora = $_POST['recordatorio_fecha'] . ' ' . $_POST['recordatorio_hora'] . ':00';
                    $mensaje_rec = trim($_POST['recordatorio_mensaje']) ?: 'Recordatorio de tarea';
                    $tipo = $_POST['recordatorio_tipo'] ?? 'email';
                    crearRecordatorio($id_tarea, $fecha_hora, $mensaje_rec, $tipo, $pdo);
                }
                $_SESSION['mensaje'] = "Tarea creada correctamente.";
            } else {
                $_SESSION['error'] = "Error al crear tarea.";
            }
            header('Location: index.php');
            exit;
        }

        if ($action === 'editar_tarea') {
            $id_tarea = (int)$_POST['id_tarea'];
            $titulo = trim($_POST['titulo']);
            $descripcion = trim($_POST['descripcion']);
            $fecha_vencimiento = $_POST['fecha_vencimiento'] ?: null;
            $prioridad = (int)$_POST['prioridad'];
            $id_categoria = $_POST['id_categoria'] ?: null;
            $estado = $_POST['estado'];

            if (actualizarTarea($id_tarea, $titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $estado, $id_usuario, $pdo)) {
                if (!empty($_POST['recordatorio_fecha']) && !empty($_POST['recordatorio_hora'])) {
                    $fecha_hora = $_POST['recordatorio_fecha'] . ' ' . $_POST['recordatorio_hora'] . ':00';
                    $mensaje_rec = trim($_POST['recordatorio_mensaje']) ?: 'Recordatorio de tarea';
                    $tipo = $_POST['recordatorio_tipo'] ?? 'email';
                    crearRecordatorio($id_tarea, $fecha_hora, $mensaje_rec, $tipo, $pdo);
                }
                $_SESSION['mensaje'] = "Tarea actualizada.";
            } else {
                $_SESSION['error'] = "Error al actualizar tarea.";
            }
            header('Location: index.php');
            exit;
        }

        if ($action === 'eliminar_tarea') {
            $id_tarea = (int)$_POST['id_tarea'];
            if (eliminarTarea($id_tarea, $id_usuario, $pdo)) {
                $_SESSION['mensaje'] = "Tarea eliminada.";
            } else {
                $_SESSION['error'] = "Error al eliminar.";
            }
            header('Location: index.php');
            exit;
        }

        if ($action === 'cambiar_estado') {
            $id_tarea = (int)$_POST['id_tarea'];
            $nuevo_estado = $_POST['estado'];
            if (cambiarEstadoTarea($id_tarea, $nuevo_estado, $id_usuario, $pdo)) {
                $_SESSION['mensaje'] = "Estado actualizado.";
            } else {
                $_SESSION['error'] = "Error al cambiar estado.";
            }
            header('Location: index.php');
            exit;
        }

        // ---- CATEGORÍAS ----
        if ($action === 'crear_categoria') {
            $nombre = trim($_POST['nombre']);
            $descripcion = trim($_POST['descripcion']);
            $color_hex = $_POST['color_hex'] ?: '#808080';
            if (crearCategoria($nombre, $descripcion, $color_hex, $id_usuario, $pdo)) {
                $_SESSION['mensaje'] = "Categoría creada.";
            } else {
                $_SESSION['error'] = "Error al crear categoría (nombre duplicado).";
            }
            header('Location: index.php?seccion=categorias');
            exit;
        }

        if ($action === 'editar_categoria') {
            $id_categoria = (int)$_POST['id_categoria'];
            $nombre = trim($_POST['nombre']);
            $descripcion = trim($_POST['descripcion']);
            $color_hex = $_POST['color_hex'] ?: '#808080';
            if (actualizarCategoria($id_categoria, $nombre, $descripcion, $color_hex, $id_usuario, $pdo)) {
                $_SESSION['mensaje'] = "Categoría actualizada.";
            } else {
                $_SESSION['error'] = "Error al actualizar categoría.";
            }
            header('Location: index.php?seccion=categorias');
            exit;
        }

        if ($action === 'eliminar_categoria') {
            $id_categoria = (int)$_POST['id_categoria'];
            if (eliminarCategoria($id_categoria, $id_usuario, $pdo)) {
                $_SESSION['mensaje'] = "Categoría eliminada.";
            } else {
                $_SESSION['error'] = "Error al eliminar categoría.";
            }
            header('Location: index.php?seccion=categorias');
            exit;
        }

        // ---- RECORDATORIOS ----
        if ($action === 'marcar_recordatorio') {
            $id_recordatorio = (int)$_POST['id_recordatorio'];
            if (marcarRecordatorioEnviado($id_recordatorio, $pdo)) {
                $_SESSION['mensaje'] = "Recordatorio marcado como enviado.";
            } else {
                $_SESSION['error'] = "Error al marcar recordatorio.";
            }
            header('Location: index.php?seccion=recordatorios');
            exit;
        }

        if ($action === 'eliminar_recordatorio') {
            $id_recordatorio = (int)$_POST['id_recordatorio'];
            if (eliminarRecordatorio($id_recordatorio, $pdo)) {
                $_SESSION['mensaje'] = "Recordatorio eliminado.";
            } else {
                $_SESSION['error'] = "Error al eliminar recordatorio.";
            }
            header('Location: index.php?seccion=recordatorios');
            exit;
        }
    }
}

// ---------- DETERMINAR SECCIÓN ----------
$seccion = $_GET['seccion'] ?? 'tareas';
$filtro = $_GET['filtro'] ?? 'todas';

if (usuarioLogueado()) {
    $id_usuario = $_SESSION['usuario_id'];
    // Datos comunes
    $categorias = obtenerCategorias($id_usuario, $pdo);
    $tareas = [];
    $tarea_editar = null;
    $categoria_editar = null;

    if ($seccion === 'tareas' || $seccion === '') {
        $tareas = obtenerTareas($id_usuario, $filtro, $pdo);
        if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
            $tarea_editar = obtenerTarea((int)$_GET['editar'], $id_usuario, $pdo);
            if ($tarea_editar) {
                // Obtener recordatorios correctamente
                $stmt = $pdo->prepare("SELECT * FROM recordatorios WHERE id_tarea = ?");
                $stmt->execute([$tarea_editar['id_tarea']]);
                $tarea_editar['recordatorios'] = $stmt->fetchAll();
            }
        }
    } elseif ($seccion === 'categorias') {
        if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
            $categoria_editar = obtenerCategoria((int)$_GET['editar'], $id_usuario, $pdo);
        }
    } elseif ($seccion === 'calendario') {
        $mes_actual = (int)($_GET['mes'] ?? date('m'));
        $anio_actual = (int)($_GET['anio'] ?? date('Y'));
        $tareas_calendario = obtenerTareasPorMes($id_usuario, $mes_actual, $anio_actual, $pdo);
    } elseif ($seccion === 'recordatorios') {
        $filtro_rec = $_GET['filtro_rec'] ?? 'todos';
        $recordatorios = obtenerRecordatorios($filtro_rec, $id_usuario, $pdo);
    } elseif ($seccion === 'registro') {
        $logs = obtenerLogs($id_usuario, 100, $pdo);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskFlow · Gestión de Tareas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* ===== RESET Y ESTRUCTURA FULLSCREEN ===== */
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Segoe UI',Roboto,sans-serif;
            background:#eef2f6;
            color:#1e2a3a;
            height:100vh;
            overflow:hidden;
        }
        .app-container {
            display:flex;
            height:100vh;
            width:100%;
            background:#fff;
        }
        /* ===== SIDEBAR ===== */
        .sidebar {
            width:260px;
            background:#f8fafd;
            border-right:1px solid #e2e9f0;
            padding:30px 20px;
            display:flex;
            flex-direction:column;
            flex-shrink:0;
            height:100%;
            overflow-y:auto;
        }
        .logo {
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:40px;
        }
        .logo i {
            font-size:28px;
            color:#1f6e9c;
            background:#dceaf3;
            padding:8px;
            border-radius:14px;
        }
        .logo span {
            font-size:22px;
            font-weight:700;
            color:#1a3d57;
        }
        .nav-menu {
            display:flex;
            flex-direction:column;
            gap:4px;
            flex:1;
        }
        .nav-item {
            display:flex;
            align-items:center;
            gap:14px;
            padding:12px 16px;
            border-radius:14px;
            font-weight:500;
            color:#3e5a70;
            cursor:pointer;
            text-decoration:none;
            transition:0.15s;
        }
        .nav-item i {
            width:22px;
            color:#5f7d99;
        }
        .nav-item.active {
            background:#e3edf6;
            color:#1a5d83;
        }
        .nav-item.active i {
            color:#1a5d83;
        }
        .nav-item:hover:not(.active) {
            background:#eef3f8;
        }
        .nav-item .badge {
            margin-left:auto;
            background:#cfdde8;
            padding:2px 10px;
            border-radius:30px;
            font-size:0.7rem;
            font-weight:600;
            color:#1e405b;
        }
        .sidebar-footer {
            border-top:1px solid #dce4ec;
            padding-top:20px;
            margin-top:10px;
        }
        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex:1;
            padding:28px 32px;
            display:flex;
            flex-direction:column;
            overflow-y:auto;
            background:#fff;
            height:100%;
        }
        .top-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:28px;
            flex-wrap:wrap;
            gap:12px;
        }
        .top-header h1 {
            font-size:26px;
            font-weight:700;
            color:#1e2f40;
        }
        .top-header h1 i {
            color:#2b7aa2;
            margin-right:10px;
        }
        .header-actions {
            display:flex;
            align-items:center;
            gap:20px;
        }
        .search-box {
            background:#f2f6fa;
            display:flex;
            align-items:center;
            padding:8px 16px;
            border-radius:40px;
            gap:10px;
            border:1px solid #e2eaf0;
        }
        .search-box input {
            border:none;
            background:transparent;
            padding:6px 0;
            font-size:0.9rem;
            width:180px;
            outline:none;
        }
        .avatar-icon {
            background:#d4e0ea;
            border-radius:50%;
            width:42px;
            height:42px;
            display:flex;
            align-items:center;
            justify-content:center;
            color:#1f5375;
            font-size:1.2rem;
            border:2px solid white;
            box-shadow:0 2px 8px rgba(0,0,0,0.04);
            gap:8px;
            padding:0 16px 0 8px;
        }
        /* ===== BOTONES Y FILTROS ===== */
        .btn-primary {
            background:#1f6e9c;
            color:white;
            border:none;
            padding:12px 28px;
            border-radius:40px;
            font-weight:600;
            font-size:0.95rem;
            display:inline-flex;
            align-items:center;
            gap:10px;
            cursor:pointer;
            box-shadow:0 6px 14px rgba(29,100,150,0.25);
            transition:0.2s;
            text-decoration:none;
        }
        .btn-primary:hover {
            background:#185781;
        }
        .btn-secondary {
            background:#eef3f8;
            border:none;
            padding:12px 28px;
            border-radius:40px;
            font-weight:600;
            color:#3c5b74;
            cursor:pointer;
            text-decoration:none;
        }
        .btn-danger {
            background:#c04a4a;
            color:white;
            border:none;
            padding:12px 28px;
            border-radius:40px;
            font-weight:600;
            cursor:pointer;
        }
        .btn-danger:hover {
            background:#a33a3a;
        }
        .filter-tabs {
            display:flex;
            gap:6px;
            background:#f2f6fa;
            padding:4px;
            border-radius:40px;
            border:1px solid #e4ecf2;
        }
        .filter-tab {
            padding:6px 18px;
            border-radius:30px;
            font-size:0.8rem;
            font-weight:500;
            color:#426179;
            cursor:pointer;
            text-decoration:none;
        }
        .filter-tab.active {
            background:white;
            color:#1a5d83;
            box-shadow:0 2px 8px rgba(0,0,0,0.04);
        }
        .create-bar {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:20px;
            flex-wrap:wrap;
            gap:15px;
        }
        /* ===== TABLAS Y LISTAS ===== */
        .table-responsive {
            overflow-x:auto;
        }
        table {
            width:100%;
            border-collapse:collapse;
            font-size:0.9rem;
        }
        th {
            text-align:left;
            padding:12px 8px;
            border-bottom:2px solid #e8eef4;
            color:#5e7b94;
            font-weight:600;
            text-transform:uppercase;
            font-size:0.7rem;
            letter-spacing:0.5px;
        }
        td {
            padding:12px 8px;
            border-bottom:1px solid #ecf2f7;
            vertical-align:middle;
        }
        tr:hover td {
            background:#f8fbfe;
        }
        .badge {
            display:inline-block;
            padding:3px 12px;
            border-radius:30px;
            font-size:0.75rem;
            font-weight:600;
        }
        .badge-pendiente { background:#fce8b2; color:#8a6d2b; }
        .badge-completada { background:#c8e6c9; color:#2e7d32; }
        .badge-cancelada { background:#ffcdd2; color:#c62828; }
        .badge-enviado { background:#c8e6c9; color:#2e7d32; }
        .badge-pendiente-rec { background:#fff3cd; color:#856404; }
        .color-preview {
            display:inline-block;
            width:20px;
            height:20px;
            border-radius:4px;
            border:1px solid #ddd;
            vertical-align:middle;
        }
        .acciones {
            display:flex;
            gap:12px;
        }
        .acciones a, .acciones form {
            display:inline-block;
        }
        .acciones i {
            font-size:1.1rem;
            color:#7a97b0;
            cursor:pointer;
        }
        .acciones i:hover {
            color:#1f6e9c;
        }
        .acciones i.fa-trash-can:hover {
            color:#c04a4a;
        }
        /* ===== CALENDARIO ===== */
        .calendario {
            display:grid;
            grid-template-columns:repeat(7,1fr);
            gap:4px;
            margin-top:10px;
        }
        .calendario .dia {
            background:#f9fbfd;
            border:1px solid #e2e9f0;
            border-radius:8px;
            padding:8px;
            min-height:80px;
            position:relative;
        }
        .calendario .dia .numero {
            font-weight:600;
            color:#1e3346;
            margin-bottom:4px;
        }
        .calendario .dia .evento {
            font-size:0.7rem;
            background:#dceaf3;
            padding:2px 6px;
            border-radius:10px;
            margin-bottom:2px;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            cursor:pointer;
        }
        .calendario .dia .evento.completada {
            background:#c8e6c9;
            text-decoration:line-through;
        }
        .calendario .dia.otro-mes {
            background:#f2f6fa;
            color:#a0b8cc;
        }
        .calendario .dia.otro-mes .numero {
            color:#a0b8cc;
        }
        .calendario-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:15px;
        }
        .calendario-header h3 {
            font-weight:600;
            color:#1a3d57;
        }
        /* ===== MODALES ===== */
        .modal-overlay {
            position:fixed;
            top:0;
            left:0;
            right:0;
            bottom:0;
            background:rgba(0,0,0,0.25);
            backdrop-filter:blur(4px);
            display:flex;
            align-items:center;
            justify-content:center;
            z-index:1000;
        }
        .modal-card {
            background:white;
            max-width:520px;
            width:90%;
            border-radius:32px;
            padding:32px 36px;
            box-shadow:0 30px 70px rgba(0,0,0,0.25);
            max-height:90vh;
            overflow-y:auto;
        }
        .modal-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:24px;
        }
        .modal-header h2 {
            font-size:1.5rem;
            font-weight:700;
            color:#1a3f5c;
        }
        .modal-header h2 i {
            color:#1f6e9c;
            margin-right:10px;
        }
        .modal-close {
            background:#eef3f7;
            width:36px;
            height:36px;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            color:#4d6f89;
            font-size:1rem;
            cursor:pointer;
            text-decoration:none;
        }
        .form-group {
            margin-bottom:18px;
        }
        .form-group label {
            display:block;
            font-weight:600;
            font-size:0.8rem;
            color:#2d4b64;
            margin-bottom:5px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width:100%;
            padding:12px 16px;
            border:1px solid #d7e2ec;
            border-radius:16px;
            font-family:inherit;
            font-size:0.9rem;
            background:#fbfdff;
            outline:none;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color:#1f6e9c;
            box-shadow:0 0 0 3px rgba(31,110,156,0.15);
        }
        .form-row {
            display:flex;
            gap:15px;
        }
        .form-row .form-group {
            flex:1;
        }
        .form-actions {
            display:flex;
            justify-content:flex-end;
            gap:12px;
            margin-top:24px;
        }
        /* ===== ALERTAS ===== */
        .alert {
            padding:12px 18px;
            border-radius:10px;
            margin-bottom:20px;
        }
        .alert-success {
            background:#d4edda;
            color:#155724;
            border:1px solid #c3e6cb;
        }
        .alert-error {
            background:#f8d7da;
            color:#721c24;
            border:1px solid #f5c6cb;
        }
        /* ===== RESPONSIVE ===== */
        @media (max-width:850px) {
            .sidebar {
                width:100%;
                flex-direction:row;
                flex-wrap:wrap;
                padding:15px 20px;
                border-right:none;
                border-bottom:1px solid #e2e9f0;
                height:auto;
                max-height:200px;
                overflow-y:auto;
            }
            .logo { margin-bottom:0; flex:1; }
            .nav-menu { flex-direction:row; flex-wrap:wrap; gap:4px; }
            .nav-item { padding:8px 14px; }
            .sidebar-footer { display:none; }
            .app-container { flex-direction:column; height:100vh; }
            .main-content { padding:20px; }
            .top-header { flex-wrap:wrap; }
            .search-box input { width:120px; }
        }
    </style>
</head>
<body>

<div class="app-container">

    <?php if (!usuarioLogueado()): ?>
        <!-- ===== LOGIN / REGISTRO ===== -->
        <div style="width:100%; display:flex; justify-content:center; align-items:center; flex-direction:column; padding:2rem; height:100%; background:#eef2f6;">
            <div style="max-width:400px; width:100%; background:white; border-radius:28px; padding:2rem; box-shadow:0 20px 40px rgba(0,0,0,0.1);">
                <div style="text-align:center; margin-bottom:2rem;">
                    <i class="fas fa-list-check" style="font-size:3rem; color:#1f6e9c; background:#dceaf3; padding:15px; border-radius:50%;"></i>
                    <h1 style="margin-top:1rem; font-size:2rem;">TaskFlow</h1>
                    <p style="color:#5b7a96;">Gestiona tus tareas de forma inteligente</p>
                </div>

                <?php if ($mensaje): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required placeholder="tu@email.com">
                    </div>
                    <div class="form-group">
                        <label>Contraseña</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center;">Iniciar sesión</button>
                </form>

                <hr style="margin:1.5rem 0; border:0; border-top:1px solid #e2e9f0;">

                <form method="POST">
                    <input type="hidden" name="action" value="registro">
                    <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Contraseña</label>
                        <input type="password" name="password" required minlength="6">
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center; background:#2c7a5a;">Registrarse</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- ===== SIDEBAR ===== -->
        <aside class="sidebar">
            <div class="logo">
                <i class="fas fa-list-check"></i>
                <span>TaskFlow</span>
            </div>
            <nav class="nav-menu">
                <a href="?seccion=tareas" class="nav-item <?= $seccion=='tareas'?'active':'' ?>"><i class="fas fa-house"></i> Resumen</a>
                <a href="?seccion=tareas&filtro=pendientes" class="nav-item <?= ($seccion=='tareas' && $filtro=='pendientes')?'active':'' ?>"><i class="fas fa-list-ul"></i> Mis tareas <span class="badge"><?= count(array_filter($tareas, fn($t)=>$t['estado']=='pendiente')) ?></span></a>
                <a href="?seccion=tareas&filtro=completadas" class="nav-item <?= ($seccion=='tareas' && $filtro=='completadas')?'active':'' ?>"><i class="fas fa-check-circle"></i> Completadas</a>
                <a href="?seccion=tareas&filtro=vencidas" class="nav-item <?= ($seccion=='tareas' && $filtro=='vencidas')?'active':'' ?>"><i class="fas fa-clock"></i> Vencidas</a>
                <a href="?seccion=categorias" class="nav-item <?= $seccion=='categorias'?'active':'' ?>"><i class="fas fa-tags"></i> Categorías</a>
                <a href="?seccion=calendario" class="nav-item <?= $seccion=='calendario'?'active':'' ?>"><i class="fas fa-calendar-day"></i> Calendario</a>
                <a href="?seccion=recordatorios" class="nav-item <?= $seccion=='recordatorios'?'active':'' ?>"><i class="fas fa-bell"></i> Recordatorios</a>
                <a href="?seccion=registro" class="nav-item <?= $seccion=='registro'?'active':'' ?>"><i class="fas fa-history"></i> Registro</a>
            </nav>
            <div class="sidebar-footer">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" style="background:none; border:none; width:100%; text-align:left; padding:0;">
                        <div class="nav-item"><i class="fas fa-right-from-bracket"></i> Cerrar sesión</div>
                    </button>
                </form>
            </div>
        </aside>

        <!-- ===== MAIN CONTENT ===== -->
        <main class="main-content">
            <!-- Header común -->
            <div class="top-header">
                <h1><i class="fas fa-list-check"></i> 
                    <?php
                    switch ($seccion) {
                        case 'tareas': echo 'Panel de tareas'; break;
                        case 'categorias': echo 'Categorías'; break;
                        case 'calendario': echo 'Calendario'; break;
                        case 'recordatorios': echo 'Recordatorios'; break;
                        case 'registro': echo 'Registro de actividad'; break;
                        default: echo 'TaskFlow';
                    }
                    ?>
                </h1>
                <div class="header-actions">
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" placeholder="Buscar..." id="searchInput" oninput="filtrarTabla(this.value)">
                    </div>
                    <div class="avatar-icon">
                        <i class="fas fa-user"></i>
                        <span style="font-weight:500; font-size:0.9rem;"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
                    </div>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- ========================================================== -->
            <!-- SECCIÓN TAREAS -->
            <!-- ========================================================== -->
            <?php if ($seccion === 'tareas'): ?>
                <div class="create-bar">
                    <button class="btn-primary" onclick="document.getElementById('modalCrear').style.display='flex'">
                        <i class="fas fa-plus"></i> Nueva tarea
                    </button>
                    <div class="filter-tabs">
                        <a href="?seccion=tareas&filtro=todas" class="filter-tab <?= $filtro=='todas'?'active':'' ?>">Todas</a>
                        <a href="?seccion=tareas&filtro=pendientes" class="filter-tab <?= $filtro=='pendientes'?'active':'' ?>">Pendientes</a>
                        <a href="?seccion=tareas&filtro=completadas" class="filter-tab <?= $filtro=='completadas'?'active':'' ?>">Completadas</a>
                        <a href="?seccion=tareas&filtro=vencidas" class="filter-tab <?= $filtro=='vencidas'?'active':'' ?>">Vencidas</a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Estado</th>
                                <th>Tarea</th>
                                <th>Categoría</th>
                                <th>Fecha límite</th>
                                <th>Record.</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tareas)): ?>
                                <tr><td colspan="6" style="text-align:center; padding:2rem; color:#6b8ba0;">No hay tareas en esta vista.</td></tr>
                            <?php else: foreach ($tareas as $tarea): ?>
                                <tr>
                                    <td>
                                        <i class="fas fa-circle <?= $tarea['estado']=='completada' ? 'fa-check-circle done' : 'fa-circle' ?>" 
                                           style="color:<?= $tarea['estado']=='completada' ? '#2b8c5e' : '#b2c9da' ?>; cursor:pointer;" 
                                           onclick="cambiarEstado(<?= $tarea['id_tarea'] ?>, '<?= $tarea['estado']=='completada' ? 'pendiente' : 'completada' ?>')">
                                        </i>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($tarea['titulo']) ?></strong>
                                        <div style="font-size:0.75rem; color:#60758b;"><?= htmlspecialchars($tarea['descripcion']) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($tarea['categoria_nombre']): ?>
                                            <span class="badge" style="background:<?= htmlspecialchars($tarea['color_hex'] ?? '#e5edf5') ?>20; color:<?= htmlspecialchars($tarea['color_hex'] ?? '#1d5074') ?>;">
                                                <?= htmlspecialchars($tarea['categoria_nombre']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#a0b8cc;">Sin categoría</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($tarea['fecha_vencimiento']): ?>
                                            <?= date('d/m/Y', strtotime($tarea['fecha_vencimiento'])) ?>
                                        <?php else: ?>
                                            <span style="color:#a0b8cc;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($tarea['recordatorios_pendientes'] > 0): ?>
                                            <i class="fas fa-bell" style="color:#f0a030;" title="<?= $tarea['recordatorios_pendientes'] ?> pendientes"></i>
                                        <?php else: ?>
                                            <i class="fas fa-bell-slash" style="color:#c0d0dc;"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acciones">
                                        <a href="?seccion=tareas&editar=<?= $tarea['id_tarea'] ?>"><i class="fas fa-pen-to-square" title="Editar"></i></a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta tarea?')">
                                            <input type="hidden" name="action" value="eliminar_tarea">
                                            <input type="hidden" name="id_tarea" value="<?= $tarea['id_tarea'] ?>">
                                            <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer;"><i class="fas fa-trash-can" title="Eliminar"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- ========================================================== -->
            <!-- SECCIÓN CATEGORÍAS -->
            <!-- ========================================================== -->
            <?php if ($seccion === 'categorias'): ?>
                <div class="create-bar">
                    <button class="btn-primary" onclick="document.getElementById('modalCategoriaCrear').style.display='flex'">
                        <i class="fas fa-plus"></i> Nueva categoría
                    </button>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Nombre</th><th>Descripción</th><th>Color</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categorias)): ?>
                                <tr><td colspan="4" style="text-align:center; padding:2rem; color:#6b8ba0;">No hay categorías.</td></tr>
                            <?php else: foreach ($categorias as $cat): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($cat['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($cat['descripcion']) ?></td>
                                    <td><span class="color-preview" style="background:<?= htmlspecialchars($cat['color_hex']) ?>;"></span> <?= htmlspecialchars($cat['color_hex']) ?></td>
                                    <td class="acciones">
                                        <a href="?seccion=categorias&editar=<?= $cat['id_categoria'] ?>"><i class="fas fa-pen-to-square" title="Editar"></i></a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta categoría?')">
                                            <input type="hidden" name="action" value="eliminar_categoria">
                                            <input type="hidden" name="id_categoria" value="<?= $cat['id_categoria'] ?>">
                                            <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer;"><i class="fas fa-trash-can" title="Eliminar"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- ========================================================== -->
            <!-- SECCIÓN CALENDARIO -->
            <!-- ========================================================== -->
            <?php if ($seccion === 'calendario'): 
                $mes_actual = (int)($_GET['mes'] ?? date('m'));
                $anio_actual = (int)($_GET['anio'] ?? date('Y'));
                $mes_anterior = $mes_actual == 1 ? 12 : $mes_actual - 1;
                $anio_anterior = $mes_actual == 1 ? $anio_actual - 1 : $anio_actual;
                $mes_siguiente = $mes_actual == 12 ? 1 : $mes_actual + 1;
                $anio_siguiente = $mes_actual == 12 ? $anio_actual + 1 : $anio_actual;
                $primer_dia = date('N', strtotime("$anio_actual-$mes_actual-01"));
                $dias_mes = date('t', strtotime("$anio_actual-$mes_actual-01"));
            ?>
                <div class="calendario-header">
                    <a href="?seccion=calendario&mes=<?= $mes_anterior ?>&anio=<?= $anio_anterior ?>" class="btn-secondary"><i class="fas fa-chevron-left"></i> Anterior</a>
                    <h3><?= date('F Y', strtotime("$anio_actual-$mes_actual-01")) ?></h3>
                    <a href="?seccion=calendario&mes=<?= $mes_siguiente ?>&anio=<?= $anio_siguiente ?>" class="btn-secondary">Siguiente <i class="fas fa-chevron-right"></i></a>
                </div>
                <div class="calendario">
                    <?php
                    $dias_semana = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
                    foreach ($dias_semana as $d) echo "<div style='font-weight:600; padding:4px; text-align:center;'>$d</div>";
                    $dia_actual = 1;
                    $inicio = $primer_dia - 1; // lun=1 -> ajuste
                    for ($i = 0; $i < 6; $i++) {
                        for ($j = 0; $j < 7; $j++) {
                            $num_dia = $i * 7 + $j;
                            if ($num_dia < $inicio || $dia_actual > $dias_mes) {
                                echo "<div class='dia otro-mes'><div class='numero'></div></div>";
                            } else {
                                $fecha = "$anio_actual-$mes_actual-".str_pad($dia_actual,2,'0',STR_PAD_LEFT);
                                $eventos = array_filter($tareas_calendario, fn($t) => $t['fecha_vencimiento'] == $fecha);
                                echo "<div class='dia'><div class='numero'>$dia_actual</div>";
                                foreach ($eventos as $ev) {
                                    $clase = $ev['estado'] == 'completada' ? 'evento completada' : 'evento';
                                    echo "<div class='$clase' title='".htmlspecialchars($ev['titulo'])."'>".htmlspecialchars($ev['titulo'])."</div>";
                                }
                                echo "</div>";
                                $dia_actual++;
                            }
                        }
                    }
                    ?>
                </div>
            <?php endif; ?>

            <!-- ========================================================== -->
            <!-- SECCIÓN RECORDATORIOS -->
            <!-- ========================================================== -->
            <?php if ($seccion === 'recordatorios'): ?>
                <div class="create-bar">
                    <div class="filter-tabs">
                        <a href="?seccion=recordatorios&filtro_rec=todos" class="filter-tab <?= ($_GET['filtro_rec'] ?? 'todos')=='todos'?'active':'' ?>">Todos</a>
                        <a href="?seccion=recordatorios&filtro_rec=pendientes" class="filter-tab <?= ($_GET['filtro_rec'] ?? '')=='pendientes'?'active':'' ?>">Pendientes</a>
                        <a href="?seccion=recordatorios&filtro_rec=enviados" class="filter-tab <?= ($_GET['filtro_rec'] ?? '')=='enviados'?'active':'' ?>">Enviados</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Tarea</th><th>Fecha/Hora</th><th>Mensaje</th><th>Tipo</th><th>Estado</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recordatorios)): ?>
                                <tr><td colspan="6" style="text-align:center; padding:2rem; color:#6b8ba0;">No hay recordatorios.</td></tr>
                            <?php else: foreach ($recordatorios as $rec): ?>
                                <tr>
                                    <td><?= htmlspecialchars($rec['tarea_titulo']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($rec['fecha_hora'])) ?></td>
                                    <td><?= htmlspecialchars($rec['mensaje']) ?></td>
                                    <td><?= htmlspecialchars($rec['tipo']) ?></td>
                                    <td><span class="badge <?= $rec['enviado'] ? 'badge-enviado' : 'badge-pendiente-rec' ?>"><?= $rec['enviado'] ? 'Enviado' : 'Pendiente' ?></span></td>
                                    <td class="acciones">
                                        <?php if (!$rec['enviado']): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="marcar_recordatorio">
                                                <input type="hidden" name="id_recordatorio" value="<?= $rec['id_recordatorio'] ?>">
                                                <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer;"><i class="fas fa-check" title="Marcar enviado"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar recordatorio?')">
                                            <input type="hidden" name="action" value="eliminar_recordatorio">
                                            <input type="hidden" name="id_recordatorio" value="<?= $rec['id_recordatorio'] ?>">
                                            <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer;"><i class="fas fa-trash-can" title="Eliminar"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- ========================================================== -->
            <!-- SECCIÓN REGISTRO (LOGS) -->
            <!-- ========================================================== -->
            <?php if ($seccion === 'registro'): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Descripción</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr><td colspan="5" style="text-align:center; padding:2rem; color:#6b8ba0;">No hay registros de actividad.</td></tr>
                            <?php else: foreach ($logs as $log): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($log['fecha'])) ?></td>
                                    <td><?= htmlspecialchars($log['usuario_nombre']) ?></td>
                                    <td><span class="badge" style="background:#dceaf3; color:#1f6e9c;"><?= htmlspecialchars($log['accion']) ?></span></td>
                                    <td><?= htmlspecialchars($log['tabla_afectada']) ?></td>
                                    <td><?= htmlspecialchars($log['descripcion']) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </main>

        <!-- ========================================================== -->
        <!-- MODALES -->
        <!-- ========================================================== -->

        <!-- Modal Crear Tarea -->
        <div class="modal-overlay" id="modalCrear" style="display:none;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-plus-circle"></i> Nueva tarea</h2>
                    <div class="modal-close" onclick="document.getElementById('modalCrear').style.display='none'"><i class="fas fa-xmark"></i></div>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="crear_tarea">
                    <div class="form-group">
                        <label>Título *</label>
                        <input type="text" name="titulo" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Categoría</label>
                            <select name="id_categoria">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Fecha vencimiento</label>
                            <input type="date" name="fecha_vencimiento">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Prioridad (1-5)</label>
                        <select name="prioridad">
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <option value="<?= $i ?>" <?= $i==3?'selected':'' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Recordatorio (opcional)</label>
                        <div style="display:flex; gap:10px; flex-wrap:wrap;">
                            <input type="date" name="recordatorio_fecha" style="flex:1;">
                            <input type="time" name="recordatorio_hora" style="flex:1;">
                        </div>
                        <input type="text" name="recordatorio_mensaje" placeholder="Mensaje" style="width:100%; margin-top:6px;">
                        <select name="recordatorio_tipo" style="width:100%; margin-top:6px;">
                            <option value="email">Email</option>
                            <option value="push">Push</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="document.getElementById('modalCrear').style.display='none'">Cancelar</button>
                        <button type="submit" class="btn-primary"><i class="fas fa-check"></i> Crear</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Editar Tarea -->
        <?php if ($seccion === 'tareas' && $tarea_editar): ?>
        <div class="modal-overlay" id="modalEditar" style="display:flex;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-pen-to-square"></i> Editar tarea</h2>
                    <a href="?seccion=tareas" class="modal-close"><i class="fas fa-xmark"></i></a>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="editar_tarea">
                    <input type="hidden" name="id_tarea" value="<?= $tarea_editar['id_tarea'] ?>">
                    <div class="form-group">
                        <label>Título *</label>
                        <input type="text" name="titulo" value="<?= htmlspecialchars($tarea_editar['titulo']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="2"><?= htmlspecialchars($tarea_editar['descripcion']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Categoría</label>
                            <select name="id_categoria">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id_categoria'] ?>" <?= $cat['id_categoria']==$tarea_editar['id_categoria']?'selected':'' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Fecha vencimiento</label>
                            <input type="date" name="fecha_vencimiento" value="<?= $tarea_editar['fecha_vencimiento'] ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Prioridad (1-5)</label>
                        <select name="prioridad">
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <option value="<?= $i ?>" <?= $i==$tarea_editar['prioridad']?'selected':'' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado">
                            <option value="pendiente" <?= $tarea_editar['estado']=='pendiente'?'selected':'' ?>>Pendiente</option>
                            <option value="completada" <?= $tarea_editar['estado']=='completada'?'selected':'' ?>>Completada</option>
                            <option value="cancelada" <?= $tarea_editar['estado']=='cancelada'?'selected':'' ?>>Cancelada</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Agregar nuevo recordatorio</label>
                        <div style="display:flex; gap:10px; flex-wrap:wrap;">
                            <input type="date" name="recordatorio_fecha" style="flex:1;">
                            <input type="time" name="recordatorio_hora" style="flex:1;">
                        </div>
                        <input type="text" name="recordatorio_mensaje" placeholder="Mensaje" style="width:100%; margin-top:6px;">
                        <select name="recordatorio_tipo" style="width:100%; margin-top:6px;">
                            <option value="email">Email</option>
                            <option value="push">Push</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <?php if (!empty($tarea_editar['recordatorios'])): ?>
                        <div style="background:#f8fafc; padding:10px; border-radius:12px; margin-bottom:15px;">
                            <p style="font-weight:600; font-size:0.8rem;"><i class="fas fa-clock"></i> Recordatorios existentes:</p>
                            <?php foreach ($tarea_editar['recordatorios'] as $rec): ?>
                                <div style="display:flex; justify-content:space-between; font-size:0.8rem; padding:4px 0; border-bottom:1px solid #e2e9f0;">
                                    <span><?= date('d/m/Y H:i', strtotime($rec['fecha_hora'])) ?> - <?= htmlspecialchars($rec['mensaje']) ?></span>
                                    <span><?= $rec['enviado'] ? '<i class="fas fa-check-circle" style="color:#2b8c5e;"></i> Enviado' : '<i class="fas fa-hourglass-half" style="color:#f0a030;"></i> Pendiente' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-actions">
                        <a href="?seccion=tareas" class="btn-secondary">Cancelar</a>
                        <button type="submit" class="btn-primary"><i class="fas fa-check"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Modal Crear Categoría -->
        <div class="modal-overlay" id="modalCategoriaCrear" style="display:none;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-tag"></i> Nueva categoría</h2>
                    <div class="modal-close" onclick="document.getElementById('modalCategoriaCrear').style.display='none'"><i class="fas fa-xmark"></i></div>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="crear_categoria">
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Color (hex)</label>
                        <input type="color" name="color_hex" value="#808080">
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="document.getElementById('modalCategoriaCrear').style.display='none'">Cancelar</button>
                        <button type="submit" class="btn-primary"><i class="fas fa-check"></i> Crear</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Editar Categoría -->
        <?php if ($seccion === 'categorias' && $categoria_editar): ?>
        <div class="modal-overlay" id="modalCategoriaEditar" style="display:flex;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-pen-to-square"></i> Editar categoría</h2>
                    <a href="?seccion=categorias" class="modal-close"><i class="fas fa-xmark"></i></a>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="editar_categoria">
                    <input type="hidden" name="id_categoria" value="<?= $categoria_editar['id_categoria'] ?>">
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($categoria_editar['nombre']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="2"><?= htmlspecialchars($categoria_editar['descripcion']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Color (hex)</label>
                        <input type="color" name="color_hex" value="<?= htmlspecialchars($categoria_editar['color_hex']) ?>">
                    </div>
                    <div class="form-actions">
                        <a href="?seccion=categorias" class="btn-secondary">Cancelar</a>
                        <button type="submit" class="btn-primary"><i class="fas fa-check"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<!-- ===== JAVASCRIPT ===== -->
<script>
    function cambiarEstado(id, nuevoEstado) {
        if (confirm('¿Cambiar estado de esta tarea?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="cambiar_estado">
                <input type="hidden" name="id_tarea" value="${id}">
                <input type="hidden" name="estado" value="${nuevoEstado}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function filtrarTabla(texto) {
        const rows = document.querySelectorAll('tbody tr');
        const busqueda = texto.toLowerCase().trim();
        rows.forEach(row => {
            const data = row.textContent.toLowerCase();
            row.style.display = data.includes(busqueda) || busqueda === '' ? '' : 'none';
        });
    }

    // Cerrar modales con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none');
        }
    });
    // Cerrar modal al hacer clic fuera
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    });
</script>

</body>
</html>