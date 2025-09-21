<?php
require_once '../config/database.php';
requireMedical();

$database = new Database();
$db = $database->getConnection();
$medical_id = $_SESSION['user_id'];

// Handle patient registration
if ($_POST && isset($_POST['action']) && $_POST['action'] == 'add_patient') {
    $patient_id = 'P' . date('Ymd') . rand(1000, 9999);
    $full_name = $_POST['full_name'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $medical_history = $_POST['medical_history'];
    
    $query = "INSERT INTO patients (patient_id, full_name, age, gender, phone, email, address, medical_history, registered_by) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$patient_id, $full_name, $age, $gender, $phone, $email, $address, $medical_history, $medical_id])) {
        $success_message = "Patient registered successfully with ID: " . $patient_id;
    } else {
        $error_message = "Failed to register patient";
    }
}

// Get patients for this medical professional
$search = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM patients WHERE registered_by = ?";
$params = [$medical_id];

if ($search) {
    $query .= " AND (full_name LIKE ? OR patient_id LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$query .= " ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients - OptiVision</title>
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
                <h2>My Patients</h2>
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

                <!-- Search and Add Patient -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control" placeholder="Search patients by name, ID, or phone..." value="<?php echo $search; ?>">
                            <button type="submit" class="btn btn-outline-primary ms-2">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                            <i class="fas fa-user-plus"></i> Register New Patient
                        </button>
                    </div>
                </div>

                <!-- Patients List -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-users"></i> Registered Patients (<?php echo count($patients); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($patients) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Patient ID</th>
                                            <th>Name</th>
                                            <th>Age</th>
                                            <th>Gender</th>
                                            <th>Contact</th>
                                            <th>Registered</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($patients as $patient): ?>
                                            <tr>
                                                <td><strong><?php echo $patient['patient_id']; ?></strong></td>
                                                <td><?php echo $patient['full_name']; ?></td>
                                                <td><?php echo $patient['age']; ?></td>
                                                <td><?php echo ucfirst($patient['gender']); ?></td>
                                                <td>
                                                    <?php if ($patient['phone']): ?>
                                                        <small><i class="fas fa-phone"></i> <?php echo $patient['phone']; ?></small><br>
                                                    <?php endif; ?>
                                                    <?php if ($patient['email']): ?>
                                                        <small><i class="fas fa-envelope"></i> <?php echo $patient['email']; ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-info" onclick="viewPatient(<?php echo $patient['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <a href="predictions.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-brain"></i>
                                                        </a>
                                                        <a href="progress.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-success">
                                                            <i class="fas fa-chart-line"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No patients found</h5>
                                <p class="text-muted">Start by registering your first patient.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                                    <i class="fas fa-user-plus"></i> Register First Patient
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Patient Modal -->
    <div class="modal fade" id="addPatientModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Register New Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_patient">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Age *</label>
                                <input type="number" name="age" class="form-control" min="1" max="120" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Gender *</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Medical History</label>
                            <textarea name="medical_history" class="form-control" rows="3" placeholder="Previous conditions, allergies, medications, etc."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Register Patient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Patient Modal -->
    <div class="modal fade" id="viewPatientModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user"></i> Patient Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="patientDetails">
                    <!-- Patient details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function viewPatient(patientId) {
            $('#patientDetails').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#viewPatientModal').modal('show');
            
            $.ajax({
                url: 'ajax/get_patient.php',
                method: 'POST',
                data: { patient_id: patientId },
                success: function(response) {
                    $('#patientDetails').html(response);
                },
                error: function() {
                    $('#patientDetails').html('<div class="alert alert-danger">Error loading patient details</div>');
                }
            });
        }
    </script>
</body>
</html>
