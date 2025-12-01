<?php
// nuevo_ticket.php - Con soporte para imágenes
require_once 'config.php';
requiereAutenticacion();

if (tieneRol('tecnico')) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
$error = '';
$success = '';

$stmt = $pdo->query("SELECT * FROM categorias ORDER BY nombre");
$categorias = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titulo = limpiar($_POST['titulo']);
    $descripcion = limpiar($_POST['descripcion']);
    $categoria_id = intval($_POST['categoria_id']);
    $prioridad = limpiar($_POST['prioridad']);
    $archivo_adjunto = null;
    $nombre_archivo = null;
    
    // Procesar imagen si existe
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['imagen']['type'], $allowed_types) && $_FILES['imagen']['size'] <= $max_size) {
            $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre_unico = 'ticket_new_' . time() . '_' . uniqid() . '.' . $extension;
            $ruta_destino = UPLOAD_DIR . $nombre_unico;
            
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_destino)) {
                $archivo_adjunto = $nombre_unico;
                $nombre_archivo = $_FILES['imagen']['name'];
            }
        } else {
            $error = 'Archivo no válido. Solo se permiten imágenes (JPG, PNG, GIF, WEBP) de hasta 5MB';
        }
    }
    
    if (empty($error) && (empty($titulo) || empty($descripcion))) {
        $error = 'Por favor complete todos los campos obligatorios';
    } else if (empty($error)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO tickets (usuario_id, categoria_id, titulo, descripcion, prioridad, tiene_solicitudes_pendientes, archivo_adjunto, nombre_archivo) 
                VALUES (?, ?, ?, ?, ?, 1, ?, ?)
            ");
            
            if ($stmt->execute([$_SESSION['usuario_id'], $categoria_id, $titulo, $descripcion, $prioridad, $archivo_adjunto, $nombre_archivo])) {
                $ticket_id = $pdo->lastInsertId();
                
                $stmt = $pdo->query("SELECT id FROM usuarios WHERE rol IN ('admin', 'tecnico')");
                $tecnicos = $stmt->fetchAll();
                
                $stmt = $pdo->prepare("INSERT INTO solicitudes_ticket (ticket_id, tecnico_id) VALUES (?, ?)");
                foreach ($tecnicos as $tecnico) {
                    $stmt->execute([$ticket_id, $tecnico['id']]);
                }
                
                $pdo->commit();
                header('Location: ver_ticket.php?id=' . $ticket_id);
                exit;
            } else {
                $pdo->rollBack();
                $error = 'Error al crear el ticket';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error al crear el ticket: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ticket - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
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
            padding: 12px 24px;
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
            display: block;
            margin-top: 10px;
            color: var(--success-color);
            font-weight: 500;
        }
        
        .preview-image {
            margin-top: 15px;
            max-width: 300px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .preview-container {
            position: relative;
            display: inline-block;
            margin-top: 15px;
        }
        
        .preview-remove {
            position: absolute;
            top: -10px;
            right: -10px;
            background: var(--danger-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-weight: bold;
            transition: var(--transition);
        }
        
        .preview-remove:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Crear Nuevo Ticket</h1>
            <a href="tickets.php" class="btn btn-secondary">Volver a Tickets</a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="nuevo_ticket.php" enctype="multipart/form-data" class="ticket-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="titulo">Título del Ticket *</label>
                        <input type="text" id="titulo" name="titulo" required 
                               placeholder="Resumen breve del problema">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="categoria_id">Categoría *</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Seleccione una categoría</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="prioridad">Prioridad *</label>
                        <select id="prioridad" name="prioridad" required>
                            <option value="baja">Baja</option>
                            <option value="media" selected>Media</option>
                            <option value="alta">Alta</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción del Problema *</label>
                    <textarea id="descripcion" name="descripcion" rows="8" required
                              placeholder="Describa detalladamente el problema que está experimentando"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Adjuntar Imagen (Opcional)</label>
                    <div class="file-input-wrapper">
                        <input type="file" 
                               name="imagen" 
                               id="imagen-input" 
                               accept="image/*"
                               onchange="previewImage(this)">
                        <label for="imagen-input" class="file-input-label">
                            📷 Seleccionar imagen
                        </label>
                    </div>
                    <div id="preview-container"></div>
                    <p style="color: var(--dark-gray); font-size: 14px; margin-top: 5px;">
                        Formatos permitidos: JPG, PNG, GIF, WEBP (máximo 5MB)
                    </p>
                </div>
                
                <div class="alert alert-info">
                    <strong>ℹ️ Información:</strong> Al crear este ticket, se enviará una solicitud a todos los técnicos disponibles. El primer técnico que acepte la solicitud será asignado automáticamente.
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Crear Ticket</button>
                    <a href="tickets.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/main.js"></script>
    <script>
        function previewImage(input) {
            const container = document.getElementById('preview-container');
            container.innerHTML = '';
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const previewDiv = document.createElement('div');
                    previewDiv.className = 'preview-container';
                    
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-image';
                    
                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'preview-remove';
                    removeBtn.innerHTML = '×';
                    removeBtn.onclick = function() {
                        container.innerHTML = '';
                        input.value = '';
                    };
                    
                    previewDiv.appendChild(img);
                    previewDiv.appendChild(removeBtn);
                    container.appendChild(previewDiv);
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>