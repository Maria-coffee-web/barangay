<?php
require_once __DIR__ . '/../includes/config.php';

// Test 1: Check API key
echo "API Key defined: " . (defined('ANTHROPIC_API_KEY') ? 'YES' : 'NO') . "<br>";
echo "API Key value: " . (defined('ANTHROPIC_API_KEY') ? substr(ANTHROPIC_API_KEY, 0, 20) . '...' : 'NOT SET') . "<br>";

// Test 2: Check curl
echo "Curl enabled: " . (function_exists('curl_init') ? 'YES' : 'NO') . "<br>";

// Test 3: Simple API call (no image, just text)
$payload = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 50,
    'messages'   => [[
        'role'    => 'user',
        'content' => 'Say hello'
    ]]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01'
    ],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT        => 30
]);

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "HTTP Code: " . $httpCode . "<br>";
echo "Curl Error: " . ($curlError ?: 'none') . "<br>";
echo "Response: " . $response . "<br>";