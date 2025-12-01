<?php
// api/actualizar_ticket.php
header('Content-Type: application/json');
require_once '../config.php';

if (!estaAutenticado()) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = intval($data['ticket_id'] ?? 0);
$estado = limpiar($data['estado'] ?? '');

if (!$ticket_id || !$estado) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Verificar que el estado sea válido
$estados_validos = ['abierto', 'en_proceso', 'resuelto', 'cerrado'];
if (!in_array($estado, $estados_validos)) {
    echo json_encode(['success' => false, 'message' => 'Estado no válido']);
    exit;
}

// Solo admins y técnicos pueden cambiar estados
if (!tieneRol(['admin', 'tecnico'])) {
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Si el estado es cerrado, actualizar fecha de cierre
    if ($estado == 'cerrado') {
        $stmt = $pdo->prepare("UPDATE tickets SET estado = ?, fecha_cierre = NOW() WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE tickets SET estado = ?, fecha_cierre = NULL WHERE id = ?");
    }
    
    if ($stmt->execute([$estado, $ticket_id])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Ticket actualizado exitosamente',
            'estado' => $estado
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}
?>