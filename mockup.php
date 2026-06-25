<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskFlow · Mockup de la App</title>
    <!-- Font Awesome 6 (gratuito) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Reset y configuración global */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            background: #eef2f6;
            color: #1e2a3a;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }

        /* Contenedor del mockup (simula una ventana de navegador) */
        .mockup-container {
            max-width: 1360px;
            width: 100%;
            height: 850px;
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 30px 60px -20px rgba(0, 0, 0, 0.3);
            display: flex;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
        }

        /* ---------- SIDEBAR ---------- */
        .sidebar {
            width: 260px;
            background: #f8fafd;
            border-right: 1px solid #e2e9f0;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
            padding-left: 6px;
        }

        .logo i {
            font-size: 28px;
            color: #1f6e9c;
            background: #dceaf3;
            padding: 8px;
            border-radius: 14px;
        }

        .logo span {
            font-size: 22px;
            font-weight: 700;
            color: #1a3d57;
            letter-spacing: -0.5px;
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            border-radius: 14px;
            font-weight: 500;
            color: #3e5a70;
            transition: 0.2s ease;
            cursor: default;
        }

        .nav-item i {
            width: 22px;
            font-size: 1.1rem;
            color: #5f7d99;
        }

        .nav-item.active {
            background: #e3edf6;
            color: #1a5d83;
        }

        .nav-item.active i {
            color: #1a5d83;
        }

        .nav-item:hover:not(.active) {
            background: #eef3f8;
        }

        .nav-item .badge {
            margin-left: auto;
            background: #cfdde8;
            padding: 2px 10px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #1e405b;
        }

        .sidebar-footer {
            border-top: 1px solid #dce4ec;
            padding-top: 20px;
            margin-top: 10px;
        }

        .sidebar-footer .nav-item {
            color: #5b6f82;
        }

        /* ---------- MAIN CONTENT ---------- */
        .main-content {
            flex: 1;
            padding: 28px 32px 32px 32px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            background: #ffffff;
        }

        /* Header superior */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .top-header h1 {
            font-size: 26px;
            font-weight: 700;
            color: #1e2f40;
        }

        .top-header h1 i {
            color: #2b7aa2;
            margin-right: 10px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .search-box {
            background: #f2f6fa;
            display: flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 40px;
            gap: 10px;
            border: 1px solid #e2eaf0;
        }

        .search-box i {
            color: #7a95ad;
            font-size: 0.9rem;
        }

        .search-box input {
            border: none;
            background: transparent;
            padding: 6px 0;
            font-size: 0.9rem;
            width: 180px;
            outline: none;
        }

        .avatar-icon {
            background: #d4e0ea;
            border-radius: 50%;
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1f5375;
            font-size: 1.2rem;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        /* Botón de crear tarea (CRUD - Create) */
        .create-task-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn-primary {
            background: #1f6e9c;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: default;
            transition: 0.2s;
            box-shadow: 0 6px 14px rgba(29, 100, 150, 0.25);
        }

        .btn-primary i {
            font-size: 1rem;
        }

        .btn-primary:hover {
            background: #185781;
            box-shadow: 0 8px 18px rgba(29, 100, 150, 0.35);
        }

        .filter-tabs {
            display: flex;
            gap: 6px;
            background: #f2f6fa;
            padding: 4px;
            border-radius: 40px;
            border: 1px solid #e4ecf2;
        }

        .filter-tab {
            padding: 6px 18px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 500;
            color: #426179;
            cursor: default;
        }

        .filter-tab.active {
            background: white;
            color: #1a5d83;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        /* ---------- LISTA DE TAREAS (CRUD - Read) ---------- */
        .task-list-header {
            display: grid;
            grid-template-columns: 40px 2.5fr 1.5fr 1.2fr 0.8fr 0.8fr 100px;
            padding: 10px 12px 10px 16px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            color: #5e7b94;
            border-bottom: 2px solid #e8eef4;
            margin-top: 6px;
        }

        .task-item {
            display: grid;
            grid-template-columns: 40px 2.5fr 1.5fr 1.2fr 0.8fr 0.8fr 100px;
            align-items: center;
            padding: 14px 12px 14px 16px;
            border-bottom: 1px solid #ecf2f7;
            transition: 0.15s;
            border-radius: 10px;
            margin: 2px 0;
            background: white;
        }

        .task-item:hover {
            background: #f8fbfe;
            border-color: #d7e2ec;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
        }

        .task-status {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .task-status i {
            font-size: 1.2rem;
            color: #b2c9da;
            cursor: default;
        }

        .task-status i.done {
            color: #2b8c5e;
        }

        .task-title {
            font-weight: 500;
            color: #1e3346;
        }

        .task-title small {
            display: block;
            font-weight: 400;
            font-size: 0.75rem;
            color: #60758b;
            margin-top: 2px;
        }

        .task-category {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .category-badge {
            padding: 4px 12px;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            text-align: center;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .cat-work { background: #e5edf5; color: #1d5074; }
        .cat-personal { background: #e5f4ea; color: #1a6a47; }
        .cat-urgent { background: #f5e5e5; color: #a14343; }
        .cat-dev { background: #eae5f5; color: #5a3f8a; }

        .task-due {
            font-size: 0.8rem;
            color: #3d5d79;
        }

        .task-due i {
            margin-right: 4px;
            color: #7895ae;
        }

        .task-reminder {
            color: #4d7d9c;
            font-size: 0.9rem;
        }

        .task-actions {
            display: flex;
            gap: 12px;
            color: #7a97b0;
            font-size: 0.95rem;
        }

        .task-actions i {
            cursor: default;
            transition: 0.15s;
        }

        .task-actions i:hover {
            color: #1f6e9c;
        }

        .task-actions i.fa-trash-can:hover {
            color: #c04a4a;
        }

        /* ---------- MODAL MOCKUP (CRUD - Create / Update) ---------- */
        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
            pointer-events: none; /* Solo visual */
            border-radius: 28px;
        }

        .modal-card {
            background: white;
            max-width: 520px;
            width: 90%;
            border-radius: 32px;
            padding: 32px 36px;
            box-shadow: 0 30px 70px rgba(0,0,0,0.25);
            pointer-events: auto;
            border: 1px solid rgba(255,255,255,0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .modal-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a3f5c;
        }

        .modal-header h2 i {
            color: #1f6e9c;
            margin-right: 10px;
        }

        .modal-close {
            background: #eef3f7;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4d6f89;
            font-size: 1rem;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.8rem;
            color: #2d4b64;
            margin-bottom: 5px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d7e2ec;
            border-radius: 16px;
            font-family: inherit;
            font-size: 0.9rem;
            background: #fbfdff;
            transition: 0.2s;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #1f6e9c;
            box-shadow: 0 0 0 3px rgba(31, 110, 156, 0.15);
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-secondary {
            background: #eef3f8;
            border: none;
            padding: 12px 28px;
            border-radius: 40px;
            font-weight: 600;
            color: #3c5b74;
        }

        .btn-save {
            background: #1f6e9c;
            border: none;
            padding: 12px 32px;
            border-radius: 40px;
            font-weight: 600;
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save i {
            font-size: 0.9rem;
        }

        .reminder-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 6px;
        }

        .reminder-toggle i {
            color: #2b7aa2;
            font-size: 1rem;
        }

        /* Scroll personalizado */
        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: #cbdae6;
            border-radius: 10px;
        }

        /* Responsive básico */
        @media (max-width: 1050px) {
            .task-list-header, .task-item {
                grid-template-columns: 30px 2fr 1.2fr 1fr 0.5fr 0.5fr 80px;
                font-size: 0.7rem;
            }
        }

        @media (max-width: 850px) {
            .mockup-container {
                height: auto;
                flex-direction: column;
                border-radius: 20px;
            }
            .sidebar {
                width: 100%;
                flex-direction: row;
                flex-wrap: wrap;
                padding: 15px 20px;
                border-right: none;
                border-bottom: 1px solid #e2e9f0;
            }
            .logo { margin-bottom: 0; flex: 1; }
            .nav-menu { flex-direction: row; flex-wrap: wrap; gap: 4px; }
            .nav-item { padding: 8px 14px; }
            .sidebar-footer { display: none; }
            .top-header { flex-wrap: wrap; }
            .search-box input { width: 120px; }
        }
    </style>
</head>
<body>

<div class="mockup-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">
            <i class="fas fa-list-check"></i>
            <span>TaskFlow</span>
        </div>
        <nav class="nav-menu">
            <div class="nav-item active">
                <i class="fas fa-house"></i> Resumen
            </div>
            <div class="nav-item">
                <i class="fas fa-list-ul"></i> Mis tareas
                <span class="badge">12</span>
            </div>
            <div class="nav-item">
                <i class="fas fa-tags"></i> Categorías
            </div>
            <div class="nav-item">
                <i class="fas fa-calendar-day"></i> Calendario
            </div>
            <div class="nav-item">
                <i class="fas fa-bell"></i> Recordatorios
                <span class="badge">3</span>
            </div>
        </nav>
        <div class="sidebar-footer">
            <div class="nav-item">
                <i class="fas fa-gear"></i> Configuración
            </div>
            <div class="nav-item">
                <i class="fas fa-right-from-bracket"></i> Cerrar sesión
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- Encabezado -->
        <div class="top-header">
            <h1><i class="fas fa-list-check"></i> Panel de tareas</h1>
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" placeholder="Buscar tarea...">
                </div>
                <div class="avatar-icon">
                    <i class="fas fa-user"></i>
                </div>
            </div>
        </div>

        <!-- Barra de acciones (Create + Filtros) -->
        <div class="create-task-bar">
            <button class="btn-primary" title="Abrir formulario para crear tarea">
                <i class="fas fa-plus"></i> Nueva tarea
            </button>
            <div class="filter-tabs">
                <span class="filter-tab active">Todas</span>
                <span class="filter-tab">Pendientes</span>
                <span class="filter-tab">Completadas</span>
                <span class="filter-tab">Vencidas</span>
            </div>
        </div>

        <!-- Cabecera de la lista (Read) -->
        <div class="task-list-header">
            <span>Estado</span>
            <span>Tarea</span>
            <span>Categoría</span>
            <span>Fecha límite</span>
            <span>Recordatorio</span>
            <span colspan="2">Acciones</span>
        </div>

        <!-- Tarea 1 -->
        <div class="task-item">
            <div class="task-status">
                <i class="far fa-circle"></i> <!-- Pendiente -->
            </div>
            <div class="task-title">
                Diseñar landing page
                <small>Crear prototipo en Figma</small>
            </div>
            <div class="task-category">
                <span class="category-badge cat-work"><i class="fas fa-briefcase"></i> Trabajo</span>
            </div>
            <div class="task-due">
                <i class="fas fa-calendar-alt"></i> 28/06/2026
            </div>
            <div class="task-reminder">
                <i class="fas fa-bell"></i>
            </div>
            <div class="task-actions">
                <i class="fas fa-pen-to-square" title="Editar (Update)"></i>
                <i class="fas fa-trash-can" title="Eliminar (Delete)"></i>
            </div>
        </div>

        <!-- Tarea 2 (Completada) -->
        <div class="task-item">
            <div class="task-status">
                <i class="fas fa-circle-check done"></i> <!-- Completada -->
            </div>
            <div class="task-title">
                Revisión de presupuesto
                <small>Comparar gastos del Q2</small>
            </div>
            <div class="task-category">
                <span class="category-badge cat-urgent"><i class="fas fa-triangle-exclamation"></i> Urgente</span>
            </div>
            <div class="task-due">
                <i class="fas fa-calendar-alt"></i> 20/06/2026
            </div>
            <div class="task-reminder">
                <i class="fas fa-bell-slash" style="color:#9bb0c2;"></i>
            </div>
            <div class="task-actions">
                <i class="fas fa-pen-to-square" title="Editar (Update)"></i>
                <i class="fas fa-trash-can" title="Eliminar (Delete)"></i>
            </div>
        </div>

        <!-- Tarea 3 -->
        <div class="task-item">
            <div class="task-status">
                <i class="far fa-circle"></i>
            </div>
            <div class="task-title">
                Preparar presentación equipo
                <small>Actualizar slides con métricas</small>
            </div>
            <div class="task-category">
                <span class="category-badge cat-dev"><i class="fas fa-code"></i> Desarrollo</span>
            </div>
            <div class="task-due">
                <i class="fas fa-calendar-alt"></i> 30/06/2026
            </div>
            <div class="task-reminder">
                <i class="fas fa-bell"></i>
            </div>
            <div class="task-actions">
                <i class="fas fa-pen-to-square" title="Editar (Update)"></i>
                <i class="fas fa-trash-can" title="Eliminar (Delete)"></i>
            </div>
        </div>

        <!-- Tarea 4 -->
        <div class="task-item">
            <div class="task-status">
                <i class="far fa-circle"></i>
            </div>
            <div class="task-title">
                Comprar regalos cumpleaños
                <small>Pedir con anticipación</small>
            </div>
            <div class="task-category">
                <span class="category-badge cat-personal"><i class="fas fa-heart"></i> Personal</span>
            </div>
            <div class="task-due">
                <i class="fas fa-calendar-alt"></i> 05/07/2026
            </div>
            <div class="task-reminder">
                <i class="fas fa-bell-slash" style="color:#9bb0c2;"></i>
            </div>
            <div class="task-actions">
                <i class="fas fa-pen-to-square" title="Editar (Update)"></i>
                <i class="fas fa-trash-can" title="Eliminar (Delete)"></i>
            </div>
        </div>

        <!-- Pequeño indicador de paginación/footer -->
        <div style="margin-top: 28px; display: flex; justify-content: space-between; align-items: center; font-size:0.85rem; color:#627b92; border-top:1px solid #edf2f7; padding-top:20px;">
            <span><i class="fas fa-chevron-left"></i> Anterior</span>
            <span><i class="fas fa-chevron-right"></i> Siguiente</span>
        </div>
    </main>

    <!-- MODAL MOCKUP (Create / Update) -->
    <!--<div class="modal-overlay">
        <div class="modal-card">
            <div class="modal-header">
                <h2><i class="fas fa-pen-to-square"></i> Editar tarea</h2>
                <div class="modal-close"><i class="fas fa-xmark"></i></div>
            </div>
            <form>
                <div class="form-group">
                    <label><i class="fas fa-heading" style="margin-right:6px;"></i> Título</label>
                    <input type="text" value="Diseñar landing page" placeholder="Nombre de la tarea">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left" style="margin-right:6px;"></i> Descripción</label>
                    <textarea rows="2" placeholder="Detalles adicionales...">Crear prototipo en Figma y revisar colores</textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag" style="margin-right:6px;"></i> Categoría</label>
                        <select>
                            <option selected>Trabajo</option>
                            <option>Personal</option>
                            <option>Urgente</option>
                            <option>Desarrollo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-day" style="margin-right:6px;"></i> Fecha vencimiento</label>
                        <input type="date" value="2026-06-28">
                    </div>
                </div>
                <div class="form-group">
                    <div class="reminder-toggle">
                        <i class="fas fa-bell"></i>
                        <span style="font-weight: 500; font-size:0.9rem;">Activar recordatorio</span>
                        <span style="margin-left: auto; background:#eef3f8; padding:4px 14px; border-radius:30px; font-size:0.8rem;">
                            <i class="fas fa-toggle-on" style="color:#1f6e9c; font-size:1.2rem;"></i>
                        </span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary"><i class="fas fa-ban"></i> Cancelar</button>
                    <button type="button" class="btn-save"><i class="fas fa-check"></i> Guardar cambios</button>
                </div>
            </form>
        </div>-->
    </div>

</div>

<!-- Nota: Esta es una maqueta visual estática. Los botones no ejecutan acciones reales. -->
</body>
</html>