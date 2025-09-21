<?php
require_once '../config/database.php';
requireMedical();

$database = new Database();
$db = $database->getConnection();
$medical_id = $_SESSION['user_id'];

// Handle adding progress entry
if ($_POST && isset($_POST['action']) && $_POST['action'] == 'add_progress') {
    $patient_id = $_POST['patient_id'];
    $visit_date = $_POST['visit_date'];
    $symptoms = $_POST['symptoms'];
    $treatment_given = $_POST['treatment_given'];
    $notes = $_POST['notes'];
    $follow_up_date = $_POST['follow_up_date'] ?: null;
    $status = $_POST['status'];
    
    $query = "INSERT INTO patient_progress (patient_id, medical_professional_id, visit_date, symptoms, treatment_given, notes, follow_up_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$patient_id, $medical_id, $visit_date, $symptoms, $treatment_given, $notes, $follow_up_date, $status])) {
        $success_message = "Progress entry added successfully";
    } else {
        $error_message = "Failed to add progress entry";
    }
}

// Get patients for dropdown
$query = "SELECT id, patient_id, full_name FROM patients WHERE registered_by = ? ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->execute([$medical_id]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get progress entries
$patient_filter = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';
$query = "SELECT pp.*, p.full_name as patient_name, p.patient_id as patient_code 
          FROM patient_progress pp 
          JOIN patients p ON pp.patient_id = p.id 
          WHERE pp.medical_professional_id = ?";
$params = [$medical_id];

if ($patient_filter) {
    $query .= " AND pp.patient_id = ?";
    $params[] = $patient_filter;
}

$query .= " ORDER BY pp.visit_date DESC, pp.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$progress_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Tracking - OptiVision</title>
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
                <h2>Progress Tracking</h2>
                <div class="user-info">
                    <i class="fas fa-user-md"></i>
                    Dr. <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filter and Add Progress -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <form method="GET" class="d-flex">
                            <select name="patient_id" class="form-select">
                                <option value="">All Patients</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>" <?php echo ($patient_filter == $patient['id']) ? 'selected' : ''; ?>>
                                        <?php echo $patient['patient_id'] . ' - ' . $patient['full_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-outline-primary ms-2">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6 text-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProgressModal">
                            <i class="fas fa-plus"></i> Add Progress Entry
                        </button>
                    </div>
                </div>

                <!-- Progress Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Patient Progress Timeline</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($progress_entries) > 0): ?>
                            <div class="progress-timeline">
                                <?php foreach ($progress_entries as $entry): ?>
                                    <div class="progress-item status-<?php echo $entry['status']; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1"><?php echo $entry['patient_name']; ?></h6>
                                                <small class="text-muted"><?php echo $entry['patient_code']; ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?php echo $entry['status'] === 'improving' ? 'success' : ($entry['status'] === 'worsening' ? 'danger' : 'warning'); ?>">
                                                    <?php echo ucfirst($entry['status']); ?>
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($entry['visit_date'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <?php if ($entry['symptoms']): ?>
                                            <div class="mb-2">
                                                <strong>Symptoms:</strong><br>
                                                <?php echo nl2br(htmlspecialchars($entry['symptoms'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($entry['treatment_given']): ?>
                                            <div class="mb-2">
                                                <strong>Treatment:</strong><br>
                                                <?php echo nl2br(htmlspecialchars($entry['treatment_given'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($entry['notes']): ?>
                                            <div class="mb-2">
                                                <strong>Notes:</strong><br>
                                                <?php echo nl2br(htmlspecialchars($entry['notes'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($entry['follow_up_date']): ?>
                                            <div class="mb-0">
                                                <i class="fas fa-calendar-alt text-primary"></i>
                                                <strong>Follow-up:</strong> <?php echo date('M j, Y', strtotime($entry['follow_up_date'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No progress entries found</h5>
                                <p class="text-muted">Start tracking patient progress by adding your first entry.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProgressModal">
                                    <i class="fas fa-plus"></i> Add First Entry
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Progress Modal -->
    <div class="modal fade" id="addProgressModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add Progress Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_progress">
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Patient *</label>
                                <select name="patient_id" class="form-select" required>
                                    <option value="">Select Patient</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?php echo $patient['id']; ?>" 
                                                <?php echo ($patient_filter && $patient_filter == $patient['id']) ? 'selected' : ''; ?>>
                                            <?php echo $patient['patient_id'] . ' - ' . $patient['full_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Visit Date *</label>
                                <input type="date" name="visit_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Symptoms</label>
                            <textarea name="symptoms" class="form-control" rows="3" placeholder="Describe current symptoms and patient complaints..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Treatment Given</label>
                            <textarea name="treatment_given" class="form-control" rows="3" placeholder="Describe treatments, medications, or interventions provided..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Clinical Notes</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Additional clinical observations, recommendations, or notes..."></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Patient Status *</label>
                                <select name="status" class="form-select" required>
                                    <option value="improving">Improving</option>
                                    <option value="stable" selected>Stable</option>
                                    <option value="worsening">Worsening</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Follow-up Date</label>
                            <input type="date" name="follow_up_date" class="form-control">
                            <small class="form-text text-muted">Optional: Schedule next follow-up visit</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Progress Entry</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
