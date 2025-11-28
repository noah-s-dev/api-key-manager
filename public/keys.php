<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/APIKey.php';

// Require authentication
$user = requireAuth();

// Initialize API Key class
$apiKey = new APIKey($pdo);

// Handle actions
$action = $_GET['action'] ?? 'list';
$keyId = $_GET['id'] ?? null;
$error = '';
$success = '';
$newApiKey = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRF($csrfToken)) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            switch ($action) {
                case 'create':
                    $keyName = sanitizeInput($_POST['key_name'] ?? '');
                    $scopes = $_POST['scopes'] ?? [];
                    $expiryDays = !empty($_POST['expiry_days']) ? (int)$_POST['expiry_days'] : null;
                    
                    if (empty($keyName)) {
                        throw new Exception('Key name is required');
                    }
                    
                    $result = $apiKey->generateKey($user['id'], $keyName, $scopes, $expiryDays);
                    $newApiKey = $result;
                    $success = 'API key created successfully!';
                    break;
                    
                case 'revoke':
                    if (!$keyId) {
                        throw new Exception('Key ID is required');
                    }
                    
                    $apiKey->revokeKey($keyId, $user['id'], $user['id']);
                    $success = 'API key revoked successfully!';
                    break;
                    
                case 'regenerate':
                    if (!$keyId) {
                        throw new Exception('Key ID is required');
                    }
                    
                    $result = $apiKey->regenerateKey($keyId, $user['id']);
                    $newApiKey = $result;
                    $success = 'API key regenerated successfully!';
                    break;
                    
                case 'update_scopes':
                    if (!$keyId) {
                        throw new Exception('Key ID is required');
                    }
                    
                    $scopes = $_POST['scopes'] ?? [];
                    $apiKey->updateKeyScopes($keyId, $scopes, $user['id']);
                    $success = 'API key scopes updated successfully!';
                    break;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Get user's API keys
$userKeys = $apiKey->getUserKeys($user['id'], true);
$availableScopes = $apiKey->getAvailableScopes();

// Get specific key details if viewing/editing
$currentKey = null;
if ($keyId && in_array($action, ['view', 'edit'])) {
    $currentKey = $apiKey->getKeyById($keyId, $user['id']);
    if (!$currentKey) {
        redirectWithMessage('keys.php', 'API key not found.', 'error');
    }
}

// Page variables
$pageTitle = 'API Keys';
$pageDescription = 'Manage your API keys and permissions';
$pageHeader = true;

// Start output buffering for content
ob_start();
?>

<?php if ($error): ?>
<div class="alert alert-error">
    <?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($success); ?>
</div>
<?php endif; ?>

<?php if ($newApiKey): ?>
<div class="card mb-6" style="border-left: 4px solid var(--success-color);">
    <div class="card-header">
        <h3 class="card-title">New API Key Created</h3>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <strong>Important:</strong> This is the only time you'll see the full API key. Please copy it now and store it securely.
        </div>
        
        <div class="form-group">
            <label class="form-label">API Key</label>
            <div class="flex gap-2">
                <input 
                    type="text" 
                    class="form-input" 
                    value="<?php echo htmlspecialchars($newApiKey['api_key']); ?>" 
                    readonly
                    id="newApiKey"
                >
                <button type="button" class="btn btn-secondary" onclick="copyToClipboard('newApiKey')">
                    Copy
                </button>
            </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="form-label">Key Name</label>
                <div class="text-gray-700"><?php echo htmlspecialchars($newApiKey['key_name']); ?></div>
            </div>
            <div>
                <label class="form-label">Expires</label>
                <div class="text-gray-700">
                    <?php echo $newApiKey['expires_at'] ? date('M j, Y', strtotime($newApiKey['expires_at'])) : 'Never'; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($action === 'create'): ?>
<!-- Create API Key Form -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Create New API Key</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="keys.php?action=create">
            <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
            
            <div class="form-group">
                <label for="key_name" class="form-label required">Key Name</label>
                <input 
                    type="text" 
                    id="key_name" 
                    name="key_name" 
                    class="form-input" 
                    placeholder="e.g., Production API, Mobile App, Analytics Service"
                    required
                    maxlength="100"
                >
                <div class="form-help">Choose a descriptive name to identify this API key.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Permissions</label>
                <div class="grid grid-cols-2 gap-3">
                    <?php foreach ($availableScopes as $scope): ?>
                    <label class="flex items-center gap-2">
                        <input 
                            type="checkbox" 
                            name="scopes[]" 
                            value="<?php echo $scope['id']; ?>"
                            class="form-checkbox"
                        >
                        <div>
                            <div class="font-medium"><?php echo htmlspecialchars($scope['name']); ?></div>
                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($scope['description']); ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="form-help">Select the permissions this API key should have.</div>
            </div>

            <div class="form-group">
                <label for="expiry_days" class="form-label">Expiry (Optional)</label>
                <select id="expiry_days" name="expiry_days" class="form-select">
                    <option value="">Never expires</option>
                    <option value="30">30 days</option>
                    <option value="90">90 days</option>
                    <option value="180">6 months</option>
                    <option value="365">1 year</option>
                </select>
                <div class="form-help">Set an expiration date for enhanced security.</div>
            </div>

            <div class="flex gap-4">
                <button type="submit" class="btn btn-primary">
                    Create API Key
                </button>
                <a href="keys.php" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $currentKey): ?>
<!-- View API Key Details -->
<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h2 class="card-title"><?php echo htmlspecialchars($currentKey['key_name']); ?></h2>
            <div class="flex gap-2">
                <?php if ($currentKey['status'] === 'active'): ?>
                <a href="keys.php?action=edit&id=<?php echo $currentKey['id']; ?>" class="btn btn-secondary btn-sm">
                    Edit
                </a>
                <form method="POST" action="keys.php?action=regenerate&id=<?php echo $currentKey['id']; ?>" style="display: inline;" onsubmit="return confirm('Are you sure you want to regenerate this API key? The old key will stop working immediately.')">
                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                    <button type="submit" class="btn btn-warning btn-sm">
                        Regenerate
                    </button>
                </form>
                <form method="POST" action="keys.php?action=revoke&id=<?php echo $currentKey['id']; ?>" style="display: inline;" onsubmit="return confirm('Are you sure you want to revoke this API key? This action cannot be undone.')">
                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                        Revoke
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="grid grid-cols-2 gap-6">
            <div>
                <h3 class="text-lg font-semibold mb-4">Key Information</h3>
                <div class="space-y-3">
                    <div>
                        <label class="form-label">API Key</label>
                        <div class="text-gray-700 font-mono"><?php echo htmlspecialchars($currentKey['api_key_partial']); ?></div>
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <span class="badge badge-<?php echo $currentKey['status'] === 'active' ? 'success' : ($currentKey['status'] === 'revoked' ? 'danger' : 'warning'); ?>">
                            <?php echo ucfirst($currentKey['status']); ?>
                        </span>
                    </div>
                    <div>
                        <label class="form-label">Created</label>
                        <div class="text-gray-700"><?php echo date('M j, Y g:i A', strtotime($currentKey['created_at'])); ?></div>
                    </div>
                    <div>
                        <label class="form-label">Expires</label>
                        <div class="text-gray-700">
                            <?php echo $currentKey['expires_at'] ? date('M j, Y g:i A', strtotime($currentKey['expires_at'])) : 'Never'; ?>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Last Used</label>
                        <div class="text-gray-700">
                            <?php echo $currentKey['last_used'] ? timeAgo($currentKey['last_used']) : 'Never'; ?>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Usage Count</label>
                        <div class="text-gray-700"><?php echo number_format($currentKey['usage_count']); ?> requests</div>
                    </div>
                </div>
            </div>
            
            <div>
                <h3 class="text-lg font-semibold mb-4">Permissions</h3>
                <div class="space-y-2">
                    <?php if (empty($currentKey['scopes'])): ?>
                    <div class="text-gray-500">No specific permissions assigned</div>
                    <?php else: ?>
                    <?php foreach ($currentKey['scopes'] as $scope): ?>
                    <div class="badge badge-secondary"><?php echo htmlspecialchars($scope); ?></div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <a href="keys.php" class="btn btn-secondary">
            Back to API Keys
        </a>
        <a href="logs.php?key_id=<?php echo $currentKey['id']; ?>" class="btn btn-secondary">
            View Access Logs
        </a>
    </div>
</div>

<?php else: ?>
<!-- List API Keys -->
<div class="flex justify-between items-center mb-6">
    <div>
        <h2 class="text-2xl font-semibold">Your API Keys</h2>
        <p class="text-gray-600">Manage and monitor your API keys</p>
    </div>
    <a href="keys.php?action=create" class="btn btn-primary">
        Create New API Key
    </a>
</div>

<?php if (empty($userKeys)): ?>
<div class="card">
    <div class="card-body text-center py-12">
        <div class="text-gray-500 mb-4">
            <svg class="w-16 h-16 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
            </svg>
        </div>
        <h3 class="text-lg font-semibold mb-2">No API Keys Yet</h3>
        <p class="text-gray-600 mb-6">Create your first API key to get started with secure API access.</p>
        <a href="keys.php?action=create" class="btn btn-primary">
            Create Your First API Key
        </a>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>API Key</th>
                    <th>Status</th>
                    <th>Permissions</th>
                    <th>Usage</th>
                    <th>Created</th>
                    <th>Expires</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userKeys as $key): ?>
                <tr>
                    <td>
                        <div class="font-medium"><?php echo htmlspecialchars($key['key_name']); ?></div>
                        <?php if ($key['last_used']): ?>
                        <div class="text-xs text-gray-500">Last used <?php echo timeAgo($key['last_used']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code class="text-sm"><?php echo htmlspecialchars($key['api_key_partial']); ?></code>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo $key['status'] === 'active' ? 'success' : ($key['status'] === 'revoked' ? 'danger' : 'warning'); ?>">
                            <?php echo ucfirst($key['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if (empty($key['scopes'])): ?>
                        <span class="text-gray-500">None</span>
                        <?php else: ?>
                        <div class="flex flex-wrap gap-1">
                            <?php foreach (array_slice($key['scopes'], 0, 2) as $scope): ?>
                            <span class="badge badge-secondary text-xs"><?php echo htmlspecialchars($scope); ?></span>
                            <?php endforeach; ?>
                            <?php if (count($key['scopes']) > 2): ?>
                            <span class="text-xs text-gray-500">+<?php echo count($key['scopes']) - 2; ?> more</span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="text-sm"><?php echo number_format($key['usage_count']); ?></div>
                        <div class="text-xs text-gray-500">requests</div>
                    </td>
                    <td>
                        <div class="text-sm"><?php echo date('M j, Y', strtotime($key['created_at'])); ?></div>
                        <div class="text-xs text-gray-500"><?php echo timeAgo($key['created_at']); ?></div>
                    </td>
                    <td>
                        <?php if ($key['expires_at']): ?>
                        <div class="text-sm"><?php echo date('M j, Y', strtotime($key['expires_at'])); ?></div>
                        <div class="text-xs text-gray-500">
                            <?php 
                            $daysLeft = ceil((strtotime($key['expires_at']) - time()) / (24 * 60 * 60));
                            if ($daysLeft > 0) {
                                echo $daysLeft . ' days left';
                            } else {
                                echo 'Expired';
                            }
                            ?>
                        </div>
                        <?php else: ?>
                        <span class="text-gray-500">Never</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="flex gap-1">
                            <a href="keys.php?action=view&id=<?php echo $key['id']; ?>" class="btn btn-secondary btn-sm">
                                View
                            </a>
                            <?php if ($key['status'] === 'active'): ?>
                            <form method="POST" action="keys.php?action=revoke&id=<?php echo $key['id']; ?>" style="display: inline;" onsubmit="return confirm('Are you sure you want to revoke this API key?')">
                                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    Revoke
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<script>
function copyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    element.select();
    element.setSelectionRange(0, 99999);
    document.execCommand('copy');
    
    // Show feedback
    const button = event.target;
    const originalText = button.textContent;
    button.textContent = 'Copied!';
    button.classList.add('btn-success');
    
    setTimeout(() => {
        button.textContent = originalText;
        button.classList.remove('btn-success');
    }, 2000);
}
</script>

<style>
.form-checkbox {
    width: 16px;
    height: 16px;
    border: 1px solid var(--gray-300);
    border-radius: var(--radius-sm);
}

.space-y-2 > * + * {
    margin-top: var(--spacing-2);
}

.space-y-3 > * + * {
    margin-top: var(--spacing-3);
}

code {
    background: var(--gray-100);
    padding: var(--spacing-1) var(--spacing-2);
    border-radius: var(--radius-sm);
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>

