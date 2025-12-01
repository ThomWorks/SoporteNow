<?php
// perfil.php
require_once 'config.php';
requiereAutenticacion();

$pdo = getDBConnection();
$error = '';
$success = '';

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = limpiar($_POST['nombre']);
    $email = limpiar($_POST['email']);
    
    if (empty($nombre) || empty($email)) {
        $error = 'Por favor complete todos los campos';
    } else {
        // Verificar si el email ya existe (excepto el del usuario actual)
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['usuario_id']]);
        
        if ($stmt->fetch()) {
            $error = 'Este email ya está en uso por otro usuario';
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$nombre, $email, $_SESSION['usuario_id']])) {
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_email'] = $email;
                $success = 'Perfil actualizado exitosamente';
                $usuario['nombre'] = $nombre;
                $usuario['email'] = $email;
            } else {
                $error = 'Error al actualizar el perfil';
            }
        }
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_password'])) {
    $password_actual = $_POST['password_actual'];
    $password_nueva = $_POST['password_nueva'];
    $password_confirmar = $_POST['password_confirmar'];
    
    if (empty($password_actual) || empty($password_nueva) || empty($password_confirmar)) {
        $error = 'Complete todos los campos de contraseña';
    } elseif ($password_nueva !== $password_confirmar) {
        $error = 'Las contraseñas nuevas no coinciden';
    } elseif (strlen($password_nueva) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar contraseña actual
        if (password_verify($password_actual, $usuario['password'])) {
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            
            if ($stmt->execute([$password_hash, $_SESSION['usuario_id']])) {
                $success = 'Contraseña actualizada exitosamente';
            } else {
                $error = 'Error al actualizar la contraseña';
            }
        } else {
            $error = 'La contraseña actual es incorrecta';
        }
    }
}

// Obtener estadísticas del usuario
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$total_tickets = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ? AND estado = 'abierto'");
$stmt->execute([$_SESSION['usuario_id']]);
$tickets_abiertos = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE usuario_id = ? AND estado = 'resuelto'");
$stmt->execute([$_SESSION['usuario_id']]);
$tickets_resueltos = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Mi Perfil</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="ticket-detail">
            <div class="ticket-main">
                <!-- Información del perfil -->
                <div class="section">
                    <h2>Información Personal</h2>
                    <form method="POST" action="perfil.php">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nombre">Nombre completo</label>
                                <input type="text" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="actualizar_perfil" class="btn btn-primary">
                            Actualizar Perfil
                        </button>
                    </form>
                </div>
                
                <!-- Cambiar contraseña -->
                <div class="section">
                    <h2>Cambiar Contraseña</h2>
                    <form method="POST" action="perfil.php">
                        <div class="form-group">
                            <label for="password_actual">Contraseña actual</label>
                            <input type="password" id="password_actual" name="password_actual" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password_nueva">Nueva contraseña</label>
                                <input type="password" id="password_nueva" name="password_nueva" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password_confirmar">Confirmar nueva contraseña</label>
                                <input type="password" id="password_confirmar" name="password_confirmar" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="cambiar_password" class="btn btn-primary">
                            Cambiar Contraseña
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="ticket-sidebar">
                <!-- Información de cuenta -->
                <div class="info-card">
                    <h3>Información de Cuenta</h3>
                    <div class="info-item">
                        <strong>Rol</strong>
                        <p>
                            <span class="badge badge-<?php echo $usuario['rol']; ?>">
                                <?php echo ucfirst($usuario['rol']); ?>
                            </span>
                        </p>
                    </div>
                    <div class="info-item">
                        <strong>Miembro desde</strong>
                        <p><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></p>
                    </div>
                </div>
                
                <!-- Estadísticas -->
                <div class="info-card">
                    <h3>Mis Estadísticas</h3>
                    <div class="info-item">
                        <strong>Total de Tickets</strong>
                        <p style="font-size: 24px; color: var(--primary-color);">
                            <?php echo $total_tickets; ?>
                        </p>
                    </div>
                    <div class="info-item">
                        <strong>Tickets Abiertos</strong>
                        <p style="font-size: 20px; color: var(--warning-color);">
                            <?php echo $tickets_abiertos; ?>
                        </p>
                    </div>
                    <div class="info-item">
                        <strong>Tickets Resueltos</strong>
                        <p style="font-size: 20px; color: var(--success-color);">
                            <?php echo $tickets_resueltos; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>