<?php
// admin.php
require_once 'config.php';
requiereAutenticacion();

if (!tieneRol('admin')) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
$mensaje = '';
$error = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    // Agregar categoría
    if ($accion == 'agregar_categoria') {
        $nombre = limpiar($_POST['nombre']);
        $descripcion = limpiar($_POST['descripcion']);
        $color = limpiar($_POST['color']);
        
        if (!empty($nombre)) {
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, color) VALUES (?, ?, ?)");
            if ($stmt->execute([$nombre, $descripcion, $color])) {
                $mensaje = 'Categoría agregada exitosamente';
            } else {
                $error = 'Error al agregar la categoría';
            }
        }
    }
    
    // Cambiar rol de usuario
    if ($accion == 'cambiar_rol') {
        $usuario_id = intval($_POST['usuario_id']);
        $nuevo_rol = limpiar($_POST['nuevo_rol']);
        
        if ($usuario_id != $_SESSION['usuario_id']) {
            $stmt = $pdo->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
            if ($stmt->execute([$nuevo_rol, $usuario_id])) {
                $mensaje = 'Rol actualizado exitosamente';
            } else {
                $error = 'Error al actualizar el rol';
            }
        } else {
            $error = 'No puedes cambiar tu propio rol';
        }
    }
    
    // Eliminar categoría
    if ($accion == 'eliminar_categoria') {
        $categoria_id = intval($_POST['categoria_id']);
        $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = ?");
        if ($stmt->execute([$categoria_id])) {
            $mensaje = 'Categoría eliminada';
        }
    }
}

// Obtener datos
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY fecha_registro DESC")->fetchAll();
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();

// Estadísticas
$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_tickets = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
$total_categorias = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .admin-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--border-color);
        }
        .admin-tab {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: var(--dark-gray);
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        .admin-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .admin-tab:hover {
            color: var(--primary-color);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .users-table, .categories-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .users-table th, .users-table td,
        .categories-table th, .categories-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        .users-table th, .categories-table th {
            background: var(--light-gray);
            font-weight: 600;
        }
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 5px;
            display: inline-block;
            border: 1px solid var(--border-color);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Panel de Administración</h1>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-success"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $total_usuarios; ?></h3>
                    <p>Usuarios</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎫</div>
                <div class="stat-info">
                    <h3><?php echo $total_tickets; ?></h3>
                    <p>Tickets</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📁</div>
                <div class="stat-info">
                    <h3><?php echo $total_categorias; ?></h3>
                    <p>Categorías</p>
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="section">
            <div class="admin-tabs">
                <button class="admin-tab active" onclick="cambiarTab('usuarios')">Usuarios</button>
                <button class="admin-tab" onclick="cambiarTab('categorias')">Categorías</button>
            </div>
            
            <!-- Tab Usuarios -->
            <div id="tab-usuarios" class="tab-content active">
                <h2>Gestión de Usuarios</h2>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $usuario['rol']; ?>">
                                        <?php echo ucfirst($usuario['rol']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                <td>
                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="cambiar_rol">
                                            <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                            <select name="nuevo_rol" onchange="this.form.submit()">
                                                <option value="usuario" <?php echo $usuario['rol'] == 'usuario' ? 'selected' : ''; ?>>Usuario</option>
                                                <option value="tecnico" <?php echo $usuario['rol'] == 'tecnico' ? 'selected' : ''; ?>>Técnico</option>
                                                <option value="admin" <?php echo $usuario['rol'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                        </form>
                                    <?php else: ?>
                                        <em>Tú mismo</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Tab Categorías -->
            <div id="tab-categorias" class="tab-content">
                <h2>Gestión de Categorías</h2>
                
                <div class="form-container" style="margin-bottom: 30px;">
                    <h3>Agregar Nueva Categoría</h3>
                    <form method="POST">
                        <input type="hidden" name="accion" value="agregar_categoria">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nombre">Nombre</label>
                                <input type="text" id="nombre" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label for="color">Color</label>
                                <input type="color" id="color" name="color" value="#3498db">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Agregar Categoría</button>
                    </form>
                </div>
                
                <table class="categories-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Color</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td><?php echo $cat['id']; ?></td>
                                <td>
                                    <span class="color-preview" style="background-color: <?php echo $cat['color']; ?>"></span>
                                </td>
                                <td><?php echo htmlspecialchars($cat['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($cat['descripcion']); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmarEliminacion('¿Eliminar esta categoría?')">
                                        <input type="hidden" name="accion" value="eliminar_categoria">
                                        <input type="hidden" name="categoria_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 5px 10px;">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
    <script>
        function cambiarTab(tab) {
            // Ocultar todos los tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.admin-tab').forEach(tabBtn => {
                tabBtn.classList.remove('active');
            });
            
            // Mostrar el tab seleccionado
            document.getElementById('tab-' + tab).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>