<?php
/**
 * Access Log Management Class
 * API Key Manager CMS
 */

class AccessLog {
    private $pdo;
    private $table = 'access_logs';

    public function __construct($database) {
        $this->pdo = $database;
    }

    /**
     * Log API access
     */
    public function logAccess($apiKeyId, $endpoint, $method = 'GET', $statusCode = 200, $responseTime = null, $requestSize = null, $responseSize = null, $errorMessage = null) {
        try {
            if (!LOG_ACCESS) {
                return true; // Logging disabled
            }

            $sql = "INSERT INTO {$this->table} 
                    (api_key_id, ip_address, user_agent, endpoint, method, status_code, response_time_ms, request_size, response_size, error_message) 
                    VALUES (:api_key_id, :ip_address, :user_agent, :endpoint, :method, :status_code, :response_time_ms, :request_size, :response_size, :error_message)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':api_key_id' => $apiKeyId,
                ':ip_address' => getClientIP(),
                ':user_agent' => getUserAgent(),
                ':endpoint' => $endpoint,
                ':method' => strtoupper($method),
                ':status_code' => $statusCode,
                ':response_time_ms' => $responseTime,
                ':request_size' => $requestSize,
                ':response_size' => $responseSize,
                ':error_message' => $errorMessage
            ]);

            return true;

        } catch (Exception $e) {
            logMessage("Error logging access: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Get access logs for an API key
     */
    public function getKeyLogs($apiKeyId, $limit = 100, $offset = 0, $dateFrom = null, $dateTo = null) {
        try {
            $whereClause = "api_key_id = :api_key_id";
            $params = [':api_key_id' => $apiKeyId];

            if ($dateFrom) {
                $whereClause .= " AND accessed_at >= :date_from";
                $params[':date_from'] = $dateFrom;
            }

            if ($dateTo) {
                $whereClause .= " AND accessed_at <= :date_to";
                $params[':date_to'] = $dateTo;
            }

            $sql = "SELECT * FROM {$this->table} 
                    WHERE $whereClause 
                    ORDER BY accessed_at DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting key logs: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get access logs for a user (all their API keys)
     */
    public function getUserLogs($userId, $limit = 100, $offset = 0, $dateFrom = null, $dateTo = null) {
        try {
            $whereClause = "ak.user_id = :user_id";
            $params = [':user_id' => $userId];

            if ($dateFrom) {
                $whereClause .= " AND al.accessed_at >= :date_from";
                $params[':date_from'] = $dateFrom;
            }

            if ($dateTo) {
                $whereClause .= " AND al.accessed_at <= :date_to";
                $params[':date_to'] = $dateTo;
            }

            $sql = "SELECT al.*, ak.key_name 
                    FROM {$this->table} al
                    JOIN api_keys ak ON al.api_key_id = ak.id
                    WHERE $whereClause 
                    ORDER BY al.accessed_at DESC 
                    LIMIT :limit OFFSET :offset";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting user logs: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get access statistics for an API key
     */
    public function getKeyStats($apiKeyId, $days = 30) {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 END) as successful_requests,
                        COUNT(CASE WHEN status_code >= 400 THEN 1 END) as failed_requests,
                        AVG(response_time_ms) as avg_response_time,
                        MAX(accessed_at) as last_access,
                        MIN(accessed_at) as first_access,
                        COUNT(DISTINCT ip_address) as unique_ips,
                        COUNT(DISTINCT DATE(accessed_at)) as active_days
                    FROM {$this->table} 
                    WHERE api_key_id = :api_key_id 
                    AND accessed_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':api_key_id' => $apiKeyId,
                ':days' => $days
            ]);
            
            $stats = $stmt->fetch();

            // Calculate success rate
            if ($stats['total_requests'] > 0) {
                $stats['success_rate'] = round(($stats['successful_requests'] / $stats['total_requests']) * 100, 2);
            } else {
                $stats['success_rate'] = 0;
            }

            return $stats;

        } catch (Exception $e) {
            logMessage("Error getting key stats: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }

    /**
     * Get daily usage statistics for an API key
     */
    public function getDailyStats($apiKeyId, $days = 30) {
        try {
            $sql = "SELECT 
                        DATE(accessed_at) as date,
                        COUNT(*) as requests,
                        COUNT(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 END) as successful,
                        COUNT(CASE WHEN status_code >= 400 THEN 1 END) as failed,
                        AVG(response_time_ms) as avg_response_time
                    FROM {$this->table} 
                    WHERE api_key_id = :api_key_id 
                    AND accessed_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                    GROUP BY DATE(accessed_at)
                    ORDER BY date DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':api_key_id' => $apiKeyId,
                ':days' => $days
            ]);
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting daily stats: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get top endpoints for an API key
     */
    public function getTopEndpoints($apiKeyId, $limit = 10, $days = 30) {
        try {
            $sql = "SELECT 
                        endpoint,
                        COUNT(*) as requests,
                        COUNT(CASE WHEN status_code >= 200 AND status_code < 300 THEN 1 END) as successful,
                        COUNT(CASE WHEN status_code >= 400 THEN 1 END) as failed,
                        AVG(response_time_ms) as avg_response_time
                    FROM {$this->table} 
                    WHERE api_key_id = :api_key_id 
                    AND accessed_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                    GROUP BY endpoint
                    ORDER BY requests DESC
                    LIMIT :limit";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':api_key_id', $apiKeyId, PDO::PARAM_INT);
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting top endpoints: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get error analysis for an API key
     */
    public function getErrorAnalysis($apiKeyId, $days = 30) {
        try {
            $sql = "SELECT 
                        status_code,
                        COUNT(*) as count,
                        error_message,
                        COUNT(DISTINCT error_message) as unique_errors
                    FROM {$this->table} 
                    WHERE api_key_id = :api_key_id 
                    AND status_code >= 400
                    AND accessed_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                    GROUP BY status_code, error_message
                    ORDER BY count DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':api_key_id' => $apiKeyId,
                ':days' => $days
            ]);
            
            return $stmt->fetchAll();

        } catch (Exception $e) {
            logMessage("Error getting error analysis: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    /**
     * Get user overview statistics
     */
    public function getUserOverview($userId, $days = 30) {
        try {
            $sql = "SELECT 
                        COUNT(DISTINCT al.api_key_id) as active_keys,
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN al.status_code >= 200 AND al.status_code < 300 THEN 1 END) as successful_requests,
                        COUNT(CASE WHEN al.status_code >= 400 THEN 1 END) as failed_requests,
                        AVG(al.response_time_ms) as avg_response_time,
                        COUNT(DISTINCT al.ip_address) as unique_ips
                    FROM {$this->table} al
                    JOIN api_keys ak ON al.api_key_id = ak.id
                    WHERE ak.user_id = :user_id 
                    AND al.accessed_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':days' => $days
            ]);
            
            $stats = $stmt->fetch();

            // Calculate success rate
            if ($stats['total_requests'] > 0) {
                $stats['success_rate'] = round(($stats['successful_requests'] / $stats['total_requests']) * 100, 2);
            } else {
                $stats['success_rate'] = 0;
            }

            return $stats;

        } catch (Exception $e) {
            logMessage("Error getting user overview: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }

    /**
     * Clean old access logs
     */
    public function cleanOldLogs($days = null) {
        try {
            $retentionDays = $days ?? ACCESS_LOG_RETENTION_DAYS;
            
            $sql = "DELETE FROM {$this->table} WHERE accessed_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':days' => $retentionDays]);
            
            $deletedRows = $stmt->rowCount();
            logMessage("Cleaned $deletedRows old access log entries");
            
            return $deletedRows;

        } catch (Exception $e) {
            logMessage("Error cleaning old logs: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Export logs to CSV
     */
    public function exportLogs($apiKeyId, $dateFrom = null, $dateTo = null) {
        try {
            $logs = $this->getKeyLogs($apiKeyId, 10000, 0, $dateFrom, $dateTo);
            
            if (empty($logs)) {
                return null;
            }

            $filename = 'access_logs_' . $apiKeyId . '_' . date('Y-m-d_H-i-s') . '.csv';
            $filepath = LOGS_PATH . '/' . $filename;

            $file = fopen($filepath, 'w');
            
            // Write CSV header
            $headers = ['Date/Time', 'IP Address', 'Endpoint', 'Method', 'Status Code', 'Response Time (ms)', 'User Agent', 'Error Message'];
            fputcsv($file, $headers);

            // Write data rows
            foreach ($logs as $log) {
                $row = [
                    $log['accessed_at'],
                    $log['ip_address'],
                    $log['endpoint'],
                    $log['method'],
                    $log['status_code'],
                    $log['response_time_ms'],
                    $log['user_agent'],
                    $log['error_message']
                ];
                fputcsv($file, $row);
            }

            fclose($file);
            
            return $filepath;

        } catch (Exception $e) {
            logMessage("Error exporting logs: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
}
?>

