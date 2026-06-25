<?php
// ============================================================
// index.php - Aplicación TaskFlow (PHP + PostgreSQL)
// ============================================================
error_reporting(E_ALL); ini_set('display_errors', 1);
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
        return false; // email duplicado, etc.
    }
}

function logout() {
    session_destroy();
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
    // 'todas' no añade condición extra

    $sql .= " ORDER BY t.fecha_vencimiento ASC NULLS LAST, t.prioridad DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtenerCategorias($id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT id_categoria, nombre, color_hex FROM categorias WHERE id_usuario = ? ORDER BY nombre");
    $stmt->execute([$id_usuario]);
    return $stmt->fetchAll();
}

function crearTarea($titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO tareas (titulo, descripcion, fecha_vencimiento, prioridad, id_categoria, id_usuario)
                           VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario]);
}

function actualizarTarea($id_tarea, $titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $estado, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("UPDATE tareas SET titulo=?, descripcion=?, fecha_vencimiento=?, prioridad=?, id_categoria=?, estado=?
                           WHERE id_tarea=? AND id_usuario=?");
    return $stmt->execute([$titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $estado, $id_tarea, $id_usuario]);
}

function eliminarTarea($id_tarea, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("DELETE FROM tareas WHERE id_tarea=? AND id_usuario=?");
    return $stmt->execute([$id_tarea, $id_usuario]);
}

function obtenerTarea($id_tarea, $id_usuario, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM tareas WHERE id_tarea=? AND id_usuario=?");
    $stmt->execute([$id_tarea, $id_usuario]);
    return $stmt->fetch();
}

function crearRecordatorio($id_tarea, $fecha_hora, $mensaje, $tipo, $pdo) {
    $stmt = $pdo->prepare("INSERT INTO recordatorios (id_tarea, fecha_hora, mensaje, tipo) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$id_tarea, $fecha_hora, $mensaje, $tipo]);
}

function obtenerRecordatorios($id_tarea, $pdo) {
    $stmt = $pdo->prepare("SELECT id_recordatorio, fecha_hora, mensaje, tipo, enviado FROM recordatorios WHERE id_tarea = ? ORDER BY fecha_hora");
    $stmt->execute([$id_tarea]);
    return $stmt->fetchAll();
}

function marcarRecordatorioEnviado($id_recordatorio, $pdo) {
    $stmt = $pdo->prepare("UPDATE recordatorios SET enviado = true WHERE id_recordatorio = ?");
    return $stmt->execute([$id_recordatorio]);
}

// ---------- MANEJO DE ACCIONES (GET/POST) ----------
$mensaje = '';
$error = '';

// Acción de autenticación
if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'registro') {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        if (registrar($nombre, $email, $password, $pdo)) {
            $mensaje = "Registro exitoso. Ahora inicia sesión.";
        } else {
            $error = "Error al registrar. El email puede estar duplicado.";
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

    // CRUD de tareas (solo si está logueado)
    if (usuarioLogueado()) {
        $id_usuario = $_SESSION['usuario_id'];

        if ($action === 'crear_tarea') {
            $titulo = trim($_POST['titulo']);
            $descripcion = trim($_POST['descripcion']);
            $fecha_vencimiento = $_POST['fecha_vencimiento'] ?: null;
            $prioridad = (int)$_POST['prioridad'];
            $id_categoria = $_POST['id_categoria'] ?: null;

            if (crearTarea($titulo, $descripcion, $fecha_vencimiento, $prioridad, $id_categoria, $id_usuario, $pdo)) {
                $id_tarea = $pdo->lastInsertId();
                // Agregar recordatorio si se proporcionó
                if (!empty($_POST['recordatorio_fecha']) && !empty($_POST['recordatorio_hora'])) {
                    $fecha_hora = $_POST['recordatorio_fecha'] . ' ' . $_POST['recordatorio_hora'] . ':00';
                    $mensaje_rec = trim($_POST['recordatorio_mensaje']) ?: 'Recordatorio de tarea';
                    $tipo = $_POST['recordatorio_tipo'] ?? 'email';
                    crearRecordatorio($id_tarea, $fecha_hora, $mensaje_rec, $tipo, $pdo);
                }
                $mensaje = "Tarea creada correctamente.";
            } else {
                $error = "Error al crear tarea.";
            }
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
                // Actualizar recordatorio (opcional: se podría eliminar y recrear, pero simplificamos)
                // Aquí solo agregamos un nuevo recordatorio si se especifica
                if (!empty($_POST['recordatorio_fecha']) && !empty($_POST['recordatorio_hora'])) {
                    $fecha_hora = $_POST['recordatorio_fecha'] . ' ' . $_POST['recordatorio_hora'] . ':00';
                    $mensaje_rec = trim($_POST['recordatorio_mensaje']) ?: 'Recordatorio de tarea';
                    $tipo = $_POST['recordatorio_tipo'] ?? 'email';
                    crearRecordatorio($id_tarea, $fecha_hora, $mensaje_rec, $tipo, $pdo);
                }
                $mensaje = "Tarea actualizada.";
            } else {
                $error = "Error al actualizar tarea.";
            }
        }

        if ($action === 'eliminar_tarea') {
            $id_tarea = (int)$_POST['id_tarea'];
            if (eliminarTarea($id_tarea, $id_usuario, $pdo)) {
                $mensaje = "Tarea eliminada.";
            } else {
                $error = "Error al eliminar.";
            }
        }

        if ($action === 'cambiar_estado') {
            $id_tarea = (int)$_POST['id_tarea'];
            $nuevo_estado = $_POST['estado'];
            // Obtener la tarea para verificar propiedad
            $tarea = obtenerTarea($id_tarea, $id_usuario, $pdo);
            if ($tarea) {
                $stmt = $pdo->prepare("UPDATE tareas SET estado = ? WHERE id_tarea = ? AND id_usuario = ?");
                $stmt->execute([$nuevo_estado, $id_tarea, $id_usuario]);
                $mensaje = "Estado actualizado.";
            } else {
                $error = "Tarea no encontrada.";
            }
        }

        if ($action === 'marcar_recordatorio') {
            $id_recordatorio = (int)$_POST['id_recordatorio'];
            if (marcarRecordatorioEnviado($id_recordatorio, $pdo)) {
                $mensaje = "Recordatorio marcado como enviado.";
            }
        }
    }
}

// Obtener filtro de la URL
$filtro = $_GET['filtro'] ?? 'todas';

// Si está logueado, obtener datos
if (usuarioLogueado()) {
    $id_usuario = $_SESSION['usuario_id'];
    $tareas = obtenerTareas($id_usuario, $filtro, $pdo);
    $categorias = obtenerCategorias($id_usuario, $pdo);
    // Para el modal de edición, si se solicita
    $tarea_editar = null;
    if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
        $tarea_editar = obtenerTarea((int)$_GET['editar'], $id_usuario, $pdo);
        if ($tarea_editar) {
            // Obtener sus recordatorios
            $tarea_editar['recordatorios'] = obtenerRecordatorios($tarea_editar['id_tarea'], $pdo);
        }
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
        /* Aquí va el mismo CSS que dimos en el mockup, pero lo incluimos directamente */
        /* (por brevedad, lo resumo; pero puedes copiar el CSS anterior) */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Roboto,sans-serif; background:#eef2f6; color:#1e2a3a; height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .app-container { max-width:1360px; width:100%; height:850px; background:#fff; border-radius:28px; box-shadow:0 30px 60px -20px rgba(0,0,0,0.3); display:flex; overflow:hidden; position:relative; }
        /* Sidebar */
        .sidebar { width:260px; background:#f8fafd; border-right:1px solid #e2e9f0; padding:30px 20px; display:flex; flex-direction:column; flex-shrink:0; }
        .logo { display:flex; align-items:center; gap:12px; margin-bottom:40px; }
        .logo i { font-size:28px; color:#1f6e9c; background:#dceaf3; padding:8px; border-radius:14px; }
        .logo span { font-size:22px; font-weight:700; color:#1a3d57; }
        .nav-menu { display:flex; flex-direction:column; gap:8px; flex:1; }
        .nav-item { display:flex; align-items:center; gap:14px; padding:12px 16px; border-radius:14px; font-weight:500; color:#3e5a70; cursor:pointer; }
        .nav-item i { width:22px; color:#5f7d99; }
        .nav-item.active { background:#e3edf6; color:#1a5d83; }
        .nav-item.active i { color:#1a5d83; }
        .nav-item:hover:not(.active) { background:#eef3f8; }
        .nav-item .badge { margin-left:auto; background:#cfdde8; padding:2px 10px; border-radius:30px; font-size:0.7rem; font-weight:600; color:#1e405b; }
        .sidebar-footer { border-top:1px solid #dce4ec; padding-top:20px; margin-top:10px; }
        /* Main */
        .main-content { flex:1; padding:28px 32px 32px 32px; display:flex; flex-direction:column; overflow-y:auto; background:#fff; }
        .top-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; }
        .top-header h1 { font-size:26px; font-weight:700; color:#1e2f40; }
        .top-header h1 i { color:#2b7aa2; margin-right:10px; }
        .header-actions { display:flex; align-items:center; gap:20px; }
        .search-box { background:#f2f6fa; display:flex; align-items:center; padding:8px 16px; border-radius:40px; gap:10px; border:1px solid #e2eaf0; }
        .search-box i { color:#7a95ad; }
        .search-box input { border:none; background:transparent; padding:6px 0; font-size:0.9rem; width:180px; outline:none; }
        .avatar-icon { background:#d4e0ea; border-radius:50%; width:42px; height:42px; display:flex; align-items:center; justify-content:center; color:#1f5375; font-size:1.2rem; border:2px solid white; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
        .create-task-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:15px; }
        .btn-primary { background:#1f6e9c; color:white; border:none; padding:12px 28px; border-radius:40px; font-weight:600; font-size:0.95rem; display:flex; align-items:center; gap:10px; cursor:pointer; box-shadow:0 6px 14px rgba(29,100,150,0.25); }
        .btn-primary:hover { background:#185781; }
        .filter-tabs { display:flex; gap:6px; background:#f2f6fa; padding:4px; border-radius:40px; border:1px solid #e4ecf2; }
        .filter-tab { padding:6px 18px; border-radius:30px; font-size:0.8rem; font-weight:500; color:#426179; cursor:pointer; }
        .filter-tab.active { background:white; color:#1a5d83; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
        .task-list-header { display:grid; grid-template-columns:40px 2.5fr 1.5fr 1.2fr 0.8fr 0.8fr 100px; padding:10px 12px 10px 16px; font-size:0.7rem; text-transform:uppercase; letter-spacing:0.5px; font-weight:600; color:#5e7b94; border-bottom:2px solid #e8eef4; margin-top:6px; }
        .task-item { display:grid; grid-template-columns:40px 2.5fr 1.5fr 1.2fr 0.8fr 0.8fr 100px; align-items:center; padding:14px 12px 14px 16px; border-bottom:1px solid #ecf2f7; transition:0.15s; border-radius:10px; margin:2px 0; background:white; }
        .task-item:hover { background:#f8fbfe; border-color:#d7e2ec; }
        .task-status { display:flex; align-items:center; justify-content:center; }
        .task-status i { font-size:1.2rem; color:#b2c9da; cursor:pointer; }
        .task-status i.done { color:#2b8c5e; }
        .task-title { font-weight:500; color:#1e3346; }
        .task-title small { display:block; font-weight:400; font-size:0.75rem; color:#60758b; margin-top:2px; }
        .task-category { display:flex; align-items:center; gap:6px; }
        .category-badge { padding:4px 12px; border-radius:40px; font-size:0.7rem; font-weight:600; display:inline-flex; align-items:center; gap:5px; }
        .cat-work { background:#e5edf5; color:#1d5074; }
        .cat-personal { background:#e5f4ea; color:#1a6a47; }
        .cat-urgent { background:#f5e5e5; color:#a14343; }
        .cat-dev { background:#eae5f5; color:#5a3f8a; }
        .task-due { font-size:0.8rem; color:#3d5d79; }
        .task-due i { margin-right:4px; color:#7895ae; }
        .task-reminder { color:#4d7d9c; font-size:0.9rem; }
        .task-actions { display:flex; gap:12px; color:#7a97b0; font-size:0.95rem; }
        .task-actions i { cursor:pointer; }
        .task-actions i:hover { color:#1f6e9c; }
        .task-actions i.fa-trash-can:hover { color:#c04a4a; }
        /* Modal */
        .modal-overlay { position:absolute; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.25); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:100; border-radius:28px; }
        .modal-card { background:white; max-width:520px; width:90%; border-radius:32px; padding:32px 36px; box-shadow:0 30px 70px rgba(0,0,0,0.25); }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .modal-header h2 { font-size:1.5rem; font-weight:700; color:#1a3f5c; }
        .modal-header h2 i { color:#1f6e9c; margin-right:10px; }
        .modal-close { background:#eef3f7; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#4d6f89; font-size:1rem; cursor:pointer; }
        .form-group { margin-bottom:18px; }
        .form-group label { display:block; font-weight:600; font-size:0.8rem; color:#2d4b64; margin-bottom:5px; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:12px 16px; border:1px solid #d7e2ec; border-radius:16px; font-family:inherit; font-size:0.9rem; background:#fbfdff; outline:none; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:#1f6e9c; box-shadow:0 0 0 3px rgba(31,110,156,0.15); }
        .form-row { display:flex; gap:15px; }
        .form-row .form-group { flex:1; }
        .form-actions { display:flex; justify-content:flex-end; gap:12px; margin-top:24px; }
        .btn-secondary { background:#eef3f8; border:none; padding:12px 28px; border-radius:40px; font-weight:600; color:#3c5b74; cursor:pointer; }
        .btn-save { background:#1f6e9c; border:none; padding:12px 32px; border-radius:40px; font-weight:600; color:white; display:flex; align-items:center; gap:8px; cursor:pointer; }
        .btn-save i { font-size:0.9rem; }
        .reminder-toggle { display:flex; align-items:center; gap:10px; margin-top:6px; }
        .alert { padding:12px 18px; border-radius:10px; margin-bottom:20px; background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .alert-error { background:#f8d7da; color:#721c24; border-color:#f5c6cb; }
        .text-center { text-align:center; }
        .mt-4 { margin-top:2rem; }
        /* Responsive */
        @media (max-width:1050px) { .task-list-header, .task-item { grid-template-columns:30px 2fr 1.2fr 1fr 0.5fr 0.5fr 80px; font-size:0.7rem; } }
        @media (max-width:850px) { .app-container { flex-direction:column; height:auto; } .sidebar { width:100%; flex-direction:row; flex-wrap:wrap; padding:15px 20px; border-right:none; border-bottom:1px solid #e2e9f0; } .logo { margin-bottom:0; flex:1; } .nav-menu { flex-direction:row; flex-wrap:wrap; gap:4px; } .nav-item { padding:8px 14px; } .sidebar-footer { display:none; } .top-header { flex-wrap:wrap; } .search-box input { width:120px; } }
    </style>
</head>
<body>

<div class="app-container">

    <?php if (!usuarioLogueado()): ?>
        <!-- ======================== PANTALLA DE LOGIN / REGISTRO ======================== -->
        <div style="width:100%; display:flex; justify-content:center; align-items:center; flex-direction:column; padding:2rem;">
            <div style="max-width:400px; width:100%; background:white; border-radius:28px; padding:2rem; box-shadow:0 20px 40px rgba(0,0,0,0.1);">
                <div style="text-align:center; margin-bottom:2rem;">
                    <i class="fas fa-list-check" style="font-size:3rem; color:#1f6e9c; background:#dceaf3; padding:15px; border-radius:50%;"></i>
                    <h1 style="margin-top:1rem; font-size:2rem;">TaskFlow</h1>
                    <p style="color:#5b7a96;">Gestiona tus tareas de forma inteligente</p>
                </div>

                <?php if ($mensaje): ?>
                    <div class="alert"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <!-- Login -->
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" required placeholder="tu@email.com">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Contraseña</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center;">Iniciar sesión</button>
                </form>

                <hr style="margin:1.5rem 0; border:0; border-top:1px solid #e2e9f0;">

                <!-- Registro -->
                <form method="POST">
                    <input type="hidden" name="action" value="registro">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nombre</label>
                        <input type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Contraseña</label>
                        <input type="password" name="password" required minlength="6">
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%; justify-content:center; background:#2c7a5a;">Registrarse</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- ======================== DASHBOARD (logueado) ======================== -->
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="logo">
                <i class="fas fa-list-check"></i>
                <span>TaskFlow</span>
            </div>
            <nav class="nav-menu">
                <a href="?filtro=todas" class="nav-item <?= $filtro=='todas'?'active':'' ?>"><i class="fas fa-house"></i> Resumen</a>
                <a href="?filtro=pendientes" class="nav-item <?= $filtro=='pendientes'?'active':'' ?>"><i class="fas fa-list-ul"></i> Mis tareas <span class="badge"><?= count(array_filter($tareas, fn($t)=>$t['estado']=='pendiente')) ?></span></a>
                <a href="?filtro=completadas" class="nav-item <?= $filtro=='completadas'?'active':'' ?>"><i class="fas fa-check-circle"></i> Completadas</a>
                <a href="?filtro=vencidas" class="nav-item <?= $filtro=='vencidas'?'active':'' ?>"><i class="fas fa-clock"></i> Vencidas</a>
                <div class="nav-item"><i class="fas fa-tags"></i> Categorías</div>
                <div class="nav-item"><i class="fas fa-calendar-day"></i> Calendario</div>
                <div class="nav-item"><i class="fas fa-bell"></i> Recordatorios</div>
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

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <!-- Header -->
            <div class="top-header">
                <h1><i class="fas fa-list-check"></i> Panel de tareas</h1>
                <div class="header-actions">
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" placeholder="Buscar tarea..." id="searchInput" oninput="filtrarTareas(this.value)">
                    </div>
                    <div class="avatar-icon">
                        <i class="fas fa-user"></i>
                        <span style="margin-left:8px; font-weight:500; font-size:0.9rem;"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
                    </div>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Barra de acciones -->
            <div class="create-task-bar">
                <button class="btn-primary" onclick="document.getElementById('modalCrear').style.display='flex'">
                    <i class="fas fa-plus"></i> Nueva tarea
                </button>
                <div class="filter-tabs">
                    <a href="?filtro=todas" class="filter-tab <?= $filtro=='todas'?'active':'' ?>">Todas</a>
                    <a href="?filtro=pendientes" class="filter-tab <?= $filtro=='pendientes'?'active':'' ?>">Pendientes</a>
                    <a href="?filtro=completadas" class="filter-tab <?= $filtro=='completadas'?'active':'' ?>">Completadas</a>
                    <a href="?filtro=vencidas" class="filter-tab <?= $filtro=='vencidas'?'active':'' ?>">Vencidas</a>
                </div>
            </div>

            <!-- Cabecera de lista -->
            <div class="task-list-header">
                <span>Estado</span>
                <span>Tarea</span>
                <span>Categoría</span>
                <span>Fecha límite</span>
                <span>Recordatorio</span>
                <span colspan="2">Acciones</span>
            </div>

            <!-- Lista de tareas -->
            <?php if (empty($tareas)): ?>
                <div style="text-align:center; padding:3rem; color:#6b8ba0;">
                    <i class="fas fa-inbox" style="font-size:3rem; display:block; margin-bottom:1rem;"></i>
                    <p>No hay tareas en esta vista. ¡Crea una nueva!</p>
                </div>
            <?php else: ?>
                <?php foreach ($tareas as $tarea): ?>
                    <div class="task-item" data-search="<?= strtolower($tarea['titulo'].' '.$tarea['descripcion']) ?>">
                        <div class="task-status" onclick="cambiarEstado(<?= $tarea['id_tarea'] ?>, '<?= $tarea['estado']=='completada' ? 'pendiente' : 'completada' ?>')">
                            <i class="<?= $tarea['estado']=='completada' ? 'fas fa-circle-check done' : 'far fa-circle' ?>"></i>
                        </div>
                        <div class="task-title">
                            <?= htmlspecialchars($tarea['titulo']) ?>
                            <small><?= htmlspecialchars($tarea['descripcion']) ?></small>
                        </div>
                        <div class="task-category">
                            <?php if ($tarea['categoria_nombre']): ?>
                                <span class="category-badge" style="background:<?= htmlspecialchars($tarea['color_hex'] ?? '#e5edf5') ?>20; color:<?= htmlspecialchars($tarea['color_hex'] ?? '#1d5074') ?>;">
                                    <i class="fas fa-tag"></i> <?= htmlspecialchars($tarea['categoria_nombre']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color:#a0b8cc;">Sin categoría</span>
                            <?php endif; ?>
                        </div>
                        <div class="task-due">
                            <?php if ($tarea['fecha_vencimiento']): ?>
                                <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($tarea['fecha_vencimiento'])) ?>
                            <?php else: ?>
                                <span style="color:#a0b8cc;">Sin fecha</span>
                            <?php endif; ?>
                        </div>
                        <div class="task-reminder">
                            <?php if ($tarea['recordatorios_pendientes'] > 0): ?>
                                <i class="fas fa-bell" style="color:#f0a030;" title="<?= $tarea['recordatorios_pendientes'] ?> recordatorios pendientes"></i>
                            <?php else: ?>
                                <i class="fas fa-bell-slash" style="color:#c0d0dc;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="task-actions">
                            <a href="?editar=<?= $tarea['id_tarea'] ?>#modalEditar" style="color:inherit;"><i class="fas fa-pen-to-square" title="Editar"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta tarea?')">
                                <input type="hidden" name="action" value="eliminar_tarea">
                                <input type="hidden" name="id_tarea" value="<?= $tarea['id_tarea'] ?>">
                                <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer;"><i class="fas fa-trash-can" title="Eliminar"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Paginación ficticia (solo visual) -->
            <div style="margin-top:28px; display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; color:#627b92; border-top:1px solid #edf2f7; padding-top:20px;">
                <span><i class="fas fa-chevron-left"></i> Anterior</span>
                <span><i class="fas fa-chevron-right"></i> Siguiente</span>
            </div>
        </main>

        <!-- ======================== MODAL CREAR ======================== -->
        <div class="modal-overlay" id="modalCrear" style="display:none;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-plus-circle"></i> Nueva tarea</h2>
                    <div class="modal-close" onclick="document.getElementById('modalCrear').style.display='none'"><i class="fas fa-xmark"></i></div>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="crear_tarea">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Título *</label>
                        <input type="text" name="titulo" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Descripción</label>
                        <textarea name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Categoría</label>
                            <select name="id_categoria">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Fecha vencimiento</label>
                            <input type="date" name="fecha_vencimiento">
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-signal"></i> Prioridad (1-5)</label>
                        <select name="prioridad">
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <option value="<?= $i ?>" <?= $i==3?'selected':'' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-bell"></i> Recordatorio (opcional)</label>
                        <div style="display:flex; gap:10px; flex-wrap:wrap;">
                            <input type="date" name="recordatorio_fecha" style="flex:1;">
                            <input type="time" name="recordatorio_hora" style="flex:1;">
                        </div>
                        <input type="text" name="recordatorio_mensaje" placeholder="Mensaje del recordatorio" style="width:100%; margin-top:6px;">
                        <select name="recordatorio_tipo" style="width:100%; margin-top:6px;">
                            <option value="email">Email</option>
                            <option value="push">Push</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="document.getElementById('modalCrear').style.display='none'">Cancelar</button>
                        <button type="submit" class="btn-save"><i class="fas fa-check"></i> Crear tarea</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================== MODAL EDITAR ======================== -->
        <?php if ($tarea_editar): ?>
        <div class="modal-overlay" id="modalEditar" style="display:flex;">
            <div class="modal-card">
                <div class="modal-header">
                    <h2><i class="fas fa-pen-to-square"></i> Editar tarea</h2>
                    <a href="?" class="modal-close" style="text-decoration:none;"><i class="fas fa-xmark"></i></a>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="editar_tarea">
                    <input type="hidden" name="id_tarea" value="<?= $tarea_editar['id_tarea'] ?>">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Título *</label>
                        <input type="text" name="titulo" value="<?= htmlspecialchars($tarea_editar['titulo']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Descripción</label>
                        <textarea name="descripcion" rows="2"><?= htmlspecialchars($tarea_editar['descripcion']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Categoría</label>
                            <select name="id_categoria">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['id_categoria'] ?>" <?= $cat['id_categoria']==$tarea_editar['id_categoria']?'selected':'' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Fecha vencimiento</label>
                            <input type="date" name="fecha_vencimiento" value="<?= $tarea_editar['fecha_vencimiento'] ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-signal"></i> Prioridad (1-5)</label>
                        <select name="prioridad">
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <option value="<?= $i ?>" <?= $i==$tarea_editar['prioridad']?'selected':'' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-check-circle"></i> Estado</label>
                        <select name="estado">
                            <option value="pendiente" <?= $tarea_editar['estado']=='pendiente'?'selected':'' ?>>Pendiente</option>
                            <option value="completada" <?= $tarea_editar['estado']=='completada'?'selected':'' ?>>Completada</option>
                            <option value="cancelada" <?= $tarea_editar['estado']=='cancelada'?'selected':'' ?>>Cancelada</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-bell"></i> Agregar nuevo recordatorio</label>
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
                            <p style="font-weight:600; font-size:0.8rem; color:#1f3b4c;"><i class="fas fa-clock"></i> Recordatorios existentes:</p>
                            <?php foreach ($tarea_editar['recordatorios'] as $rec): ?>
                                <div style="display:flex; justify-content:space-between; font-size:0.8rem; padding:4px 0; border-bottom:1px solid #e2e9f0;">
                                    <span><?= date('d/m/Y H:i', strtotime($rec['fecha_hora'])) ?> - <?= htmlspecialchars($rec['mensaje']) ?></span>
                                    <span><?= $rec['enviado'] ? '<i class="fas fa-check-circle" style="color:#2b8c5e;"></i> Enviado' : '<i class="fas fa-hourglass-half" style="color:#f0a030;"></i> Pendiente' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-actions">
                        <a href="?" class="btn-secondary" style="text-decoration:none;">Cancelar</a>
                        <button type="submit" class="btn-save"><i class="fas fa-check"></i> Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<!-- JavaScript para funcionalidades extra -->
<script>
    // Cambiar estado de tarea vía AJAX (para no recargar) - mejora opcional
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

    // Filtro de búsqueda en cliente (sencillo)
    function filtrarTareas(texto) {
        const items = document.querySelectorAll('.task-item');
        const busqueda = texto.toLowerCase().trim();
        items.forEach(item => {
            const data = item.dataset.search || '';
            if (data.includes(busqueda) || busqueda === '') {
                item.style.display = 'grid';
            } else {
                item.style.display = 'none';
            }
        });
    }

    // Mostrar modal de edición si viene con parámetro ?editar= (ya se muestra automáticamente)
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none');
        }
    });
    // Cerrar modal al hacer clic fuera del contenido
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