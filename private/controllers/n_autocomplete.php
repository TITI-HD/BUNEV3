<?php
/**
 * Supabase Proxy Handler
 * This file hides your API keys and talks to Supabase from the server.
 */

// 1. Configuration - KEEP THESE ON THE SERVER ONLY
define('SUPABASE_URL', 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_naissance');
define('SUPABASE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U');

// 2. Get and Sanitize Input
$term = isset($_GET['term']) ? trim($_GET['term']) : '';
$column = isset($_GET['column']) ? trim($_GET['column']) : '';

// Basic validation: only allow specific columns to prevent database injection
$allowed_columns = ['nom', 'prenom', 'lieu_naissance']; // Add your actual column names here
if (!in_array($column, $allowed_columns)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid column requested']);
    exit;
}

// 3. Logic: Only search if term is 2+ characters
if (strlen($term) < 2) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

// 4. Build Supabase Query
$query_params = http_build_query([
    $column   => "ilike.*$term*",
    'select'  => $column,
    'limit'   => '5'
]);

$full_url = SUPABASE_URL . '?' . $query_params;

// 5. Execute Request via cURL
$ch = curl_init($full_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: " . SUPABASE_KEY,
    "Authorization: Bearer " . SUPABASE_KEY,
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 6. Return response to JavaScript
header('Content-Type: application/json');

if ($http_code !== 200) {
    http_response_code(500);
    echo json_encode(['error' => 'Supabase connection failed']);
} else {
    echo $response;
}