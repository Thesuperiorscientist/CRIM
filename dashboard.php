<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: signuplogin.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$profileImage = '';
$username = 'User';

$user_query = mysqli_query($dbconnection, "SELECT username, profile_picture FROM users WHERE user_id = '$user_id'");
if ($row = mysqli_fetch_assoc($user_query)) {
    if (!empty($row['username'])) {
        $username = $row['username'];
    }
    if (!empty($row['profile_picture']) && file_exists($row['profile_picture'])) {
        $profileImage = $row['profile_picture'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['delete_publication'])) {
        $pub_id = mysqli_real_escape_string($dbconnection, $_POST['pub_id']);
        
        $verify_query = "SELECT * FROM application WHERE application_id = '$pub_id' AND user_id = '$user_id'";
        $verify_result = mysqli_query($dbconnection, $verify_query);
        
        if (mysqli_num_rows($verify_result) > 0) {
            $delete_query = "DELETE FROM application WHERE application_id = '$pub_id'";
            if (mysqli_query($dbconnection, $delete_query)) {
                $delete_success = "Publication deleted successfully!";
            } else {
                $delete_error = "Error deleting publication: " . mysqli_error($dbconnection);
            }
        } else {
            $delete_error = "You don't have permission to delete this publication.";
        }
    }
    $profilePicPath = '';
    if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === 0) {
        $uploadDir = 'uploads/profile_pics/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = basename($_FILES['profilePic']['name']);
        $targetFile = $uploadDir . time() . '_' . $filename;

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['profilePic']['type'], $allowedTypes)) {
            if (move_uploaded_file($_FILES['profilePic']['tmp_name'], $targetFile)) {
                $profilePicPath = mysqli_real_escape_string($dbconnection, $targetFile);
            }
        }
    }

    $name = isset($_POST['fullName']) ? trim($_POST['fullName']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $fields = [];

    if (!empty($name)) {
        $safeName = mysqli_real_escape_string($dbconnection, $name);
        $fields[] = "username = '$safeName'";
    }

    if (!empty($password)) {
        $md5Password = md5($password);
        $fields[] = "password = '$md5Password'";
    }

    if (!empty($profilePicPath)) {
        $fields[] = "profile_picture = '$profilePicPath'";
    }

    if (!empty($fields)) {
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id = '$user_id'";
        $result = mysqli_query($dbconnection, $sql);

        if ($result) {
            header("Location: dashboard.php?updated=1");
            exit;
        } else {
            $updateError = "Error updating profile: " . mysqli_error($dbconnection);
        }
    } else {
        $updateError = "No changes submitted.";
    }
}

$apps_query = "SELECT * FROM application WHERE user_id = '$user_id' ORDER BY pub_datetime DESC";
$apps_result = mysqli_query($dbconnection, $apps_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>AIU CRIM - Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'Poppins', sans-serif;
      line-height: 1.6;
      color: #2d3436;
      background-color: #f7f1e3;
      display: flex;
      min-height: 100vh;
    }
    
    
    .sidebar {
      width: 250px;
      background: linear-gradient(135deg, #0077B6, #32CD32);
      color: white;
      padding: 1.5rem 0;
      height: 100vh;
      position: fixed;
      left: 0;
      top: 0;
      overflow-y: auto;
      box-shadow: 4px 0 12px rgba(0,0,0,0.1);
      z-index: 100;
      transition: all 0.3s ease;
    }
    .sidebar-header {
      padding: 0 1.5rem 1.5rem;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      margin-bottom: 1rem;
      text-align: center;
    }
    .sidebar-header img {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 50%;
      margin-bottom: 15px;
      border: 3px solid rgba(255,255,255,0.2);
    }
    .sidebar-header h2 {
      font-size: 1.2rem;
      margin-bottom: 0.5rem;
    }
    .sidebar-header p {
      font-size: 0.9rem;
      opacity: 0.8;
    }
    .nav-tab {
      padding: 1rem 1.5rem;
      cursor: pointer;
      font-weight: 500;
      transition: all 0.3s ease;
      border-left: 4px solid transparent;
      display: flex;
      align-items: center;
      gap: 0.8rem;
    }
    .nav-tab:hover {
      background: rgba(255,255,255,0.1);
    }
    .nav-tab.active {
      border-left: 4px solid #fff;
      background: rgba(255,255,255,0.15);
    }
    .nav-tab i {
      width: 20px;
      text-align: center;
    }
    
    .main-content {
      flex: 1;
      margin-left: 250px;
      padding: 2rem;
      transition: all 0.3s ease;
    }
    
    .container {
      max-width: 1400px;
      margin: 0 auto;
    }
    
    
    .menu-toggle {
      display: none;
      position: fixed;
      top: 20px;
      left: 20px;
      background: #32CD32;
      color: white;
      border: none;
      border-radius: 50%;
      width: 50px;
      height: 50px;
      justify-content: center;
      align-items: center;
      z-index: 1000;
      cursor: pointer;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    
    
    .tab-content {
      display: none;
    }
    .tab-content.active {
      display: block;
    }
    
    
    .stats-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 2rem;
    }
    .stat-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      text-align: center;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
      border: 1px solid #dfe6e9;
    }
    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.1);
    }
    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: #0077B6;
      margin-bottom: 0.5rem;
    }
    .stat-label {
      color: #636e72;
      font-size: 0.9rem;
      font-weight: 500;
    }
    
    
    .btn {
      padding: 0.7rem 1.5rem;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 500;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      text-decoration: none;
    }
    .btn-primary {
      background: #0077B6;
      color: white;
    }
    .btn-success {
      background: #32CD32;
      color: white;
    }
    .btn-danger {
      background: #e74c3c;
      color: white;
    }
    .btn-warning {
      background: #f39c12;
      color: white;
    }
    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    .btn-primary:hover {
      background: #005b8b;
    }
    .btn-success:hover {
      background: #28a428;
    }
    
    
    .project-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 20px;
      margin-top: 20px;
    }
    .project-card {
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      border-left: 4px solid #0077B6;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
    }
    .project-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }
    .project-card h4 {
      margin-top: 0;
      color: #0077B6;
      font-size: 1.2rem;
      padding-right: 30px;
    }
    .project-detail {
      margin: 8px 0;
      display: flex;
      align-items: flex-start;
    }
    .detail-label {
      font-weight: 600;
      min-width: 120px;
      color: #555;
    }
    .detail-value {
      flex: 1;
      color: #333;
    }
    .status-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      margin-top: 5px;
    }
    .status-pending {
      background-color: #FFF3CD;
      color: #856404;
    }
    .status-approved {
      background-color: #D4EDDA;
      color: #155724;
    }
    .status-rejected {
      background-color: #F8D7DA;
      color: #721C24;
    }
    .empty-state {
      text-align: center;
      padding: 40px;
      color: #6c757d;
      grid-column: 1 / -1;
      background: white;
      border-radius: 12px;
    }
    .empty-state i {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #dee2e6;
    }
    .delete-btn {
      position: absolute;
      top: 15px;
      right: 15px;
      background: transparent;
      border: none;
      color: #dc3545;
      cursor: pointer;
      font-size: 1.2rem;
      opacity: 0.7;
      transition: opacity 0.3s;
    }
    .delete-btn:hover {
      opacity: 1;
    }
    
    
    .settings-form {
      background: white;
      padding: 2rem;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
    }
    .settings-form label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
      color: #2d3436;
    }
    .settings-form input[type="text"],
    .settings-form input[type="password"],
    .settings-form input[type="file"] {
      width: 100%;
      padding: 0.7rem 1rem;
      border: 1px solid #dfe6e9;
      border-radius: 8px;
      font-size: 1rem;
      background: #f5f6fa;
      transition: all 0.3s ease;
      margin-bottom: 1rem;
    }
    .settings-form input:focus {
      outline: none;
      border-color: #0077B6;
      box-shadow: 0 0 0 3px rgba(0, 119, 182, 0.1);
    }
    
    
    .alert {
      padding: 12px 15px;
      border-radius: 6px;
      margin-bottom: 15px;
    }
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    .alert-error {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    

    .search-box {
      padding: 0.7rem 1rem;
      border: 1px solid #dfe6e9;
      border-radius: 8px;
      font-size: 1rem;
      background: #f5f6fa;
      width: 100%;
      margin-bottom: 1.5rem;
    }
    
    .delete-confirm-modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 3000;
    }
    .delete-confirm-modal.active {
      display: flex;
    }
    .delete-confirm-content {
      background: white;
      padding: 25px;
      border-radius: 10px;
      width: 90%;
      max-width: 400px;
      text-align: center;
    }
    .delete-confirm-buttons {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-top: 20px;
    }
    
    /* Footer */
    .footer {
      background: #2c3e50;
      color: white;
      text-align: center;
      padding: 2rem 1rem;
      margin-top: 2rem;
    }
    .footer p {
      margin-bottom: 0.5rem;
    }
    
    @media (max-width: 1024px) {
      .sidebar {
        width: 220px;
      }
      .main-content {
        margin-left: 220px;
      }
    }
    
    @media (max-width: 768px) {
      .menu-toggle {
        display: flex;
      }
      .sidebar {
        transform: translateX(-100%);
        width: 280px;
      }
      .sidebar.active {
        transform: translateX(0);
      }
      .main-content {
        margin-left: 0;
        padding: 1rem;
      }
      .main-content.sidebar-active {
        margin-left: 0;
      }
      .project-grid {
        grid-template-columns: 1fr;
      }
    }
    
    @media (max-width: 576px) {
      .stats-container {
        grid-template-columns: 1fr;
      }
    }

    .notification-count {
  background: #e74c3c;
  color: white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  margin-left: 5px;
}

.notification-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  max-height: 70vh;
  overflow-y: auto;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  padding: 1.5rem;
  background: #f9f9f9;
  border-radius: 8px;
  border-left: 4px solid #3498db;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
  transition: all 0.3s ease;
  position: relative;
}

.notification-item.unread {
  background: #e8f4fd;
  border-left: 4px solid #3498db;
}

.notification-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.notification-icon {
  font-size: 1.5rem;
  flex-shrink: 0;
}

.notification-icon .success {
  color: #27ae60;
}

.notification-icon .error {
  color: #e74c3c;
}

.notification-icon .info {
  color: #3498db;
}

.notification-content {
  flex: 1;
}

.notification-content h4 {
  margin: 0 0 0.5rem 0;
  color: #2c3e50;
}

.notification-content p {
  margin: 0 0 0.5rem 0;
  color: #2d3436;
  line-height: 1.5;
}

.notification-time {
  font-size: 0.85rem;
  color: #7f8c8d;
}

.notification-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  background: #e74c3c;
  color: white;
  padding: 0.2rem 0.5rem;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
}

@media (max-width: 768px) {
  .notification-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.8rem;
  }
  
  .notification-badge {
    position: static;
    align-self: flex-end;
  }
}
  </style>
</head>
<body>
  <button class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars"></i>
  </button>

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile Picture" onerror="this.src=''">
      <h2><?php echo htmlspecialchars($username); ?></h2>
      <p>User Dashboard</p>
    </div>
    <div class="nav-tab active" data-tab="dashboard">
      <i class="fas fa-tachometer-alt"></i> Dashboard
    </div>
<div class="nav-tab" data-tab="notifications">
  <i class="fas fa-bell"></i> Notifications
  <?php
  // Count unread notifications (status changes from pending)
  $unread_count = 0;
  
  // Check application status changes
  $app_query = "SELECT COUNT(*) as count FROM application 
                WHERE user_id = '$user_id' AND approval_status != 'pending' 
                AND notification_read = 0";
  $app_result = mysqli_query($dbconnection, $app_query);
  if ($app_row = mysqli_fetch_assoc($app_result)) {
      $unread_count += $app_row['count'];
  }
  
  // Check grant status changes
  $grant_query = "SELECT COUNT(*) as count FROM grant_form 
                  WHERE user_id = '$user_id' AND approval_status != 'pending' 
                  AND notification_read = 0";
  $grant_result = mysqli_query($dbconnection, $grant_query);
  if ($grant_row = mysqli_fetch_assoc($grant_result)) {
      $unread_count += $grant_row['count'];
  }
  
  if ($unread_count > 0): ?>
    <span class="notification-count"><?php echo $unread_count; ?></span>
  <?php endif; ?>
</div>
    <div class="nav-tab" data-tab="projects">
      <i class="fas fa-project-diagram"></i> My Projects
    </div>
    <div class="nav-tab" data-tab="upload">
      <i class="fas fa-upload"></i> Upload Your Publications
    </div>
    <div class="nav-tab" data-tab="explore">
      <i class="fas fa-compass"></i> Exploration Showcase
    </div>
    <div class="nav-tab" data-tab="settings">
      <i class="fas fa-cog"></i> Account Settings
    </div>
    <div class="nav-tab" onclick="window.location.href='mainpage.php'">
      <i class="fas fa-sign-out-alt"></i> Go Back to Home
    </div>
  </div>

  <div class="main-content" id="mainContent">
    <div class="container">
      
      <div id="dashboard-tab" class="tab-content active">
        <h1 style="margin-bottom: 1.5rem;">Your Innovation Dashboard</h1>
        <p style="margin-bottom: 2rem; color: #636e72;">Manage your research, explore opportunities, and upload new publications</p>

        <div class="stats-container">
          <div class="stat-card">
            <div class="stat-number"><?php echo mysqli_num_rows($apps_result); ?></div>
            <div class="stat-label">Active Projects</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">
              <?php
                $pending_count = 0;
                if (mysqli_num_rows($apps_result) > 0) {
                  mysqli_data_seek($apps_result, 0);
                  while($app = mysqli_fetch_assoc($apps_result)) {
                    if ($app['approval_status'] === 'pending') $pending_count++;
                  }
                }
                echo $pending_count;
              ?>
            </div>
            <div class="stat-label">Pending Review</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">
              <?php
                $approved_count = 0;
                if (mysqli_num_rows($apps_result) > 0) {
                  mysqli_data_seek($apps_result, 0);
                  while($app = mysqli_fetch_assoc($apps_result)) {
                    if ($app['approval_status'] === 'approved') $approved_count++;
                  }
                }
                echo $approved_count;
              ?>
            </div>
            <div class="stat-label">Approved</div>
          </div>
          <div class="stat-card">
            <a href="./crimform.php" class="btn btn-success" style="margin-top: 0.5rem;">
              <i class="fas fa-upload "></i> Upload New
            </a>
          </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-top: 2rem;">
          <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 8px rgba(0,0,0,0.05);">
            <h3 style="margin-bottom: 1rem; color: #0077B6;">Quick Actions</h3>
            <a href="#projects" class="btn btn-primary" style="width: 100%; justify-content: center; margin-bottom: 1rem;" onclick="switchTab('projects')">
              <i class="fas fa-project-diagram"></i> View All Projects
            </a>
            <a href="./crimform.php" class="btn btn-success" style="width: 100%; justify-content: center; margin-bottom: 1rem;">
              <i class="fas fa-upload"></i> Upload Innovation
            </a>
            <a href="./researchpage.php" class="btn btn-primary" style="width: 100%; justify-content: center;">
              <i class="fas fa-compass"></i> Explore Research
            </a>
          </div>

          <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 8px rgba(0,0,0,0.05);">
            <h3 style="margin-bottom: 1rem; color: #0077B6;">Recent Activity</h3>
            <?php if (mysqli_num_rows($apps_result) > 0): ?>
              <?php 
                mysqli_data_seek($apps_result, 0);
                $count = 0;
                while($app = mysqli_fetch_assoc($apps_result)): 
                  if ($count >= 3) break;
                  $status_class = '';
                  if ($app['approval_status'] === 'pending') $status_class = 'status-pending';
                  if ($app['approval_status'] === 'approved') $status_class = 'status-approved';
                  if ($app['approval_status'] === 'rejected') $status_class = 'status-rejected';
              ?>
                <div style="padding: 0.8rem 0; border-bottom: 1px solid #f1f1f1;">
                  <div style="display: flex; justify-content: space-between;">
                    <strong><?php echo htmlspecialchars(substr($app['title'], 0, 20)); ?><?php echo strlen($app['title']) > 20 ? '...' : ''; ?></strong>
                    <span class="status-badge <?php echo $status_class; ?>">
                      <?php echo htmlspecialchars(ucfirst($app['approval_status'])); ?>
                    </span>
                  </div>
                  <div style="font-size: 0.85rem; color: #636e72;">
                    <?php echo date('M j, Y', strtotime($app['pub_datetime'])); ?>
                  </div>
                </div>
              <?php 
                  $count++;
                endwhile; 
              ?>
            <?php else: ?>
              <p style="color: #636e72; text-align: center; padding: 1rem;">No recent activity</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

<div id="notifications-tab" class="tab-content">
  <h1 style="margin-bottom: 1.5rem;">Notifications</h1>
  
  <div class="notification-list">
    <?php
    // Get application status changes
    $app_notifications_query = "SELECT 
        application_id as id, 
        title as subject, 
        approval_status as message,
        pub_datetime as created_at,
        'application' as type,
        notification_read
      FROM application 
      WHERE user_id = '$user_id' AND approval_status != 'pending'
      ORDER BY pub_datetime DESC";
    
    $app_notifications_result = mysqli_query($dbconnection, $app_notifications_query);
    
    // Get grant status changes
    $grant_notifications_query = "SELECT 
        id, 
        'Research Grant Application' as subject, 
        approval_status as message,
        created_at,
        'grant' as type,
        notification_read
      FROM grant_form 
      WHERE user_id = '$user_id' AND approval_status != 'pending'
      ORDER BY created_at DESC";
    
    $grant_notifications_result = mysqli_query($dbconnection, $grant_notifications_query);
    
    // Combine and sort all notifications
    $all_notifications = array();
    
    if (mysqli_num_rows($app_notifications_result) > 0) {
        while($row = mysqli_fetch_assoc($app_notifications_result)) {
            $all_notifications[] = $row;
        }
    }
    
    if (mysqli_num_rows($grant_notifications_result) > 0) {
        while($row = mysqli_fetch_assoc($grant_notifications_result)) {
            $all_notifications[] = $row;
        }
    }
    
    // Sort by date descending
    usort($all_notifications, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    if (!empty($all_notifications)):
      foreach($all_notifications as $notification):
        $is_read = $notification['notification_read'];
        $notification_class = $is_read ? 'read' : 'unread';
        $type = $notification['type'];
    ?>
      <div class="notification-item <?php echo $notification_class; ?>" data-id="<?php echo $notification['id']; ?>" data-type="<?php echo $type; ?>">
        <div class="notification-icon">
          <?php if ($notification['message'] === 'approved'): ?>
            <i class="fas fa-check-circle success"></i>
          <?php elseif ($notification['message'] === 'rejected'): ?>
            <i class="fas fa-times-circle error"></i>
          <?php else: ?>
            <i class="fas fa-info-circle info"></i>
          <?php endif; ?>
        </div>
        <div class="notification-content">
          <h4><?php echo htmlspecialchars($notification['subject']); ?></h4>
          <p>Your <?php echo $type === 'application' ? 'publication' : 'research grant'; ?> has been <strong><?php echo $notification['message']; ?></strong></p>
          <span class="notification-time"><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></span>
        </div>
        <?php if (!$is_read): ?>
          <span class="notification-badge">New</span>
        <?php endif; ?>
      </div>
    <?php 
      endforeach;
    else: 
    ?>
      <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <h3>No notifications yet</h3>
        <p>You'll see notifications here when your applications are approved or rejected.</p>
      </div>
    <?php endif; ?>
  </div>
</div>
      
      
      <div id="projects-tab" class="tab-content">
        <h1 style="margin-bottom: 1.5rem;">My Research Projects</h1>
        
        <?php if (isset($delete_success)): ?>
          <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $delete_success; ?>
          </div>
        <?php endif; ?>
        
        <?php if (isset($delete_error)): ?>
          <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $delete_error; ?>
          </div>
        <?php endif; ?>
        
        <input type="text" class="search-box" id="projectSearch" placeholder="Search projects..." onkeyup="filterProjects()">
        
        <div class="project-grid" id="projectGrid">
          <?php 
          if (mysqli_num_rows($apps_result) > 0):
            mysqli_data_seek($apps_result, 0);
            while($app = mysqli_fetch_assoc($apps_result)): 
              
              $status_class = '';
              if ($app['approval_status'] === 'pending') $status_class = 'status-pending';
              if ($app['approval_status'] === 'approved') $status_class = 'status-approved';
              if ($app['approval_status'] === 'rejected') $status_class = 'status-rejected';
          ?>
            <div class="project-card" data-title="<?php echo htmlspecialchars(strtolower($app['title'])); ?>">
              <h4><?php echo htmlspecialchars($app['title']); ?></h4>
              
              <button class="delete-btn" onclick="confirmDelete(<?php echo $app['application_id']; ?>, '<?php echo htmlspecialchars(addslashes($app['title'])); ?>')">
                <i class="fas fa-trash-alt"></i>
              </button>
              
              <div class="project-detail">
                <span class="detail-label">Authors:</span>
                <span class="detail-value"><?php echo htmlspecialchars($app['authors']); ?></span>
              </div>
              
              <div class="project-detail">
                <span class="detail-label">Type:</span>
                <span class="detail-value"><?php echo htmlspecialchars($app['pub_type']); ?></span>
              </div>
              
              <div class="project-detail">
                <span class="detail-label">Year:</span>
                <span class="detail-value"><?php echo htmlspecialchars($app['pub_year']); ?></span>
              </div>
              
              <div class="project-detail">
                <span class="detail-label">Ranking:</span>
                <span class="detail-value"><?php echo !empty($app['ranking']) ? htmlspecialchars($app['ranking']) : 'N/A'; ?></span>
              </div>
              
              <div class="project-detail">
                <span class="detail-label">Status:</span>
                <span class="detail-value">
                  <span class="status-badge <?php echo $status_class; ?>">
                    <?php echo htmlspecialchars(ucfirst($app['approval_status'])); ?>
                  </span>
                </span>
              </div>
              
              <?php if (!empty($app['pub_link'])): ?>
              <div class="project-detail">
                <span class="detail-label">Link:</span>
                <span class="detail-value">
                  <a href="<?php echo htmlspecialchars($app['pub_link']); ?>" target="_blank">View Publication</a>
                </span>
              </div>
              <?php endif; ?>
              
              <?php if (!empty($app['description'])): ?>
              <div class="project-detail">
                <span class="detail-label">Descriptions:</span>
                <span class="detail-value"><?php echo htmlspecialchars(substr($app['description'], 0, 100)); ?><?php echo strlen($app['description']) > 100 ? '...' : ''; ?></span>
              </div>
              <?php endif; ?>
              
              <div class="project-detail">
                <span class="detail-label">Submitted:</span>
                <span class="detail-value"><?php echo date('M j, Y', strtotime($app['pub_datetime'])); ?></span>
              </div>
            </div>
          <?php 
            endwhile;
          else: 
          ?>
            <div class="empty-state">
              <i class="fas fa-folder-open"></i>
              <h3>No projects yet</h3>
              <p>You haven't submitted any research projects. Get started by uploading your first innovation!</p>
              <a href="./crimform.php" class="btn btn-primary">Upload Project</a>
            </div>
          <?php endif; ?>
        </div>
          </div>

      
      <div id="upload-tab" class="tab-content">
        <h1 style="margin-bottom: 1.5rem;">Upload Innovation</h1>
        <p style="margin-bottom: 2rem; color: #636e72;">Contribute your research and ideas to the CRIM platform</p>
        
        <div style="background: white; padding: 2rem; border-radius: 12px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.05);">
          <i class="fas fa-upload" style="font-size: 3rem; color: #0077B6; margin-bottom: 1.5rem;"></i>
          <h2 style="margin-bottom: 1rem;">Ready to share your research?</h2>
          <p style="margin-bottom: 2rem; color: #636e72;">Fill out our simple form to submit your publication to the CRIM database</p>
          <a href="./crimform.php" class="btn btn-success" style="padding: 1rem 2rem; font-size: 1.1rem;">
            <i class="fas fa-plus"></i> Upload Your Publication
          </a>
          <a href="./grantform.php" class="btn btn-success" style="padding: 1rem 2rem; font-size: 1.1rem;">
            <i class="fas fa-plus"></i> Apply Research Grant
          </a>
        </div>
      </div>

      
      <div id="explore-tab" class="tab-content">
        <h1 style="margin-bottom: 1.5rem;">Exploration Showcase</h1>
        <p style="margin-bottom: 2rem; color: #636e72;">Discover groundbreaking research and trending innovations</p>
        
        <div style="background: white; padding: 2rem; border-radius: 12px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.05);">
          <i class="fas fa-compass" style="font-size: 3rem; color: #0077B6; margin-bottom: 1.5rem;"></i>
          <h2 style="margin-bottom: 1rem;">Explore Research Publications</h2>
          <p style="margin-bottom: 2rem; color: #636e72;">Browse through the collection of research and innovations in the CRIM database</p>
          <a href="./researchpage.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">
            <i class="fas fa-external-link-alt"></i> Go to Research Portal
          </a>
        </div>
      </div>

      
      <div id="settings-tab" class="tab-content">
        <h1 style="margin-bottom: 1.5rem;">Account Settings</h1>
        
        <div class="settings-form">
          <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile Picture" style="width:100px; height:100px; object-fit:cover; border-radius:50%; margin:0 auto 20px; display: block;" onerror="this.src=''">
          <?php if (isset($updateError)) echo "<p style='color:red; text-align:center; margin-bottom: 1.5rem;'>$updateError</p>"; ?>
          
          <form action="" method="POST" enctype="multipart/form-data">
            <label for="profilePic">Profile Picture</label>
            <input type="file" id="profilePic" name="profilePic" accept="image/*"/>
            
            <label for="fullName">Full Name</label>
            <input type="text" id="fullName" name="fullName" placeholder="Enter full name" value="<?php echo htmlspecialchars($username); ?>"/>
            
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" placeholder="Enter new password"/>
            
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Save Changes</button>
          </form>
        </div>
      </div>
    </div>

    <div class="footer">
      <p>Center for Research and Innovation Management</p>
      <p>© 2025 All Rights Reserved</p>
    </div>
  </div>

  
  <div class="delete-confirm-modal" id="deleteConfirmModal">
    <div class="delete-confirm-content">
      <h3>Confirm Deletion</h3>
      <p>Are you sure you want to delete the publication: <strong id="deletePubTitle"></strong>?</p>
      <p style="color: #e74c3c; margin-top: 0.5rem;">This action cannot be undone.</p>
      
      <form id="deleteForm" method="POST" action="">
        <input type="hidden" name="pub_id" id="deletePubId">
        <input type="hidden" name="delete_publication" value="1">
        
        <div class="delete-confirm-buttons">
          <button type="button" class="btn btn-primary" onclick="closeDeleteModal()">Cancel</button>
          <button type="submit" class="btn btn-danger">Delete Publication</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('active');
      mainContent.classList.toggle('sidebar-active');
    });
    
    
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 768 && sidebar.classList.contains('active') && 
          !sidebar.contains(e.target) && e.target !== menuToggle) {
        sidebar.classList.remove('active');
        mainContent.classList.remove('sidebar-active');
      }
    });

    
    document.querySelectorAll('.nav-tab').forEach(tab => {
      if (tab.onclick) return; 
      
      tab.addEventListener('click', () => {
        
        document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        
        tab.classList.add('active');
        document.getElementById(`${tab.dataset.tab}-tab`).classList.add('active');
      });
    });

    
    function switchTab(tabName) {
      
      document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
      document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
      
      
      document.querySelector(`.nav-tab[data-tab="${tabName}"]`).classList.add('active');
      document.getElementById(`${tabName}-tab`).classList.add('active');
    }

    function filterProjects() {
      const searchTerm = document.getElementById('projectSearch').value.toLowerCase();
      const projects = document.querySelectorAll('.project-card');
      
      projects.forEach(project => {
        const title = project.getAttribute('data-title');
        if (title.includes(searchTerm)) {
          project.style.display = 'block';
        } else {
          project.style.display = 'none';
        }
      });
    }

    function confirmDelete(pubId, pubTitle) {
      document.getElementById('deletePubId').value = pubId;
      document.getElementById('deletePubTitle').textContent = pubTitle;
      document.getElementById('deleteConfirmModal').classList.add('active');
    }

    function closeDeleteModal() {
      document.getElementById('deleteConfirmModal').classList.remove('active');
    }

    window.addEventListener('DOMContentLoaded', function () {
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.get('updated') === '1') {
        switchTab('settings');
        alert('Profile updated successfully!');
        
        window.history.replaceState({}, document.title, window.location.pathname);
      }
    });
  </script>
</body>
</html>