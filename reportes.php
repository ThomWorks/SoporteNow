<?php
// reportes.php
require_once 'config.php';
requiereAutenticacion();

if (!tieneRol(['admin', 'tecnico'])) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();

// Filtros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01'); // Primer día del mes
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d'); // Hoy

// Estadísticas generales
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM tickets 
    WHERE fecha_creacion BETWEEN ? AND ?
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$total_tickets = $stmt->fetch()['total'];

// Tickets por estado
$stmt = $pdo->prepare("
    SELECT estado, COUNT(*) as total 
    FROM tickets 
    WHERE fecha_creacion BETWEEN ? AND ?
    GROUP BY estado
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$tickets_por_estado = $stmt->fetchAll();

// Tickets por prioridad
$stmt = $pdo->prepare("
    SELECT prioridad, COUNT(*) as total 
    FROM tickets 
    WHERE fecha_creacion BETWEEN ? AND ?
    GROUP BY prioridad
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$tickets_por_prioridad = $stmt->fetchAll();

// Tickets por categoría
$stmt = $pdo->prepare("
    SELECT c.nombre, c.color, COUNT(t.id) as total 
    FROM categorias c
    LEFT JOIN tickets t ON c.id = t.categoria_id 
        AND t.fecha_creacion BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total DESC
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$tickets_por_categoria = $stmt->fetchAll();

// Técnicos más activos
$stmt = $pdo->prepare("
    SELECT u.nombre, COUNT(t.id) as total 
    FROM usuarios u
    LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id 
        AND t.fecha_creacion BETWEEN ? AND ?
    WHERE u.rol IN ('admin', 'tecnico')
    GROUP BY u.id
    ORDER BY total DESC
    LIMIT 10
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$tecnicos_activos = $stmt->fetchAll();

// Usuarios con más tickets
$stmt = $pdo->prepare("
    SELECT u.nombre, COUNT(t.id) as total 
    FROM usuarios u
    LEFT JOIN tickets t ON u.id = t.usuario_id 
        AND t.fecha_creacion BETWEEN ? AND ?
    GROUP BY u.id
    ORDER BY total DESC
    LIMIT 10
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$usuarios_activos = $stmt->fetchAll();

// Tiempo promedio de resolución
$stmt = $pdo->prepare("
    SELECT AVG(TIMESTAMPDIFF(HOUR, fecha_creacion, fecha_cierre)) as promedio_horas
    FROM tickets 
    WHERE fecha_cierre IS NOT NULL 
    AND fecha_creacion BETWEEN ? AND ?
");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$tiempo_promedio = $stmt->fetch()['promedio_horas'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=2">
    <style>
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        .chart-bar {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .chart-label {
            min-width: 150px;
            font-weight: 500;
        }
        .chart-bar-fill {
            height: 30px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            padding: 0 10px;
            color: white;
            font-weight: bold;
            transition: width 0.3s;
        }
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Reportes y Estadísticas</h1>
            <div class="export-buttons">
                <button onclick="window.print()" class="btn btn-secondary">🖨️ Imprimir</button>
            </div>
        </div>
        
        <!-- Filtros de fecha -->
        <div class="section">
            <h3>Filtrar por Fecha</h3>
            <form method="GET" action="reportes.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha Inicio</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" 
                               value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin">Fecha Fin</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" 
                               value="<?php echo $fecha_fin; ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Generar Reporte</button>
            </form>
        </div>
        
        <!-- Estadísticas principales -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <h3><?php echo $total_tickets; ?></h3>
                    <p>Total Tickets en Periodo</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏱️</div>
                <div class="stat-info">
                    <h3><?php echo $tiempo_promedio ? round($tiempo_promedio, 1) : '0'; ?>h</h3>
                    <p>Tiempo Promedio Resolución</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)); ?></h3>
                    <p>Periodo del Reporte</p>
                </div>
            </div>
        </div>
        
        <!-- Gráficos -->
        <div class="report-grid">
            <!-- Tickets por Estado -->
            <div class="chart-container">
                <h3>Tickets por Estado</h3>
                <?php foreach ($tickets_por_estado as $item): ?>
                    <?php 
                        $porcentaje = ($total_tickets > 0) ? ($item['total'] / $total_tickets * 100) : 0;
                        $color_map = [
                            'abierto' => '#f39c12',
                            'en_proceso' => '#3498db',
                            'resuelto' => '#27ae60',
                            'cerrado' => '#95a5a6'
                        ];
                        $color = $color_map[$item['estado']] ?? '#95a5a6';
                    ?>
                    <div class="chart-bar">
                        <div class="chart-label"><?php echo ucfirst(str_replace('_', ' ', $item['estado'])); ?></div>
                        <div class="chart-bar-fill" style="width: <?php echo $porcentaje; ?>%; background: <?php echo $color; ?>">
                            <?php echo $item['total']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Tickets por Prioridad -->
            <div class="chart-container">
                <h3>Tickets por Prioridad</h3>
                <?php foreach ($tickets_por_prioridad as $item): ?>
                    <?php 
                        $porcentaje = ($total_tickets > 0) ? ($item['total'] / $total_tickets * 100) : 0;
                        $color_map = [
                            'baja' => '#3498db',
                            'media' => '#f39c12',
                            'alta' => '#e74c3c',
                            'urgente' => '#c0392b'
                        ];
                        $color = $color_map[$item['prioridad']] ?? '#95a5a6';
                    ?>
                    <div class="chart-bar">
                        <div class="chart-label"><?php echo ucfirst($item['prioridad']); ?></div>
                        <div class="chart-bar-fill" style="width: <?php echo $porcentaje; ?>%; background: <?php echo $color; ?>">
                            <?php echo $item['total']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Tickets por Categoría -->
        <div class="chart-container">
            <h3>Tickets por Categoría</h3>
            <?php foreach ($tickets_por_categoria as $item): ?>
                <?php 
                    $porcentaje = ($total_tickets > 0) ? ($item['total'] / $total_tickets * 100) : 0;
                ?>
                <div class="chart-bar">
                    <div class="chart-label"><?php echo htmlspecialchars($item['nombre']); ?></div>
                    <div class="chart-bar-fill" style="width: <?php echo max($porcentaje, 5); ?>%; background: <?php echo $item['color']; ?>">
                        <?php echo $item['total']; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Rankings -->
        <div class="report-grid">
            <!-- Técnicos más activos -->
            <div class="section">
                <h3>Técnicos Más Activos</h3>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Técnico</th>
                            <th>Tickets Asignados</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tecnicos_activos as $tecnico): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tecnico['nombre']); ?></td>
                                <td><strong><?php echo $tecnico['total']; ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Usuarios con más tickets -->
            <div class="section">
                <h3>Usuarios con Más Tickets</h3>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Total Tickets</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios_activos as $usuario): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><strong><?php echo $usuario['total']; ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>