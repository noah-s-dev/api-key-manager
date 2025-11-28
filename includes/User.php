<?php
/**
 * User Management Class
 * API Key Manager CMS
 */

class User {
    private $pdo;
    private $table = 'users';

    public function __construct($database) {
        $this->pdo = $database;
    }

    /**
     * Register a new user
     */
    public function register($username, $email, $password, $firstName = '', $lastName = '') {
        try {
            // Validate input
            if (!isValidUsername($username)) {
                throw new Exception("Invalid username format");
            }

            if (!isValidEmail($email)) {
                throw new Exception("Invalid email format");
            }

            if (strlen($password) < PASSWORD_MIN_LENGTH) {
                throw new Exception("Password must be at least " . PASSWORD_MIN_LENGTH . " characters long");
            }

            // Check if username or email already exists
            if ($this->userExists($username, $email)) {
                throw new Exception("Username or email already exists");
            }

            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $sql = "INSERT INTO {$this->table} (username, email, password_hash, first_name, last_name) 
                    VALUES (:username, :email, :password_hash, :first_name, :last_name)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password_hash' => $passwordHash,
                ':first_name' => $firstName,
                ':last_name' => $lastName
            ]);

            logMessage("New user registered: $username ($email)");
            return $this->pdo->lastInsertId();

        } catch (Exception $e) {
            logMessage("Registration failed for $username: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Authenticate user login
     */
    public function login($username, $password) {
        try {
            // Check for too many failed attempts
            if ($this->isAccountLocked($username)) {
                throw new Exception("Account temporarily locked due to too many failed login attempts");
            }

            // Get user by username or email
            $user = $this->getUserByUsernameOrEmail($username);
            
            if (!$user) {
                $this->recordFailedLogin($username);
                throw new Exception("Invalid credentials");
            }

            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                $this->recordFailedLogin($username);
                throw new Exception("Invalid credentials");
            }

            // Check if user is active
            if (!$user['is_active']) {
                throw new Exception("Account is deactivated");
            }

            // Update last login
            $this->updateLastLogin($user['id']);

            // Clear failed login attempts
            $this->clearFailedLogins($username);

            // Create session
            $sessionToken = $this->createSession($user['id']);

            logMessage("User logged in: {$user['username']}");

            return [
                'user' => $user,
                'session_token' => $sessionToken
            ];

        } catch (Exception $e) {
            logMessage("Login failed for $username: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Logout user
     */
    public function logout($sessionToken) {
        try {
            $sql = "DELETE FROM user_sessions WHERE session_token = :session_token";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':session_token' => $sessionToken]);

            logMessage("User logged out");
            return true;

        } catch (Exception $e) {
            logMessage("Logout error: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Validate session token
     */
    public function validateSession($sessionToken) {
        try {
            $sql = "SELECT us.*, u.* FROM user_sessions us 
                    JOIN users u ON us.user_id = u.id 
                    WHERE us.session_token = :session_token 
                    AND us.expires_at > NOW() 
                    AND u.is_active = 1";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':session_token' => $sessionToken]);
            
            return $stmt->fetch();

        } catch (Exception $e) {
            logMessage("Session validation error: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Get user by ID
     */
    public function getUserById($id) {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = :id AND is_active = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->fetch();

        } catch (Exception $e) {
            logMessage("Error getting user by ID: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        try {
            $allowedFields = ['first_name', 'last_name', 'email'];
            $updateFields = [];
            $params = [':id' => $userId];

            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    if ($field === 'email' && !isValidEmail($data[$field])) {
                        throw new Exception("Invalid email format");
                    }
                    $updateFields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }

            if (empty($updateFields)) {
                throw new Exception("No valid fields to update");
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $updateFields) . " WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            logMessage("User profile updated: $userId");
            return true;

        } catch (Exception $e) {
            logMessage("Profile update error: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Get current user
            $user = $this->getUserById($userId);
            if (!$user) {
                throw new Exception("User not found");
            }

            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                throw new Exception("Current password is incorrect");
            }

            // Validate new password
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                throw new Exception("New password must be at least " . PASSWORD_MIN_LENGTH . " characters long");
            }

            // Hash new password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password
            $sql = "UPDATE {$this->table} SET password_hash = :password_hash WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':password_hash' => $newPasswordHash,
                ':id' => $userId
            ]);

            logMessage("Password changed for user: $userId");
            return true;

        } catch (Exception $e) {
            logMessage("Password change error: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }

    /**
     * Check if user exists
     */
    private function userExists($username, $email) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE username = :username OR email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $username, ':email' => $email]);
        
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Get user by username or email
     */
    private function getUserByUsernameOrEmail($identifier) {
        $sql = "SELECT * FROM {$this->table} WHERE username = :username OR email = :email AND is_active = 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $identifier, ':email' => $identifier]);
        
        return $stmt->fetch();
    }

    /**
     * Create user session
     */
    private function createSession($userId) {
        $sessionToken = generateSecureToken(SESSION_TOKEN_LENGTH);
        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

        $sql = "INSERT INTO user_sessions (user_id, session_token, expires_at, ip_address, user_agent) 
                VALUES (:user_id, :session_token, :expires_at, :ip_address, :user_agent)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':session_token' => $sessionToken,
            ':expires_at' => $expiresAt,
            ':ip_address' => getClientIP(),
            ':user_agent' => getUserAgent()
        ]);

        return $sessionToken;
    }

    /**
     * Update last login timestamp
     */
    private function updateLastLogin($userId) {
        $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);
    }

    /**
     * Record failed login attempt
     */
    private function recordFailedLogin($username) {
        // Implementation would store failed attempts in a separate table or cache
        // For simplicity, we'll use session storage here
        if (!isset($_SESSION['failed_logins'])) {
            $_SESSION['failed_logins'] = [];
        }
        
        if (!isset($_SESSION['failed_logins'][$username])) {
            $_SESSION['failed_logins'][$username] = [];
        }
        
        $_SESSION['failed_logins'][$username][] = time();
    }

    /**
     * Check if account is locked
     */
    private function isAccountLocked($username) {
        if (!isset($_SESSION['failed_logins'][$username])) {
            return false;
        }

        $attempts = $_SESSION['failed_logins'][$username];
        $recentAttempts = array_filter($attempts, function($time) {
            return $time > (time() - LOGIN_LOCKOUT_TIME);
        });

        return count($recentAttempts) >= MAX_LOGIN_ATTEMPTS;
    }

    /**
     * Clear failed login attempts
     */
    private function clearFailedLogins($username) {
        if (isset($_SESSION['failed_logins'][$username])) {
            unset($_SESSION['failed_logins'][$username]);
        }
    }
}
?>

