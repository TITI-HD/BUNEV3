<?php
/**
 * Controller for Death Records Autocomplete
 */

// Configuration
$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_deces';
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

// Inputs from JavaScript
$term = $_GET['term'] ?? '';
$column = $_GET['column'] ?? '';

// Security: Define which columns are safe to query
$allowedColumns = ['nom_defunt', 'lieu_deces', 'profession_defunt']; 

if (!in_array($column, $allowedColumns) || strlen($term) < 2) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

// Build the request
$queryParams = http_build_query([
    $column   => "ilike.*$term*",
    'select'  => $column,
    'limit'   => '5'
]);

// Initialize cURL
$ch = curl_init("$supabaseUrl?$queryParams");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $anonKey",
    "Authorization: Bearer $anonKey",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Output JSON response
header('Content-Type: application/json');
if ($httpCode !== 200) {
    http_response_code(500);
    echo json_encode(['error' => 'Connection to database failed']);
} else {
    echo $response;
}