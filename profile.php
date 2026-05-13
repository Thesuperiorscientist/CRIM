<?php
session_start();
include("connect.php");

if (!isset($_GET['user_id'])) {
    header("Location: researchpage.php");
    exit();
}

$profile_user_id = mysqli_real_escape_string($dbconnection, $_GET['user_id']);

$is_own_profile = false;
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $profile_user_id) {
    $is_own_profile = true;
}

$check_columns = mysqli_query($dbconnection, "SHOW COLUMNS FROM users");
$existing_columns = array();
while ($column = mysqli_fetch_assoc($check_columns)) {
    $existing_columns[] = $column['Field'];
}

$select_columns = array_intersect(['username', 'profile_picture', 'email', 'department', 'bio', 'research_interests', 'phone', 'office_location'], $existing_columns);
if (empty($select_columns)) {
    $select_columns = ['username', 'profile_picture']; 
}

$columns_str = implode(', ', $select_columns);
$profile_query = mysqli_query($dbconnection, 
    "SELECT $columns_str FROM users WHERE user_id = '$profile_user_id'");
$profile_data = mysqli_fetch_assoc($profile_query);

if (!$profile_data) {
    header("Location: researchpage.php");
    exit();
}

$profile_data['department'] = $profile_data['department'] ?? 'Not specified';
$profile_data['bio'] = $profile_data['bio'] ?? '';
$profile_data['email'] = $profile_data['email'] ?? '';
$profile_data['research_interests'] = $profile_data['research_interests'] ?? '';
$profile_data['phone'] = $profile_data['phone'] ?? 'Not provided';
$profile_data['office_location'] = $profile_data['office_location'] ?? 'Not provided';

$user_pubs_query = mysqli_query($dbconnection, 
    "SELECT title, pub_type, pub_year, pub_datetime, publication_status, ranking 
     FROM application 
     WHERE user_id = '$profile_user_id' AND approval_status = 'approved'
     ORDER BY pub_datetime DESC");
$user_publications = [];
while ($row = mysqli_fetch_assoc($user_pubs_query)) {
    $user_publications[] = $row;
}

$pub_count = count($user_publications);
$pending_count = mysqli_fetch_assoc(mysqli_query($dbconnection, 
    "SELECT COUNT(*) as count FROM application 
     WHERE user_id = '$profile_user_id' AND approval_status = 'pending'"))['count'];
$recent_activity = array_slice($user_publications, 0, 3);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile_data['username']); ?>'s Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8f9fa;
            padding: 2rem;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #0077B6, #32CD32);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        .profile-picture {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            margin-bottom: 1rem;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .profile-name {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .profile-bio {
            max-width: 600px;
            margin: 0 auto;
            font-style: italic;
        }
        .back-btn {
            position: absolute;
            left: 20px;
            top: 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        .stats {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin: 1.5rem 0;
        }
        .stat {
            text-align: center;
            background: rgba(255, 255, 255, 0.15);
            padding: 1rem;
            border-radius: 8px;
            min-width: 100px;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .profile-content {
            padding: 2rem;
        }
        .profile-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        @media (max-width: 768px) {
            .profile-details {
                grid-template-columns: 1fr;
            }
        }
        .detail-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #3949ab;
        }
        .section-title {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
            color: #1a237e;
        }
        .publications-list {
            display: grid;
            gap: 1rem;
        }
        .pub-item {
            padding: 1rem;
            border: 1px solid #eee;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .pub-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .pub-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1a237e;
        }
        .pub-details {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #666;
        }
        .pub-detail {
            background: #e8eaf6;
            color: #3949ab;
            padding: 0.3rem 0.7rem;
            border-radius: 4px;
            font-weight: 500;
        }
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #888;
        }
        .interests-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        .interest-tag {
            background: #3949ab;
            color: white;
            padding: 0.3rem 0.7rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        .activity-timeline {
            margin-top: 1rem;
        }
        .timeline-item {
            display: flex;
            margin-bottom: 1rem;
            position: relative;
        }
        .timeline-item:before {
            content: '';
            position: absolute;
            left: 15px;
            top: 25px;
            bottom: -15px;
            width: 2px;
            background: #3949ab;
        }
        .timeline-item:last-child:before {
            display: none;
        }
        .timeline-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #3949ab;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            flex-shrink: 0;
            z-index: 1;
        }
        .timeline-content {
            flex: 1;
            background: white;
            padding: 0.5rem;
            border-radius: 4px;
        }
        .timeline-date {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.25rem;
        }
        .collaboration-btn {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.7rem 1.5rem;
            background: #3949ab;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .collaboration-btn:hover {
            background: #303f9f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .contact-info {
            margin-top: 1rem;
        }
        .contact-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .contact-icon {
            width: 20px;
            margin-right: 0.5rem;
            color: #3949ab;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-header">
            <?php if ($is_own_profile): ?>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-user-graduate"></i> My Profile
                </a>
            <?php else: ?>
                <button class="back-btn" onclick="window.history.back()">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
            <?php endif; ?>
            
            <img src="<?php echo !empty($profile_data['profile_picture']) ? htmlspecialchars($profile_data['profile_picture']) : 'https://via.placeholder.com/120/3949ab/ffffff?text=User'; ?>" 
                alt="Profile Picture" class="profile-picture" 
                onerror="this.src='https://via.placeholder.com/120/3949ab/ffffff?text=User'">
            <h1 class="profile-name"><?php echo htmlspecialchars($profile_data['username']); ?></h1>
            <?php if (!empty($profile_data['bio'])): ?>
                <p class="profile-bio">"<?php echo htmlspecialchars($profile_data['bio']); ?>"</p>
            <?php endif; ?>
            
            <div class="stats">
                <div class="stat">
                    <div class="stat-number"><?php echo $pub_count; ?></div>
                    <div class="stat-label">Publications</div>
                </div>
                <div class="stat">
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
        </div>
        
        <div class="profile-content">
            <div class="profile-details">
                <div class="detail-card">
                    <h3 class="section-title">Researcher Profile</h3>
                    <?php if (array_key_exists('department', $profile_data) && !empty($profile_data['department'])): ?>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($profile_data['department']); ?></p>
                    <?php endif; ?>
                    
                    <div class="contact-info">
                        <?php if (array_key_exists('email', $profile_data) && !empty($profile_data['email'])): ?>
                            <div class="contact-item">
                                <i class="fas fa-envelope contact-icon"></i>
                                <span><?php echo htmlspecialchars($profile_data['email']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <a href="mailto:<?php echo htmlspecialchars($profile_data['email']); ?>?subject=Collaboration%20Request" class="collaboration-btn">
                        <i class="fas fa-handshake"></i> Request Collaboration
                    </a>
                </div>
                
                <div class="detail-card">
                    
                    <h3 class="section-title" style="margin-top: 1.5rem;">Recent Activity</h3>
                    <div class="activity-timeline">
                        <?php if (!empty($recent_activity)): ?>
                            <?php foreach ($recent_activity as $activity): ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <div class="timeline-date"><?php echo date('M j, Y', strtotime($activity['pub_datetime'])); ?></div>
                                        <div class="pub-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                        <span class="pub-detail"><?php echo htmlspecialchars($activity['pub_type']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No recent activity to display.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <h2 class="section-title">Research Publications</h2>
            
            <div class="publications-list">
                <?php if (!empty($user_publications)): ?>
                    <?php foreach ($user_publications as $pub): ?>
                        <div class="pub-item">
                            <div class="pub-title"><?php echo htmlspecialchars($pub['title']); ?></div>
                            <div class="pub-details">
                                <span class="pub-detail"><?php echo htmlspecialchars($pub['pub_type']); ?></span>
                                <span class="pub-detail"><?php echo htmlspecialchars($pub['pub_year']); ?></span>
                                <?php if (!empty($pub['ranking'])): ?>
                                    <span class="pub-detail"><?php echo htmlspecialchars($pub['ranking']); ?></span>
                                <?php endif; ?>
                                <span class="pub-detail"><?php echo date('M j, Y', strtotime($pub['pub_datetime'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <p>This user hasn't published any research yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>