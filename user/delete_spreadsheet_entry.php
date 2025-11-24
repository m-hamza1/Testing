<?php
session_start();
include '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['entry_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing entry ID']);
    exit;
}

$entry_id = intval($input['entry_id']);

// Delete entry (only if belongs to user)
$stmt = $conn->prepare("DELETE FROM form_entries WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $entry_id, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(['status' => 'success', 'message' => 'Entry deleted successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Entry not found or unauthorized']);
}
$stmt->close();
