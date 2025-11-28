<?php
/**
 * API Key Management Class
 * API Key Manager CMS
 */

class APIKey {
    private $pdo;
    private $table = 'api_keys';

    public function __construct($database) {
        $this->pdo = $database;
    }

    /**
     * Generate a new API key
     */
    public function generateKey($userId, $keyName, $scopes = [], $expiryDays = null) {
        try {
            // Validate input
            if (empty($keyName)) {
                throw new Exception("Key name is required");
            }

            // Check if user has reached maximum keys limit
            if ($this->getUserKeyCount($userId) >= MAX_KEYS_PER_USER) {
                throw new Exception("Maximum number of API keys reached (" . MAX_KEYS_PER_USER . ")");
            }

            // Check if key name already exists for this user
            if ($this->keyNameExists($userId, $keyName)) {
                throw new Exception("Key name already exists");
            }

            // Generate API key
            $apiKey = generateAPIKey();
            $apiKeyHash = hashAPIKey($apiKey);

            // Set expiry date
            $expiresAt = null;
            if ($expiryDays !== null) {
                $expiresAt = date('Y-m-d H:i:s', time() + ($expiryDays * 24 * 60 * 60));
            } else if (API_KEY_EXPIRY_DAYS > 0) {
                $expiresAt = date('Y-m-d H:i:s', time() + (API_KEY_EXPIRY_DAYS * 24 * 60 * 60));
            }

            // Insert API key
            $sql = "INSERT INTO {$this->table} (key_name, api_key, api_key_hash, user_id, expires_at) 
                    VALUES (:key_name, :api_key, :api_key_hash, :user_id, :expires_at)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':key_name' => $keyName,
                ':api_key' => $apiKey,
                ':api_key_hash' => $apiKeyHash,
                ':user_id' => $userId,
                ':expires_at' => $expiresAt
            ]);

            $keyId = $this->pdo->lastInsertId();

            // Assign scopes
            if (!empty($scopes)) {
                $this->assignScopes($keyId, $scopes, $userId);
            }

            logMessage("API key generated: $keyName for user $userId");

            return [
                'id' => $keyId,
                'api_key' => $apiKey,
                'key_name' => $keyName,
                'expires_at' => $expiresAt
            ];

        } catch (Exception $e) {
            logMessage("API key generation failed: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Get API keys for a user
     */
    public function getUserKeys($userId, $includeRevoked = false) {
        try {
            $whereClause = "user_id = :user_id";
            if (!$includeRevoked) {
                $whereClause .= " AND status != 'revoked'";
            }

            $sql = "SELECT ak.*, GROUP_CONCAT(s.name) as scopes 
                    FROM {$this->table} ak
                    LEFT JOIN api_key_scopes aks ON ak.id = aks.api_key_id
                    LEFT JOIN scopes s ON aks.scope_id = s.id
                    WHERE $whereClause
                    GROUP BY ak.id
                    ORDER BY ak.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            $keys = $stmt->fetchAll();

            // Hide the actual API key, only show partial
            foreach ($keys as &$key) {
                $key['api_key_partial'] = substr($key['api_key'], 0, 8) . '...' . substr($key['api_key'], -4);
                unset($key['api_key']); // Remove full key from response
                $key['scopes'] = $key['scopes'] ? explode(',', $key['scopes']) : [];
            }

            return $keys;

        } catch (Exception $e) {
            logMessage("Error getting user keys: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Get API key details by ID
     */
    public function getKeyById($keyId, $userId = null) {
        try {
            $whereClause = "ak.id = :key_id";
            $params = [':key_id' => $keyId];

            if ($userId !== null) {
                $whereClause .= " AND ak.user_id = :user_id";
                $params[':user_id'] = $userId;
            }

            $sql = "SELECT ak.*, u.username as created_by, GROUP_CONCAT(s.name) as scopes 
                    FROM {$this->table} ak
                    JOIN users u ON ak.user_id = u.id
                    LEFT JOIN api_key_scopes aks ON ak.id = aks.api_key_id
                    LEFT JOIN scopes s ON aks.scope_id = s.id
                    WHERE $whereClause
                    GROUP BY ak.id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            $key = $stmt->fetch();

            if ($key) {
                $key['api_key_partial'] = substr($key['api_key'], 0, 8) . '...' . substr($key['api_key'], -4);
                unset($key['api_key']); // Remove full key from response
                $key['scopes'] = $key['scopes'] ? explode(',', $key['scopes']) : [];
            }

            return $key;

        } catch (Exception $e) {
            logMessage("Error getting key by ID: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Revoke an API key
     */
    public function revokeKey($keyId, $userId, $revokedBy) {
        try {
            // Verify key belongs to user
            $key = $this->getKeyById($keyId, $userId);
            if (!$key) {
                throw new Exception("API key not found");
            }

            if ($key['status'] === 'revoked') {
                throw new Exception("API key is already revoked");
            }

            // Revoke the key
            $sql = "UPDATE {$this->table} 
                    SET status = 'revoked', revoked_at = NOW(), revoked_by = :revoked_by 
                    WHERE id = :key_id AND user_id = :user_id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':key_id' => $keyId,
                ':user_id' => $userId,
                ':revoked_by' => $revokedBy
            ]);

            logMessage("API key revoked: {$key['key_name']} (ID: $keyId)");
            return true;

        } catch (Exception $e) {
            logMessage("Error revoking key: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Regenerate an API key
     */
    public function regenerateKey($keyId, $userId) {
        try {
            // Verify key belongs to user
            $key = $this->getKeyById($keyId, $userId);
            if (!$key) {
                throw new Exception("API key not found");
            }

            if ($key['status'] === 'revoked') {
                throw new Exception("Cannot regenerate a revoked key");
            }

            // Generate new API key
            $newApiKey = generateAPIKey();
            $newApiKeyHash = hashAPIKey($newApiKey);

            // Update the key
            $sql = "UPDATE {$this->table} 
                    SET api_key = :api_key, api_key_hash = :api_key_hash, updated_at = NOW() 
                    WHERE id = :key_id AND user_id = :user_id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':api_key' => $newApiKey,
                ':api_key_hash' => $newApiKeyHash,
                ':key_id' => $keyId,
                ':user_id' => $userId
            ]);

            logMessage("API key regenerated: {$key['key_name']} (ID: $keyId)");

            return [
                'id' => $keyId,
                'api_key' => $newApiKey,
                'key_name' => $key['key_name']
            ];

        } catch (Exception $e) {
            logMessage("Error regenerating key: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Validate API key
     */
    public function validateKey($apiKey) {
        try {
            if (!isValidAPIKeyFormat($apiKey)) {
                return false;
            }

            $apiKeyHash = hashAPIKey($apiKey);

            $sql = "SELECT ak.*, u.username 
                    FROM {$this->table} ak
                    JOIN users u ON ak.user_id = u.id
                    WHERE ak.api_key_hash = :api_key_hash 
                    AND ak.status = 'active' 
                    AND u.is_active = 1
                    AND (ak.expires_at IS NULL OR ak.expires_at > NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':api_key_hash' => $apiKeyHash]);
            
            $key = $stmt->fetch();

            if ($key) {
                // Update last used timestamp and usage count
                $this->updateKeyUsage($key['id']);
                
                // Get scopes
                $key['scopes'] = $this->getKeyScopes($key['id']);
            }

            return $key;

        } catch (Exception $e) {
            logMessage("Error validating key: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Get all available scopes
     */
    public function getAvailableScopes() {
        try {
            $sql = "SELECT * FROM scopes WHERE is_active = 1 ORDER BY name";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting scopes: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get key scopes
     */
    public function getKeyScopes($keyId) {
        try {
            $sql = "SELECT s.* FROM scopes s
                    JOIN api_key_scopes aks ON s.id = aks.scope_id
                    WHERE aks.api_key_id = :key_id AND s.is_active = 1";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':key_id' => $keyId]);
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting key scopes: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Update key scopes
     */
    public function updateKeyScopes($keyId, $scopes, $userId) {
        try {
            // Remove existing scopes
            $sql = "DELETE FROM api_key_scopes WHERE api_key_id = :key_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':key_id' => $keyId]);

            // Add new scopes
            if (!empty($scopes)) {
                $this->assignScopes($keyId, $scopes, $userId);
            }

            logMessage("API key scopes updated for key ID: $keyId");
            return true;

        } catch (Exception $e) {
            logMessage("Error updating key scopes: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Get user key count
     */
    private function getUserKeyCount($userId) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id AND status != 'revoked'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        
        return $stmt->fetchColumn();
    }

    /**
     * Check if key name exists for user
     */
    private function keyNameExists($userId, $keyName) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id AND key_name = :key_name AND status != 'revoked'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId, ':key_name' => $keyName]);
        
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Assign scopes to API key
     */
    private function assignScopes($keyId, $scopes, $grantedBy) {
        $sql = "INSERT INTO api_key_scopes (api_key_id, scope_id, granted_by) VALUES (:key_id, :scope_id, :granted_by)";
        $stmt = $this->pdo->prepare($sql);

        foreach ($scopes as $scopeId) {
            $stmt->execute([
                ':key_id' => $keyId,
                ':scope_id' => $scopeId,
                ':granted_by' => $grantedBy
            ]);
        }
    }

    /**
     * Update key usage statistics
     */
    private function updateKeyUsage($keyId) {
        $sql = "UPDATE {$this->table} SET last_used = NOW(), usage_count = usage_count + 1 WHERE id = :key_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':key_id' => $keyId]);
    }
}
?>

