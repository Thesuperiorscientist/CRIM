<?php 
session_start();
include("connect.php");

if (isset($_GET['approve_id'])) {
    $approve_id = intval($_GET['approve_id']);
    $stmt = $dbconnection->prepare("UPDATE application SET approval_status = 'approved', notification_read = 0 WHERE application_id = ?");
    $stmt->bind_param("i", $approve_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admindashboard.php");
    exit();
}

if (isset($_GET['reject_id'])) {
    $reject_id = intval($_GET['reject_id']);
    $stmt = $dbconnection->prepare("UPDATE application SET approval_status = 'rejected', notification_read = 0 WHERE application_id = ?");
    $stmt->bind_param("i", $reject_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admindashboard.php");
    exit();
}

if (isset($_POST['batch_action']) && isset($_POST['selected_items'])) {
    $action = $_POST['batch_action'];
    $selected_ids = $_POST['selected_items'];
    
    if (!empty($selected_ids)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $types = str_repeat('i', count($selected_ids));
        
        if ($action === 'approve') {
            $stmt = $dbconnection->prepare("UPDATE application SET approval_status = 'approved' WHERE application_id IN ($placeholders)");
        } elseif ($action === 'reject') {
            $stmt = $dbconnection->prepare("UPDATE application SET approval_status = 'rejected' WHERE application_id IN ($placeholders)");
        } elseif ($action === 'delete') {
            $stmt = $dbconnection->prepare("DELETE FROM application WHERE application_id IN ($placeholders)");
        }
        
        $stmt->bind_param($types, ...$selected_ids);
        $stmt->execute();
        $stmt->close();
        
        header("Location: admindashboard.php");
        exit();
    }
}

if (isset($_GET['approve_grant_id'])) {
    $approve_id = intval($_GET['approve_grant_id']);
    $stmt = $dbconnection->prepare("UPDATE grant_form SET approval_status = 'approved' , notification_read = 0 WHERE id = ?");
    $stmt->bind_param("i", $approve_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admindashboard.php?tab=grant-approval");
    exit();
}

if (isset($_GET['reject_grant_id'])) {
    $reject_id = intval($_GET['reject_grant_id']);
    $stmt = $dbconnection->prepare("UPDATE grant_form SET approval_status = 'rejected' , notification_read = 0 WHERE id = ?");
    $stmt->bind_param("i", $reject_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admindashboard.php?tab=grant-approval");
    exit();
}

if (isset($_POST['grant_batch_action']) && isset($_POST['selected_grants'])) {
    $action = $_POST['grant_batch_action'];
    $selected_ids = $_POST['selected_grants'];
    
    if (!empty($selected_ids)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $types = str_repeat('i', count($selected_ids));
        
        if ($action === 'approve') {
            $stmt = $dbconnection->prepare("UPDATE grant_form SET approval_status = 'approved' WHERE id IN ($placeholders)");
        } elseif ($action === 'reject') {
            $stmt = $dbconnection->prepare("UPDATE grant_form SET approval_status = 'rejected' WHERE id IN ($placeholders)");
        } elseif ($action === 'delete') {
            $stmt = $dbconnection->prepare("DELETE FROM grant_form WHERE id IN ($placeholders)");
        }
        
        $stmt->bind_param($types, ...$selected_ids);
        $stmt->execute();
        $stmt->close();
        
        header("Location: admindashboard.php?tab=grant-approval");
        exit();
    }
}

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT a.application_id, a.user_id, u.username, u.email, a.title, a.authors, a.publication_status, 
                 a.pub_type, a.ranking, a.pub_year, a.pub_datetime, a.description, a.pub_link, a.approval_status 
          FROM application a 
          LEFT JOIN users u ON a.user_id = u.user_id 
          WHERE 1=1";

if (!empty($filter_status) && $filter_status !== 'all') {
    $query .= " AND a.approval_status = '$filter_status'";
}

if (!empty($search_term)) {
    $query .= " AND (a.title LIKE '%$search_term%' OR a.authors LIKE '%$search_term%' OR a.description LIKE '%$search_term%' OR u.username LIKE '%$search_term%' OR u.email LIKE '%$search_term%')";
}

$query .= " ORDER BY a.pub_datetime DESC";

$result = $dbconnection->query($query);

$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM application";
$stats_result = $dbconnection->query($stats_query);
$stats = $stats_result->fetch_assoc();

$monthly_stats_query = "SELECT 
    DATE_FORMAT(pub_datetime, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM application 
    WHERE pub_datetime >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(pub_datetime, '%Y-%m')
    ORDER BY month DESC";
$monthly_stats_result = $dbconnection->query($monthly_stats_query);
$monthly_stats = [];
while ($row = $monthly_stats_result->fetch_assoc()) {
    $monthly_stats[] = $row;
}

$type_stats_query = "SELECT 
    pub_type,
    COUNT(*) as count
    FROM application 
    GROUP BY pub_type";
$type_stats_result = $dbconnection->query($type_stats_query);
$type_stats = [];
while ($row = $type_stats_result->fetch_assoc()) {
    $type_stats[] = $row;
}

if (isset($_GET['delete_message_id'])) {
    $delete_id = intval($_GET['delete_message_id']);
    $stmt = $dbconnection->prepare("DELETE FROM contact WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    
    if ($stmt->execute()) {
        $success_msg = "Message deleted successfully";
    } else {
        $error_msg = "Error deleting message: " . $stmt->error;
    }
    
    $stmt->close();
    header("Location: admindashboard.php?tab=messages");
    exit();
}

$count_query = "SELECT COUNT(*) as count FROM contact";
$count_result = $dbconnection->query($count_query);
$count_row = $count_result->fetch_assoc();
$message_count = $count_row['count'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - CRIM Publications</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    .header {
      background: linear-gradient(135deg, #2c3e50, #3498db);
      color: white;
      padding: 1.5rem 1rem;
      text-align: center;
      margin-bottom: 2rem;
      position: relative;
      box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
      display: none;
    }
    .header h1 {
      font-size: 2rem;
      margin-bottom: 0.5rem;
      font-weight: 600;
    }
    .header p {
      font-size: 1rem;
      opacity: 0.9;
    }
    .home-btn {
      position: absolute;
      left: 20px;
      top: 20px;
      background: white;
      color: #2c3e50;
      border: none;
      padding: 0.5rem 1rem;
      border-radius: 30px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
    }
    .home-btn:hover {
      background: #f5f6fa;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    /* Sidebar Navigation */
    .sidebar {
      width: 250px;
      background: linear-gradient(135deg, #2c3e50, #3498db);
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
    }
    .sidebar-header h2 {
      font-size: 1.5rem;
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
      background: #3498db;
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
      color: #3498db;
      margin-bottom: 0.5rem;
    }
    .stat-label {
      color: #636e72;
      font-size: 0.9rem;
      font-weight: 500;
    }
    .controls {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 2rem;
      background: white;
      padding: 1.5rem;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      border: 1px solid #dfe6e9;
    }
    .search-box {
      flex: 1;
      min-width: 250px;
    }
    .filter-box {
      flex: 1;
      min-width: 200px;
    }
    input, select {
      width: 100%;
      padding: 0.7rem 1rem;
      border: 1px solid #dfe6e9;
      border-radius: 8px;
      font-size: 1rem;
      background: #f5f6fa;
      transition: all 0.3s ease;
    }
    input:focus, select:focus {
      outline: none;
      border-color: #3498db;
      box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }
    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
      color: #2d3436;
    }
    .action-buttons {
      display: flex;
      gap: 1rem;
      margin-bottom: 1rem;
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
    }
    .btn-primary {
      background: #3498db;
      color: white;
    }
    .btn-success {
      background: #27ae60;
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
      background: #2980b9;
    }
    .btn-success:hover {
      background: #219653;
    }
    .btn-danger:hover {
      background: #c0392b;
    }
    .btn-warning:hover {
      background: #e67e22;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      margin-bottom: 2rem;
    }
    th, td {
      padding: 1rem;
      text-align: left;
      border-bottom: 1px solid #dfe6e9;
    }
    th {
      background: #f5f6fa;
      font-weight: 600;
      color: #2c3e50;
      position: sticky;
      top: 0;
    }
    tr:hover {
      background: #f9f9f9;
    }
    .status-badge {
      display: inline-block;
      padding: 0.3rem 0.6rem;
      border-radius: 30px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .status-pending {
      background: #fff3cd;
      color: #856404;
    }
    .status-approved {
      background: #d4edda;
      color: #155724;
    }
    .status-rejected {
      background: #f8d7da;
      color: #721c24;
    }
    .action-cell {
      display: flex;
      gap: 0.5rem;
    }
    .action-link {
      padding: 0.4rem 0.8rem;
      border-radius: 4px;
      text-decoration: none;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      transition: all 0.3s ease;
    }
    .view-link {
      background: #3498db;
      color: white;
    }
    .approve-link {
      background: #27ae60;
      color: white;
    }
    .reject-link {
      background: #e74c3c;
      color: white;
    }
    .edit-link {
      background: #f39c12;
      color: white;
    }
    .action-link:hover {
      transform: translateY(-2px);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .pagination {
      display: flex;
      justify-content: center;
      gap: 1rem;
      margin-bottom: 2rem;
    }
    .pagination button {
      background: #3498db;
      color: white;
      border: none;
      padding: 0.7rem 1.5rem;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .pagination button:hover {
      background: #2980b9;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
    }
    .pagination button:disabled {
      background: #bdc3c7;
      cursor: not-allowed;
    }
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
    .no-results {
      text-align: center;
      padding: 2rem;
      color: #7f8c8d;
    }
    .checkbox-cell {
      width: 30px;
    }
    .pub-link {
      color: #3498db;
      text-decoration: none;
    }
    .pub-link:hover {
      text-decoration: underline;
    }
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 1000;
      justify-content: center;
      align-items: center;
    }
    .modal-content {
      background: white;
      padding: 2rem;
      border-radius: 12px;
      width: 90%;
      max-width: 600px;
      max-height: 80vh;
      overflow-y: auto;
    }
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }
    .close-btn {
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
      color: #7f8c8d;
    }
    .modal-details {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
    }
    .detail-group {
      margin-bottom: 1rem;
    }
    .detail-label {
      font-weight: 600;
      color: #2c3e50;
      margin-bottom: 0.3rem;
    }
    
    .chart-container {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      border: 1px solid #dfe6e9;
    }
    .chart-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .chart-title {
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 1rem;
      color: #2c3e50;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .report-filters {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .report-actions {
      display: flex;
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .report-table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
    }
    
    .settings-group {
      margin-bottom: 2rem;
    }
    .settings-group h3 {
      margin-bottom: 1rem;
      color: #2c3e50;
      padding-bottom: 0.5rem;
      border-bottom: 1px solid #dfe6e9;
    }
    .setting-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    .switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 24px;
    }
    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 24px;
    }
    .slider:before {
      position: absolute;
      content: "";
      height: 16px;
      width: 16px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }
    input:checked + .slider {
      background-color: #2196F3;
    }
    input:checked + .slider:before {
      transform: translateX(26px);
    }
    
    @media (max-width: 1024px) {
      .sidebar {
        width: 220px;
      }
      .main-content {
        margin-left: 220px;
      }
    }
    
    @media (max-width: 900px) {
      .chart-row {
        grid-template-columns: 1fr;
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
      .modal-details {
        grid-template-columns: 1fr;
      }
      .action-cell {
        flex-direction: column;
      }
      .nav-tab {
        padding: 1rem;
      }
      .stats-container {
        grid-template-columns: 1fr 1fr;
      }
    }
    
    @media (max-width: 576px) {
      .stats-container {
        grid-template-columns: 1fr;
      }
      .controls {
        flex-direction: column;
      }
      .search-box, .filter-box {
        min-width: 100%;
      }
    }

    .message-count {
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

    .messages-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        max-height: 70vh;
        overflow-y: auto;
    }

    .message-card {
        background: #f9f9f9;
        border-radius: 8px;
        padding: 1.5rem;
        border-left: 4px solid #3498db;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .message-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
        flex-wrap: wrap;
    }

    .message-sender {
        font-weight: 600;
        color: #2c3e50;
        word-break: break-all;
    }

    .message-date {
        font-size: 0.85rem;
        color: #7f8c8d;
    }

    .message-subject {
        font-weight: 600;
        color: #3498db;
        margin-bottom: 0.5rem;
        font-size: 1.1rem;
        word-break: break-word;
    }

    .message-content {
        color: #2d3436;
        line-height: 1.6;
        margin-bottom: 1rem;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .message-actions {
        display: flex;
        justify-content: flex-end;
    }

    .btn-sm {
        padding: 0.4rem 0.8rem;
        font-size: 0.85rem;
    }

    @media (max-width: 768px) {
        .message-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .messages-list {
            max-height: 60vh;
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
      <h2>CRIM Publications</h2>
      <p>Admin Dashboard</p>
    </div>
    <div class="nav-tab active" data-tab="dashboard">
      <i class="fas fa-tachometer-alt"></i> Dashboard
    </div>
    <div class="nav-tab" data-tab="grant-approval">
      <i class="fas fa-file-alt"></i> Research Grants Applications
    </div>
    <div class="nav-tab" data-tab="statistics">
      <i class="fas fa-chart-bar"></i> Real-Time Data Monitoring
    </div>
    <div class="nav-tab" data-tab="settings">
      <i class="fas fa-cog"></i> Settings
    </div>
    <div class="nav-tab" data-tab="messages">
      <i class="fas fa-envelope"></i> Messages
      <?php if ($message_count > 0): ?>
        <span class="message-count"><?= $message_count ?></span>
      <?php endif; ?>
    </div>
    
  </div>

  <div class="main-content" id="mainContent">
    <div class="container">
      <div id="dashboard-tab" class="tab-content active">
        <div class="stats-container">
          <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Total Applications</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">Pending Review</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo $stats['approved']; ?></div>
            <div class="stat-label">Approved</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo $stats['rejected']; ?></div>
            <div class="stat-label">Rejected</div>
          </div>
        </div>

        <form method="GET" action="admindashboard.php">
          <div class="controls">
            <div class="search-box">
              <label for="searchInput">Search Applications</label>
              <input type="text" id="searchInput" name="search" placeholder="Search by title, authors, or description..." value="<?php echo htmlspecialchars($search_term); ?>">
            </div>
            <div class="filter-box">
              <label for="filterStatus">Application Status</label>
              <select id="filterStatus" name="status">
                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
              </select>
            </div>
            <div class="filter-box">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary">Apply Filters</button>
            </div>
          </div>
        </form>

        <form method="POST" action="admindashboard.php" onsubmit="return confirm('Are you sure you want to perform this action on selected items?');">
          <div class="action-buttons">
            <select name="batch_action" required>
              <option value="">Admin's Actions</option>
              <option value="approve">Approve Selected</option>
              <option value="reject">Reject Selected</option>
              <option value="delete">Delete Selected</option>
            </select>
            <button type="submit" class="btn btn-primary">Apply</button>
          </div>

          <table>
            <thead>
              <tr>
                <th class="checkbox-cell">
                  <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                </th>
                <th>User</th>
                <th>Title</th>
                <th>Authors</th>
                <th>Status</th>
                <th>Type</th>
                <th>Ranking</th>
                <th>Year</th>
                <th>Date Submitted</th>
                <th>Publication Link</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td class="checkbox-cell">
                      <input type="checkbox" name="selected_items[]" value="<?php echo $row['application_id']; ?>">
                    </td>
                    <td>
                      <div><strong><?= htmlspecialchars($row['username'] ?? 'N/A') ?></strong></div>
                      <div style="font-size: 0.8rem; color: #666;"><?= htmlspecialchars($row['email'] ?? '') ?></div>
                    </td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= nl2br(htmlspecialchars($row['authors'])) ?></td>
                    <td><span class="status-badge status-<?= $row['approval_status'] ?>"><?= ucfirst($row['approval_status']) ?></span></td>
                    <td><?= htmlspecialchars($row['pub_type']) ?></td>
                    <td><?= htmlspecialchars($row['ranking']) ?></td>
                    <td><?= htmlspecialchars($row['pub_year']) ?></td>
                    <td><?= htmlspecialchars($row['pub_datetime']) ?></td>
                    <td>
                      <?php if (!empty($row['pub_link'])): ?>
                        <a class="pub-link" href="<?= htmlspecialchars($row['pub_link']) ?>" target="_blank">View Publication</a>
                      <?php else: ?>
                        N/A
                      <?php endif; ?>
                    </td>
                    <td class="action-cell">
                      <a href="#" class="action-link view-link" onclick="showApplicationDetails(<?= $row['application_id'] ?>, '<?= htmlspecialchars(addslashes($row['title'])) ?>', '<?= htmlspecialchars(addslashes($row['authors'])) ?>', '<?= $row['approval_status'] ?>', '<?= htmlspecialchars(addslashes($row['pub_type'])) ?>', '<?= htmlspecialchars(addslashes($row['ranking'])) ?>', '<?= htmlspecialchars(addslashes($row['pub_year'])) ?>', '<?= htmlspecialchars(addslashes($row['pub_datetime'])) ?>', '<?= htmlspecialchars(addslashes($row['description'])) ?>', '<?= htmlspecialchars(addslashes($row['pub_link'])) ?>', '<?= htmlspecialchars(addslashes($row['username'] ?? 'N/A')) ?>', '<?= htmlspecialchars(addslashes($row['email'] ?? '')) ?>')">
                        <i class="fas fa-eye"></i> View
                      </a>
                      <?php if ($row['approval_status'] == 'pending'): ?>
                        <a href="admindashboard.php?approve_id=<?= $row['application_id'] ?>" class="action-link approve-link" onclick="return confirm('Approve this publication?')">
                          <i class="fas fa-check"></i> Approve
                        </a>
                        <a href="admindashboard.php?reject_id=<?= $row['application_id'] ?>" class="action-link reject-link" onclick="return confirm('Reject this publication?')">
                          <i class="fas fa-times"></i> Reject
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="11" class="no-results">No applications found matching your criteria.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </form>

        <div class="pagination">
          <button id="prevPage" disabled><i class="fas fa-chevron-left"></i> Previous</button>
          <button id="nextPage" disabled>Next <i class="fas fa-chevron-right"></i></button>
        </div>
      </div>

      <div id="grant-approval-tab" class="tab-content">
        <div class="chart-container">
          <div class="chart-title">
            <i class="fas fa-file-alt"></i> Grant Applications
          </div>
          
          <form method="POST" action="admindashboard.php" onsubmit="return confirm('Are you sure you want to perform this action on selected items?');">
            <div class="action-buttons">
              <select name="grant_batch_action" required>
                <option value="">Admin's Actions</option>
                <option value="approve">Approve Selected</option>
                <option value="reject">Reject Selected</option>
                <option value="delete">Delete Selected</option>
              </select>
              <button type="submit" class="btn btn-primary">Apply</button>
            </div>

            <table>
              <thead>
                <tr>
                  <th class="checkbox-cell">
                    <input type="checkbox" id="grantSelectAll" onchange="toggleGrantSelectAll(this)">
                  </th>
                  <th>Name</th>
                  <th>Staff ID</th>
                  <th>Position</th>
                  <th>School/Centre</th>
                  <th>Email</th>
                  <th>Qualification</th>
                  <th>Employment</th>
                  <th>Date Submitted</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $grant_query = "SELECT gf.*, u.username, u.email as user_email 
                                FROM grant_form gf 
                                LEFT JOIN users u ON gf.user_id = u.user_id 
                                ORDER BY gf.created_at DESC";
                $grant_result = $dbconnection->query($grant_query);
                if ($grant_result && $grant_result->num_rows > 0): 
                  while ($grant = $grant_result->fetch_assoc()): 
                    $status = isset($grant['approval_status']) ? $grant['approval_status'] : 'pending';
                ?>
                  <tr>
                    <td class="checkbox-cell">
                      <input type="checkbox" name="selected_grants[]" value="<?php echo $grant['id']; ?>">
                    </td>
                    <td><?= htmlspecialchars($grant['name']) ?></td>
                    <td><?= htmlspecialchars($grant['staff_id']) ?></td>
                    <td><?= htmlspecialchars($grant['position']) ?><?= !empty($grant['other_position']) ? ' (' . htmlspecialchars($grant['other_position']) . ')' : '' ?></td>
                    <td><?= htmlspecialchars($grant['school_centre']) ?></td>
                    <td><?= htmlspecialchars($grant['email']) ?></td>
                    <td><?= htmlspecialchars($grant['qualification']) ?></td>
                    <td><?= htmlspecialchars($grant['employment']) ?><?= ($grant['employment'] == 'Contract' && !empty($grant['contract_end_date'])) ? ' until ' . htmlspecialchars($grant['contract_end_date']) : '' ?></td>
                    <td><?= isset($grant['created_at']) ? htmlspecialchars($grant['created_at']) : 'N/A' ?></td>
                    <td><span class="status-badge status-<?= $status ?>"><?= ucfirst($status) ?></span></td>
                    <td class="action-cell">
                      <a href="#" class="action-link view-link" onclick="showGrantDetails(
                        <?= $grant['id'] ?>, 
                        '<?= htmlspecialchars(addslashes($grant['name'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['mykad_passport_no'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['staff_id'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['position'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['other_position'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['school_centre'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['office_phone_no'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['mobile_phone_no'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['email'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['qualification'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['employment'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['contract_end_date'])) ?>', 
                        '<?= htmlspecialchars(addslashes($grant['appointment_date'])) ?>', 
                        '<?= isset($grant['created_at']) ? htmlspecialchars(addslashes($grant['created_at'])) : '' ?>'
                      )">
                        <i class="fas fa-eye"></i> View
                      </a>
                      <?php if ($status == 'pending'): ?>
                        <a href="admindashboard.php?approve_grant_id=<?= $grant['id'] ?>" class="action-link approve-link" onclick="return confirm('Approve this grant application?')">
                          <i class="fas fa-check"></i> Approve
                        </a>
                        <a href="admindashboard.php?reject_grant_id=<?= $grant['id'] ?>" class="action-link reject-link" onclick="return confirm('Reject this grant application?')">
                          <i class="fas fa-times"></i> Reject
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php 
                  endwhile;
                else: 
                ?>
                  <tr>
                    <td colspan="11" class="no-results">No grant applications found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </form>
        </div>
      </div>
      
      <div id="statistics-tab" class="tab-content">
        <div class="chart-row">
          <div class="chart-container">
            <div class="chart-title">
              <i class="fas fa-chart-line"></i> Applications Over Time
            </div>
            <canvas id="applicationsChart" height="300"></canvas>
          </div>
          <div class="chart-container">
            <div class="chart-title">
              <i class="fas fa-chart-pie"></i> Applications by Type
            </div>
            <canvas id="typeChart" height="300"></canvas>
          </div>
        </div>
        
        <div class="chart-row">
          <div class="chart-container">
            <div class="chart-title">
              <i class="fas fa-chart-bar"></i> Status Distribution
            </div>
            <canvas id="statusChart" height="300"></canvas>
          </div>
          <div class="chart-container">
            <div class="chart-title">
              <i class="fas fa-calendar"></i> Monthly Approval Rate
            </div>
            <canvas id="approvalRateChart" height="300"></canvas>
          </div>
        </div>
      </div>

      <div id="settings-tab" class="tab-content">
        <div class="chart-container">
          <div class="chart-title">
            <i class="fas fa-cog"></i> Admin Settings
          </div>
          
          <div class="settings-group">
            <h3>System Settings</h3>
            <div class="filter-box">
              <label for="itemsPerPage">Items Per Page</label>
              <select id="itemsPerPage">
                <option value="10">10 Items</option>
                <option value="25" selected>25 Items</option>
                <option value="50">50 Items</option>
                <option value="100">100 Items</option>
              </select>
            </div>
            
            <div class="filter-box">
              <label for="autoRefresh">Auto-Refresh Interval (minutes)</label>
              <select id="autoRefresh">
                <option value="0">Never</option>
                <option value="5">5 minutes</option>
                <option value="15">15 minutes</option>
                <option value="30">30 minutes</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div id="messages-tab" class="tab-content">
        <div class="chart-container">
          <div class="chart-title">
            <i class="fas fa-envelope"></i> Contact Messages (<?= $message_count ?>)
          </div>
          
          <?php
          $messages_query = "SELECT * FROM contact ORDER BY id DESC";
          $messages_result = $dbconnection->query($messages_query);
          
          if ($messages_result && $messages_result->num_rows > 0): 
          ?>
            <div class="messages-list">
              <?php while ($message = $messages_result->fetch_assoc()): ?>
                <div class="message-card">
                  <div class="message-header">
                    <div class="message-sender"><?= htmlspecialchars($message['email']) ?></div>
                    <div class="message-date">
                      <?php 
                      if (isset($message['created_at'])) {
                        echo date('M j, Y g:i A', strtotime($message['created_at']));
                      } else {
                        echo "Message #" . $message['id'];
                      }
                      ?>
                    </div>
                  </div>
                  <div class="message-subject"><?= htmlspecialchars($message['subject']) ?></div>
                  <div class="message-content"><?= nl2br(htmlspecialchars($message['message'])) ?></div>
                  <div class="message-actions">
                    <button class="btn btn-danger btn-sm" onclick="deleteMessage(<?= $message['id'] ?>)">
                      <i class="fas fa-trash"></i> Delete
                    </button>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="no-results">No messages found.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="footer">
      <p>Center for Research and Innovation Management</p>
      <p>© 2025 All Rights Reserved</p>
    </div>
  </div>

  <div class="modal" id="viewModal">
    <div class="modal-content">
      <div class="modal-header">
        <h2>Application Details</h2>
        <button class="close-btn" id="closeModal">&times;</button>
      </div>
      <div class="modal-details" id="modalDetails">
      </div>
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
      tab.addEventListener('click', () => {
        document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        tab.classList.add('active');
        document.getElementById(`${tab.dataset.tab}-tab`).classList.add('active');
        
        if (tab.dataset.tab === 'statistics') {
          initCharts();
        }
      });
    });

    function toggleSelectAll(source) {
      const checkboxes = document.querySelectorAll('input[name="selected_items[]"]');
      for (let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
      }
    }

    function showApplicationDetails(application_id, title, authors, status, type, ranking, year, date, description, link, username, email) {
      const modalDetails = document.getElementById('modalDetails');
      
      modalDetails.innerHTML = `
        <div class="detail-group">
          <div class="detail-label">Submitted By</div>
          <div>${username} (${email})</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Title</div>
          <div>${title}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Authors</div>
          <div>${authors}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Status</div>
          <div><span class="status-badge status-${status}">${status.charAt(0).toUpperCase() + status.slice(1)}</span></div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Type</div>
          <div>${type}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Ranking</div>
          <div>${ranking}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Year</div>
          <div>${year}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Date Submitted</div>
          <div>${date}</div>
        </div>
        <div class="detail-group" style="grid-column: 1 / -1;">
          <div class="detail-label">Description</div>
          <div>${description}</div>
        </div>
        <div class="detail-group" style="grid-column: 1 / -1;">
          <div class="detail-label">Publication Link</div>
          <div>${link ? `<a href="${link}" target="_blank" class="pub-link">${link}</a>` : 'N/A'}</div>
        </div>
      `;
      
      document.getElementById('viewModal').style.display = 'flex';
    }

    document.getElementById('closeModal').addEventListener('click', () => {
      document.getElementById('viewModal').style.display = 'none';
    });
    
    window.addEventListener('click', (e) => {
      if (e.target === document.getElementById('viewModal')) {
        document.getElementById('viewModal').style.display = 'none';
      }
    });

    function initCharts() {
      const applicationsCtx = document.getElementById('applicationsChart').getContext('2d');
      const monthlyData = <?php echo json_encode($monthly_stats); ?>;
      
      const months = monthlyData.map(item => {
        const date = new Date(item.month + '-01');
        return date.toLocaleString('default', { month: 'short', year: 'numeric' });
      }).reverse();
      
      const applicationsData = monthlyData.map(item => item.total).reverse();
      const pendingData = monthlyData.map(item => item.pending).reverse();
      const approvedData = monthlyData.map(item => item.approved).reverse();
      const rejectedData = monthlyData.map(item => item.rejected).reverse();
      
      new Chart(applicationsCtx, {
        type: 'line',
        data: {
          labels: months,
          datasets: [
            {
              label: 'Total Applications',
              data: applicationsData,
              borderColor: '#3498db',
              backgroundColor: 'rgba(52, 152, 219, 0.1)',
              fill: true,
              tension: 0.3
            },
            {
              label: 'Pending',
              data: pendingData,
              borderColor: '#f39c12',
              backgroundColor: 'rgba(243, 156, 18, 0.1)',
              fill: true,
              tension: 0.3
            },
            {
              label: 'Approved',
              data: approvedData,
              borderColor: '#27ae60',
              backgroundColor: 'rgba(39, 174, 96, 0.1)',
              fill: true,
              tension: 0.3
            },
            {
              label: 'Rejected',
              data: rejectedData,
              borderColor: '#e74c3c',
              backgroundColor: 'rgba(231, 76, 60, 0.1)',
              fill: true,
              tension: 0.3
            }
          ]
        },
        options: {
          responsive: true,
          plugins: {
            title: {
              display: true,
              text: 'Applications Over the Last 6 Months'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Number of Applications'
              }
            }
          }
        }
      });

      const typeCtx = document.getElementById('typeChart').getContext('2d');
      const typeData = <?php echo json_encode($type_stats); ?>;
      
      new Chart(typeCtx, {
        type: 'doughnut',
        data: {
          labels: typeData.map(item => item.pub_type),
          datasets: [{
            data: typeData.map(item => item.count),
            backgroundColor: [
              '#3498db',
              '#27ae60',
              '#e74c3c',
              '#f39c12',
              '#9b59b6',
              '#1abc9c'
            ]
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: {
              position: 'right'
            },
            title: {
              display: true,
              text: 'Applications by Publication Type'
            }
          }
        }
      });

      const statusCtx = document.getElementById('statusChart').getContext('2d');
      
      new Chart(statusCtx, {
        type: 'bar',
        data: {
          labels: ['Pending', 'Approved', 'Rejected'],
          datasets: [{
            label: 'Applications by Status',
            data: [<?= $stats['pending'] ?>, <?= $stats['approved'] ?>, <?= $stats['rejected'] ?>],
            backgroundColor: [
              '#f39c12',
              '#27ae60',
              '#e74c3c'
            ]
          }]
        },
        options: {
          responsive: true,
          plugins: {
            title: {
              display: true,
              text: 'Application Status Distribution'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Number of Applications'
              }
            }
          }
        }
      });

      const approvalRateCtx = document.getElementById('approvalRateChart').getContext('2d');
      
      const approvalRates = monthlyData.map(item => {
        const total = item.total;
        const approved = item.approved;
        return total > 0 ? (approved / total) * 100 : 0;
      }).reverse();
      
      new Chart(approvalRateCtx, {
        type: 'line',
        data: {
          labels: months,
          datasets: [{
            label: 'Approval Rate (%)',
            data: approvalRates,
            borderColor: '#27ae60',
            backgroundColor: 'rgba(39, 174, 96, 0.1)',
            fill: true,
            tension: 0.3
          }]
        },
        options: {
          responsive: true,
          plugins: {
            title: {
              display: true,
              text: 'Monthly Approval Rate'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              max: 100,
              title: {
                display: true,
                text: 'Approval Rate (%)'
              }
            }
          }
        }
      });
    }

    document.addEventListener('DOMContentLoaded', function() {
      if (document.getElementById('statistics-tab').classList.contains('active')) {
        initCharts();
      }
      
      const autoRefresh = document.getElementById('autoRefresh');
      if (autoRefresh && autoRefresh.value > 0) {
        setInterval(() => {
          window.location.reload();
        }, autoRefresh.value * 60 * 1000);
      }
    });

    function deleteMessage(messageId) {
      if (confirm('Are you sure you want to delete this message?')) {
        window.location.href = `admindashboard.php?delete_message_id=${messageId}&tab=messages`;
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      const urlParams = new URLSearchParams(window.location.search);
      const tabParam = urlParams.get('tab');
      
      if (tabParam) {
        document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        const targetTab = document.querySelector(`.nav-tab[data-tab="${tabParam}"]`);
        if (targetTab) {
          targetTab.classList.add('active');
          document.getElementById(`${tabParam}-tab`).classList.add('active');
          
          if (tabParam === 'statistics') {
            initCharts();
          }
        }
      }
    });

    function toggleGrantSelectAll(source) {
      const checkboxes = document.querySelectorAll('input[name="selected_grants[]"]');
      for (let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
      }
    }

    function showGrantDetails(id, name, mykad, staffId, position, otherPosition, school, officePhone, mobilePhone, email, qualification, employment, contractDate, appointmentDate, createdDate) {
      const modalDetails = document.getElementById('modalDetails');
      
      modalDetails.innerHTML = `
        <div class="detail-group">
          <div class="detail-label">Name</div>
          <div>${name}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">MyKad/Passport No</div>
          <div>${mykad}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Staff ID</div>
          <div>${staffId}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Position</div>
          <div>${position} ${otherPosition ? '(' + otherPosition + ')' : ''}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">School/Centre</div>
          <div>${school}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Office Phone</div>
          <div>${officePhone}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Mobile Phone</div>
          <div>${mobilePhone}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Email</div>
          <div>${email}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Qualification</div>
          <div>${qualification}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Employment</div>
          <div>${employment} ${contractDate ? '(Until: ' + contractDate + ')' : ''}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Appointment Date</div>
          <div>${appointmentDate}</div>
        </div>
        <div class="detail-group">
          <div class="detail-label">Date Submitted</div>
          <div>${createdDate}</div>
        </div>
      `;
      
      document.getElementById('viewModal').style.display = 'flex';
    }
  </script>
</body>
</html>