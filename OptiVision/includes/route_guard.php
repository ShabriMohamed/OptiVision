<?php
class RouteGuard {
    
    public static function protect($requiredRole = null, $requiredPermission = null) {
        startSession();
        
        if (!isLoggedIn()) {
            self::redirectToLogin();
        }
        
        if ($requiredRole && $_SESSION['role'] !== $requiredRole) {
            self::accessDenied();
        }
        
        if ($requiredPermission && !hasPermission($requiredPermission)) {
            self::accessDenied();
        }
        
        // Log page access
        $page = basename($_SERVER['PHP_SELF']);
        logUserActivity('page_access', $page);
    }
    
    private static function redirectToLogin() {
        $current_page = $_SERVER['REQUEST_URI'];
        header("Location: /corneal_api/index.php?redirect=" . urlencode($current_page));
        exit();
    }
    
    private static function accessDenied() {
        http_response_code(403);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Access Denied - OptiVision</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="bg-light">
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white">
                                <h4><i class="fas fa-shield-alt"></i> Access Denied</h4>
                            </div>
                            <div class="card-body text-center">
                                <i class="fas fa-ban fa-5x text-danger mb-3"></i>
                                <h5>You don't have permission to access this resource</h5>
                                <p class="text-muted">Please contact your administrator if you believe this is an error.</p>
                                <a href="javascript:history.back()" class="btn btn-secondary me-2">Go Back</a>
                                <a href="/corneal_api/<?php echo $_SESSION['role']; ?>/dashboard.php" class="btn btn-primary">Dashboard</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}
?>
