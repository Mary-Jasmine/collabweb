<?php

require_once 'config.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $incident_type = sanitizeInput($_POST['incidentType']);
    $description = sanitizeInput($_POST['incidentDescription']);
    $location = sanitizeInput($_POST['incidentLocation']);
    $barangay = sanitizeInput($_POST['barangay']);
    $user_id = $_SESSION['user_id'];
    
    try {
        $query = "INSERT INTO incidents (user_id, incident_type, description, location, barangay) 
                  VALUES (:user_id, :incident_type, :description, :location, :barangay)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':incident_type', $incident_type);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':location', $location);
        $stmt->bindParam(':barangay', $barangay);
        
        if ($stmt->execute()) {
            $incident_id = $db->lastInsertId();
            
            // Handle file upload
            if (!empty($_FILES['fileUpload']['name'][0])) {
                $upload_dir = "uploads/incidents/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                foreach ($_FILES['fileUpload']['tmp_name'] as $key => $tmp_name) {
                    $file_name = basename($_FILES['fileUpload']['name'][$key]);
                    $file_path = $upload_dir . uniqid() . '_' . $file_name;
                    
                    if (move_uploaded_file($tmp_name, $file_path)) {
                        $file_query = "INSERT INTO incident_files (incident_id, file_name, file_path) 
                                       VALUES (:incident_id, :file_name, :file_path)";
                        $file_stmt = $db->prepare($file_query);
                        $file_stmt->bindParam(':incident_id', $incident_id);
                        $file_stmt->bindParam(':file_name', $file_name);
                        $file_stmt->bindParam(':file_path', $file_path);
                        $file_stmt->execute();
                    }
                }
            }
            
            $success = "Incident report submitted successfully! Your incident ID is: #" . str_pad($incident_id, 5, '0', STR_PAD_LEFT);
        }
    } catch(PDOException $e) {
        $error = "Failed to submit report: " . $e->getMessage();
    }
}

$user_incidents_query = "SELECT * FROM incidents WHERE user_id = :user_id ORDER BY submitted_at DESC";
$user_incidents_stmt = $db->prepare($user_incidents_query);
$user_incidents_stmt->bindParam(':user_id', $_SESSION['user_id']);
$user_incidents_stmt->execute();
$user_incidents = $user_incidents_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="https://public-frontend-cos.metadl.com/mgx/img/favicon.png" type="image/png">
    <title>Submit Report - Municipality Incident Reporting</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">

    <?php include 'header.php'; ?>

    <div class="report-container">

   
        <div class="report-content">
            <header class="page-header">
                <h1>Submit Report</h1>
            </header>
            
            <div class="report-section">
                <div class="section-card">
                    <h2>Submit New Incident Report</h2>
                    <p class="section-subtitle">Please provide details about the incident you wish to report.</p>
                    
                    <?php if (isset($success)): ?>
                        <div class="success-message" style="color: green; margin-bottom: 15px;"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="error-message" style="color: red; margin-bottom: 15px;"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form class="incident-form" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="incidentType">Incident Type</label>
                            <select id="incidentType" name="incidentType" required>
                                <option value="">Select incident type</option>
                                <option value="road-hazard">Road Hazard</option>
                                <option value="waste-management">Waste Management</option>
                                <option value="public-safety">Public Safety</option>
                                <option value="infrastructure">Infrastructure Damage</option>
                                <option value="traffic">Traffic Congestion</option>
                                <option value="environmental">Environmental Issue</option>
                                <option value="emergency">Emergency</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="incidentDescription">Detailed Description</label>
                            <textarea id="incidentDescription" name="incidentDescription" rows="5" 
                                placeholder="Describe the incident, its location, specific details, and any other relevant information." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="incidentLocation">Location</label>
                            <input type="text" id="incidentLocation" name="incidentLocation" 
                                placeholder="Enter the specific location of the incident" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="barangay">Barangay</label>
                            <input type="text" id="barangay" name="barangay" 
                                placeholder="Enter your barangay" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="fileUpload">Upload Photos/Videos (Optional)</label>
                            <div class="file-upload-area">
                                <input type="file" id="fileUpload" name="fileUpload[]" multiple accept="image/*,video/*">
                                <div class="upload-placeholder">
                                    <span class="upload-icon">📁</span>
                                    <span class="upload-text">Select Files</span>
                                    <span class="upload-subtext">No files chosen</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="clear-btn" onclick="clearForm()">Clear Form</button>
                            <button type="submit" class="submit-btn">Submit Report</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="history-section">
                <div class="section-card">
                    <h2>My Incident Report History</h2>
                    <p class="section-subtitle">View and track the status of your submitted incident reports.</p>
                    
                    <div class="history-table-container">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Incident ID</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Date Submitted</th>
                                    <th>Location</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_incidents as $incident): ?>
                                <tr>
                                    <td>#<?php echo str_pad($incident['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo ucfirst(str_replace('-', ' ', $incident['incident_type'])); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $incident['status']; ?>">
                                            <?php echo ucfirst($incident['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($incident['submitted_at'])); ?></td>
                                    <td><?php echo $incident['location']; ?></td>
                                    <td>
                                        <button class="action-btn" onclick="viewIncident(<?php echo $incident['id']; ?>)">👁️</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="history-footer">
                        <p>Total Reports: <?php echo count($user_incidents); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function clearForm() {
            document.querySelector('.incident-form').reset();
            document.querySelector('.upload-subtext').textContent = 'No files chosen';
        }
        
        function viewIncident(incidentId) {
            alert('Viewing details for incident #' + incidentId);
        }
        
        document.getElementById('fileUpload').addEventListener('change', function(e) {
            const files = e.target.files;
            const uploadText = document.querySelector('.upload-subtext');
            
            if (files.length > 0) {
                uploadText.textContent = files.length + ' file(s) selected';
            } else {
                uploadText.textContent = 'No files chosen';
            }
        });
    </script>
</body>
    <script>
        window.addEventListener('scroll', function() {
            const footer = document.querySelector('.footer');
            const scrollPosition = window.scrollY + window.innerHeight;
            const documentHeight = document.body.scrollHeight;
            if (scrollPosition >= documentHeight - 100) {
                footer.classList.add('visible');
            } else {
                footer.classList.remove('visible');
            }
        });
    </script>
</html>
<?php include "footer.html"; ?>