<?php
require_once '../../config/database.php';
requireAdmin();

if (isset($_POST['patient_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT p.*, mp.full_name as medical_professional_name 
              FROM patients p 
              LEFT JOIN medical_professionals mp ON p.registered_by = mp.id 
              WHERE p.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_POST['patient_id']]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$patient) {
        echo '<div class="alert alert-danger">Patient not found</div>';
        exit;
    }
    
    // Get medical professionals for dropdown
    $medical_query = "SELECT id, full_name, specialization FROM medical_professionals WHERE status = 'active' ORDER BY full_name";
    $medical_stmt = $db->prepare($medical_query);
    $medical_stmt->execute();
    $medical_professionals = $medical_stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <form method="POST" id="editPatientFormSubmit">
        <input type="hidden" name="action" value="update_patient">
        <input type="hidden" name="patient_id" value="<?php echo $patient['id']; ?>">
        
        <!-- Personal Information -->
        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-user"></i> Personal Information</h6>
        <div class="row">
            <div class="col-md-8 mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($patient['full_name']); ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Age <span class="text-danger">*</span></label>
                <input type="number" name="age" class="form-control" min="0" max="150" required value="<?php echo $patient['age']; ?>">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Gender <span class="text-danger">*</span></label>
                <select name="gender" class="form-select" required>
                    <option value="">Select gender</option>
                    <option value="male" <?php echo $patient['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                    <option value="female" <?php echo $patient['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                    <option value="other" <?php echo $patient['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Assigned Medical Professional</label>
                <select name="registered_by" class="form-select">
                    <option value="">Select medical professional</option>
                    <?php foreach ($medical_professionals as $medical): ?>
                        <option value="<?php echo $medical['id']; ?>" <?php echo $patient['registered_by'] == $medical['id'] ? 'selected' : ''; ?>>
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
                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($patient['phone']); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($patient['email']); ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($patient['address']); ?></textarea>
        </div>
        
        <!-- Medical Information -->
        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-notes-medical"></i> Medical Information</h6>
        <div class="mb-3">
            <label class="form-label">Medical History</label>
            <textarea name="medical_history" class="form-control" rows="4" placeholder="Previous conditions, allergies, medications, surgeries, etc."><?php echo htmlspecialchars($patient['medical_history']); ?></textarea>
            <small class="form-text text-muted">Include any relevant medical history, chronic conditions, allergies, or current medications</small>
        </div>
        
        <!-- Patient Information Summary -->
        <div class="alert alert-info">
            <strong>Patient ID:</strong> <?php echo htmlspecialchars($patient['patient_id']); ?><br>
            <strong>Registered:</strong> <?php echo date('F j, Y H:i', strtotime($patient['created_at'])); ?><br>
            <strong>Currently Assigned to:</strong> <?php echo htmlspecialchars($patient['medical_professional_name'] ?: 'Unassigned'); ?>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Patient Information
            </button>
        </div>
    </form>
    
    <script>
        $('#editPatientFormSubmit').on('submit', function(e) {
            e.preventDefault();
            
            const age = parseInt($(this).find('input[name="age"]').val());
            if (age < 0 || age > 150) {
                alert('Please enter a valid age between 0 and 150');
                return false;
            }
            
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    $('#editPatientModal').modal('hide');
                    location.reload();
                },
                error: function() {
                    alert('Error updating patient information');
                }
            });
        });
    </script>
    
    <?php
}
?>
