<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

$db = new Database();
$currentUser = $auth->getCurrentUser();

$taskId = (int)($_GET['id'] ?? 0);
$clientId = (int)($_GET['client_id'] ?? 0);
$task = null;
$client = null;
$errors = [];
$success = '';

// Load task data for editing
if ($taskId) {
    $task = $db->fetchOne("
        SELECT t.*, cp.full_name as client_name, u.full_name as assigned_user_name
        FROM tasks t
        JOIN client_profiles cp ON t.client_id = cp.id
        JOIN users u ON t.assigned_user_id = u.id
        WHERE t.id = ?
    ", [$taskId]);
    
    if (!$task) {
        redirect('tasks.php');
    }
    $clientId = $task['client_id'];
}

// Load client data if client_id provided
if ($clientId) {
    $client = $db->fetchOne("SELECT id, full_name FROM client_profiles WHERE id = ?", [$clientId]);
    if (!$client) {
        $clientId = 0;
    }
}

// Handle task form submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'save_task') {
    $taskData = [
        'client_id' => (int)$_POST['client_id'],
        'assigned_user_id' => (int)$_POST['assigned_user_id'],
        'title' => sanitizeInput($_POST['title'] ?? ''),
        'description' => sanitizeInput($_POST['description'] ?? ''),
        'status' => $_POST['status'] ?? 'Pending'
    ];
    
    // Validate required fields
    $requiredFields = [
        'client_id' => 'Client',
        'assigned_user_id' => 'Assigned User',
        'title' => 'Title',
        'status' => 'Status'
    ];
    
    $errors = validateRequired($requiredFields, $taskData);
    
    if (empty($errors)) {
        if ($taskId) {
            // Update existing task
            $taskData['updated_at'] = date('Y-m-d H:i:s');
            if ($db->update('tasks', $taskData, 'id = :id', ['id' => $taskId])) {
                $success = 'Task updated successfully';
                // Reload task data
                $task = $db->fetchOne("
                    SELECT t.*, cp.full_name as client_name, u.full_name as assigned_user_name
                    FROM tasks t
                    JOIN client_profiles cp ON t.client_id = cp.id
                    JOIN users u ON t.assigned_user_id = u.id
                    WHERE t.id = ?
                ", [$taskId]);
            } else {
                $errors[] = 'Failed to update task';
            }
        } else {
            // Create new task
            if ($newTaskId = $db->insert('tasks', $taskData)) {
                redirect("tasks.php?id=$newTaskId&success=1");
            } else {
                $errors[] = 'Failed to create task';
            }
        }
    }
}

// Handle task deletion
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_task' && $taskId) {
    if ($db->delete('tasks', 'id = ?', [$taskId])) {
        redirect('tasks.php?deleted=1');
    } else {
        $errors[] = 'Failed to delete task';
    }
}

// Check for success/delete messages
if (isset($_GET['success'])) {
    $success = 'Task created successfully';
}
if (isset($_GET['deleted'])) {
    $success = 'Task deleted successfully';
}

// Get all clients and users for dropdowns
$clients = $db->fetchAll("SELECT id, full_name FROM client_profiles ORDER BY full_name");
$users = $auth->getAllUsers();

// Get filter parameters
$filterStatus = $_GET['filter_status'] ?? '';
$filterUser = (int)($_GET['filter_user'] ?? 0);
$filterClient = (int)($_GET['filter_client'] ?? 0);

// Build tasks query with filters
$whereConditions = [];
$params = [];

if ($filterStatus) {
    $whereConditions[] = "t.status = ?";
    $params[] = $filterStatus;
}

if ($filterUser) {
    $whereConditions[] = "t.assigned_user_id = ?";
    $params[] = $filterUser;
}

if ($filterClient) {
    $whereConditions[] = "t.client_id = ?";
    $params[] = $filterClient;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get tasks
$tasks = $db->fetchAll("
    SELECT t.*, cp.full_name as client_name, u.full_name as assigned_user_name
    FROM tasks t
    JOIN client_profiles cp ON t.client_id = cp.id
    JOIN users u ON t.assigned_user_id = u.id
    $whereClause
    ORDER BY t.created_at DESC
", $params);

$pageTitle = $taskId ? 'Edit Task' : ($clientId ? 'New Task for ' . $client['full_name'] : 'Task Management');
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
                <a href="profile.php">New Client</a>
                <a href="tasks.php" class="active">Tasks</a>
            </nav>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($currentUser['name']); ?></span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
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
        
        <?php if ($taskId || $clientId || isset($_GET['new'])): ?>
            <!-- Task Form -->
            <div class="card">
                <div class="card-header">
                    <h2><?php echo $taskId ? 'Edit Task' : 'New Task'; ?></h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_task">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="client_id">Client *</label>
                                <select id="client_id" name="client_id" required>
                                    <option value="">-- Select Client --</option>
                                    <?php foreach ($clients as $clientOption): ?>
                                        <option value="<?php echo $clientOption['id']; ?>" 
                                                <?php echo ($clientOption['id'] == ($task['client_id'] ?? $clientId)) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($clientOption['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="assigned_user_id">Assigned User *</label>
                                <select id="assigned_user_id" name="assigned_user_id" required>
                                    <option value="">-- Select User --</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" 
                                                <?php echo ($user['id'] == ($task['assigned_user_id'] ?? $currentUser['id'])) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="title">Title *</label>
                                <input type="text" id="title" name="title" required 
                                       value="<?php echo htmlspecialchars($task['title'] ?? $_POST['title'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="status">Status *</label>
                                <select id="status" name="status" required>
                                    <?php echo generateSelectOptions(getTaskStatus(), $task['status'] ?? $_POST['status'] ?? 'Pending'); ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($task['description'] ?? $_POST['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $taskId ? 'Update Task' : 'Create Task'; ?>
                            </button>
                            <a href="tasks.php" class="btn btn-secondary">Cancel</a>
                            <?php if ($taskId): ?>
                                <button type="submit" name="action" value="delete_task" class="btn btn-danger" 
                                        onclick="return confirmDelete('Are you sure you want to delete this task?')">
                                    Delete Task
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Task List -->
        <div class="card">
            <div class="card-header">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h2>Tasks</h2>
                    <a href="tasks.php?new=1" class="btn btn-primary">Add New Task</a>
                </div>
            </div>
            
            <!-- Filters -->
            <div style="padding: 20px; border-bottom: 1px solid #eee;">
                <form method="GET" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <select name="filter_status">
                                <option value="">All Statuses</option>
                                <?php foreach (getTaskStatus() as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo ($filterStatus === $status) ? 'selected' : ''; ?>>
                                        <?php echo $status; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <select name="filter_user">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo ($filterUser === (int)$user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <select name="filter_client">
                                <option value="">All Clients</option>
                                <?php foreach ($clients as $clientOption): ?>
                                    <option value="<?php echo $clientOption['id']; ?>" <?php echo ($filterClient === (int)$clientOption['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($clientOption['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-secondary">Filter</button>
                    </div>
                </form>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Title</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tasks)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #666; padding: 40px;">
                                    No tasks found. <a href="tasks.php?new=1">Create your first task</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tasks as $taskRow): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($taskRow['client_name']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($taskRow['title']); ?></strong>
                                        <?php if ($taskRow['description']): ?>
                                            <br><small style="color: #666;"><?php echo htmlspecialchars(substr($taskRow['description'], 0, 100)); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($taskRow['assigned_user_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $taskRow['status'])); ?>">
                                            <?php echo htmlspecialchars($taskRow['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($taskRow['created_at']); ?></td>
                                    <td class="actions">
                                        <a href="tasks.php?id=<?php echo $taskRow['id']; ?>" class="btn btn-small btn-primary">Edit</a>
                                        <a href="profile.php?id=<?php echo $taskRow['client_id']; ?>" class="btn btn-small btn-secondary">Client</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="js/app.js"></script>
</body>
</html>