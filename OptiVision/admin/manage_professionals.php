<?php
include '../config.php';
include '../includes/auth_check.php';

// Handle form submission for adding medical professional
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_professional'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = md5($_POST['password']);
    $license_number = $_POST['license_number'];
    $specialization = $_POST['specialization'];
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM medical_professionals WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        $error = "Email already exists!";
    } else {
        // Insert new medical professional
        $stmt = $pdo->prepare("INSERT INTO medical_professionals (full_name, email, password, license_number, specialization) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$full_name, $email, $password, $license_number, $specialization])) {
            $success = "Medical professional added successfully!";
        } else {
            $error = "Error adding medical professional!";
        }
    }
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    
    $stmt = $pdo->prepare("DELETE FROM medical_professionals WHERE id = ?");
    if ($stmt->execute([$delete_id])) {
        $success = "Medical professional deleted successfully!";
    } else {
        $error = "Error deleting medical professional!";
    }
}

// Get all medical professionals
$stmt = $pdo->query("SELECT * FROM medical_professionals ORDER BY created_at DESC");
$professionals = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Medical Professionals</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2>Manage Medical Professionals</h2>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Add New Medical Professional</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="license_number" class="form-label">License Number</label>
                                        <input type="text" class="form-control" id="license_number" name="license_number" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="specialization" name="specialization">
                            </div>
                            <button type="submit" name="add_professional" class="btn btn-primary">Add Professional</button>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5>All Medical Professionals</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($professionals) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>License Number</th>
                                            <th>Specialization</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($professionals as $professional): ?>
                                            <tr>
                                                <td><?php echo $professional['id']; ?></td>
                                                <td><?php echo htmlspecialchars($professional['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($professional['email']); ?></td>
                                                <td><?php echo htmlspecialchars($professional['license_number']); ?></td>
                                                <td><?php echo htmlspecialchars($professional['specialization']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($professional['created_at'])); ?></td>
                                                <td>
                                                    <a href="?delete_id=<?php echo $professional['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this professional?')">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>No medical professionals found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>