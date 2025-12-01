<?php
// asignar_ticket.php
require_once 'config.php';
requiereAutenticacion();

if (!tieneRol(['admin', 'tecnico'])) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
$ticket_id = intval($_GET['id'] ?? 0);

// Obtener ticket
$stmt = $pdo->prepare("
    SELECT t.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre
    FROM tickets t
    LEFT JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN categorias c ON t.categoria_id = c.id
    WHERE t.id = ?
");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: tickets.php');
    exit;
}

// Procesar asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tecnico_id = intval($_POST['tecnico_id']);
    
    $stmt = $pdo->prepare("UPDATE tickets SET tecnico_asignado_id = ?, estado = 'en_proceso' WHERE id = ?");
    if ($stmt->execute([$tecnico_id, $ticket_id])) {
        header('Location: ver_ticket.php?id=' . $ticket_id);
        exit;
    }
}

// Obtener lista de técnicos
$stmt = $pdo->query("SELECT id, nombre, email FROM usuarios WHERE rol IN ('admin', 'tecnico') ORDER BY nombre");
$tecnicos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Ticket - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Asignar Ticket #<?php echo $ticket['id']; ?></h1>
            <a href="ver_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-secondary">Volver</a>
        </div>
        
        <div class="form-container">
            <div class="ticket-info-card" style="margin-bottom: 30px;">
                <h3><?php echo htmlspecialchars($ticket['titulo']); ?></h3>
                <p><strong>Usuario:</strong> <?php echo htmlspecialchars($ticket['usuario_nombre']); ?></p>
                <p><strong>Categoría:</strong> <?php echo htmlspecialchars($ticket['categoria_nombre']); ?></p>
                <p><strong>Prioridad:</strong> 
                    <span class="badge badge-prioridad-<?php echo $ticket['prioridad']; ?>">
                        <?php echo ucfirst($ticket['prioridad']); ?>
                    </span>
                </p>
            </div>
            
            <form method="POST" action="asignar_ticket.php?id=<?php echo $ticket_id; ?>">
                <div class="form-group">
                    <label for="tecnico_id">Seleccionar Técnico</label>
                    <select id="tecnico_id" name="tecnico_id" required>
                        <option value="">-- Seleccione un técnico --</option>
                        <?php foreach ($tecnicos as $tecnico): ?>
                            <option value="<?php echo $tecnico['id']; ?>" 
                                    <?php echo ($ticket['tecnico_asignado_id'] == $tecnico['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tecnico['nombre']); ?> 
                                (<?php echo htmlspecialchars($tecnico['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Asignar Técnico</button>
                    <a href="ver_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>