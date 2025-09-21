<?php
require_once 'config/database.php';
startSession();

// Check if user is already logged in
if (isLoggedIn()) {
    redirectToUserDashboard();
}

$error = '';
$login_attempts = $_SESSION['login_attempts'] ?? 0;
$last_attempt = $_SESSION['last_attempt'] ?? 0;

// Rate limiting: 5 attempts per 15 minutes
if ($login_attempts >= 5 && (time() - $last_attempt) < 900) {
    $error = 'Too many login attempts. Please try again in 15 minutes.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = attemptLogin($_POST);
    if ($result['success']) {
        // Reset login attempts on successful login
        unset($_SESSION['login_attempts']);
        unset($_SESSION['last_attempt']);
        redirectToUserDashboard();
    } else {
        $error = $result['message'];
        $_SESSION['login_attempts'] = $login_attempts + 1;
        $_SESSION['last_attempt'] = time();
    }
}

function attemptLogin($data) {
    $database = new Database();
    $db = $database->getConnection();
    
    $identifier = trim($data['identifier'] ?? '');
    $password = $data['password'] ?? '';
    
    // Input validation
    if (empty($identifier) || empty($password)) {
        return ['success' => false, 'message' => 'Please enter both username/email and password'];
    }
    
    // Attempt admin login first
    $adminUser = findAdminUser($db, $identifier);
    if ($adminUser && password_verify($password, $adminUser['password'])) {
        return authenticateUser($adminUser, 'admin');
    }
    
    // Attempt medical professional login
    $medicalUser = findMedicalUser($db, $identifier);
    if ($medicalUser && password_verify($password, $medicalUser['password'])) {
        if ($medicalUser['status'] !== 'active') {
            return ['success' => false, 'message' => 'Account is inactive. Please contact administrator.'];
        }
        return authenticateUser($medicalUser, 'medical');
    }
    
    // Log failed login attempt
    logFailedLogin($identifier, $_SERVER['REMOTE_ADDR']);
    
    return ['success' => false, 'message' => 'Invalid credentials'];
}

function findAdminUser($db, $identifier) {
    $query = "SELECT id, username, email, password, full_name, created_at, updated_at 
              FROM admins 
              WHERE username = ? OR email = ? 
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$identifier, $identifier]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function findMedicalUser($db, $identifier) {
    $query = "SELECT id, username, email, password, full_name, license_number, 
                     specialization, status, created_at, updated_at 
              FROM medical_professionals 
              WHERE (username = ? OR email = ?) 
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$identifier, $identifier]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function authenticateUser($user, $role) {
    // Generate secure session ID
    session_regenerate_id(true);
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['session_token'] = generateSessionToken();
    
    // Additional role-specific session data
    if ($role === 'medical') {
        $_SESSION['license_number'] = $user['license_number'];
        $_SESSION['specialization'] = $user['specialization'];
    }
    
    // Log successful login
    logSuccessfulLogin($user['id'], $role, $_SERVER['REMOTE_ADDR']);
    
    return ['success' => true];
}

function generateSessionToken() {
    return bin2hex(random_bytes(32));
}

function logFailedLogin($identifier, $ip_address) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO login_attempts (identifier, ip_address, attempt_time, success) 
              VALUES (?, ?, NOW(), 0)";
    $stmt = $db->prepare($query);
    $stmt->execute([$identifier, $ip_address]);
}

function logSuccessfulLogin($user_id, $role, $ip_address) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO login_logs (user_id, role, ip_address, login_time) 
              VALUES (?, ?, ?, NOW())";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id, $role, $ip_address]);
}

function redirectToUserDashboard() {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'medical':
            header('Location: medical/dashboard.php');
            break;
        default:
            // Unknown role, destroy session for security
            session_destroy();
            header('Location: index.php?error=invalid_role');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptiVision - Secure Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('assets/images/eye.jpg') center center/cover no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            position: relative;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 2rem 2rem;
            text-align: center;
            position: relative;
        }
        .login-header::before {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        .login-header h2 {
            margin: 0;
            font-weight: 700;
            font-size: 2rem;
        }
        .login-body {
            padding: 3rem 2rem;
        }
        .form-floating {
            margin-bottom: 1.5rem;
        }
        .form-control {
            border-radius: 12px;
            border: 2px solid #e3e6f0;
            padding: 1rem 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.15);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-login:active {
            transform: translateY(-1px);
        }
        .security-badge {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-top: 1rem;
            text-align: center;
        }
        .alert {
            border-radius: 12px;
            border: none;
        }
        .loading {
            display: none;
        }
        .loading.active {
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-eye fa-2x mb-3"></i>
            <h2>OptiVision</h2>
            <p class="mb-0 opacity-75">AI-Powered Corneal Analysis System</p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['logged_out'])): ?>
                <div class="alert alert-success d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div>You have been securely logged out.</div>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="form-floating">
                    <input type="text" class="form-control" id="identifier" name="identifier" 
                           placeholder="Username or Email" required maxlength="100">
                    <label for="identifier">
                        <i class="fas fa-user me-2"></i>Username or Email
                    </label>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Password" required maxlength="100">
                    <label for="password">
                        <i class="fas fa-lock me-2"></i>Password
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-login w-100" id="loginBtn">
                    <span class="btn-text">
                        <i class="fas fa-sign-in-alt me-2"></i>Secure Login
                    </span>
                    <span class="loading">
                        <i class="fas fa-spinner fa-spin me-2"></i>Authenticating...
                    </span>
                </button>
                
                
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            const btnText = btn.querySelector('.btn-text');
            const loading = btn.querySelector('.loading');
            
            btnText.style.display = 'none';
            loading.classList.add('active');
            btn.disabled = true;
        });
        
        // Auto-focus on identifier field
        document.getElementById('identifier').focus();
        
        // Clear form on page load if there was an error
        <?php if ($error): ?>
            document.getElementById('password').value = '';
        <?php endif; ?>
    </script>
</body>
</html>
