<?php
require_once '../../config/database.php';
requireAdmin();

if (isset($_POST['medical_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM medical_professionals WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_POST['medical_id']]);
    $medical = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$medical) {
        echo '<div class="alert alert-danger">Medical professional not found</div>';
        exit;
    }
    ?>
    
    <form method="POST" id="editMedicalFormSubmit">
        <input type="hidden" name="action" value="update_medical">
        <input type="hidden" name="medical_id" value="<?php echo $medical['id']; ?>">
        
        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-user"></i> Personal Information</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($medical['full_name']); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($medical['username']); ?>">
            </div>
        </div>
        
        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-key"></i> Account Information</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($medical['email']); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                <small class="form-text text-muted">Only enter if you want to change password</small>
            </div>
        </div>
        
        <h6 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-stethoscope"></i> Professional Information</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">License Number <span class="text-danger">*</span></label>
                <input type="text" name="license_number" class="form-control" required value="<?php echo htmlspecialchars($medical['license_number']); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Specialization</label>
                <select name="specialization" class="form-select">
                    <option value="">Select specialization</option>
                    <option value="Ophthalmology" <?php echo $medical['specialization'] === 'Ophthalmology' ? 'selected' : ''; ?>>Ophthalmology</option>
                    <option value="General Medicine" <?php echo $medical['specialization'] === 'General Medicine' ? 'selected' : ''; ?>>General Medicine</option>
                    <option value="Internal Medicine" <?php echo $medical['specialization'] === 'Internal Medicine' ? 'selected' : ''; ?>>Internal Medicine</option>
                    <option value="Emergency Medicine" <?php echo $medical['specialization'] === 'Emergency Medicine' ? 'selected' : ''; ?>>Emergency Medicine</option>
                    <option value="Other" <?php echo $medical['specialization'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($medical['phone']); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Hospital/Clinic</label>
                <input type="text" name="hospital_clinic" class="form-control" value="<?php echo htmlspecialchars($medical['hospital_clinic']); ?>">
            </div>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Medical Professional
            </button>
        </div>
    </form>
    
    <script>
        $('#editMedicalFormSubmit').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    $('#editMedicalModal').modal('hide');
                    location.reload();
                },
                error: function() {
                    alert('Error updating medical professional');
                }
            });
        });
    </script>
    
    <?php
}
?>
