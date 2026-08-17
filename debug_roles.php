<?php
header('Content-Type: application/json');
include 'api/core/Database.php';
try {
    $db = conectarBD();
    $stmt = $db->query("SELECT id, nombre FROM roles");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
