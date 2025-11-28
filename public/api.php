<?php
/**
 * API Endpoint for Testing API Key Validation
 * API Key Manager CMS
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/APIKey.php';
require_once __DIR__ . '/../includes/AccessLog.php';

// Set JSON response headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Initialize classes
$apiKey = new APIKey($pdo);
$accessLog = new AccessLog($pdo);

// Get API key from headers
$apiKeyValue = null;
$headers = getallheaders();

if (isset($headers['Authorization'])) {
    // Bearer token format
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        $apiKeyValue = $matches[1];
    }
} elseif (isset($headers['X-API-Key'])) {
    // X-API-Key header
    $apiKeyValue = $headers['X-API-Key'];
} elseif (isset($_GET['api_key'])) {
    // Query parameter (less secure, for testing only)
    $apiKeyValue = $_GET['api_key'];
}

// Response helper function
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

// Log API access
function logAPIAccess($apiKeyId, $endpoint, $method, $statusCode, $startTime, $errorMessage = null) {
    global $accessLog;
    
    $responseTime = round((microtime(true) - $startTime) * 1000); // Convert to milliseconds
    $requestSize = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    
    $accessLog->logAccess(
        $apiKeyId,
        $endpoint,
        $method,
        $statusCode,
        $responseTime,
        $requestSize,
        null, // response size will be calculated after output
        $errorMessage
    );
}

// Start timing
$startTime = microtime(true);
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_SERVER['REQUEST_URI'];

// Validate API key
if (!$apiKeyValue) {
    jsonResponse([
        'error' => 'API key required',
        'message' => 'Please provide an API key in the Authorization header (Bearer token), X-API-Key header, or api_key query parameter',
        'status' => 401
    ], 401);
}

$validatedKey = $apiKey->validateKey($apiKeyValue);

if (!$validatedKey) {
    jsonResponse([
        'error' => 'Invalid API key',
        'message' => 'The provided API key is invalid, expired, or revoked',
        'status' => 401
    ], 401);
}

// Log successful authentication
logAPIAccess($validatedKey['id'], $endpoint, $method, 200, $startTime);

// Route handling
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Remove 'api.php' from path if present
if (end($pathParts) === 'api.php') {
    array_pop($pathParts);
}

$resource = $pathParts[count($pathParts) - 1] ?? 'status';

switch ($resource) {
    case 'status':
        // API status endpoint
        jsonResponse([
            'status' => 'success',
            'message' => 'API is working correctly',
            'timestamp' => date('c'),
            'api_key' => [
                'id' => $validatedKey['id'],
                'name' => $validatedKey['key_name'],
                'user' => $validatedKey['username'],
                'scopes' => array_column($validatedKey['scopes'], 'name'),
                'usage_count' => $validatedKey['usage_count']
            ],
            'server_info' => [
                'version' => APP_VERSION,
                'timezone' => date_default_timezone_get(),
                'php_version' => PHP_VERSION
            ]
        ]);
        break;

    case 'user':
        // User information endpoint
        if ($method !== 'GET') {
            jsonResponse([
                'error' => 'Method not allowed',
                'message' => 'Only GET method is allowed for this endpoint',
                'status' => 405
            ], 405);
        }

        // Check if user has 'read' or 'user_management' scope
        $userScopes = array_column($validatedKey['scopes'], 'name');
        if (!in_array('read', $userScopes) && !in_array('user_management', $userScopes)) {
            logAPIAccess($validatedKey['id'], $endpoint, $method, 403, $startTime, 'Insufficient permissions');
            jsonResponse([
                'error' => 'Insufficient permissions',
                'message' => 'This endpoint requires read or user_management scope',
                'status' => 403
            ], 403);
        }

        jsonResponse([
            'status' => 'success',
            'data' => [
                'user_id' => $validatedKey['user_id'],
                'username' => $validatedKey['username'],
                'api_key_name' => $validatedKey['key_name'],
                'permissions' => $userScopes,
                'last_login' => $validatedKey['last_login'],
                'account_created' => $validatedKey['created_at']
            ]
        ]);
        break;

    case 'data':
        // Sample data endpoint
        if (!in_array($method, ['GET', 'POST'])) {
            jsonResponse([
                'error' => 'Method not allowed',
                'message' => 'Only GET and POST methods are allowed for this endpoint',
                'status' => 405
            ], 405);
        }

        $userScopes = array_column($validatedKey['scopes'], 'name');
        
        if ($method === 'GET') {
            // Check read permission
            if (!in_array('read', $userScopes)) {
                logAPIAccess($validatedKey['id'], $endpoint, $method, 403, $startTime, 'Insufficient permissions for read');
                jsonResponse([
                    'error' => 'Insufficient permissions',
                    'message' => 'This endpoint requires read scope',
                    'status' => 403
                ], 403);
            }

            // Return sample data
            jsonResponse([
                'status' => 'success',
                'data' => [
                    'items' => [
                        ['id' => 1, 'name' => 'Sample Item 1', 'value' => 100],
                        ['id' => 2, 'name' => 'Sample Item 2', 'value' => 200],
                        ['id' => 3, 'name' => 'Sample Item 3', 'value' => 300]
                    ],
                    'total' => 3,
                    'timestamp' => date('c')
                ]
            ]);
        } else { // POST
            // Check write permission
            if (!in_array('write', $userScopes)) {
                logAPIAccess($validatedKey['id'], $endpoint, $method, 403, $startTime, 'Insufficient permissions for write');
                jsonResponse([
                    'error' => 'Insufficient permissions',
                    'message' => 'This endpoint requires write scope',
                    'status' => 403
                ], 403);
            }

            // Get POST data
            $input = json_decode(file_get_contents('php://input'), true);
            
            jsonResponse([
                'status' => 'success',
                'message' => 'Data received successfully',
                'received_data' => $input,
                'timestamp' => date('c')
            ], 201);
        }
        break;

    case 'analytics':
        // Analytics endpoint
        if ($method !== 'GET') {
            jsonResponse([
                'error' => 'Method not allowed',
                'message' => 'Only GET method is allowed for this endpoint',
                'status' => 405
            ], 405);
        }

        $userScopes = array_column($validatedKey['scopes'], 'name');
        if (!in_array('analytics', $userScopes)) {
            logAPIAccess($validatedKey['id'], $endpoint, $method, 403, $startTime, 'Insufficient permissions');
            jsonResponse([
                'error' => 'Insufficient permissions',
                'message' => 'This endpoint requires analytics scope',
                'status' => 403
            ], 403);
        }

        // Get analytics data for the API key
        $stats = $accessLog->getKeyStats($validatedKey['id'], 30);
        $dailyStats = $accessLog->getDailyStats($validatedKey['id'], 7);

        jsonResponse([
            'status' => 'success',
            'data' => [
                'summary' => $stats,
                'daily_usage' => $dailyStats,
                'period' => '30 days'
            ]
        ]);
        break;

    default:
        // Unknown endpoint
        logAPIAccess($validatedKey['id'], $endpoint, $method, 404, $startTime, 'Endpoint not found');
        jsonResponse([
            'error' => 'Endpoint not found',
            'message' => 'The requested endpoint does not exist',
            'available_endpoints' => [
                '/api.php/status' => 'API status and key information',
                '/api.php/user' => 'User information (requires read scope)',
                '/api.php/data' => 'Sample data operations (requires read/write scope)',
                '/api.php/analytics' => 'Usage analytics (requires analytics scope)'
            ],
            'status' => 404
        ], 404);
        break;
}
?>

