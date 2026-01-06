<?php
/**
 * Xeluxe Admin CMS - Authentication Functions
 * PHP Version: 8.1+
 */

// Prevent direct access
if (!defined('XELUXE_CMS_ACCESS')) {
    die('Direct access forbidden');
}

class Auth {
    private $db;
    
    public function __construct() {
        // Ensure database.php is included if not already
        if (!class_exists('Database')) {
            require_once __DIR__ . '/../config/database.php';
        }
        $this->db = Database::getInstance();
    }
    
    /**
     * Start secure session
     */
    public function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Authenticate user login
     */
    public function login($username, $password) {
        try {
            $sql = "SELECT id, username, password, email, is_active 
                    FROM cms_users 
                    WHERE username = ? AND is_active = 1 
                    LIMIT 1";
            
            $user = $this->db->fetch($sql, [$username]);
            
            if ($user) {
                if (password_verify($password, $user['password'])) {
                    // Store user data in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['last_activity'] = time();
                    
                    // Update last login
                    $this->db->execute("UPDATE cms_users SET last_login = NOW() WHERE id = ?", [$user['id']]);
                    
                    // Log activity
                    $this->logActivity($user['id'], 'login', 'User logged in successfully');
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    return true;
                } else {
                    // Password verification failed - log for debugging in development
                    if (APP_ENV === 'development') {
                        error_log('Password verification failed for user: ' . $username);
                        error_log('Stored hash: ' . $user['password']);
                    }
                }
            } else {
                // User not found - log for debugging in development
                if (APP_ENV === 'development') {
                    error_log('User not found: ' . $username);
                }
            }
            
            return false;
        } catch (Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        $this->startSession();
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['last_activity'])) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Get current logged-in user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'login_time' => $_SESSION['login_time'],
            'last_activity' => $_SESSION['last_activity']
        ];
    }
    
    /**
     * Logout user
     */
    public function logout() {
        $this->startSession();
        
        // Log activity before destroying session
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        // Clear session data
        $_SESSION = array();
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Require authentication (redirect if not logged in)
     */
    public function requireAuth($isApiRequest = false) {
        if (!$this->isLoggedIn()) {
            // For API requests, return JSON error instead of redirecting
            if ($isApiRequest || $this->isApiRequest()) {
                // Clear output buffer but preserve headers (including CORS)
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                
                // Set response headers
                http_response_code(401);
                
                // Re-apply CORS headers if needed (they should already be set, but ensure they're present)
                $this->ensureCorsHeaders();
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Authentication required',
                    'message' => 'Please login to access this resource'
                ]);
                exit();
            } else {
                $this->redirectToLogin();
            }
        }
    }
    
    /**
     * Ensure CORS headers are present (helper for auth failures)
     */
    private function ensureCorsHeaders() {
        // Only apply if CORS headers not already sent
        if (!headers_sent()) {
            $allowedOrigins = [
                'http://localhost:5173',
                'http://localhost:5174',
                'http://localhost:5175',
            ];
            
            $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
            
            if (in_array($origin, $allowedOrigins)) {
                header("Access-Control-Allow-Origin: $origin");
                header('Access-Control-Allow-Credentials: true');
                header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
                header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
            }
        }
    }
    
    /**
     * Check if current request is an API request
     */
    private function isApiRequest() {
        // Check if the request is from /api/ directory
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($requestUri, '/api/') !== false) {
            return true;
        }
        
        // Check if Content-Type is application/json
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') !== false) {
            return true;
        }
        
        // Check if Accept header contains application/json
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (strpos($accept, 'application/json') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Redirect to login page
     */
    public function redirectToLogin() {
        header('Location: ' . BASE_URL . '/');
        exit();
    }
    
    /**
     * Redirect to dashboard
     */
    public function redirectToDashboard() {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit();
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        $this->startSession();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        $this->startSession();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Log user activity
     */
    private function logActivity($user_id, $action, $description = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $sql = "INSERT INTO cms_activity_log (user_id, action, description, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $this->db->execute($sql, [$user_id, $action, $description, $ip_address, $user_agent]);
        } catch (Exception $e) {
            error_log('Activity logging error: ' . $e->getMessage());
        }
    }
}

// Initialize authentication
$auth = new Auth();
?>