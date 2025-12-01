<?php
// ver_ticket.php - Con soporte para imágenes
require_once 'config.php';
requiereAutenticacion();

$pdo = getDBConnection();
$ticket_id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

// Obtener ticket
$stmt = $pdo->prepare("
    SELECT t.*, u.nombre as usuario_nombre, u.email as usuario_email,
           c.nombre as categoria_nombre, c.color as categoria_color,
           tec.nombre as tecnico_nombre
    FROM tickets t
    LEFT JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN categorias c ON t.categoria_id = c.id
    LEFT JOIN usuarios tec ON t.tecnico_asignado_id = tec.id
    WHERE t.id = ?
");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: tickets.php');
    exit;
}

// VERIFICAR PERMISOS DE ACCESO
$es_admin = tieneRol('admin');
$es_creador = ($ticket['usuario_id'] == $_SESSION['usuario_id']);
$es_tecnico_asignado = ($ticket['tecnico_asignado_id'] == $_SESSION['usuario_id']);

$tiene_solicitud_pendiente = false;
if (tieneRol(['admin', 'tecnico']) && $ticket['tiene_solicitudes_pendientes']) {
    $stmt = $pdo->prepare("
        SELECT id FROM solicitudes_ticket 
        WHERE ticket_id = ? AND tecnico_id = ? AND estado = 'pendiente'
    ");
    $stmt->execute([$ticket_id, $_SESSION['usuario_id']]);
    $tiene_solicitud_pendiente = $stmt->fetch() ? true : false;
}

$puede_ver = $es_admin || $es_creador || $es_tecnico_asignado || $tiene_solicitud_pendiente;

if (!$puede_ver) {
    header('Location: tickets.php');
    exit;
}

// Obtener respuestas con adjuntos
if (tieneRol(['admin', 'tecnico'])) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nombre as usuario_nombre, u.rol as usuario_rol
        FROM respuestas r
        LEFT JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.ticket_id = ?
        ORDER BY r.fecha_creacion ASC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, u.nombre as usuario_nombre, u.rol as usuario_rol
        FROM respuestas r
        LEFT JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.ticket_id = ? AND r.es_interno = 0
        ORDER BY r.fecha_creacion ASC
    ");
}
$stmt->execute([$ticket_id]);
$respuestas = $stmt->fetchAll();

// Procesar nueva respuesta con imagen
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_respuesta'])) {
    $mensaje = limpiar($_POST['mensaje']);
    $es_interno = isset($_POST['es_interno']) ? 1 : 0;
    $archivo_adjunto = null;
    $nombre_archivo = null;
    
    // Procesar imagen si existe
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['imagen']['type'], $allowed_types) && $_FILES['imagen']['size'] <= $max_size) {
            $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre_unico = 'ticket_' . $ticket_id . '_' . time() . '_' . uniqid() . '.' . $extension;
            $ruta_destino = UPLOAD_DIR . $nombre_unico;
            
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_destino)) {
                $archivo_adjunto = $nombre_unico;
                $nombre_archivo = $_FILES['imagen']['name'];
            }
        } else {
            $error = 'Archivo no válido. Solo se permiten imágenes (JPG, PNG, GIF, WEBP) de hasta 5MB';
        }
    }
    
    if (empty($error) && (!empty($mensaje) || $archivo_adjunto)) {
        $stmt = $pdo->prepare("
            INSERT INTO respuestas (ticket_id, usuario_id, mensaje, es_interno, archivo_adjunto, nombre_archivo) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($stmt->execute([$ticket_id, $_SESSION['usuario_id'], $mensaje, $es_interno, $archivo_adjunto, $nombre_archivo])) {
            $success = 'Respuesta agregada exitosamente';
            header('Location: ver_ticket.php?id=' . $ticket_id);
            exit;
        }
    }
}

// Actualizar estado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_estado'])) {
    if ($es_admin || $es_tecnico_asignado) {
        $nuevo_estado = limpiar($_POST['estado']);
        $stmt = $pdo->prepare("UPDATE tickets SET estado = ? WHERE id = ?");
        if ($stmt->execute([$nuevo_estado, $ticket_id])) {
            header('Location: ver_ticket.php?id=' . $ticket_id);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo $ticket['id']; ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css?v=3">
    <style>
        .image-preview {
            margin: 15px 0;
            max-width: 100%;
        }
        
        .image-preview img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .image-preview img:hover {
            transform: scale(1.02);
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            margin: 15px 0;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--light-gray);
            color: var(--secondary-color);
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .file-input-label:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .file-selected {
            display: inline-block;
            margin-left: 10px;
            color: var(--success-color);
            font-weight: 500;
        }
        
        /* Modal para ver imagen en grande */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            animation: fadeIn 0.3s;
        }
        
        .image-modal.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .image-modal img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 10px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
        }
        
        .image-modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .image-modal-close:hover {
            color: var(--danger-color);
        }
        
        .attachment-info {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            padding: 10px;
            background: var(--light-gray);
            border-radius: 8px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Ticket #<?php echo $ticket['id']; ?></h1>
                <p class="subtitle"><?php echo htmlspecialchars($ticket['titulo']); ?></p>
            </div>
            <a href="<?php echo tieneRol(['admin', 'tecnico']) ? 'tickets.php' : 'index.php'; ?>" class="btn btn-secondary">Volver</a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($ticket['tiene_solicitudes_pendientes'] && !$ticket['tecnico_asignado_id']): ?>
            <div class="alert alert-info">
                ℹ️ Este ticket está esperando que un técnico acepte la solicitud.
            </div>
        <?php endif; ?>
        
        <div class="ticket-detail">
            <div class="ticket-main">
                <div class="ticket-info-card">
                    <div class="ticket-badges">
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
                    
                    <div class="ticket-description">
                        <h3>Descripción</h3>
                        <p><?php echo nl2br(htmlspecialchars($ticket['descripcion'])); ?></p>
                        
                        <?php if ($ticket['archivo_adjunto']): ?>
                            <div class="image-preview">
                                <img src="uploads/<?php echo $ticket['archivo_adjunto']; ?>" 
                                     alt="Adjunto del ticket"
                                     onclick="openImageModal(this.src)">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="responses-section">
                    <h3>Respuestas (<?php echo count($respuestas); ?>)</h3>
                    
                    <div class="responses-list">
                        <?php foreach ($respuestas as $respuesta): ?>
                            <div class="response-item <?php echo $respuesta['es_interno'] ? 'response-internal' : ''; ?>">
                                <div class="response-header">
                                    <strong><?php echo htmlspecialchars($respuesta['usuario_nombre']); ?></strong>
                                    <span class="badge badge-<?php echo $respuesta['usuario_rol']; ?>">
                                        <?php echo ucfirst($respuesta['usuario_rol']); ?>
                                    </span>
                                    <?php if ($respuesta['es_interno']): ?>
                                        <span class="badge badge-internal">Interno</span>
                                    <?php endif; ?>
                                    <span class="response-date">
                                        <?php echo date('d/m/Y H:i', strtotime($respuesta['fecha_creacion'])); ?>
                                    </span>
                                </div>
                                <div class="response-body">
                                    <?php if ($respuesta['mensaje']): ?>
                                        <?php echo nl2br(htmlspecialchars($respuesta['mensaje'])); ?>
                                    <?php endif; ?>
                                    
                                    <?php if ($respuesta['archivo_adjunto']): ?>
                                        <div class="image-preview">
                                            <img src="uploads/<?php echo $respuesta['archivo_adjunto']; ?>" 
                                                 alt="<?php echo htmlspecialchars($respuesta['nombre_archivo']); ?>"
                                                 onclick="openImageModal(this.src)">
                                            <div class="attachment-info">
                                                📎 <?php echo htmlspecialchars($respuesta['nombre_archivo']); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($ticket['estado'] != 'cerrado' && ($es_admin || $es_creador || $es_tecnico_asignado)): ?>
                        <div class="response-form">
                            <h4>Agregar Respuesta</h4>
                            <form method="POST" action="ver_ticket.php?id=<?php echo $ticket_id; ?>" enctype="multipart/form-data">
                                <textarea name="mensaje" rows="4" placeholder="Escribe tu respuesta..."></textarea>
                                
                                <div class="file-input-wrapper">
                                    <input type="file" 
                                           name="imagen" 
                                           id="imagen-input" 
                                           accept="image/*"
                                           onchange="updateFileName(this)">
                                    <label for="imagen-input" class="file-input-label">
                                        📷 Adjuntar imagen
                                    </label>
                                    <span class="file-selected" id="file-selected"></span>
                                </div>
                                
                                <?php if (tieneRol(['admin', 'tecnico'])): ?>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="es_interno">
                                        Nota interna (solo visible para técnicos)
                                    </label>
                                <?php endif; ?>
                                
                                <button type="submit" name="agregar_respuesta" class="btn btn-primary">
                                    Enviar Respuesta
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="ticket-sidebar">
                <div class="info-card">
                    <h3>Información</h3>
                    <div class="info-item">
                        <strong>Usuario:</strong>
                        <p><?php echo htmlspecialchars($ticket['usuario_nombre']); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Email:</strong>
                        <p><?php echo htmlspecialchars($ticket['usuario_email']); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Creado:</strong>
                        <p><?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Actualizado:</strong>
                        <p><?php echo date('d/m/Y H:i', strtotime($ticket['fecha_actualizacion'])); ?></p>
                    </div>
                    <?php if ($ticket['tecnico_nombre']): ?>
                        <div class="info-item">
                            <strong>Asignado a:</strong>
                            <p><?php echo htmlspecialchars($ticket['tecnico_nombre']); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="info-item">
                            <strong>Asignado a:</strong>
                            <p style="color: var(--warning-color);">⏳ Esperando asignación</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($es_admin || $es_tecnico_asignado): ?>
                    <div class="info-card">
                        <h3>Acciones</h3>
                        <form method="POST" action="ver_ticket.php?id=<?php echo $ticket_id; ?>">
                            <div class="form-group">
                                <label>Cambiar Estado</label>
                                <select name="estado" class="form-control">
                                    <option value="abierto" <?php echo $ticket['estado'] == 'abierto' ? 'selected' : ''; ?>>Abierto</option>
                                    <option value="en_proceso" <?php echo $ticket['estado'] == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                                    <option value="resuelto" <?php echo $ticket['estado'] == 'resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                                    <option value="cerrado" <?php echo $ticket['estado'] == 'cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                                </select>
                            </div>
                            <button type="submit" name="actualizar_estado" class="btn btn-primary btn-block">
                                Actualizar Estado
                            </button>
                        </form>
                        
                        <?php if ($es_admin): ?>
                            <div style="margin-top: 15px;">
                                <a href="asignar_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-secondary btn-block">
                                    <?php echo $ticket['tecnico_nombre'] ? 'Reasignar' : 'Asignar'; ?> Técnico
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($tiene_solicitud_pendiente): ?>
                    <div class="info-card" style="border: 2px solid var(--warning-color);">
                        <h3>⚠️ Solicitud Pendiente</h3>
                        <p style="margin-bottom: 15px;">Tienes una solicitud pendiente para este ticket.</p>
                        <a href="solicitudes.php" class="btn btn-primary btn-block">
                            Ver Solicitudes
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal para ver imagen en grande -->
    <div class="image-modal" id="imageModal" onclick="closeImageModal()">
        <span class="image-modal-close">&times;</span>
        <img id="modalImage" src="" alt="Imagen ampliada">
    </div>
    
    <script src="js/main.js"></script>
    <script>
        function updateFileName(input) {
            const fileSelected = document.getElementById('file-selected');
            if (input.files && input.files[0]) {
                fileSelected.textContent = '✓ ' + input.files[0].name;
            } else {
                fileSelected.textContent = '';
            }
        }
        
        function openImageModal(src) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.classList.add('active');
            modalImg.src = src;
            document.body.style.overflow = 'hidden';
        }
        
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Cerrar modal con tecla ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });
    </script>
</body>
</html>