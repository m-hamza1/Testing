<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: forms-list.php");
    exit;
}

$form_id = intval($_GET['id']);
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get form details
$stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
$stmt->bind_param("i", $form_id);
$stmt->execute();
$form = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$form) {
    header("Location: forms-list.php");
    exit;
}

// Prepare search condition
$search_condition = '';
$search_params = [$form_id];
$param_types = 'i';

if (!empty($search)) {
    $search_condition = " AND (u.username LIKE ? OR u.email LIKE ?)";
    $search_params[] = "%$search%";
    $search_params[] = "%$search%";
    $param_types .= 'ss';
}

// Get all entries
$stmt = $conn->prepare("
    SELECT 
        fe.id,
        fe.entry_data,
        fe.created_at,
        fe.updated_at,
        u.username,
        u.email,
        u.company_name
    FROM form_entries fe
    INNER JOIN users u ON fe.user_id = u.id
    WHERE fe.form_id = ?" . $search_condition . "
    ORDER BY fe.created_at DESC
");

$stmt->bind_param($param_types, ...$search_params);
$stmt->execute();
$entries = $stmt->get_result();
$stmt->close();

// Set headers for CSV download
$filename = 'form_entries_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $form['title']) . '_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Get form structure for headers
$form_json = json_decode($form['form_json'], true);
$headers = ['ID', 'Username', 'Email', 'Company', 'Submitted Date', 'Last Updated'];

// Add form field headers
$field_headers = [];
if (!empty($form_json['body'])) {
    foreach ($form_json['body'] as $row) {
        if (isset($row['columns'])) {
            foreach ($row['columns'] as $column) {
                if (is_array($column)) {
                    foreach ($column as $field) {
                        if (is_array($field) && isset($field['label'])) {
                            $field_headers[] = $field['label'];
                        }
                    }
                }
            }
        }
    }
}

$headers = array_merge($headers, $field_headers);

// Write CSV header
fputcsv($output, $headers);

// Write data rows
while ($entry = $entries->fetch_assoc()) {
    $entry_data = json_decode($entry['entry_data'], true) ?: [];
    
    $row = [
        $entry['id'],
        $entry['username'],
        $entry['email'],
        $entry['company_name'] ?: 'N/A',
        date('Y-m-d H:i:s', strtotime($entry['created_at'])),
        date('Y-m-d H:i:s', strtotime($entry['updated_at']))
    ];
    
    // Add form field values
    $field_counter = 0;
    foreach ($field_headers as $field_header) {
        $field_name = "field_" . $field_counter++;
        $value = isset($entry_data[$field_name]) ? $entry_data[$field_name] : '';
        
        // Clean up value for CSV
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        $value = strip_tags($value); // Remove HTML tags
        $value = str_replace(["\r", "\n"], ' ', $value); // Replace line breaks
        
        $row[] = $value;
    }
    
    fputcsv($output, $row);
}

fclose($output);
exit;
?>