<?php
// Página de presentación del proyecto - sin lógica PHP adicional
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>TaskFlow | Presentación del Proyecto</title>
    <!-- Font Awesome 6 (free CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            background: #f4f7fc;
            margin: 0;
            padding: 2rem 1.5rem;
            color: #1a2c3e;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Cabecera / Hero */
        .hero {
            text-align: center;
            margin-bottom: 3rem;
            padding: 1.5rem 1rem;
            background: linear-gradient(135deg, #ffffff 0%, #eef2f5 100%);
            border-radius: 2rem;
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .hero h1 {
            font-size: 2.4rem;
            font-weight: 700;
            background: linear-gradient(120deg, #1e466e, #2b6a9f);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            letter-spacing: -0.01em;
            margin-bottom: 0.5rem;
        }

        .hero h1 i {
            background: none;
            color: #2b6a9f;
            margin-right: 10px;
        }

        .hero .project-name {
            font-size: 1.4rem;
            font-weight: 500;
            color: #2c5a7a;
            border-bottom: 2px solid #cbdde9;
            display: inline-block;
            padding-bottom: 0.3rem;
            margin-top: 0.25rem;
        }

        .hero p {
            margin-top: 1rem;
            font-size: 1rem;
            color: #2c3e4e;
            max-width: 720px;
            margin-left: auto;
            margin-right: auto;
            background: #ffffffd9;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            display: inline-block;
            backdrop-filter: blur(2px);
        }

        /* Grid de 3 columnas */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.8rem;
            margin-top: 0.5rem;
        }

        /* Tarjetas */
        .card {
            background: white;
            border-radius: 1.75rem;
            box-shadow: 0 15px 30px -12px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden;
            border: 1px solid #e2edf2;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 35px -15px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: #eef3fa;
            padding: 1.3rem 1.5rem;
            border-bottom: 2px solid #cfdfea;
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a4b6e;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-header h2 i {
            color: #2c7cb6;
            font-size: 1.4rem;
            width: 1.8rem;
        }

        .card-content {
            padding: 1.4rem 1.6rem 1.8rem;
            flex: 1;
        }

        /* Lista de integrantes */
        .integrantes-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .integrantes-list li {
            margin-bottom: 1rem;
            font-size: 1.05rem;
            font-weight: 500;
            background: #f8fafc;
            padding: 0.75rem 1rem;
            border-radius: 2rem;
            border-left: 4px solid #2c7cb6;
            transition: background 0.2s;
            color: #1e3a4d;
        }

        .integrantes-list li i {
            margin-right: 10px;
            color: #2c7cb6;
            font-size: 1.1rem;
        }

        .integrantes-list li:hover {
            background: #eef2f7;
        }

        .card-content p {
            line-height: 1.55;
            margin-bottom: 1rem;
            color: #2c4258;
        }

        /* CRUD listas estilizadas */
        .crud-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
        }

        .crud-list li {
            background: #f9fdfe;
            border-radius: 1.2rem;
            padding: 0.9rem 1rem;
            border: 1px solid #e0edf2;
            transition: all 0.2s;
        }

        .crud-list strong {
            color: #1f6392;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #e5f0f7;
            padding: 0.2rem 0.7rem;
            border-radius: 30px;
            font-size: 0.85rem;
            margin-right: 0.6rem;
        }

        .crud-list strong i {
            font-size: 0.8rem;
        }

        .crud-list li span {
            color: #1f3b4c;
            line-height: 1.45;
        }

        /* Aplicación descripción */
        .app-description {
            font-size: 1rem;
            background: #fdfdf0;
            padding: 1rem 1.2rem;
            border-radius: 1rem;
            border-left: 4px solid #4797b5;
            margin-top: 0.5rem;
        }

        .badge-feature {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #e5f2f5;
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #236c92;
            margin-right: 0.3rem;
        }

        .badge-feature i {
            font-size: 0.7rem;
        }

        .footer-note {
            margin-top: 3rem;
            text-align: center;
            font-size: 0.85rem;
            color: #5c7e9a;
            border-top: 1px solid #d9e2e9;
            padding-top: 2rem;
        }

        @media (max-width: 900px) {
            body {
                padding: 1.5rem;
            }
            .cards-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            .hero h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 620px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            .hero .project-name {
                font-size: 1.2rem;
            }
            .card-header h2 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Cabecera con íconos Font Awesome -->
    <div class="hero">
        <h1><i class="fas fa-tasks"></i> TaskFlow · Gestión Inteligente</h1>
        <div class="project-name"><i class="fas fa-tag"></i> Nombre del Proyecto: Gestión de Tareas</div>
        <p><i class="fas fa-check-circle"></i> Organiza, prioriza y cumple tus objetivos — diseño colaborativo y ágil</p>
    </div>

    <!-- Grid de 3 columnas: Integrantes | Aplicación | CRUD -->
    <div class="cards-grid">
        
        <!-- Tarjeta: INTEGRANTES -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> Integrantes</h2>
            </div>
            <div class="card-content">
                <ul class="integrantes-list">
                    <li><i class="fas fa-user-astronaut"></i> Alberto Bello</li>
                    <li><i class="fas fa-user-ninja"></i> Vicente Inostroza</li>
                    <li><i class="fas fa-user-graduate"></i> Cristian Latorre</li>
                </ul>
                <p></p>
            </div>
        </div>

        <!-- Tarjeta: APLICACIÓN A IMPLEMENTAR -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-rocket"></i> Aplicación a Implementar</h2>
            </div>
            <div class="card-content">
                <div class="app-description">
                    <p style="margin-bottom: 0.75rem;"><i class="fas fa-clipboard-list"></i> Se implementará una aplicación de <strong>gestión de tareas</strong> donde los usuarios podrán <strong>crear, editar y eliminar</strong> tareas. La aplicación permitirá organizar las tareas por <strong>categorías</strong> y establecer <strong>fechas de vencimiento</strong>.</p>
                    <p><i class="fas fa-bell"></i> Además, se incluirá una funcionalidad de <strong>recordatorios</strong> para ayudar a los usuarios a mantenerse al día con sus tareas pendientes. Todo en una interfaz moderna y responsiva.</p>
                </div>
                <div style="margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <span class="badge-feature"><i class="fas fa-folder-open"></i> Categorías</span>
                    <span class="badge-feature"><i class="fas fa-calendar-alt"></i> Fechas límite</span>
                    <span class="badge-feature"><i class="fas fa-bell"></i> Recordatorios</span>
                    <span class="badge-feature"><i class="fas fa-edit"></i> Edición rápida</span>
                </div>
            </div>
        </div>

        <!-- Tarjeta: OPERACIONES CRUD -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-database"></i> Operaciones C.R.U.D.</h2>
            </div>
            <div class="card-content">
                <ul class="crud-list">
                    <li>
                        <strong><i class="fas fa-plus-circle"></i> Crear</strong>
                        <span>Permite a los usuarios agregar nuevas tareas, proporcionando título, descripción, categoría y fecha de vencimiento.</span>
                    </li>
                    <li>
                        <strong><i class="fas fa-eye"></i> Leer</strong>
                        <span>Visualiza todas las tareas existentes, organizadas por categorías o fechas de vencimiento, con filtros claros.</span>
                    </li>
                    <li>
                        <strong><i class="fas fa-sync-alt"></i> Actualizar</strong>
                        <span>Modifica cualquier detalle de una tarea existente: título, descripción, categoría o fecha de vencimiento.</span>
                    </li>
                    <li>
                        <strong><i class="fas fa-trash-alt"></i> Eliminar</strong>
                        <span>Elimina tareas completadas o irrelevantes para mantener el espacio de trabajo ordenado.</span>
                    </li>
                </ul>
                <p style="margin-top: 1rem; font-size: 0.85rem; background: #eef3fa; padding: 0.6rem; border-radius: 1rem; text-align: center;">
                    <i class="fas fa-redo-alt"></i> Ciclo completo: creación, lectura, edición y eliminación – intuitivo y confiable.
                </p>
            </div>
        </div>
    </div>

    <!-- Footer institucional con iconos -->
    <div class="footer-note">
        <span><i class="fas fa-trophy"></i> Proyecto académico · TaskFlow · Gestión moderna de tareas <i class="fas fa-trophy"></i></span><br>
        <span style="font-size: 0.75rem;"><i class="fas fa-laptop-code"></i> Interfaz optimizada · Presentación del equipo de desarrollo</span>
    </div>
</div>

<img src="vscode-remote://codespaces%2Bideal-fishstick-px7wgqpr46gcrx5w/workspaces/Tangamandapio/Captura%20de%20pantalla%202026-06-17%20133544.png" alt="Mockup de La App">
<img src="vscode-remote://codespaces%2Bideal-fishstick-px7wgqpr46gcrx5w/workspaces/Tangamandapio/Captura%20de%20pantalla%202026-06-17%20133509.png" alt="Mockup de Agregar/Editar Tarea">

</body>
</html>