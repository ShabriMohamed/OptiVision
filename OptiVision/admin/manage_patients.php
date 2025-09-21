<?php
include '../config.php';
include '../includes/auth_check.php';

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
    if ($stmt->execute([$delete_id])) {
        $success = "Patient deleted successfully!";
    } else {
        $error = "Error deleting patient!";
    }
}

// Get all patients with their medical professionals
$stmt = $pdo->query("
    SELECT p.*, mp.full_name as medical_professional_name 
    FROM patients p 
    LEFT JOIN medical_professionals mp ON p.medical_professional_id = mp.id 
    ORDER BY p.created_at DESC
");
$patients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php 
    $page_title = "Manage Patients";
    include '../includes/header.php'; 
    ?>
    
    <div class="row">
        <div class="col-md-12">
            <h2>Manage Patients</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h5>All Patients</h5>
                </div>
                <div class="card-body">
                    <?php if (count($patients) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient ID</th>
                                        <th>Name</th>
                                        <th>Date of Birth</th>
                                        <th>Gender</th>
                                        <th>Contact</th>
                                        <th>Medical Professional</th>
                                        <th>Registration Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $patient): ?>
                                        <tr>
                                            <td><?php echo $patient['id']; ?></td>
                                            <td><?php echo htmlspecialchars($patient['patient_id']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                            <td><?php echo $patient['date_of_birth'] ? date('M j, Y', strtotime($patient['date_of_birth'])) : 'N/A'; ?></td>
                                            <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['contact_number']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['medical_professional_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                            <td>
                                                <a href="?delete_id=<?php echo $patient['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this patient?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No patients found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>