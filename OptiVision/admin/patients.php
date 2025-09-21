<?php
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// Handle CRUD Operations
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_patient':
            $result = addPatient($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'update_patient':
            $result = updatePatient($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'delete_patient':
            $result = deletePatient($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'transfer_patient':
            $result = transferPatient($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
    }
}

// CRUD Functions
function addPatient($db, $data) {
    try {
        // Validate required fields
        $required = ['full_name', 'age', 'gender', 'registered_by'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field '{$field}' is required"];
            }
        }
        
        // Generate unique patient ID
        do {
            $patient_id = 'P' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $check_query = "SELECT id FROM patients WHERE patient_id = ?";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->execute([$patient_id]);
        } while ($check_stmt->fetch());
        
        // Insert new patient
        $query = "INSERT INTO patients (patient_id, full_name, age, gender, phone, email, address, medical_history, registered_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            $patient_id,
            $data['full_name'],
            $data['age'],
            $data['gender'],
            $data['phone'] ?? null,
            $data['email'] ?? null,
            $data['address'] ?? null,
            $data['medical_history'] ?? null,
            $data['registered_by']
        ]);
        
        return ['success' => true, 'message' => "Patient registered successfully with ID: {$patient_id}"];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function updatePatient($db, $data) {
    try {
        $patient_id = $data['patient_id'];
        
        // Update patient
        $query = "UPDATE patients SET full_name = ?, age = ?, gender = ?, phone = ?, email = ?, address = ?, medical_history = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            $data['full_name'],
            $data['age'],
            $data['gender'],
            $data['phone'] ?? null,
            $data['email'] ?? null,
            $data['address'] ?? null,
            $data['medical_history'] ?? null,
            $patient_id
        ]);
        
        return ['success' => true, 'message' => 'Patient information updated successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function deletePatient($db, $data) {
    try {
        $patient_id = $data['patient_id'];
        
        // Check if patient has predictions or progress entries
        $check_predictions = "SELECT COUNT(*) as count FROM predictions WHERE patient_id = ?";
        $check_stmt = $db->prepare($check_predictions);
        $check_stmt->execute([$patient_id]);
        $prediction_count = $check_stmt->fetch()['count'];
        
        $check_progress = "SELECT COUNT(*) as count FROM patient_progress WHERE patient_id = ?";
        $check_stmt = $db->prepare($check_progress);
        $check_stmt->execute([$patient_id]);
        $progress_count = $check_stmt->fetch()['count'];
        
        if ($prediction_count > 0 || $progress_count > 0) {
            return ['success' => false, 'message' => "Cannot delete patient with existing medical records ({$prediction_count} predictions, {$progress_count} progress entries)"];
        }
        
        // Delete patient
        $query = "DELETE FROM patients WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$patient_id]);
        
        return ['success' => true, 'message' => 'Patient deleted successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function transferPatient($db, $data) {
    try {
        $patient_id = $data['patient_id'];
        $new_medical_id = $data['new_medical_id'];
        
        // Update patient's registered_by field
        $query = "UPDATE patients SET registered_by = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$new_medical_id, $patient_id]);
        
        return ['success' => true, 'message' => 'Patient transferred successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Get patients with search and pagination
$search = $_GET['search'] ?? '';
$medical_filter = $_GET['medical_filter'] ?? '';
$age_range = $_GET['age_range'] ?? '';
$gender_filter = $_GET['gender'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(p.full_name LIKE ? OR p.patient_id LIKE ? OR p.phone LIKE ? OR p.email LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if ($medical_filter) {
    $where_conditions[] = "p.registered_by = ?";
    $params[] = $medical_filter;
}

if ($gender_filter) {
    $where_conditions[] = "p.gender = ?";
    $params[] = $gender_filter;
}

if ($age_range) {
    switch ($age_range) {
        case '0-18':
            $where_conditions[] = "p.age BETWEEN 0 AND 18";
            break;
        case '19-35':
            $where_conditions[] = "p.age BETWEEN 19 AND 35";
            break;
        case '36-55':
            $where_conditions[] = "p.age BETWEEN 36 AND 55";
            break;
        case '56+':
            $where_conditions[] = "p.age >= 56";
            break;
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM patients p {$where_clause}";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $per_page);

// Get patients
$query = "SELECT p.*, mp.full_name as medical_professional_name, mp.specialization,
          (SELECT COUNT(*) FROM predictions WHERE patient_id = p.id) as prediction_count,
          (SELECT COUNT(*) FROM patient_progress WHERE patient_id = p.id) as progress_count,
          (SELECT created_at FROM predictions WHERE patient_id = p.id ORDER BY created_at DESC LIMIT 1) as last_prediction
          FROM patients p 
          LEFT JOIN medical_professionals mp ON p.registered_by = mp.id 
          {$where_clause}
          ORDER BY p.created_at DESC 
          LIMIT {$per_page} OFFSET {$offset}";
$stmt = $db->prepare($query);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get medical professionals for dropdowns
$medical_query = "SELECT id, full_name, specialization FROM medical_professionals WHERE status = 'active' ORDER BY full_name";
$medical_stmt = $db->prepare($medical_query);
$medical_stmt->execute();
$medical_professionals = $medical_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN gender = 'male' THEN 1 END) as male,
    COUNT(CASE WHEN gender = 'female' THEN 1 END) as female,
    AVG(age) as avg_age,
    COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_registrations,
    COUNT(CASE WHEN DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as week_registrations
    FROM patients";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management - OptiVision Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <style>
        .patient-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 12px;
            font-size: 16px;
        }
        .patient-avatar.male { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .patient-avatar.female { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .patient-avatar.other { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .stats-mini {
            background: white;
            border-radius: 10px;
            padding: 1.2rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid;
            transition: transform 0.3s ease;
        }
        .stats-mini:hover { transform: translateY(-3px); }
        .stats-mini.total { border-left-color: #667eea; }
        .stats-mini.male { border-left-color: #28a745; }
        .stats-mini.female { border-left-color: #e83e8c; }
        .stats-mini.age { border-left-color: #ffc107; }
        
        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }
        
        .medical-history-preview {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .activity-indicators {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .activity-indicators .badge {
            font-size: 0.75em;
        }
        
        .table td {
            vertical-align: middle;
        }
    </style>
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
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="medical_professionals.php" class="nav-link">
                    <i class="fas fa-user-md"></i> Medical Professionals
                </a>
                <a href="patients.php" class="nav-link active">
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
                <h2>Patient Management</h2>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <?php echo $_SESSION['full_name']; ?>
                </div>
            </div>

            <div class="container-fluid">
                <!-- Alert Messages -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-mini total">
                            <h4 class="mb-1 text-primary"><?php echo $stats['total']; ?></h4>
                            <small class="text-muted">Total Patients</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini male">
                            <h4 class="mb-1 text-success"><?php echo $stats['male']; ?></h4>
                            <small class="text-muted">Male Patients</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini female">
                            <h4 class="mb-1" style="color: #e83e8c;"><?php echo $stats['female']; ?></h4>
                            <small class="text-muted">Female Patients</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini age">
                            <h4 class="mb-1 text-warning"><?php echo round($stats['avg_age']); ?></h4>
                            <small class="text-muted">Average Age</small>
                        </div>
                    </div>
                </div>

                <!-- Advanced Filters -->
                <div class="filter-card">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <div class="position-relative">
                                <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d;"></i>
                                <input type="text" name="search" class="form-control ps-5" 
                                       placeholder="Search patients..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select name="medical_filter" class="form-select">
                                <option value="">All Doctors</option>
                                <?php foreach ($medical_professionals as $medical): ?>
                                    <option value="<?php echo $medical['id']; ?>" 
                                            <?php echo $medical_filter == $medical['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($medical['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="gender" class="form-select">
                                <option value="">All Genders</option>
                                <option value="male" <?php echo $gender_filter === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $gender_filter === 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo $gender_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="age_range" class="form-select">
                                <option value="">All Ages</option>
                                <option value="0-18" <?php echo $age_range === '0-18' ? 'selected' : ''; ?>>0-18 years</option>
                                <option value="19-35" <?php echo $age_range === '19-35' ? 'selected' : ''; ?>>19-35 years</option>
                                <option value="36-55" <?php echo $age_range === '36-55' ? 'selected' : ''; ?>>36-55 years</option>
                                <option value="56+" <?php echo $age_range === '56+' ? 'selected' : ''; ?>>56+ years</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Patients Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i> Patient Records 
                            <span class="badge bg-primary"><?php echo $total_records; ?></span>
                        </h5>
                        <div>
                            <button type="button" class="btn btn-success btn-sm me-2" onclick="exportPatients()">
                                <i class="fas fa-download"></i> Export
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                                <i class="fas fa-user-plus"></i> Add Patient
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($patients) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Patient</th>
                                            <th>Contact Information</th>
                                            <th>Medical Professional</th>
                                            <th>Medical Activity</th>
                                            <th>Registration</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($patients as $patient): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="patient-avatar <?php echo $patient['gender']; ?>">
                                                            <?php echo strtoupper(substr($patient['full_name'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong><br>
                                                            <small class="text-muted">
                                                                ID: <?php echo htmlspecialchars($patient['patient_id']); ?> • 
                                                                <?php echo $patient['age']; ?> years • 
                                                                <?php echo ucfirst($patient['gender']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <?php if ($patient['phone']): ?>
                                                            <div><i class="fas fa-phone text-success me-1"></i><?php echo htmlspecialchars($patient['phone']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($patient['email']): ?>
                                                            <div><i class="fas fa-envelope text-primary me-1"></i><?php echo htmlspecialchars($patient['email']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($patient['address']): ?>
                                                            <div class="text-muted"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars(substr($patient['address'], 0, 30) . (strlen($patient['address']) > 30 ? '...' : '')); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($patient['medical_professional_name']): ?>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($patient['medical_professional_name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($patient['specialization'] ?: 'General'); ?></small>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Unassigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="activity-indicators">
                                                        <span class="badge bg-info"><?php echo $patient['prediction_count']; ?> Predictions</span>
                                                        <span class="badge bg-success"><?php echo $patient['progress_count']; ?> Progress</span>
                                                        <?php if ($patient['last_prediction']): ?>
                                                            <small class="text-muted d-block mt-1">
                                                                Last: <?php echo date('M j, Y', strtotime($patient['last_prediction'])); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <?php echo date('M j, Y', strtotime($patient['created_at'])); ?><br>
                                                        <span class="text-muted"><?php echo date('H:i', strtotime($patient['created_at'])); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                onclick="viewPatient(<?php echo $patient['id']; ?>)" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-warning" 
                                                                onclick="editPatient(<?php echo $patient['id']; ?>)" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-secondary" 
                                                                onclick="transferPatient(<?php echo $patient['id']; ?>)" title="Transfer">
                                                            <i class="fas fa-exchange-alt"></i>
                                                        </button>
                                                        <?php if ($patient['prediction_count'] == 0 && $patient['progress_count'] == 0): ?>
                                                            <button type="button" class="btn btn-sm btn-danger" 
                                                                    onclick="deletePatient(<?php echo $patient['id']; ?>, '<?php echo htmlspecialchars($patient['full_name']); ?>')" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <div class="d-flex justify-content-between align-items-center p-3">
                                    <div>
                                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $per_page, $total_records); ?> 
                                        of <?php echo $total_records; ?> patients
                                    </div>
                                    <nav>
                                        <ul class="pagination mb-0">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&medical_filter=<?php echo $medical_filter; ?>&gender=<?php echo $gender_filter; ?>&age_range=<?php echo $age_range; ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php 
                                            $start_page = max(1, $page - 2);
                                            $end_page = min($total_pages, $page + 2);
                                            for ($i = $start_page; $i <= $end_page; $i++): 
                                            ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&medical_filter=<?php echo $medical_filter; ?>&gender=<?php echo $gender_filter; ?>&age_range=<?php echo $age_range; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&medical_filter=<?php echo $medical_filter; ?>&gender=<?php echo $gender_filter; ?>&age_range=<?php echo $age_range; ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No patients found</h5>
                                <p class="text-muted">
                                    <?php echo ($search || $medical_filter || $gender_filter || $age_range) ? 'No patients match your search criteria.' : 'Start by registering the first patient.'; ?>
                                </p>
                                <?php if (!$search && !$medical_filter && !$gender_filter && !$age_range): ?>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                                        <i class="fas fa-user-plus"></i> Register First Patient
                                    </button>
                                <?php endif; ?>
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
                <form method="POST" id="addPatientForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_patient">
                        
                        <!-- Personal Information -->
                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-user"></i> Personal Information</h6>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Age <span class="text-danger">*</span></label>
                                <input type="number" name="age" class="form-control" min="0" max="150" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigned Medical Professional <span class="text-danger">*</span></label>
                                <select name="registered_by" class="form-select" required>
                                    <option value="">Select medical professional</option>
                                    <?php foreach ($medical_professionals as $medical): ?>
                                        <option value="<?php echo $medical['id']; ?>">
                                            <?php echo htmlspecialchars($medical['full_name']); ?> 
                                            (<?php echo htmlspecialchars($medical['specialization'] ?: 'General'); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Contact Information -->
                        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-address-book"></i> Contact Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <!-- Medical Information -->
                        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-notes-medical"></i> Medical Information</h6>
                        <div class="mb-3">
                            <label class="form-label">Medical History</label>
                            <textarea name="medical_history" class="form-control" rows="3" 
                                      placeholder="Previous conditions, allergies, medications, surgeries, etc."></textarea>
                            <small class="form-text text-muted">Include any relevant medical history, chronic conditions, allergies, or current medications</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Register Patient
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Patient Modal -->
    <div class="modal fade" id="editPatientModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Patient Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="editPatientContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- View Patient Modal -->
    <div class="modal fade" id="viewPatientModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-user"></i> Patient Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewPatientContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Transfer Patient Modal -->
    <div class="modal fade" id="transferPatientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt"></i> Transfer Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="transferPatientForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="transfer_patient">
                        <input type="hidden" name="patient_id" id="transferPatientId">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Transfer Patient:</strong> <span id="transferPatientName"></span>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Transfer to Medical Professional <span class="text-danger">*</span></label>
                            <select name="new_medical_id" class="form-select" required>
                                <option value="">Select new medical professional</option>
                                <?php foreach ($medical_professionals as $medical): ?>
                                    <option value="<?php echo $medical['id']; ?>">
                                        <?php echo htmlspecialchars($medical['full_name']); ?> 
                                        (<?php echo htmlspecialchars($medical['specialization'] ?: 'General'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            This will transfer the patient's care to the selected medical professional. All future interactions will be managed by the new professional.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-exchange-alt"></i> Transfer Patient
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden Forms -->
    <form id="deletePatientForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_patient">
        <input type="hidden" name="patient_id" id="deletePatientId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // View Patient
        function viewPatient(patientId) {
            $('#viewPatientContent').html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#viewPatientModal').modal('show');
            
            $.ajax({
                url: 'ajax/view_patient.php',
                method: 'POST',
                data: { patient_id: patientId },
                success: function(response) {
                    $('#viewPatientContent').html(response);
                },
                error: function() {
                    $('#viewPatientContent').html('<div class="alert alert-danger">Error loading patient details</div>');
                }
            });
        }

        // Edit Patient
        function editPatient(patientId) {
            $('#editPatientContent').html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#editPatientModal').modal('show');
            
            $.ajax({
                url: 'ajax/edit_patient.php',
                method: 'POST',
                data: { patient_id: patientId },
                success: function(response) {
                    $('#editPatientContent').html(response);
                },
                error: function() {
                    $('#editPatientContent').html('<div class="alert alert-danger">Error loading patient form</div>');
                }
            });
        }

        // Transfer Patient
        function transferPatient(patientId) {
            // Get patient name from table row
            const patientName = $(event.target).closest('tr').find('strong').first().text();
            $('#transferPatientId').val(patientId);
            $('#transferPatientName').text(patientName);
            $('#transferPatientModal').modal('show');
        }

        // Delete Patient
        function deletePatient(patientId, patientName) {
            if (confirm(`Are you sure you want to delete patient "${patientName}"?\n\nThis action cannot be undone and will permanently remove all patient data.`)) {
                $('#deletePatientId').val(patientId);
                $('#deletePatientForm').submit();
            }
        }

        // Export Patients
        function exportPatients() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', '1');
            window.open(`ajax/export_patients.php?${params.toString()}`, '_blank');
        }

        // Auto-submit search form with delay
        let searchTimeout;
        $('input[name="search"]').on('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                $(this).closest('form').submit();
            }, 500);
        });

        // Form validation
        $('#addPatientForm').on('submit', function(e) {
            const age = parseInt($(this).find('input[name="age"]').val());
            if (age < 0 || age > 150) {
                e.preventDefault();
                alert('Please enter a valid age between 0 and 150');
                return false;
            }
        });
    </script>
</body>
</html>
