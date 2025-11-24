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

if (!isset($input['form_id']) || !isset($input['entry_data'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

$form_id = intval($input['form_id']);
$entry_data = $input['entry_data'];

// Validate form assignment
$stmt = $conn->prepare("SELECT f.id FROM forms f INNER JOIN users u ON u.form_id = f.id WHERE f.id = ? AND u.id = ?");
$stmt->bind_param("ii", $form_id, $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Form not assigned to user']);
    exit;
}
$stmt->close();

// Save entry
$entry_json = json_encode($entry_data);
$stmt = $conn->prepare("INSERT INTO form_entries (form_id, user_id, entry_data) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $form_id, $user_id, $entry_json);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Entry saved successfully', 'entry_id' => $conn->insert_id]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save entry']);
}
$stmt->close();
