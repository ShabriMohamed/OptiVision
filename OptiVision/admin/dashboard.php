<?php
require_once '../config/database.php';
require_once '../includes/route_guard.php';

// Protect this page - only admins can access
RouteGuard::protect('admin');

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total medical professionals
$query = "SELECT COUNT(*) as count FROM medical_professionals";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['medical_professionals'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total patients
$query = "SELECT COUNT(*) as count FROM patients";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['patients'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total predictions
$query = "SELECT COUNT(*) as count FROM predictions";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['predictions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent activities
$query = "SELECT 'prediction' as type, p.created_at, pt.full_name as patient_name, mp.full_name as doctor_name 
          FROM predictions p 
          JOIN patients pt ON p.patient_id = pt.id 
          JOIN medical_professionals mp ON p.medical_professional_id = mp.id 
          ORDER BY p.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - OptiVision</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h4><i class="fas fa-eye"></i> OptiVision</h4>
                <small>Admin Panel</small>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="medical_professionals.php" class="nav-link">
                    <i class="fas fa-user-md"></i> Medical Professionals
                </a>
                <a href="patients.php" class="nav-link">
                    <i class="fas fa-users"></i> Patients
                </a>
                <a href="../logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="topbar">
                <h2>Dashboard</h2>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    Welcome, <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-icon medical">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="stats-content">
                                <h3><?php echo $stats['medical_professionals']; ?></h3>
                                <p>Medical Professionals</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-icon patients">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-content">
                                <h3><?php echo $stats['patients']; ?></h3>
                                <p>Total Patients</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-icon predictions">
                                <i class="fas fa-brain"></i>
                            </div>
                            <div class="stats-content">
                                <h3><?php echo $stats['predictions']; ?></h3>
                                <p>AI Predictions</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history"></i> Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_activities) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Activity</th>
                                                    <th>Patient</th>
                                                    <th>Doctor</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_activities as $activity): ?>
                                                    <tr>
                                                        <td>
                                                            <i class="fas fa-brain text-primary"></i>
                                                            AI Prediction
                                                        </td>
                                                        <td><?php echo $activity['patient_name']; ?></td>
                                                        <td><?php echo $activity['doctor_name']; ?></td>
                                                        <td><?php echo date('M j, Y H:i', strtotime($activity['created_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No recent activities found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
