<?php
class Database {
    private $host = "localhost";
    private $db_name = "corneal_scope_system";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_FOUND_ROWS => true
                ]
            );
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            die("Database connection failed. Please try again later.");
        }
        return $this->conn;
    }
}

// Enhanced Session Management
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        // Secure session configuration
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.cookie_samesite', 'Strict');
        
        session_start();
        
        // Session timeout (30 minutes of inactivity)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
            session_destroy();
            header('Location: index.php?timeout=1');
            exit();
        }
        $_SESSION['last_activity'] = time();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && 
           isset($_SESSION['role']) && 
           isset($_SESSION['session_token']) &&
           validateSession();
}

function validateSession() {
    // Check if session is still valid
    if (!isset($_SESSION['login_time'])) {
        return false;
    }
    
    // Session expires after 8 hours
    if ((time() - $_SESSION['login_time']) > 28800) {
        return false;
    }
    
    return true;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php");
        exit();
    }
}

function requireAdmin() {
    startSession();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        if (isLoggedIn()) {
            // User is logged in but not admin - redirect to their dashboard
            if ($_SESSION['role'] === 'medical') {
                header("Location: ../medical/dashboard.php");
            } else {
                header("Location: ../index.php");
            }
        } else {
            header("Location: ../index.php");
        }
        exit();
    }
}

function requireMedical() {
    startSession();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'medical') {
        if (isLoggedIn()) {
            // User is logged in but not medical - redirect to their dashboard
            if ($_SESSION['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../index.php");
            }
        } else {
            header("Location: ../index.php");
        }
        exit();
    }
}

function hasPermission($permission) {
    startSession();
    
    if (!isLoggedIn()) {
        return false;
    }
    
    $role = $_SESSION['role'];
    
    // Define role permissions
    $permissions = [
        'admin' => [
            'manage_users',
            'manage_medical_professionals',
            'manage_patients', 
            'view_all_predictions',
            'manage_system_settings',
            'export_data',
            'view_analytics'
        ],
        'medical' => [
            'manage_own_patients',
            'make_predictions',
            'view_own_predictions',
            'add_progress_notes',
            'view_patient_history'
        ]
    ];
    
    return in_array($permission, $permissions[$role] ?? []);
}

function logUserActivity($action, $details = null) {
    if (!isLoggedIn()) return;
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO user_activity_logs (user_id, role, action, details, ip_address, user_agent, created_at) 
              VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($query);
    $stmt->execute([
        $_SESSION['user_id'],
        $_SESSION['role'],
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ]);
}

function secureLogout() {
    startSession();
    
    // Log logout activity
    if (isLoggedIn()) {
        logUserActivity('logout');
    }
    
    // Destroy session
    $_SESSION = [];
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    header('Location: index.php?logged_out=1');
    exit();
}
?>
