<?php
include '../config.php';
include '../includes/auth_check.php';

// Get patients for dropdown
$stmt = $pdo->prepare("SELECT id, patient_id, full_name FROM patients WHERE medical_professional_id = ? ORDER BY full_name");
$stmt->execute([$_SESSION['user_id']]);
$patients = $stmt->fetchAll();

$prediction_result = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $notes = $_POST['notes'];
    
    // Handle file upload
    if (isset($_FILES['eye_image']) && $_FILES['eye_image']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['eye_image']['name']);
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['eye_image']['tmp_name'], $file_path)) {
            // Send image to Flask API
            $api_url = FLASK_API_URL;
            $post_data = [
                'file' => new CURLFile($file_path)
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $api_url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code == 200) {
                $prediction_result = $response;
                
                // Save prediction to database
                $stmt = $pdo->prepare("INSERT INTO predictions (patient_id, medical_professional_id, image_path, prediction_result, notes) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$patient_id, $_SESSION['user_id'], $file_name, $response, $notes]);
                
                $success = "Prediction made successfully!";
            } else {
                $error = "Error calling prediction API: " . $response;
                // Delete the uploaded file if API call failed
                unlink($file_path);
            }
        } else {
            $error = "Error uploading file!";
        }
    } else {
        $error = "Please select a valid image file!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Prediction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <h3>Make Prediction</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="patient_id" class="form-label">Select Patient</label>
                                <select class="form-select" id="patient_id" name="patient_id" required>
                                    <option value="">-- Select Patient --</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?php echo $patient['id']; ?>">
                                            <?php echo htmlspecialchars($patient['full_name'] . ' (' . $patient['patient_id'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="eye_image" class="form-label">Eye Image</label>
                                <input type="file" class="form-control" id="eye_image" name="eye_image" accept="image/*" required>
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Make Prediction</button>
                        </form>
                        
                        <?php if ($prediction_result): 
                            $result = json_decode($prediction_result, true);
                        ?>
                            <div class="mt-4">
                                <h4>Prediction Results</h4>
                                <div class="card">
                                    <div class="card-body">
                                        <h5>Clinical Assessment</h5>
                                        <p><strong>Urgency:</strong> <?php echo $result['clinical_assessment']['urgency']; ?></p>
                                        <p><strong>Recommendation:</strong> <?php echo $result['clinical_assessment']['recommendation']; ?></p>
                                        <p><strong>Findings Summary:</strong> <?php echo $result['clinical_assessment']['findings_summary']; ?></p>
                                        
                                        <h5 class="mt-3">Detailed Predictions</h5>
                                        <p><strong>Category:</strong> <?php echo $result['predictions']['category']['label']; ?> (<?php echo round($result['predictions']['category']['confidence'] * 100, 2); ?>%)</p>
                                        <p><strong>Type:</strong> <?php echo $result['predictions']['type']['label']; ?> (<?php echo round($result['predictions']['type']['confidence'] * 100, 2); ?>%)</p>
                                        <p><strong>Grade:</strong> <?php echo $result['predictions']['grade']['label']; ?> (<?php echo round($result['predictions']['grade']['confidence'] * 100, 2); ?>%)</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>