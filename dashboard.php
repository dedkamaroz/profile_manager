<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

$db = new Database();
$currentUser = $auth->getCurrentUser();

// Handle search
$search = sanitizeInput($_GET['search'] ?? '');
$whereClause = '';
$params = [];

if ($search) {
    $whereClause = "WHERE full_name LIKE ? OR primary_email LIKE ? OR abn_name LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get client profiles
$clients = $db->fetchAll("
    SELECT id, full_name, primary_email, mobile_number, abn_name, myob_status, created_at
    FROM client_profiles 
    $whereClause
    ORDER BY full_name
", $params);

// Get recent tasks for current user
$recentTasks = $db->fetchAll("
    SELECT t.*, cp.full_name as client_name 
    FROM tasks t
    JOIN client_profiles cp ON t.client_id = cp.id
    WHERE t.assigned_user_id = ?
    ORDER BY t.created_at DESC
    LIMIT 5
", [$currentUser['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo"><?php echo APP_NAME; ?></div>
            <nav class="nav">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="profile.php">New Client</a>
                <a href="tasks.php">Tasks</a>
            </nav>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($currentUser['name']); ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Search -->
        <div class="search-filters">
            <form method="GET" action="">
                <div class="search-row">
                    <div class="form-group">
                        <input type="text" name="search" placeholder="Search clients by name, email, or business name..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </form>
        </div>
        
        <!-- Stats Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <h3 style="margin-bottom: 10px; color: #2c5aa0;"><?php echo count($clients); ?></h3>
                    <p style="margin: 0; color: #666;">Total Clients</p>
                </div>
            </div>
            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <h3 style="margin-bottom: 10px; color: #28a745;">
                        <?php echo count(array_filter($recentTasks, function($task) { return $task['status'] === 'Completed'; })); ?>
                    </h3>
                    <p style="margin: 0; color: #666;">Completed Tasks</p>
                </div>
            </div>
            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <h3 style="margin-bottom: 10px; color: #ffc107;">
                        <?php echo count(array_filter($recentTasks, function($task) { return $task['status'] === 'Pending'; })); ?>
                    </h3>
                    <p style="margin: 0; color: #666;">Pending Tasks</p>
                </div>
            </div>
        </div>
        
        <!-- Client Profiles -->
        <div class="card">
            <div class="card-header">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h2>Client Profiles</h2>
                    <a href="profile.php" class="btn btn-primary">Add New Client</a>
                </div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Business Name</th>
                            <th>MYOB Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #666; padding: 40px;">
                                    <?php if ($search): ?>
                                        No clients found matching "<?php echo htmlspecialchars($search); ?>"
                                    <?php else: ?>
                                        No clients added yet. <a href="profile.php">Add your first client</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($client['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($client['primary_email']); ?></td>
                                    <td><?php echo htmlspecialchars($client['mobile_number']); ?></td>
                                    <td><?php echo htmlspecialchars($client['abn_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $client['myob_status'])); ?>">
                                            <?php echo htmlspecialchars($client['myob_status']); ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <a href="profile.php?id=<?php echo $client['id']; ?>" class="btn btn-small btn-primary">View</a>
                                        <a href="profile.php?id=<?php echo $client['id']; ?>&edit=1" class="btn btn-small btn-secondary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Recent Tasks -->
        <?php if (!empty($recentTasks)): ?>
        <div class="card">
            <div class="card-header">
                <h2>Your Recent Tasks</h2>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Task</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTasks as $task): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($task['title']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $task['status'])); ?>">
                                        <?php echo htmlspecialchars($task['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($task['created_at']); ?></td>
                                <td class="actions">
                                    <a href="tasks.php?id=<?php echo $task['id']; ?>" class="btn btn-small btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>