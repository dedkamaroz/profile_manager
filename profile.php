<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

$db = new Database();
$currentUser = $auth->getCurrentUser();

$clientId = (int)($_GET['id'] ?? 0);
$isEdit = isset($_GET['edit']) || $clientId > 0;
$client = null;
$errors = [];
$success = '';

// Load client data for editing
if ($clientId) {
    $client = $db->fetchOne("SELECT * FROM client_profiles WHERE id = ?", [$clientId]);
    if (!$client) {
        redirect('dashboard.php');
    }
}

// Handle form submission
if ($_POST) {
    $data = [
        'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'current_address' => sanitizeInput($_POST['current_address'] ?? ''),
        'previous_address_1' => sanitizeInput($_POST['previous_address_1'] ?? ''),
        'previous_address_2' => sanitizeInput($_POST['previous_address_2'] ?? ''),
        'previous_address_3' => sanitizeInput($_POST['previous_address_3'] ?? ''),
        'mobile_number' => sanitizeInput($_POST['mobile_number'] ?? ''),
        'esim_location' => sanitizeInput($_POST['esim_location'] ?? ''),
        'primary_email' => sanitizeInput($_POST['primary_email'] ?? ''),
        'primary_id_type' => $_POST['primary_id_type'] ?? '',
        'secondary_id_type' => $_POST['secondary_id_type'] ?? 'None',
        'tertiary_id_type' => $_POST['tertiary_id_type'] ?? 'None',
        'dl_state' => $_POST['dl_state'] ?? null,
        'dl_number' => sanitizeInput($_POST['dl_number'] ?? ''),
        'dl_expiry' => $_POST['dl_expiry'] ?? null,
        'dl_card_number' => sanitizeInput($_POST['dl_card_number'] ?? ''),
        'pp_number' => sanitizeInput($_POST['pp_number'] ?? ''),
        'pp_issue_date' => $_POST['pp_issue_date'] ?? null,
        'pp_expiry_date' => $_POST['pp_expiry_date'] ?? null,
        'pp_place_of_birth' => sanitizeInput($_POST['pp_place_of_birth'] ?? ''),
        'medicare_number' => $_POST['medicare_number'] ? (int)$_POST['medicare_number'] : null,
        'medicare_inr' => $_POST['medicare_inr'] ? (int)$_POST['medicare_inr'] : null,
        'medicare_name_on_card' => sanitizeInput($_POST['medicare_name_on_card'] ?? ''),
        'medicare_expiry' => sanitizeInput($_POST['medicare_expiry'] ?? ''),
        'abn_type' => $_POST['abn_type'] ?? '',
        'abn_number' => $_POST['abn_number'] ? (int)$_POST['abn_number'] : 0,
        'abn_name' => sanitizeInput($_POST['abn_name'] ?? ''),
        'gst' => $_POST['gst'] ?? '',
        'registered_address' => sanitizeInput($_POST['registered_address'] ?? ''),
        'principal_place_of_business' => sanitizeInput($_POST['principal_place_of_business'] ?? ''),
        'industry' => sanitizeInput($_POST['industry'] ?? ''),
        'registered_domain_name' => sanitizeInput($_POST['registered_domain_name'] ?? ''),
        'domain_email' => sanitizeInput($_POST['domain_email'] ?? ''),
        'myob_status' => $_POST['myob_status'] ?? '',
        
        // New fields for credit scores and banking
        'illion_cs' => $_POST['illion_cs'] ? (int)$_POST['illion_cs'] : null,
        'experian_cs' => $_POST['experian_cs'] ? (int)$_POST['experian_cs'] : null,
        'equifax_cs' => sanitizeInput($_POST['equifax_cs'] ?? ''),
        'existing_banks' => sanitizeInput($_POST['existing_banks'] ?? '')
    ];
    
    // Validate required fields
    $requiredFields = [
        'full_name' => 'Full Name',
        'date_of_birth' => 'Date of Birth',
        'current_address' => 'Current Address',
        'mobile_number' => 'Mobile Number',
        'esim_location' => 'eSim Location',
        'primary_email' => 'Primary Email',
        'primary_id_type' => 'Primary ID Type',
        'abn_type' => 'ABN Type',
        'abn_number' => 'ABN Number',
        'abn_name' => 'ABN Name',
        'gst' => 'GST',
        'registered_address' => 'Registered Address',
        'principal_place_of_business' => 'Principal Place of Business',
        'myob_status' => 'MYOB Status'
    ];
    
    $errors = validateRequired($requiredFields, $data);
    
    // Additional validation
    if (!validateEmail($data['primary_email'])) {
        $errors[] = 'Primary Email is not valid';
    }
    
    if ($data['domain_email'] && !validateEmail($data['domain_email'])) {
        $errors[] = 'Domain Email is not valid';
    }
    
    // Convert empty strings to null for optional fields
    foreach ($data as $key => $value) {
        if ($value === '') {
            $data[$key] = null;
        }
    }
    
    if (empty($errors)) {
        if ($clientId) {
            // Update existing client
            $data['updated_at'] = date('Y-m-d H:i:s');
            if ($db->update('client_profiles', $data, 'id = :id', ['id' => $clientId])) {
                $success = 'Client profile updated successfully';
                $client = $db->fetchOne("SELECT * FROM client_profiles WHERE id = ?", [$clientId]);
            } else {
                $errors[] = 'Failed to update client profile';
            }
        } else {
            // Create new client
            if ($newId = $db->insert('client_profiles', $data)) {
                redirect("profile.php?id=$newId&success=1");
            } else {
                $errors[] = 'Failed to create client profile';
            }
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success'])) {
    $success = 'Client profile created successfully';
}

$pageTitle = $clientId ? 'Edit Client Profile' : 'New Client Profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo"><?php echo APP_NAME; ?></div>
            <nav class="nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php" class="active">New Client</a>
                <a href="tasks.php">Tasks</a>
            </nav>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($currentUser['name']); ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2><?php echo $pageTitle; ?></h2>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <!-- Personal Information -->
                    <fieldset style="border: 1px solid #ddd; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
                        <legend style="padding: 0 10px; font-weight: 600; color: #2c5aa0;">Personal Information</legend>
                        
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" required 
                                   value="<?php echo htmlspecialchars($client['full_name'] ?? $_POST['full_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth *</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" required 
                                       value="<?php echo htmlspecialchars($client['date_of_birth'] ?? $_POST['date_of_birth'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="mobile_number">Mobile Number *</label>
                                <input type="tel" id="mobile_number" name="mobile_number" required 
                                       value="<?php echo htmlspecialchars($client['mobile_number'] ?? $_POST['mobile_number'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="esim_location">eSim Location *</label>
                                <input type="text" id="esim_location" name="esim_location" required 
                                       value="<?php echo htmlspecialchars($client['esim_location'] ?? $_POST['esim_location'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="primary_email">Primary Email *</label>
                                <input type="email" id="primary_email" name="primary_email" required 
                                       value="<?php echo htmlspecialchars($client['primary_email'] ?? $_POST['primary_email'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="current_address">Current Address *</label>
                            <textarea id="current_address" name="current_address" required><?php echo htmlspecialchars($client['current_address'] ?? $_POST['current_address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="previous_address_1">Previous Address 1</label>
                            <textarea id="previous_address_1" name="previous_address_1"><?php echo htmlspecialchars($client['previous_address_1'] ?? $_POST['previous_address_1'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="previous_address_2">Previous Address 2</label>
                                <textarea id="previous_address_2" name="previous_address_2"><?php echo htmlspecialchars($client['previous_address_2'] ?? $_POST['previous_address_2'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="previous_address_3">Previous Address 3</label>
                                <textarea id="previous_address_3" name="previous_address_3"><?php echo htmlspecialchars($client['previous_address_3'] ?? $_POST['previous_address_3'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </fieldset>
                    
                    <!-- Identification -->
                    <fieldset style="border: 1px solid #ddd; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
                        <legend style="padding: 0 10px; font-weight: 600; color: #2c5aa0;">Identification</legend>
                        
                        <div class="form-row three-col">
                            <div class="form-group">
                                <label for="primary_id_type">Primary ID Type *</label>
                                <select id="primary_id_type" name="primary_id_type" required>
                                    <?php echo generateSelectOptions(['Driver Licence' => 'Driver Licence', 'Passport' => 'Passport'], $client['primary_id_type'] ?? $_POST['primary_id_type'] ?? ''); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="secondary_id_type">Secondary ID Type</label>
                                <select id="secondary_id_type" name="secondary_id_type">
                                    <?php echo generateSelectOptions(getIdTypes(), $client['secondary_id_type'] ?? $_POST['secondary_id_type'] ?? ''); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tertiary_id_type">Tertiary ID Type</label>
                                <select id="tertiary_id_type" name="tertiary_id_type">
                                    <?php echo generateSelectOptions(getIdTypes(), $client['tertiary_id_type'] ?? $_POST['tertiary_id_type'] ?? ''); ?>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Driver Licence Fields -->
                        <div id="dl_fields" style="display: none;">
                            <h4 style="margin: 20px 0 15px; color: #666;">Driver Licence Details</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="dl_state">DL State</label>
                                    <select id="dl_state" name="dl_state">
                                        <?php echo generateSelectOptions(getStates(), $client['dl_state'] ?? $_POST['dl_state'] ?? ''); ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="dl_number">DL Number</label>
                                    <input type="text" id="dl_number" name="dl_number" 
                                           value="<?php echo htmlspecialchars($client['dl_number'] ?? $_POST['dl_number'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="dl_expiry">DL Expiry</label>
                                    <input type="date" id="dl_expiry" name="dl_expiry" 
                                           value="<?php echo htmlspecialchars($client['dl_expiry'] ?? $_POST['dl_expiry'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="dl_card_number">DL Card Number</label>
                                    <input type="text" id="dl_card_number" name="dl_card_number" 
                                           value="<?php echo htmlspecialchars($client['dl_card_number'] ?? $_POST['dl_card_number'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Passport Fields -->
                        <div id="pp_fields" style="display: none;">
                            <h4 style="margin: 20px 0 15px; color: #666;">Passport Details</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="pp_number">PP Number</label>
                                    <input type="text" id="pp_number" name="pp_number" 
                                           value="<?php echo htmlspecialchars($client['pp_number'] ?? $_POST['pp_number'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="pp_place_of_birth">Place of Birth</label>
                                    <input type="text" id="pp_place_of_birth" name="pp_place_of_birth" 
                                           value="<?php echo htmlspecialchars($client['pp_place_of_birth'] ?? $_POST['pp_place_of_birth'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="pp_issue_date">Issue Date</label>
                                    <input type="date" id="pp_issue_date" name="pp_issue_date" 
                                           value="<?php echo htmlspecialchars($client['pp_issue_date'] ?? $_POST['pp_issue_date'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="pp_expiry_date">Expiry Date</label>
                                    <input type="date" id="pp_expiry_date" name="pp_expiry_date" 
                                           value="<?php echo htmlspecialchars($client['pp_expiry_date'] ?? $_POST['pp_expiry_date'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Medicare Fields -->
                        <div id="medicare_fields" style="display: none;">
                            <h4 style="margin: 20px 0 15px; color: #666;">Medicare Details</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="medicare_number">Medicare #</label>
                                    <input type="number" id="medicare_number" name="medicare_number" 
                                           value="<?php echo htmlspecialchars($client['medicare_number'] ?? $_POST['medicare_number'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="medicare_inr">INR</label>
                                    <select id="medicare_inr" name="medicare_inr">
                                        <?php echo generateSelectOptions(getMedicareInr(), $client['medicare_inr'] ?? $_POST['medicare_inr'] ?? ''); ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="medicare_name_on_card">Name on Card</label>
                                    <input type="text" id="medicare_name_on_card" name="medicare_name_on_card" 
                                           value="<?php echo htmlspecialchars($client['medicare_name_on_card'] ?? $_POST['medicare_name_on_card'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="medicare_expiry">Expiry Date (MM/YYYY)</label>
                                    <input type="text" id="medicare_expiry" name="medicare_expiry" placeholder="MM/YYYY" 
                                           value="<?php echo htmlspecialchars($client['medicare_expiry'] ?? $_POST['medicare_expiry'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Credit Score Fields -->
                        <h4 style="margin: 20px 0 15px; color: #666;">Credit Scores</h4>
                        <div class="form-row three-col">
                            <div class="form-group">
                                <label for="illion_cs">Illion Credit Score</label>
                                <input type="number" id="illion_cs" name="illion_cs" min="0" max="1000"
                                       value="<?php echo htmlspecialchars($client['illion_cs'] ?? $_POST['illion_cs'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="experian_cs">Experian Credit Score</label>
                                <input type="number" id="experian_cs" name="experian_cs" min="0" max="1000"
                                       value="<?php echo htmlspecialchars($client['experian_cs'] ?? $_POST['experian_cs'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="equifax_cs">Equifax Credit Score</label>
                                <input type="text" id="equifax_cs" name="equifax_cs"
                                       value="<?php echo htmlspecialchars($client['equifax_cs'] ?? $_POST['equifax_cs'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="existing_banks">Existing Banks</label>
                            <textarea id="existing_banks" name="existing_banks" rows="4" 
                                      placeholder="List existing banking relationships..."><?php echo htmlspecialchars($client['existing_banks'] ?? $_POST['existing_banks'] ?? ''); ?></textarea>
                        </div>
                    </fieldset>
                    
                    <!-- Business Information -->
                    <fieldset style="border: 1px solid #ddd; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
                        <legend style="padding: 0 10px; font-weight: 600; color: #2c5aa0;">Business Information</legend>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="abn_type">ABN Type *</label>
                                <select id="abn_type" name="abn_type" required>
                                    <?php echo generateSelectOptions(getAbnTypes(), $client['abn_type'] ?? $_POST['abn_type'] ?? ''); ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="abn_number">ABN Number *</label>
                                <input type="number" id="abn_number" name="abn_number" required 
                                       value="<?php echo htmlspecialchars($client['abn_number'] ?? $_POST['abn_number'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="abn_name">ABN Name *</label>
                                <input type="text" id="abn_name" name="abn_name" required 
                                       value="<?php echo htmlspecialchars($client['abn_name'] ?? $_POST['abn_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="gst">GST *</label>
                                <select id="gst" name="gst" required>
                                    <?php echo generateSelectOptions(getYesNo(), $client['gst'] ?? $_POST['gst'] ?? ''); ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="registered_address">Registered Address *</label>
                            <textarea id="registered_address" name="registered_address" required><?php echo htmlspecialchars($client['registered_address'] ?? $_POST['registered_address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="principal_place_of_business">Principal Place of Business *</label>
                            <textarea id="principal_place_of_business" name="principal_place_of_business" required><?php echo htmlspecialchars($client['principal_place_of_business'] ?? $_POST['principal_place_of_business'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="industry">Industry</label>
                                <input type="text" id="industry" name="industry" 
                                       value="<?php echo htmlspecialchars($client['industry'] ?? $_POST['industry'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="registered_domain_name">Registered Domain Name</label>
                                <input type="text" id="registered_domain_name" name="registered_domain_name" 
                                       value="<?php echo htmlspecialchars($client['registered_domain_name'] ?? $_POST['registered_domain_name'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="domain_email">Domain Email</label>
                                <input type="email" id="domain_email" name="domain_email" 
                                       value="<?php echo htmlspecialchars($client['domain_email'] ?? $_POST['domain_email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="myob_status">MYOB Status *</label>
                                <select id="myob_status" name="myob_status" required>
                                    <?php echo generateSelectOptions(getMyobStatus(), $client['myob_status'] ?? $_POST['myob_status'] ?? ''); ?>
                                </select>
                            </div>
                        </div>
                    </fieldset>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $clientId ? 'Update Client' : 'Create Client'; ?>
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <?php if ($clientId): ?>
                            <a href="tasks.php?client_id=<?php echo $clientId; ?>" class="btn btn-success">Manage Tasks</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="js/app.js"></script>
</body>
</html>