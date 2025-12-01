<?php
// index.php
require_once 'config.php';
requiereAutenticacion();

$pdo = getDBConnection();

// Obtener estadísticas según el rol
$stats = [];

if (tieneRol('admin')) {
    // Admins ven todos los tickets
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets");
    $stats['total'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE estado = 'abierto'");
    $stats['abiertos'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE estado = 'en_proceso'");
    $stats['en_proceso'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE estado = 'resuelto'");
    $stats['resueltos'] = $stmt->fetch()['total'];
    
    // Tickets sin asignar
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tickets WHERE tecnico_asignado_id IS NULL");
    $stats['sin_asignar'] = $stmt->fetch()['total'];
    
} else if (tieneRol('tecnico')) {
    // Técnicos ven sus tickets asignados
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE tecnico_asignado_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['mis_tickets'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE tecnico_asignado_id = ? AND estado = 'en_proceso'");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['en_proceso'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE tecnico_asignado_id = ? AND estado = 'resuelto'");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['resueltos'] = $stmt->fetch()['total'];
    
    // Solicitudes pendientes
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM solicitudes_ticket WHERE tecnico_id = ? AND estado = 'pendiente'");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['solicitudes_pendientes'] = $stmt->fetch()['total'];
    
} else {
    // Usuarios ven solo sus tickets
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['mis_tickets'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ? AND estado = 'abierto'");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['abiertos'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ? AND estado = 'en_proceso'");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats['en_proceso'] = $stmt->fetch()['total'];
}

// Obtener tickets recientes según el rol
$limite = 10;
if (tieneRol('admin')) {
    $stmt = $pdo->prepare("
        SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color,
               tec.nombre as tecnico_nombre
        FROM tickets t
        LEFT JOIN usuarios u ON t.usuario_id = u.id
        LEFT JOIN categorias c ON t.categoria_id = c.id
        LEFT JOIN usuarios tec ON t.tecnico_asignado_id = tec.id
        ORDER BY t.fecha_creacion DESC
        LIMIT :limite
    ");
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();
} else if (tieneRol('tecnico')) {
    // Técnicos ven tickets asignados y tickets con solicitudes pendientes
    $stmt = $pdo->prepare("
        SELECT DISTINCT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color,
               tec.nombre as tecnico_nombre
        FROM tickets t
        LEFT JOIN usuarios u ON t.usuario_id = u.id
        LEFT JOIN categorias c ON t.categoria_id = c.id
        LEFT JOIN usuarios tec ON t.tecnico_asignado_id = tec.id
        LEFT JOIN solicitudes_ticket s ON t.id = s.ticket_id
        WHERE t.tecnico_asignado_id = :usuario_id 
           OR (s.tecnico_id = :usuario_id AND s.estado = 'pendiente')
        ORDER BY t.fecha_creacion DESC
        LIMIT :limite
    ");
    $stmt->bindValue(':usuario_id', $_SESSION['usuario_id'], PDO::PARAM_INT);
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("
        SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color,
               tec.nombre as tecnico_nombre
        FROM tickets t
        LEFT JOIN usuarios u ON t.usuario_id = u.id
        LEFT JOIN categorias c ON t.categoria_id = c.id
        LEFT JOIN usuarios tec ON t.tecnico_asignado_id = tec.id
        WHERE t.usuario_id = :usuario_id
        ORDER BY t.fecha_creacion DESC
        LIMIT :limite
    ");
    $stmt->bindValue(':usuario_id', $_SESSION['usuario_id'], PDO::PARAM_INT);
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();
}
$tickets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=2">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard">
            <h1>Panel de Control</h1>
            
            <div class="stats-grid">
                <?php if (tieneRol('admin')): ?>
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total Tickets</p>
                        </div>
                    </div>
                    <div class="stat-card stat-open">
                        <div class="stat-icon">🎫</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['abiertos']; ?></h3>
                            <p>Abiertos</p>
                        </div>
                    </div>
                    <div class="stat-card stat-process">
                        <div class="stat-icon">⚙️</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['en_proceso']; ?></h3>
                            <p>En Proceso</p>
                        </div>
                    </div>
                    <div class="stat-card stat-resolved">
                        <div class="stat-icon">✅</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['resueltos']; ?></h3>
                            <p>Resueltos</p>
                        </div>
                    </div>
                    <div class="stat-card" style="border-left: 4px solid #ffc107;">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['sin_asignar']; ?></h3>
                            <p>Sin Asignar</p>
                        </div>
                    </div>
                    
                <?php elseif (tieneRol('tecnico')): ?>
                    <div class="stat-card">
                        <div class="stat-icon">🎫</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['mis_tickets']; ?></h3>
                            <p>Mis Tickets Asignados</p>
                        </div>
                    </div>
                    <div class="stat-card stat-process">
                        <div class="stat-icon">⚙️</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['en_proceso']; ?></h3>
                            <p>En Proceso</p>
                        </div>
                    </div>
                    <div class="stat-card stat-resolved">
                        <div class="stat-icon">✅</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['resueltos']; ?></h3>
                            <p>Resueltos</p>
                        </div>
                    </div>
                    <div class="stat-card" style="border-left: 4px solid #ffc107; cursor: pointer;" onclick="window.location.href='solicitudes.php'">
                        <div class="stat-icon">📋</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['solicitudes_pendientes']; ?></h3>
                            <p>Solicitudes Pendientes</p>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="stat-card">
                        <div class="stat-icon">🎫</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['mis_tickets']; ?></h3>
                            <p>Mis Tickets</p>
                        </div>
                    </div>
                    <div class="stat-card stat-open">
                        <div class="stat-icon">📝</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['abiertos']; ?></h3>
                            <p>Abiertos</p>
                        </div>
                    </div>
                    <div class="stat-card stat-process">
                        <div class="stat-icon">⚙️</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['en_proceso']; ?></h3>
                            <p>En Proceso</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (tieneRol('tecnico') && $stats['solicitudes_pendientes'] > 0): ?>
                <div class="alert alert-info" style="margin-bottom: 30px;">
                    <strong>📋 Tienes <?php echo $stats['solicitudes_pendientes']; ?> solicitud(es) de ticket pendiente(s).</strong>
                    <a href="solicitudes.php" style="color: var(--primary-color); text-decoration: underline; margin-left: 10px;">Ver solicitudes</a>
                </div>
            <?php endif; ?>
            
            <div class="section">
                <div class="section-header">
                    <h2>Tickets Recientes</h2>
                    <?php if (!tieneRol('tecnico')): ?>
                        <a href="nuevo_ticket.php" class="btn btn-primary">Nuevo Ticket</a>
                    <?php endif; ?>
                </div>
                
                <div class="tickets-list">
                    <?php if (empty($tickets)): ?>
                        <p class="no-data">No hay tickets disponibles</p>
                    <?php else: ?>
                        <?php foreach ($tickets as $ticket): ?>
                            <div class="ticket-item" onclick="window.location.href='ver_ticket.php?id=<?php echo $ticket['id']; ?>'">
                                <div class="ticket-header">
                                    <span class="ticket-id">#<?php echo $ticket['id']; ?></span>
                                    <span class="badge badge-<?php echo $ticket['estado']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['estado'])); ?>
                                    </span>
                                    <span class="badge badge-prioridad-<?php echo $ticket['prioridad']; ?>">
                                        <?php echo ucfirst($ticket['prioridad']); ?>
                                    </span>
                                    <?php if ($ticket['tiene_solicitudes_pendientes'] && !$ticket['tecnico_asignado_id']): ?>
                                        <span class="badge" style="background: #ffc107; color: #000;">⏳ Esperando técnico</span>
                                    <?php endif; ?>
                                </div>
                                <h3><?php echo htmlspecialchars($ticket['titulo']); ?></h3>
                                <div class="ticket-meta">
                                    <span>👤 <?php echo htmlspecialchars($ticket['usuario_nombre']); ?></span>
                                    <?php if ($ticket['categoria_nombre']): ?>
                                        <span class="category-badge" style="background-color: <?php echo $ticket['categoria_color']; ?>">
                                            <?php echo htmlspecialchars($ticket['categoria_nombre']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($ticket['tecnico_nombre']): ?>
                                        <span>🔧 <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?></span>
                                    <?php endif; ?>
                                    <span>📅 <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="text-center" style="margin-top: 20px;">
                    <a href="tickets.php" class="btn btn-secondary">Ver Todos los Tickets</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>