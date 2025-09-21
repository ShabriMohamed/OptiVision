<?php
require_once '../config/database.php';
requireMedical();

$database = new Database();
$db = $database->getConnection();

// Get statistics for this medical professional
$stats = [];
$medical_id = $_SESSION['user_id'];

// Total patients registered by this medical professional
$query = "SELECT COUNT(*) as count FROM patients WHERE registered_by = ?";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$stats['patients'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total predictions made by this medical professional
$query = "SELECT COUNT(*) as count FROM predictions WHERE medical_professional_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$stats['predictions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent patients
$query = "SELECT * FROM patients WHERE registered_by = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$recent_patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Urgent cases (high urgency predictions from last 7 days)
$query = "SELECT p.*, pt.full_name as patient_name, pr.clinical_assessment 
          FROM predictions pr 
          JOIN patients pt ON pr.patient_id = pt.id 
          JOIN patients p ON p.id = pt.id
          WHERE pr.medical_professional_id = ? 
          AND pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          AND JSON_EXTRACT(pr.clinical_assessment, '$.urgency') = 'HIGH'
          ORDER BY pr.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$urgent_cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Dashboard - OptiVision</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/medical-style.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h4><i class="fas fa-eye"></i> OptiVision</h4>
                <small>Medical Professional</small>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="patients.php" class="nav-link">
                    <i class="fas fa-users"></i> My Patients
                </a>
                <a href="predictions.php" class="nav-link">
                    <i class="fas fa-brain"></i> AI Predictions
                </a>
                <a href="progress.php" class="nav-link">
                    <i class="fa-solid fa-notes-medical"></i> Notes
                </a>
                <a href="progress_tracking.php" class="nav-link">
                    <i class="fas fa-chart-line"></i> Progress Tracking
                </a>
                <a href="../logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="topbar">
                <h2>Medical Dashboard</h2>
                <div class="user-info">
                    <i class="fas fa-user-md"></i>
                    Dr. <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon patients">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-content">
                                <h3><?php echo $stats['patients']; ?></h3>
                                <p>My Patients</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon predictions">
                                <i class="fas fa-brain"></i>
                            </div>
                            <div class="stats-content">
                                <h3><?php echo $stats['predictions']; ?></h3>
                                <p>AI Predictions Made</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Urgent Cases Alert -->
                <?php if (count($urgent_cases) > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-exclamation-triangle"></i> Urgent Cases Requiring Attention</h5>
                            <p>You have <?php echo count($urgent_cases); ?> patient(s) with high urgency findings from the last 7 days.</p>
                            <a href="predictions.php?filter=urgent" class="btn btn-outline-danger btn-sm">View Urgent Cases</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <a href="patients.php?action=add" class="quick-action-btn">
                                            <i class="fas fa-user-plus"></i>
                                            <span>Register New Patient</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="predictions.php?action=new" class="quick-action-btn">
                                            <i class="fas fa-brain"></i>
                                            <span>AI Prediction</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="progress.php?action=add" class="quick-action-btn">
                                            <i class="fas fa-notes-medical"></i>
                                            <span>Add Progress Note</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="patients.php" class="quick-action-btn">
                                            <i class="fas fa-search"></i>
                                            <span>Search Patients</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Patients -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-users"></i> Recent Patients</h5>
                                <a href="patients.php" class="btn btn-primary btn-sm">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_patients) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Patient ID</th>
                                                    <th>Name</th>
                                                    <th>Age</th>
                                                    <th>Gender</th>
                                                    <th>Registered</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_patients as $patient): ?>
                                                    <tr>
                                                        <td><strong><?php echo $patient['patient_id']; ?></strong></td>
                                                        <td><?php echo $patient['full_name']; ?></td>
                                                        <td><?php echo $patient['age']; ?></td>
                                                        <td><?php echo ucfirst($patient['gender']); ?></td>
                                                        <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                                        <td>
                                                            <a href="predictions.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                                                <i class="fas fa-brain"></i> Predict
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No patients registered yet.</p>
                                        <a href="patients.php?action=add" class="btn btn-primary">Register First Patient</a>
                                    </div>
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
