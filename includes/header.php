<?php
// includes/header.php
if (!isset($_SESSION['usuario_id'])) {
    return;
}
?>
<header class="main-header">
    <div class="header-container">
        <div class="header-left">
            <img src="./SoporteNow.png" alt="Logo de SoporteNow" style="width: 150px; height: auto;">
        </div>
        
        <nav class="main-nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="tickets.php" class="nav-link">Tickets</a>
            <?php if (!tieneRol('tecnico')): ?>
                <a href="nuevo_ticket.php" class="nav-link">Nuevo Ticket</a>
            <?php endif; ?>
            <?php if (tieneRol(['admin', 'tecnico'])): ?>
                <a href="solicitudes.php" class="nav-link" style="position: relative;">
                    📋 Solicitudes
                    <?php
                    // Mostrar contador de solicitudes pendientes
                    $pdo_temp = getDBConnection();
                    $stmt_temp = $pdo_temp->prepare("SELECT COUNT(*) FROM solicitudes_ticket WHERE tecnico_id = ? AND estado = 'pendiente'");
                    $stmt_temp->execute([$_SESSION['usuario_id']]);
                    $count_solicitudes = $stmt_temp->fetchColumn();
                    if ($count_solicitudes > 0):
                    ?>
                        <span style="position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                            <?php echo $count_solicitudes; ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <a href="buscar.php" class="nav-link">🔍 Buscar</a>
            <?php if (tieneRol(['admin', 'tecnico'])): ?>
                <a href="reportes.php" class="nav-link">Reportes</a>
            <?php endif; ?>
            <?php if (tieneRol('admin')): ?>
                <a href="admin.php" class="nav-link">Administración</a>
            <?php endif; ?>
        </nav>
        
        <div class="header-right">
            <div class="user-menu">
                <button class="user-btn" onclick="toggleUserMenu()">
                    <span class="user-avatar">👤</span>
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></span>
                    <span class="user-role">(<?php echo ucfirst($_SESSION['usuario_rol']); ?>)</span>
                </button>
                <div class="user-dropdown" id="userDropdown">
                    <a href="perfil.php">Mi Perfil</a>
                    <a href="logout.php">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </div>
</header>