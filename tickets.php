<?php
// tickets.php
require_once 'config.php';
requiereAutenticacion();

$pdo = getDBConnection();

// Filtros
$filtro_estado = $_GET['estado'] ?? '';
$filtro_prioridad = $_GET['prioridad'] ?? '';
$filtro_categoria = $_GET['categoria'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';

// Construir query según el rol del usuario
$where = [];
$params = [];

if (tieneRol('admin')) {
    // Administradores ven todos los tickets
    $sql = "SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
            FROM tickets t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN categorias c ON t.categoria_id = c.id";
} else if (tieneRol('tecnico')) {
    // Técnicos ven: tickets asignados a ellos O tickets con solicitudes pendientes para ellos
    $sql = "SELECT DISTINCT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
            FROM tickets t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN categorias c ON t.categoria_id = c.id
            LEFT JOIN solicitudes_ticket s ON t.id = s.ticket_id
            WHERE (t.tecnico_asignado_id = ? OR (s.tecnico_id = ? AND s.estado = 'pendiente'))";
    $params[] = $_SESSION['usuario_id'];
    $params[] = $_SESSION['usuario_id'];
} else {
    // Usuarios solo ven sus propios tickets
    $sql = "SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
            FROM tickets t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN categorias c ON t.categoria_id = c.id
            WHERE t.usuario_id = ?";
    $params[] = $_SESSION['usuario_id'];
}

if ($filtro_estado) {
    $where[] = "t.estado = ?";
    $params[] = $filtro_estado;
}

if ($filtro_prioridad) {
    $where[] = "t.prioridad = ?";
    $params[] = $filtro_prioridad;
}

if ($filtro_categoria) {
    $where[] = "t.categoria_id = ?";
    $params[] = $filtro_categoria;
}

if ($busqueda) {
    $where[] = "(t.titulo LIKE ? OR t.descripcion LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

if (!empty($where)) {
    $sql .= (strpos($sql, 'WHERE') !== false ? ' AND ' : ' WHERE ') . implode(' AND ', $where);
}

$sql .= " ORDER BY t.fecha_creacion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Obtener categorías para el filtro
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tickets - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=2">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><?php echo tieneRol('admin') ? 'Todos los Tickets' : (tieneRol('tecnico') ? 'Mis Tickets Asignados' : 'Mis Tickets'); ?></h1>
            <?php if (!tieneRol('tecnico')): ?>
                <a href="nuevo_ticket.php" class="btn btn-primary">Nuevo Ticket</a>
            <?php endif; ?>
        </div>
        
        <!-- Filtros -->
        <div class="section">
            <form method="GET" action="tickets.php" class="filters-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="busqueda">Buscar</label>
                        <input type="text" id="busqueda" name="busqueda" 
                               placeholder="Buscar en título o descripción..."
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado">
                            <option value="">Todos</option>
                            <option value="abierto" <?php echo $filtro_estado == 'abierto' ? 'selected' : ''; ?>>Abierto</option>
                            <option value="en_proceso" <?php echo $filtro_estado == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="resuelto" <?php echo $filtro_estado == 'resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                            <option value="cerrado" <?php echo $filtro_estado == 'cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="prioridad">Prioridad</label>
                        <select id="prioridad" name="prioridad">
                            <option value="">Todas</option>
                            <option value="baja" <?php echo $filtro_prioridad == 'baja' ? 'selected' : ''; ?>>Baja</option>
                            <option value="media" <?php echo $filtro_prioridad == 'media' ? 'selected' : ''; ?>>Media</option>
                            <option value="alta" <?php echo $filtro_prioridad == 'alta' ? 'selected' : ''; ?>>Alta</option>
                            <option value="urgente" <?php echo $filtro_prioridad == 'urgente' ? 'selected' : ''; ?>>Urgente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria">Categoría</label>
                        <select id="categoria" name="categoria">
                            <option value="">Todas</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $filtro_categoria == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="tickets.php" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>
        
        <!-- Lista de Tickets -->
        <div class="section">
            <h2>Resultados (<?php echo count($tickets); ?>)</h2>
            
            <div class="tickets-list">
                <?php if (empty($tickets)): ?>
                    <p class="no-data">No se encontraron tickets con los criterios seleccionados</p>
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
                                <?php if ($ticket['categoria_nombre']): ?>
                                    <span class="category-badge" style="background-color: <?php echo $ticket['categoria_color']; ?>">
                                        <?php echo htmlspecialchars($ticket['categoria_nombre']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($ticket['tiene_solicitudes_pendientes'] && !$ticket['tecnico_asignado_id']): ?>
                                    <span class="badge" style="background: #ffc107; color: #000;">⏳ Esperando técnico</span>
                                <?php endif; ?>
                            </div>
                            
                            <h3><?php echo htmlspecialchars($ticket['titulo']); ?></h3>
                            
                            <div class="ticket-meta">
                                <span>👤 <?php echo htmlspecialchars($ticket['usuario_nombre']); ?></span>
                                <span>📅 <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?></span>
                                <span>🔄 <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_actualizacion'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>