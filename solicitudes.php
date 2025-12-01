<?php
// solicitudes.php
require_once 'config.php';
requiereAutenticacion();

if (!tieneRol(['admin', 'tecnico'])) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
$mensaje = '';
$error = '';

// Procesar aceptación o rechazo de solicitud
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $solicitud_id = intval($_POST['solicitud_id']);
    $accion = $_POST['accion']; // 'aceptar' o 'rechazar'
    
    try {
        $pdo->beginTransaction();
        
        // Obtener la solicitud
        $stmt = $pdo->prepare("
            SELECT s.*, t.titulo, t.tiene_solicitudes_pendientes
            FROM solicitudes_ticket s
            JOIN tickets t ON s.ticket_id = t.id
            WHERE s.id = ? AND s.tecnico_id = ? AND s.estado = 'pendiente'
        ");
        $stmt->execute([$solicitud_id, $_SESSION['usuario_id']]);
        $solicitud = $stmt->fetch();
        
        if (!$solicitud) {
            throw new Exception('Solicitud no encontrada o ya procesada');
        }
        
        if ($accion == 'aceptar') {
            // Verificar si el ticket ya fue asignado a otro técnico
            $stmt = $pdo->prepare("SELECT tecnico_asignado_id FROM tickets WHERE id = ?");
            $stmt->execute([$solicitud['ticket_id']]);
            $ticket = $stmt->fetch();
            
            if ($ticket['tecnico_asignado_id']) {
                throw new Exception('Este ticket ya fue asignado a otro técnico');
            }
            
            // Aceptar la solicitud
            $stmt = $pdo->prepare("
                UPDATE solicitudes_ticket 
                SET estado = 'aceptada', fecha_respuesta = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$solicitud_id]);
            
            // Asignar el técnico al ticket
            $stmt = $pdo->prepare("
                UPDATE tickets 
                SET tecnico_asignado_id = ?, 
                    estado = 'en_proceso', 
                    tiene_solicitudes_pendientes = 0 
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['usuario_id'], $solicitud['ticket_id']]);
            
            // Rechazar todas las demás solicitudes pendientes para este ticket
            $stmt = $pdo->prepare("
                UPDATE solicitudes_ticket 
                SET estado = 'rechazada', fecha_respuesta = NOW() 
                WHERE ticket_id = ? AND id != ? AND estado = 'pendiente'
            ");
            $stmt->execute([$solicitud['ticket_id'], $solicitud_id]);
            
            $mensaje = 'Solicitud aceptada. El ticket ha sido asignado a ti.';
            
        } else if ($accion == 'rechazar') {
            // Rechazar la solicitud
            $stmt = $pdo->prepare("
                UPDATE solicitudes_ticket 
                SET estado = 'rechazada', fecha_respuesta = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$solicitud_id]);
            
            $mensaje = 'Solicitud rechazada.';
        }
        
        $pdo->commit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Obtener solicitudes pendientes para el técnico actual
$stmt = $pdo->prepare("
    SELECT s.*, t.id as ticket_id, t.titulo, t.descripcion, t.prioridad, t.estado as ticket_estado,
           u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
    FROM solicitudes_ticket s
    JOIN tickets t ON s.ticket_id = t.id
    JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN categorias c ON t.categoria_id = c.id
    WHERE s.tecnico_id = ? AND s.estado = 'pendiente'
    ORDER BY s.fecha_creacion DESC
");
$stmt->execute([$_SESSION['usuario_id']]);
$solicitudes_pendientes = $stmt->fetchAll();

// Obtener historial de solicitudes
$stmt = $pdo->prepare("
    SELECT s.*, t.id as ticket_id, t.titulo, t.prioridad, 
           u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
    FROM solicitudes_ticket s
    JOIN tickets t ON s.ticket_id = t.id
    JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN categorias c ON t.categoria_id = c.id
    WHERE s.tecnico_id = ? AND s.estado != 'pendiente'
    ORDER BY s.fecha_respuesta DESC
    LIMIT 20
");
$stmt->execute([$_SESSION['usuario_id']]);
$historial = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes de Tickets - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=2">
    <style>
        .solicitud-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
        }
        .solicitud-card.urgente {
            border-left-color: #dc3545;
        }
        .solicitud-card.alta {
            border-left-color: #e74c3c;
        }
        .solicitud-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .solicitud-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .solicitud-info {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--border-color);
        }
        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: var(--dark-gray);
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Solicitudes de Tickets</h1>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-success"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab active" onclick="cambiarTab('pendientes')">
                Pendientes (<?php echo count($solicitudes_pendientes); ?>)
            </button>
            <button class="tab" onclick="cambiarTab('historial')">
                Historial
            </button>
        </div>
        
        <!-- Tab Pendientes -->
        <div id="tab-pendientes" class="tab-content active">
            <?php if (empty($solicitudes_pendientes)): ?>
                <div class="no-data">
                    <p style="font-size: 48px; margin-bottom: 20px;">✅</p>
                    <p>No tienes solicitudes pendientes en este momento.</p>
                </div>
            <?php else: ?>
                <?php foreach ($solicitudes_pendientes as $solicitud): ?>
                    <div class="solicitud-card <?php echo $solicitud['prioridad']; ?>">
                        <div class="solicitud-header">
                            <div>
                                <h3>
                                    <a href="ver_ticket.php?id=<?php echo $solicitud['ticket_id']; ?>">
                                        #<?php echo $solicitud['ticket_id']; ?> - <?php echo htmlspecialchars($solicitud['titulo']); ?>
                                    </a>
                                </h3>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <span class="badge badge-prioridad-<?php echo $solicitud['prioridad']; ?>">
                                    <?php echo ucfirst($solicitud['prioridad']); ?>
                                </span>
                                <?php if ($solicitud['categoria_nombre']): ?>
                                    <span class="category-badge" style="background-color: <?php echo $solicitud['categoria_color']; ?>">
                                        <?php echo htmlspecialchars($solicitud['categoria_nombre']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <p style="color: #555; margin: 15px 0;">
                            <?php 
                            $desc = htmlspecialchars($solicitud['descripcion']);
                            echo strlen($desc) > 200 ? substr($desc, 0, 200) . '...' : $desc;
                            ?>
                        </p>
                        
                        <div class="solicitud-info">
                            <span>👤 Usuario: <strong><?php echo htmlspecialchars($solicitud['usuario_nombre']); ?></strong></span>
                            <span style="margin-left: 20px;">📅 Creado: <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_creacion'])); ?></span>
                        </div>
                        
                        <div class="solicitud-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['id']; ?>">
                                <input type="hidden" name="accion" value="aceptar">
                                <button type="submit" class="btn btn-success" onclick="return confirm('¿Deseas aceptar este ticket? Se te asignará automáticamente.')">
                                    ✅ Aceptar Solicitud
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['id']; ?>">
                                <input type="hidden" name="accion" value="rechazar">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('¿Estás seguro de rechazar esta solicitud?')">
                                    ❌ Rechazar
                                </button>
                            </form>
                            
                            <a href="ver_ticket.php?id=<?php echo $solicitud['ticket_id']; ?>" class="btn btn-secondary">
                                👁️ Ver Detalles
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Tab Historial -->
        <div id="tab-historial" class="tab-content">
            <?php if (empty($historial)): ?>
                <div class="no-data">
                    <p>No hay historial de solicitudes.</p>
                </div>
            <?php else: ?>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Título</th>
                            <th>Usuario</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th>Fecha Respuesta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $item): ?>
                            <tr>
                                <td>
                                    <a href="ver_ticket.php?id=<?php echo $item['ticket_id']; ?>">
                                        #<?php echo $item['ticket_id']; ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($item['titulo']); ?></td>
                                <td><?php echo htmlspecialchars($item['usuario_nombre']); ?></td>
                                <td>
                                    <?php if ($item['categoria_nombre']): ?>
                                        <span class="category-badge" style="background-color: <?php echo $item['categoria_color']; ?>">
                                            <?php echo htmlspecialchars($item['categoria_nombre']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $item['estado'] == 'aceptada' ? 'success' : 'secondary'; ?>">
                                        <?php echo $item['estado'] == 'aceptada' ? '✅ Aceptada' : '❌ Rechazada'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($item['fecha_respuesta'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="js/main.js"></script>
    <script>
        function cambiarTab(tab) {
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tabBtn => {
                tabBtn.classList.remove('active');
            });
            
            document.getElementById('tab-' + tab).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>