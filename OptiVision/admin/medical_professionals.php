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
        case 'add_medical':
            $result = addMedicalProfessional($db, $_POST, $_SESSION['user_id']);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'update_medical':
            $result = updateMedicalProfessional($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'update_status':
            $result = updateMedicalStatus($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'delete_medical':
            $result = deleteMedicalProfessional($db, $_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
    }
}

// CRUD Functions
function addMedicalProfessional($db, $data, $admin_id) {
    try {
        // Validate required fields
        $required = ['username', 'email', 'password', 'full_name', 'license_number'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field '{$field}' is required"];
            }
        }
        
        // Check for duplicates
        $check_query = "SELECT id FROM medical_professionals WHERE username = ? OR email = ? OR license_number = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$data['username'], $data['email'], $data['license_number']]);
        
        if ($check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Username, email, or license number already exists'];
        }
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert new medical professional
        $query = "INSERT INTO medical_professionals (username, email, password, full_name, license_number, specialization, phone, hospital_clinic, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)";
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            $data['username'],
            $data['email'],
            $hashed_password,
            $data['full_name'],
            $data['license_number'],
            $data['specialization'] ?? null,
            $data['phone'] ?? null,
            $data['hospital_clinic'] ?? null,
            $admin_id
        ]);
        
        return ['success' => true, 'message' => 'Medical professional registered successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function updateMedicalProfessional($db, $data) {
    try {
        $medical_id = $data['medical_id'];
        
        // Check for duplicates (excluding current record)
        $check_query = "SELECT id FROM medical_professionals WHERE (username = ? OR email = ? OR license_number = ?) AND id != ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$data['username'], $data['email'], $data['license_number'], $medical_id]);
        
        if ($check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Username, email, or license number already exists'];
        }
        
        // Update query
        $query = "UPDATE medical_professionals SET username = ?, email = ?, full_name = ?, license_number = ?, specialization = ?, phone = ?, hospital_clinic = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            $data['username'],
            $data['email'],
            $data['full_name'],
            $data['license_number'],
            $data['specialization'] ?? null,
            $data['phone'] ?? null,
            $data['hospital_clinic'] ?? null,
            $medical_id
        ]);
        
        // Update password if provided
        if (!empty($data['password'])) {
            $password_query = "UPDATE medical_professionals SET password = ? WHERE id = ?";
            $password_stmt = $db->prepare($password_query);
            $password_stmt->execute([password_hash($data['password'], PASSWORD_DEFAULT), $medical_id]);
        }
        
        return ['success' => true, 'message' => 'Medical professional updated successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function updateMedicalStatus($db, $data) {
    try {
        $query = "UPDATE medical_professionals SET status = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$data['status'], $data['medical_id']]);
        
        $status_text = $data['status'] === 'active' ? 'activated' : 'deactivated';
        return ['success' => true, 'message' => "Medical professional {$status_text} successfully"];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function deleteMedicalProfessional($db, $data) {
    try {
        $medical_id = $data['medical_id'];
        
        // Check if medical professional has patients or predictions
        $check_patients = "SELECT COUNT(*) as count FROM patients WHERE registered_by = ?";
        $check_stmt = $db->prepare($check_patients);
        $check_stmt->execute([$medical_id]);
        $patient_count = $check_stmt->fetch()['count'];
        
        if ($patient_count > 0) {
            return ['success' => false, 'message' => "Cannot delete medical professional with {$patient_count} registered patients"];
        }
        
        // Delete medical professional
        $query = "DELETE FROM medical_professionals WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$medical_id]);
        
        return ['success' => true, 'message' => 'Medical professional deleted successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Get medical professionals with search and pagination
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(mp.full_name LIKE ? OR mp.email LIKE ? OR mp.username LIKE ? OR mp.license_number LIKE ? OR mp.specialization LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
}

if ($status_filter) {
    $where_conditions[] = "mp.status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM medical_professionals mp {$where_clause}";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $per_page);

// Get medical professionals
$query = "SELECT mp.*, a.full_name as created_by_name,
          (SELECT COUNT(*) FROM patients WHERE registered_by = mp.id) as patient_count,
          (SELECT COUNT(*) FROM predictions WHERE medical_professional_id = mp.id) as prediction_count
          FROM medical_professionals mp 
          LEFT JOIN admins a ON mp.created_by = a.id 
          {$where_clause}
          ORDER BY mp.created_at DESC 
          LIMIT {$per_page} OFFSET {$offset}";
$stmt = $db->prepare($query);
$stmt->execute($params);
$medical_professionals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
    COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_registrations
    FROM medical_professionals";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Professionals Management - OptiVision Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <style>
        .stats-mini {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }
        .stats-mini.total { border-left-color: #667eea; }
        .stats-mini.active { border-left-color: #28a745; }
        .stats-mini.inactive { border-left-color: #dc3545; }
        .stats-mini.today { border-left-color: #ffc107; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .table-responsive {
            border-radius: 8px;
        }
        
        .status-badge {
            font-size: 0.875em;
            padding: 0.4em 0.8em;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
        }
        
        .search-box .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .pagination-wrapper {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-top: 1rem;
        }
        
        .medical-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 10px;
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
                <a href="medical_professionals.php" class="nav-link active">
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
                <h2>Medical Professionals Management</h2>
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
                            <h4 class="mb-1"><?php echo $stats['total']; ?></h4>
                            <small class="text-muted">Total Professionals</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini active">
                            <h4 class="mb-1 text-success"><?php echo $stats['active']; ?></h4>
                            <small class="text-muted">Active</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini inactive">
                            <h4 class="mb-1 text-danger"><?php echo $stats['inactive']; ?></h4>
                            <small class="text-muted">Inactive</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-mini today">
                            <h4 class="mb-1 text-warning"><?php echo $stats['today_registrations']; ?></h4>
                            <small class="text-muted">Registered Today</small>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter Controls -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <form method="GET" class="search-box">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search professionals..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <?php if ($status_filter): ?>
                                <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <form method="GET" class="d-flex">
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <?php if ($search): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMedicalModal">
                            <i class="fas fa-user-plus"></i> Add Medical Professional
                        </button>
                    </div>
                </div>

                <!-- Medical Professionals Table -->
                <div class="card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-user-md"></i> Medical Professionals List 
                            <span class="badge bg-primary"><?php echo $total_records; ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($medical_professionals) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Professional</th>
                                            <th>Contact Information</th>
                                            <th>Professional Details</th>
                                            <th>Statistics</th>
                                            <th>Status</th>
                                            <th>Registered</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($medical_professionals as $medical): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="medical-avatar">
                                                            <?php echo strtoupper(substr($medical['full_name'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($medical['full_name']); ?></strong><br>
                                                            <small class="text-muted">@<?php echo htmlspecialchars($medical['username']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <div><i class="fas fa-envelope text-primary"></i> <?php echo htmlspecialchars($medical['email']); ?></div>
                                                        <?php if ($medical['phone']): ?>
                                                            <div><i class="fas fa-phone text-success"></i> <?php echo htmlspecialchars($medical['phone']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($medical['hospital_clinic']): ?>
                                                            <div><i class="fas fa-hospital text-info"></i> <?php echo htmlspecialchars($medical['hospital_clinic']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong>License:</strong> <?php echo htmlspecialchars($medical['license_number']); ?><br>
                                                        <strong>Specialization:</strong> <?php echo htmlspecialchars($medical['specialization'] ?: 'General'); ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <span class="badge bg-info"><?php echo $medical['patient_count']; ?> Patients</span><br>
                                                        <span class="badge bg-success"><?php echo $medical['prediction_count']; ?> Predictions</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge status-badge bg-<?php echo $medical['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                        <?php echo ucfirst($medical['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <?php echo date('M j, Y', strtotime($medical['created_at'])); ?><br>
                                                        <?php if ($medical['created_by_name']): ?>
                                                            <span class="text-muted">by <?php echo htmlspecialchars($medical['created_by_name']); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                onclick="viewMedical(<?php echo $medical['id']; ?>)"
                                                                title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-warning" 
                                                                onclick="editMedical(<?php echo $medical['id']; ?>)"
                                                                title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-<?php echo $medical['status'] === 'active' ? 'secondary' : 'success'; ?>" 
                                                                onclick="toggleStatus(<?php echo $medical['id']; ?>, '<?php echo $medical['status']; ?>')"
                                                                title="<?php echo $medical['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                            <i class="fas fa-<?php echo $medical['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                                        </button>
                                                        <?php if ($medical['patient_count'] == 0): ?>
                                                            <button type="button" class="btn btn-sm btn-danger" 
                                                                    onclick="deleteMedical(<?php echo $medical['id']; ?>, '<?php echo htmlspecialchars($medical['full_name']); ?>')"
                                                                    title="Delete">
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
                                <div class="pagination-wrapper">
                                    <div>
                                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $per_page, $total_records); ?> 
                                        of <?php echo $total_records; ?> records
                                    </div>
                                    <nav>
                                        <ul class="pagination mb-0">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-md fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No medical professionals found</h5>
                                <p class="text-muted">
                                    <?php echo $search || $status_filter ? 'No results match your search criteria.' : 'Start by registering the first medical professional.'; ?>
                                </p>
                                <?php if (!$search && !$status_filter): ?>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMedicalModal">
                                        <i class="fas fa-user-plus"></i> Add First Medical Professional
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Medical Professional Modal -->
    <div class="modal fade" id="addMedicalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add Medical Professional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="addMedicalForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_medical">
                        
                        <!-- Personal Information -->
                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-user"></i> Personal Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">License Number <span class="text-danger">*</span></label>
                                <input type="text" name="license_number" class="form-control" required>
                            </div>
                        </div>
                        
                        <!-- Account Information -->
                        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-key"></i> Account Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control" required>
                                <small class="form-text text-muted">Username for login access</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                                <small class="form-text text-muted">Minimum 6 characters</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control">
                            </div>
                        </div>
                        
                        <!-- Professional Information -->
                        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-stethoscope"></i> Professional Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Specialization</label>
                                <select name="specialization" class="form-select">
                                    <option value="">Select specialization</option>
                                    <option value="Ophthalmology">Ophthalmology</option>
                                    <option value="General Medicine">General Medicine</option>
                                    <option value="Internal Medicine">Internal Medicine</option>
                                    <option value="Emergency Medicine">Emergency Medicine</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hospital/Clinic</label>
                                <input type="text" name="hospital_clinic" class="form-control" placeholder="Workplace name">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Register Medical Professional
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Medical Professional Modal -->
    <div class="modal fade" id="editMedicalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Medical Professional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="editMedicalContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- View Medical Professional Modal -->
    <div class="modal fade" id="viewMedicalModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-user-md"></i> Medical Professional Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewMedicalContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Forms for Actions -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="medical_id" id="statusMedicalId">
        <input type="hidden" name="status" id="statusValue">
    </form>

    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_medical">
        <input type="hidden" name="medical_id" id="deleteMedicalId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Toggle Status
        function toggleStatus(medicalId, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            const action = newStatus === 'active' ? 'activate' : 'deactivate';
            
            if (confirm(`Are you sure you want to ${action} this medical professional?`)) {
                document.getElementById('statusMedicalId').value = medicalId;
                document.getElementById('statusValue').value = newStatus;
                document.getElementById('statusForm').submit();
            }
        }

        // Delete Medical Professional
        function deleteMedical(medicalId, name) {
            if (confirm(`Are you sure you want to delete "${name}"?\n\nThis action cannot be undone.`)) {
                document.getElementById('deleteMedicalId').value = medicalId;
                document.getElementById('deleteForm').submit();
            }
        }

        // View Medical Professional
        function viewMedical(medicalId) {
            $('#viewMedicalContent').html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#viewMedicalModal').modal('show');
            
            $.ajax({
                url: 'ajax/view_medical_professional.php',
                method: 'POST',
                data: { medical_id: medicalId },
                success: function(response) {
                    $('#viewMedicalContent').html(response);
                },
                error: function() {
                    $('#viewMedicalContent').html('<div class="alert alert-danger">Error loading details</div>');
                }
            });
        }

        // Edit Medical Professional
        function editMedical(medicalId) {
            $('#editMedicalContent').html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            $('#editMedicalModal').modal('show');
            
            $.ajax({
                url: 'ajax/edit_medical_professional.php',
                method: 'POST',
                data: { medical_id: medicalId },
                success: function(response) {
                    $('#editMedicalContent').html(response);
                },
                error: function() {
                    $('#editMedicalContent').html('<div class="alert alert-danger">Error loading form</div>');
                }
            });
        }

        // Form Validation
        document.getElementById('addMedicalForm').addEventListener('submit', function(e) {
            const password = this.querySelector('input[name="password"]').value;
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                return false;
            }
        });

        // Auto-submit search on typing (with delay)
        let searchTimeout;
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });
    </script>
</body>
</html>
