<?php
// buscar.php
require_once 'config.php';
requiereAutenticacion();

$pdo = getDBConnection();
$query = limpiar($_GET['q'] ?? '');
$resultados = [];

if (!empty($query)) {
    // Buscar en tickets
    if (tieneRol(['admin', 'tecnico'])) {
        $stmt = $pdo->prepare("
            SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
            FROM tickets t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN categorias c ON t.categoria_id = c.id
            WHERE t.titulo LIKE ? OR t.descripcion LIKE ?
            ORDER BY t.fecha_creacion DESC
            LIMIT 50
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre, c.color as categoria_color
            FROM tickets t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN categorias c ON t.categoria_id = c.id
            WHERE (t.titulo LIKE ? OR t.descripcion LIKE ?) AND t.usuario_id = ?
            ORDER BY t.fecha_creacion DESC
            LIMIT 50
        ");
    }
    
    $search_param = "%$query%";
    if (tieneRol(['admin', 'tecnico'])) {
        $stmt->execute([$search_param, $search_param]);
    } else {
        $stmt->execute([$search_param, $search_param, $_SESSION['usuario_id']]);
    }
    
    $resultados = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=2">
    <style>
        .search-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        .search-input {
            display: flex;
            gap: 10px;
        }
        .search-input input {
            flex: 1;
            padding: 15px;
            font-size: 16px;
            border: 2px solid var(--border-color);
            border-radius: 5px;
        }
        .search-input input:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        .search-results-count {
            margin: 20px 0;
            color: var(--dark-gray);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Buscar Tickets</h1>
        
        <div class="search-box">
            <form method="GET" action="buscar.php">
                <div class="search-input">
                    <input type="text" 
                           name="q" 
                           placeholder="Buscar en título o descripción..." 
                           value="<?php echo htmlspecialchars($query); ?>"
                           autofocus>
                    <button type="submit" class="btn btn-primary">🔍 Buscar</button>
                </div>
            </form>
        </div>
        
        <?php if (!empty($query)): ?>
            <div class="search-results-count">
                <strong><?php echo count($resultados); ?></strong> resultado(s) encontrado(s) para 
                "<strong><?php echo htmlspecialchars($query); ?></strong>"
            </div>
            
            <div class="section">
                <div class="tickets-list">
                    <?php if (empty($resultados)): ?>
                        <p class="no-data">No se encontraron tickets que coincidan con tu búsqueda</p>
                    <?php else: ?>
                        <?php foreach ($resultados as $ticket): ?>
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
                                </div>
                                
                                <h3><?php echo htmlspecialchars($ticket['titulo']); ?></h3>
                                
                                <p style="color: #666; margin: 10px 0;">
                                    <?php 
                                    $descripcion = htmlspecialchars($ticket['descripcion']);
                                    echo (strlen($descripcion) > 200) ? substr($descripcion, 0, 200) . '...' : $descripcion;
                                    ?>
                                </p>
                                
                                <div class="ticket-meta">
                                    <span>👤 <?php echo htmlspecialchars($ticket['usuario_nombre']); ?></span>
                                    <span>📅 <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>