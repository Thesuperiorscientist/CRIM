<?php
session_start();
include("connect.php");

$publications = [];
$sql = "SELECT 
            a.user_id,
            a.title,
            a.authors,
            a.publication_status AS status,
            a.pub_type AS type,
            a.ranking AS quarter,
            a.pub_year AS year,
            DATE_FORMAT(a.pub_datetime, '%Y-%m-%d %H:%i') AS pub_date,
            a.pub_link AS link,
            a.description AS remarks,
            u.username AS uploader_name,
            u.profile_picture AS uploader_profile_pic
        FROM application a
        LEFT JOIN users u ON a.user_id = u.user_id
        WHERE a.approval_status = 'approved'
        ORDER BY a.pub_year DESC, a.user_id DESC";

$result = $dbconnection->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $publications[] = $row;
    }
}

$chart_data = [];
$year_sql = "SELECT pub_year, COUNT(*) as count 
             FROM application 
             WHERE approval_status = 'approved' 
             GROUP BY pub_year 
             ORDER BY pub_year";
$year_result = $dbconnection->query($year_sql);
if ($year_result) {
    while ($row = $year_result->fetch_assoc()) {
        $chart_data['years'][] = $row['pub_year'];
        $chart_data['counts'][] = $row['count'];
    }
}

$type_data = [];
$type_sql = "SELECT pub_type, COUNT(*) as count 
             FROM application 
             WHERE approval_status = 'approved' 
             GROUP BY pub_type";
$type_result = $dbconnection->query($type_sql);
if ($type_result) {
    while ($row = $type_result->fetch_assoc()) {
        $type_data['types'][] = $row['pub_type'];
        $type_data['counts'][] = $row['count'];
    }
}

$line_data = [];
$current_year = date('Y');
$line_sql = "SELECT 
                MONTH(pub_datetime) as month, 
                COUNT(*) as count 
             FROM application 
             WHERE approval_status = 'approved' 
             AND YEAR(pub_datetime) = '$current_year'
             GROUP BY MONTH(pub_datetime)
             ORDER BY month";
$line_result = $dbconnection->query($line_sql);
if ($line_result) {
    $monthly_counts = array_fill(1, 12, 0); 
    
    while ($row = $line_result->fetch_assoc()) {
        $monthly_counts[$row['month']] = $row['count'];
    }
    
    $line_data['months'] = array_keys($monthly_counts);
    $line_data['counts'] = array_values($monthly_counts);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIU Research Publications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        }
        .header {
            background: linear-gradient(135deg, royalblue, limegreen);
            color: white;
            padding: 1.5rem 1rem;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .header h2 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .home-btn {
            position: absolute;
            left: 20px;
            top: 20px;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        .home-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-left: 4px solid #3949ab;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.08);
        }
        .stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: #3949ab;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .chart-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .section-title {
            font-size: 1.4rem;
            color: #1a237e;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e8eaf6;
            font-weight: 600;
        }
        .chart-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1rem;
        }
        .chart-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
            border: 1px solid #e8eaf6;
            min-height: 300px;
            display: flex;
            flex-direction: column;
        }
        .chart-title {
            text-align: center;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            font-weight: 600;
            color: #3949ab;
        }
        .chart-card canvas {
            flex: 1;
            max-height: 250px;
        }
        .controls {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        .search-box, .filter-box {
            margin-bottom: 0;
        }
        input, select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.95rem;
            background: white;
            transition: all 0.3s ease;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #3949ab;
            box-shadow: 0 0 0 3px rgba(57, 73, 171, 0.1);
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }
        .publications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .publication-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid #e8eaf6;
            display: flex;
            flex-direction: column;
            position: relative;
            height: 100%;
        }
        .publication-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.08);
        }
        .pub-status {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #43a047;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .publication-title {
            color: #1a237e;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
            font-weight: 600;
            line-height: 1.4;
            padding-right: 70px;
        }
        .publication-authors {
            color: #666;
            font-style: italic;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }
        .publication-details {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .publication-detail {
            background: #e8eaf6;
            color: #3949ab;
            padding: 0.3rem 0.7rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .pub-abstract {
            color: #555;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            line-height: 1.5;
            flex-grow: 1;
        }
        .publication-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.6rem 1rem;
            background: #3949ab;
            color: white;
            text-decoration: none;
            font-weight: 500;
            border-radius: 4px;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
            font-size: 0.9rem;
        }
        .publication-link:hover {
            background: #303f9f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(57, 73, 171, 0.2);
        }
        .publication-link.disabled {
            background: #b0b0b0;
            cursor: not-allowed;
        }
        .publication-link.disabled:hover {
            transform: none;
            box-shadow: none;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2.5rem;
        }
        .pagination button {
            background: #3949ab;
            color: white;
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        .pagination button:hover {
            background: #303f9f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(57, 73, 171, 0.2);
        }
        .pagination button:disabled {
            background: #b0b0b0;
            cursor: not-allowed;
        }
        .pagination button:disabled:hover {
            transform: none;
            box-shadow: none;
        }
        .footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 2rem 1rem;
            margin-top: 3rem;
        }
        .footer p {
            margin-bottom: 0.5rem;
        }
        .university-logo {
            height: 50px;
            margin-bottom: 1rem;
            filter: brightness(0) invert(1);
        }
        .no-results {
            text-align: center;
            grid-column: 1 / -1;
            padding: 3rem;
            color: #666;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .no-results i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        .main-nav {
            margin-top: 1.5rem;
        }
        .main-nav ul {
            display: flex;
            justify-content: center;
            list-style: none;
            gap: 0;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            padding: 0.25rem;
            max-width: 600px;
            margin: 0 auto;
        }
        .main-nav li {
            margin: 0;
            flex: 1;
        }
        .nav-tab {
            display: block;
            padding: 0.8rem 1rem;
            color: white;
            text-decoration: none;
            font-weight: 500;
            border-radius: 4px;
            transition: all 0.3s ease;
            text-align: center;
            font-size: 0.9rem;
        }
        .nav-tab:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        .nav-tab.active {
            background: white;
            color: #1a237e;
        }
        .submission-btn {
            position: absolute;
            right: 20px;
            top: 20px;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        .submission-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }
        .asbj-section {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .asbj-title {
            color: #1a237e;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            font-weight: 600;
        }
        .asbj-btn {
            display: inline-block;
            background: #3949ab;
            color: white;
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            border-radius: 4px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .asbj-btn:hover {
            background: #303f9f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(57, 73, 171, 0.2);
        }
        
        .uploader-info {
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
        }
        .uploader-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #3949ab;
            transition: all 0.3s ease;
            gap: 0.5rem;
        }
        .uploader-link:hover {
            color: #1a237e;
        }
        .uploader-profile-pic {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e8eaf6;
            transition: transform 0.3s ease;
        }
        .uploader-link:hover .uploader-profile-pic {
            transform: scale(1.1);
            border-color: #3949ab;
        }
        .uploader-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Mobile Responsiveness Improvements */
        @media (max-width: 1024px) {
            .chart-container {
                grid-template-columns: 1fr;
            }
            
            .publications-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 1rem;
                padding-top: 5rem;
            }
            
            .header h2 {
                font-size: 1.8rem;
            }
            
            .header p {
                font-size: 1rem;
            }
            
            .home-btn, .submission-btn {
                position: relative;
                left: 0;
                right: 0;
                top: 0;
                margin: 0.5rem auto;
                width: fit-content;
                display: inline-flex;
            }
            
            .header-buttons {
                display: flex;
                justify-content: center;
                gap: 1rem;
                margin-bottom: 1rem;
                flex-wrap: wrap;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .publications-grid {
                grid-template-columns: 1fr;
            }
            
            .publication-title {
                padding-right: 60px;
                font-size: 1rem;
            }
            
            .main-nav ul {
                flex-direction: column;
                gap: 0.25rem;
                max-width: 100%;
            }
            
            .main-nav li {
                width: 100%;
            }
            
            .nav-tab {
                padding: 0.6rem;
            }
            
            .chart-section {
                padding: 1rem;
            }
            
            .chart-card {
                padding: 1rem;
                min-height: 250px;
            }
            
            .pagination {
                flex-direction: column;
                align-items: center;
            }
            
            .pagination button {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .header h2 {
                font-size: 1.5rem;
            }
            
            .section-title {
                font-size: 1.2rem;
            }
            
            .publication-details {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .publication-detail {
                margin-bottom: 0.25rem;
            }
            
            .header-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .home-btn, .submission-btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Print styles for better printing experience */
        @media print {
            .home-btn, .submission-btn, .main-nav, .pagination, .asbj-section, .footer {
                display: none;
            }
            
            .header {
                background: #fff;
                color: #000;
                box-shadow: none;
            }
            
            .publication-card {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            .publication-link {
                display: none;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <button class="home-btn" onclick="window.location.href='mainpage.php'">
            <i class="fas fa-arrow-left"></i> Back to Home
        </button>
        
        <button class="submission-btn" onclick="handleSubmission()">
            <i class="fas fa-upload"></i> Submit Publication
        </button>
        
        <h2>AIU Research Publications</h2>
        <p>Discover the research contributions of our academic community</p>
        
        <nav class="main-nav">
            <ul>
                <li><a href="#statistics-section" class="nav-tab active" data-tab="statistics">Statistics</a></li>
                <li><a href="#publications-section" class="nav-tab" data-tab="publications">Publications</a></li>
                <li><a href="#asbj-section" class="nav-tab" data-tab="asbj">ASBJ</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <section id="statistics-section">
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number" id="total-pubs">0</div>
                    <div class="stat-label">Total Publications</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="published-pubs">0</div>
                    <div class="stat-label">Published</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="accepted-pubs">0</div>
                    <div class="stat-label">Accepted</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="presented-pubs">0</div>
                    <div class="stat-label">Presented</div>
                </div>
            </div>

            <div class="chart-section">
                <h3 class="section-title">Publication Analytics</h3>
                <div class="chart-container">
                    <div class="chart-card">
                        <div class="chart-title">Publications by Type</div>
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                        <div class="chart-title">Monthly Publications for <?php echo date('Y'); ?></div>
                        <canvas id="monthlyChart"></canvas>
                    </div>
                <div class="chart-container">
                    <div class="chart-card">
                        <div class="chart-title">Publications by Year</div>
                        <canvas id="yearChart"></canvas>
                    </div>
                    <div class="chart-card">
                        <div class="chart-title">Cumulative Publications Trend</div>
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section id="publications-section">
            <div class="chart-section">
                <h3 class="section-title">Browse Publications</h3>
                
                <div class="controls">
                    <div class="filter-grid">
                        <div class="search-box">
                            <label for="searchInput">Search Publications</label>
                            <input type="text" id="searchInput" placeholder="Search by title, authors, or keywords...">
                        </div>
                        <div class="filter-box">
                            <label for="filterStatus">Publication Status</label>
                            <select id="filterStatus">
                                <option value="">All Statuses</option>
                                <option value="PUBLISHED">Published</option>
                                <option value="ACCEPTED">Accepted</option>
                                <option value="PRESENTED">Presented</option>
                            </select>
                        </div>
                        <div class="filter-box">
                            <label for="filterType">Publication Type</label>
                            <select id="filterType">
                                <option value="">All Types</option>
                                <option value="Journal Article">Journal Article</option>
                                <option value="Conference Paper">Conference Paper</option>
                                <option value="Research Book">Research Book</option>
                                <option value="Book Chapter">Book Chapter</option>
                            </select>
                        </div>
                        <div class="filter-box">
                            <label for="filterQuarter">Journal Ranking</label>
                            <select id="filterQuarter">
                                <option value="">All Rankings</option>
                                <option value="Q1">Q1</option>
                                <option value="Q2">Q2</option>
                                <option value="Q3">Q3</option>
                                <option value="Q4">Q4</option>
                            </select>
                        </div>
                    </div>
                </div>

                
                <div class="publications-grid" id="publicationsList"></div>

                <div class="pagination">
                    <button id="prevPage" disabled><i class="fas fa-chevron-left"></i> Previous</button>
                    <button id="nextPage" disabled>Next <i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </section>

        <section id="asbj-section" class="asbj-section">
            <h3 class="asbj-title">Our Albukhary Social Business Journal</h3>
            
            <a href="https://asbj.aiu.edu.my/main" target="_blank" class="asbj-btn">Visit ASBJ</a>
        </section>
    </div>

    <footer class="footer">
        <img src="./bgimgs/aiulogo.png" alt="University Logo" class="university-logo">
        <p>Center for Research and Innovation Management</p>
        <p>© 2025 All Rights Reserved</p>
    </footer>

    <script>
        
const publications = <?php echo json_encode($publications, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
        const yearData = {
            labels: <?php echo isset($chart_data['years']) ? json_encode($chart_data['years']) : '[]'; ?>,
            counts: <?php echo isset($chart_data['counts']) ? json_encode($chart_data['counts']) : '[]'; ?>
        };
        
        const typeData = {
            labels: <?php echo isset($type_data['types']) ? json_encode($type_data['types']) : '[]'; ?>,
            counts: <?php echo isset($type_data['counts']) ? json_encode($type_data['counts']) : '[]'; ?>
        };
        
        const monthlyData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            counts: <?php echo isset($line_data['counts']) ? json_encode($line_data['counts']) : '[]'; ?>
        };
        
        const trendData = {
            labels: yearData.labels,
            counts: yearData.counts.reduce((acc, curr, i) => {
                acc.push(i === 0 ? curr : curr + acc[i-1]);
                return acc;
            }, [])
        };
        
        const publicationsList = document.getElementById('publicationsList');
        const searchInput = document.getElementById('searchInput');
        const filterStatus = document.getElementById('filterStatus');
        const filterType = document.getElementById('filterType');
        const filterQuarter = document.getElementById('filterQuarter');
        const prevPageBtn = document.getElementById('prevPage');
        const nextPageBtn = document.getElementById('nextPage');
        const totalPubs = document.getElementById('total-pubs');
        const publishedPubs = document.getElementById('published-pubs');
        const acceptedPubs = document.getElementById('accepted-pubs');
        const presentedPubs = document.getElementById('presented-pubs');

        let currentPage = 1;
        const itemsPerPage = 6;
        let filteredPublications = [...publications];

        function init() {
            updateStats();
            renderPublications();
            setupEventListeners();
            initCharts();
            setupTabNavigation();
        }

        function setupTabNavigation() {
            const tabs = document.querySelectorAll('.nav-tab');
            const sections = document.querySelectorAll('section');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    const targetId = tab.getAttribute('href').substring(1);
                    
                    
                    tabs.forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    
                    
                    document.getElementById(targetId).scrollIntoView({ behavior: 'smooth' });
                });
            });
        }

        function initCharts() {
            
            const yearCtx = document.getElementById('yearChart').getContext('2d');
            const yearChart = new Chart(yearCtx, {
                type: 'bar',
                data: {
                    labels: yearData.labels,
                    datasets: [{
                        label: 'Publications',
                        data: yearData.counts,
                        backgroundColor: 'rgba(57, 73, 171, 0.7)',
                        borderColor: 'rgba(57, 73, 171, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Publications'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Year'
                            }
                        }
                    }
                }
            });

            
            const typeCtx = document.getElementById('typeChart').getContext('2d');
            const typeChart = new Chart(typeCtx, {
                type: 'pie',
                data: {
                    labels: typeData.labels,
                    datasets: [{
                        data: typeData.counts,
                        backgroundColor: [
                            'rgba(57, 73, 171, 0.7)',
                            'rgba(3, 155, 229, 0.7)',
                            'rgba(0, 150, 136, 0.7)',
                            'red',
                            'rgba(156, 39, 176, 0.7)',
                            'rgba(255, 152, 0, 0.7)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            
            const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
            const monthlyChart = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: monthlyData.labels,
                    datasets: [{
                        label: 'Publications',
                        data: monthlyData.counts,
                        backgroundColor: 'rgba(3, 155, 229, 0.2)',
                        borderColor: 'rgba(3, 155, 229, 1)',
                        borderWidth: 2,
                        pointBackgroundColor: 'rgba(3, 155, 229, 1)',
                        pointRadius: 4,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Publications'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Month'
                            }
                        }
                    }
                }
            });

            
            const trendCtx = document.getElementById('trendChart').getContext('2d');
            const trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [{
                        label: 'Cumulative Publications',
                        data: trendData.counts,
                        backgroundColor: 'rgba(0, 150, 136, 0.2)',
                        borderColor: 'rgba(0, 150, 136, 1)',
                        borderWidth: 2,
                        pointBackgroundColor: 'rgba(0, 150, 136, 1)',
                        pointRadius: 4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Total Publications'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Year'
                            }
                        }
                    }
                }
            });
        }

        function updateStats() {
            totalPubs.textContent = publications.length;
            publishedPubs.textContent = publications.filter(pub => pub.status === 'PUBLISHED').length;
            acceptedPubs.textContent = publications.filter(pub => pub.status === 'ACCEPTED').length;
            presentedPubs.textContent = publications.filter(pub => pub.status === 'PRESENTED').length;
        }

        function renderPublications() {
            publicationsList.innerHTML = '';
            
            if (filteredPublications.length === 0) {
                publicationsList.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p>No publications found matching your criteria.</p>
                    </div>
                `;
                return;
            }

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, filteredPublications.length);
            const paginatedItems = filteredPublications.slice(startIndex, endIndex);

            paginatedItems.forEach(pub => {
                const pubCard = document.createElement('div');
                pubCard.className = 'publication-card';
                pubCard.innerHTML = `
    <span class="pub-status">${pub.status || 'PUBLISHED'}</span>
    <div class="uploader-info">
        <a href="profile.php?user_id=${pub.user_id}" class="uploader-link">
            <img src="${validateProfilePic(pub.uploader_profile_pic)}" alt="${escapeHtml(pub.uploader_name || 'User')}" class="uploader-profile-pic">
            <span class="uploader-name">${escapeHtml(pub.uploader_name || 'Unknown User')}</span>
        </a>
    </div>
                    <h3 class="publication-title">${escapeHtml(pub.title)}</h3>
                    <p class="publication-authors">${escapeHtml(pub.authors)}</p>
                    <div class="publication-details">
                        ${pub.type ? `<span class="publication-detail">${escapeHtml(pub.type)}</span>` : ''}
                        ${pub.quarter ? `<span class="publication-detail">${escapeHtml(pub.quarter)}</span>` : ''}
                        ${pub.year ? `<span class="publication-detail">${escapeHtml(pub.year)}</span>` : ''}
                    </div>
                    ${pub.remarks ? `<p class="pub-abstract">${truncateText(escapeHtml(pub.remarks), 200)}</p>` : ''}
                    ${pub.link ? `
                        <a href="${validateUrl(pub.link)}" target="_blank" rel="noopener noreferrer" class="publication-link">
                            <i class="fas fa-external-link-alt"></i> View Publication
                        </a>
                    ` : `
                        <span class="publication-link disabled">
                            <i class="fas fa-ban"></i> Link Not Available
                        </span>
                    `}
                `;
                publicationsList.appendChild(pubCard);
            });

            updatePaginationButtons();
        }

        function filterPublications() {
            const searchTerm = searchInput.value.toLowerCase();
            const statusFilter = filterStatus.value;
            const typeFilter = filterType.value;
            const quarterFilter = filterQuarter.value;

            filteredPublications = publications.filter(pub => {
                const matchesSearch =
                    pub.title.toLowerCase().includes(searchTerm) ||
                    pub.authors.toLowerCase().includes(searchTerm) ||
                    (pub.remarks && pub.remarks.toLowerCase().includes(searchTerm));
                const matchesStatus = !statusFilter || pub.status === statusFilter;
                const matchesType = !typeFilter || pub.type === typeFilter;
                const matchesQuarter = !quarterFilter || pub.quarter === quarterFilter;
                return matchesSearch && matchesStatus && matchesType && matchesQuarter;
            });

            currentPage = 1;
            renderPublications();
        }

        function updatePaginationButtons() {
            const totalPages = Math.ceil(filteredPublications.length / itemsPerPage);
            prevPageBtn.disabled = currentPage <= 1;
            nextPageBtn.disabled = currentPage >= totalPages || totalPages === 0;
        }

        function validateProfilePic(profilePic) {
    if (!profilePic) {
        return 'https://via.placeholder.com/40/3949ab/ffffff?text=U';
    }
    // Check if it's a full URL or a relative path
    if (profilePic.match(/^https?:\/\//i)) {
        return profilePic;
    }
    // Prepend the base path if it's a relative path
    return './' + profilePic;
}

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function truncateText(text, maxLength) {
            if (text.length > maxLength) {
                return text.substring(0, maxLength) + '...';
            }
            return text;
        }

        function validateUrl(url) {
            if (!url) return '#';
            if (!url.match(/^https?:\/\//i)) {
                return 'http://' + url;
            }
            return url;
        }

        function setupEventListeners() {
            searchInput.addEventListener('input', filterPublications);
            filterStatus.addEventListener('change', filterPublications);
            filterType.addEventListener('change', filterPublications);
            filterQuarter.addEventListener('change', filterPublications);
            
            prevPageBtn.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderPublications();
                }
            });
            
            nextPageBtn.addEventListener('click', () => {
                const totalPages = Math.ceil(filteredPublications.length / itemsPerPage);
                if (currentPage < totalPages) {
                    currentPage++;
                    renderPublications();
                }
            });
        }

        function handleSubmission() {
            <?php if (isset($_SESSION['user_id'])): ?>
                window.location.href = 'crimform.php';
            <?php else: ?>
                if(confirm('You need to be registered in to submit a publication. Would you like to register now?')) {
                    window.location.href = 'signuplogin.php';
                }
            <?php endif; ?>
        }

        init();
    </script>
</body>
</html>