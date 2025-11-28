<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/APIKey.php';
require_once __DIR__ . '/../includes/AccessLog.php';

// Require authentication
$user = requireAuth();

// Initialize classes
$apiKey = new APIKey($pdo);
$accessLog = new AccessLog($pdo);

// Get user statistics
$userKeys = $apiKey->getUserKeys($user['id']);
$userStats = $accessLog->getUserOverview($user['id'], 30);
$recentLogs = $accessLog->getUserLogs($user['id'], 10);

// Page variables
$pageTitle = 'Dashboard';
$pageDescription = 'Overview of your API keys and recent activity';
$pageHeader = true;

// Start output buffering for content
ob_start();
?>

<!-- Statistics Cards -->
<div class="grid grid-cols-4 mb-8">
    <div class="card">
        <div class="card-body text-center">
            <div class="text-3xl font-bold text-primary-color mb-2">
                <?php echo count($userKeys); ?>
            </div>
            <div class="text-sm text-gray-600">Total API Keys</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body text-center">
            <div class="text-3xl font-bold text-success-color mb-2">
                <?php echo count(array_filter($userKeys, function($key) { return $key['status'] === 'active'; })); ?>
            </div>
            <div class="text-sm text-gray-600">Active Keys</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body text-center">
            <div class="text-3xl font-bold text-info-color mb-2">
                <?php echo number_format($userStats['total_requests'] ?? 0); ?>
            </div>
            <div class="text-sm text-gray-600">Total Requests (30d)</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body text-center">
            <div class="text-3xl font-bold text-warning-color mb-2">
                <?php echo $userStats['success_rate'] ?? 0; ?>%
            </div>
            <div class="text-sm text-gray-600">Success Rate (30d)</div>
        </div>
    </div>
</div>

<div class="grid grid-cols-2 gap-8">
    <!-- API Keys Overview -->
    <div class="card">
        <div class="card-header">
            <div class="flex justify-between items-center">
                <h2 class="card-title">Your API Keys</h2>
                <a href="keys.php?action=create" class="btn btn-primary btn-sm">
                    Create New Key
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($userKeys)): ?>
            <div class="text-center text-gray-500 py-8">
                <p class="mb-4">You don't have any API keys yet.</p>
                <a href="keys.php?action=create" class="btn btn-primary">
                    Create Your First API Key
                </a>
            </div>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach (array_slice($userKeys, 0, 5) as $key): ?>
                <div class="flex justify-between items-center p-4 border border-gray-200 rounded-lg">
                    <div>
                        <div class="font-medium"><?php echo htmlspecialchars($key['key_name']); ?></div>
                        <div class="text-sm text-gray-500">
                            <?php echo $key['api_key_partial']; ?>
                        </div>
                        <div class="text-xs text-gray-400 mt-1">
                            Created <?php echo timeAgo($key['created_at']); ?>
                            <?php if ($key['last_used']): ?>
                            • Last used <?php echo timeAgo($key['last_used']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge badge-<?php echo $key['status'] === 'active' ? 'success' : ($key['status'] === 'revoked' ? 'danger' : 'warning'); ?>">
                            <?php echo ucfirst($key['status']); ?>
                        </span>
                        <div class="text-sm text-gray-500">
                            <?php echo number_format($key['usage_count']); ?> uses
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (count($userKeys) > 5): ?>
                <div class="text-center pt-4">
                    <a href="keys.php" class="btn btn-secondary btn-sm">
                        View All Keys (<?php echo count($userKeys); ?>)
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="card">
        <div class="card-header">
            <div class="flex justify-between items-center">
                <h2 class="card-title">Recent Activity</h2>
                <a href="logs.php" class="btn btn-secondary btn-sm">
                    View All Logs
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($recentLogs)): ?>
            <div class="text-center text-gray-500 py-8">
                <p>No recent activity to display.</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recentLogs as $log): ?>
                <div class="flex justify-between items-center p-3 border border-gray-200 rounded">
                    <div>
                        <div class="font-medium text-sm">
                            <?php echo htmlspecialchars($log['key_name']); ?>
                        </div>
                        <div class="text-xs text-gray-500">
                            <?php echo htmlspecialchars($log['endpoint']); ?>
                        </div>
                        <div class="text-xs text-gray-400">
                            <?php echo timeAgo($log['accessed_at']); ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge badge-<?php echo $log['status_code'] >= 200 && $log['status_code'] < 300 ? 'success' : 'danger'; ?>">
                            <?php echo $log['status_code']; ?>
                        </span>
                        <div class="text-xs text-gray-500">
                            <?php echo strtoupper($log['method']); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mt-8">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
    </div>
    <div class="card-body">
        <div class="grid grid-cols-4 gap-4">
            <a href="keys.php?action=create" class="btn btn-primary">
                Create API Key
            </a>
            <a href="keys.php" class="btn btn-secondary">
                Manage Keys
            </a>
            <a href="logs.php" class="btn btn-secondary">
                View Access Logs
            </a>
            <a href="profile.php" class="btn btn-secondary">
                Account Settings
            </a>
        </div>
    </div>
</div>

<!-- Welcome Message for New Users -->
<?php if (empty($userKeys)): ?>
<div class="card mt-8" style="border-left: 4px solid var(--primary-color);">
    <div class="card-body">
        <h3 class="text-lg font-semibold mb-4">Welcome to <?php echo APP_NAME; ?>!</h3>
        <p class="text-gray-600 mb-4">
            Get started by creating your first API key. API keys allow you to securely access your applications and services.
        </p>
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div>
                <h4 class="font-medium mb-2">1. Create API Key</h4>
                <p class="text-gray-500">Generate a new API key with custom permissions and scopes.</p>
            </div>
            <div>
                <h4 class="font-medium mb-2">2. Use in Applications</h4>
                <p class="text-gray-500">Include your API key in requests to authenticate with your services.</p>
            </div>
            <div>
                <h4 class="font-medium mb-2">3. Monitor Usage</h4>
                <p class="text-gray-500">Track API usage, view logs, and manage key lifecycle.</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.space-y-3 > * + * {
    margin-top: var(--spacing-3);
}

.space-y-4 > * + * {
    margin-top: var(--spacing-4);
}

.text-primary-color {
    color: var(--primary-color);
}

.text-success-color {
    color: var(--success-color);
}

.text-info-color {
    color: var(--info-color);
}

.text-warning-color {
    color: var(--warning-color);
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>

