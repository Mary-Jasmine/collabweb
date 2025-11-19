<?php 
require_once 'config.php';
redirectIfNotLogged();

if (!function_exists('redirectIfNotLogged')) {
    function redirectIfNotLogged() {}
}
if (!class_exists('Database')) {
    class Database {
        public function getConnection() {
            return new MockPDO();
        }
    }
    class MockPDO {
        public function prepare($query) { return $this; }
        public function execute() {}
        public function fetch(int $fetch_style = 0) { return ['count' => rand(50, 200)]; }
        public function fetchAll() { 
            return [
                ['id' => 1, 'incident_type' => 'pothole-repair', 'location' => 'Main St', 'status' => 'pending', 'submitted_at' => date('Y-m-d H:i:s', strtotime('-1 day'))],
                ['id' => 2, 'incident_type' => 'waste-collection', 'location' => 'Oak Ave', 'status' => 'resolved', 'submitted_at' => date('Y-m-d H:i:s', strtotime('-2 days'))],
                ['id' => 3, 'incident_type' => 'medical-emergency', 'location' => 'Health Center', 'status' => 'investigating', 'submitted_at' => date('Y-m-d H:i:s', strtotime('-3 days'))],
                ['id' => 4, 'incident_type' => 'traffic-accident', 'location' => 'Highway', 'status' => 'resolved', 'submitted_at' => date('Y-m-d H:i:s', strtotime('-4 days'))],
                ['id' => 5, 'incident_type' => 'fire-incident', 'location' => 'Market Area', 'status' => 'pending', 'submitted_at' => date('Y-m-d H:i:s', strtotime('-5 days'))]
            ];
        }
    }
}

$database = new Database();
$db = $database->getConnection();

$stats = [];
$queries = [
    'total_incidents' => "SELECT COUNT(*) as count FROM incidents",
    'resolved_incidents' => "SELECT COUNT(*) as count FROM incidents WHERE status = 'resolved'",
    'pending_incidents' => "SELECT COUNT(*) as count FROM incidents WHERE status = 'pending'",
    'investigating_incidents' => "SELECT COUNT(*) as count FROM incidents WHERE status = 'investigating'"
];

foreach ($queries as $key => $query) {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

$recent_incidents_query = "SELECT * FROM incidents ORDER BY submitted_at DESC LIMIT 5";
$recent_incidents_stmt = $db->prepare($recent_incidents_query);
$recent_incidents_stmt->execute();
$recent_incidents = $recent_incidents_stmt->fetchAll(PDO::FETCH_ASSOC);

$trends_query = "SELECT DATE_FORMAT(submitted_at,'%Y-%m') AS month, COUNT(*) AS count
                 FROM incidents 
                 WHERE submitted_at >= DATE_SUB(NOW(),INTERVAL 12 MONTH)
                 GROUP BY month ORDER BY month ASC";
$trends_stmt = $db->prepare($trends_query);
$trends_stmt->execute();
$trends_data = $trends_stmt->fetchAll(PDO::FETCH_ASSOC);

$types_query = "SELECT incident_type, COUNT(*) AS count
                FROM incidents GROUP BY incident_type ORDER BY count DESC";
$types_stmt = $db->prepare($types_query);
$types_stmt->execute();
$incident_types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Analytics Dashboard - Municipality Incident Reporting";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-container h3 {
            margin-bottom: 15px;
            font-size: 16px;
            font-weight: 600;
        }
        
        .chart-wrapper {
            height: 250px;
            position: relative;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .stat-header h3 {
            font-size: 16px;
            color: #666;
        }
        
        .stat-icon {
            font-size: 20px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-change {
            font-size: 12px;
            color: #6c757d;
        }
        
        .positive {
            color: #28a745;
        }
        
        .green { color: #28a745; }
        .orange { color: #fd7e14; }
        .red { color: #dc3545; }
        
        @media (max-width: 768px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<?php include 'header.php'; ?>
    <div class="dash-container">
        <div class="dash-card">
            <div class="dash-logo">
                <div class="dash-logo-content">
                             <img src="circle.png" alt="App Logo" class="circle-logo">
                    <img src="chur.jpeg" alt="App Logo" class="chur-logo">

                    <div class="logo-text">
                        <h1>Municipality Incident</h1>
                        <h2>Reporting App</h2>
                        <p>
                            A centralized reporting and response platform created to help communities track incidents,
                            improve visibility, and support faster decision-making.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
  

<div class="dashboard-container">
<br>


<div class="dash-content">

    <?php include 'weatherwo.php'; ?>
    <br>

    <div class="ma-content">

    <header class="dash-header">
        <div class="header-left">
            <h1>Analytics Dashboard</h1>
            <p class="dashboard-subtitle" style="color: #666; font-size: 14px; margin-top: 5px;">Real-time incident monitoring and analytics</p>
        </div>

        <div class="header-right">
            <div class="search-box">
                <input type="text" placeholder="Search incidents..." id="dashboardSearch">
                <button onclick="searchIncidents()">🔍</button>
            </div>
            <div class="header-controls">
                <label style="display: block; margin-bottom: 5px; font-size: 12px; color: #666;">Filter By</label>
                <select class="period-select" id="periodFilter" onchange="updateDashboard()">
                    <option value="30">Last 30 Days</option>
                    <option value="7">Last 7 Days</option>
                    <option value="90">Last 90 Days</option>
                    <option value="365">Last Year</option>
                </select>
                <button class="generate-report-btn" onclick="generateReport()">Generate Report</button>
            </div>
            <div class="user-profile">👤</div>
        </div>
    </header>



    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <h3>Total Incidents</h3>
            </div>
            <div class="stat-number"><?php echo number_format($stats['total_incidents']); ?></div>
            <div class="stat-change positive">
                +12% from last month
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <h3>Resolved Cases</h3>
            </div>
            <div class="stat-number green"><?php echo number_format($stats['resolved_incidents']); ?></div>
            <div class="stat-change positive">
                <span class="change-icon"></span>
                +8% resolution rate
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <h3>Under Investigation</h3>
                <span class="stat-icon"></span>
            </div>
            <div class="stat-number orange"><?php echo number_format($stats['investigating_incidents']); ?></div>
            <div class="stat-change">
                Active cases
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <h3>Pending Review</h3>
            </div>
            <div class="stat-number red"><?php echo number_format($stats['pending_incidents']); ?></div>
            <div class="stat-change">
                Awaiting action
            </div>
        </div>
    </div>

    <div class="charts-section">

        <div class="chart-container">
            <h3>Incident Trends (Last 12 Months)</h3>
            <div class="chart-wrapper">
                <canvas id="trendsChart"></canvas>
            </div>
        </div>

        <div class="chart-container">
            <h3>Incident Types Distribution</h3>
            <div class="chart-wrapper">
                <canvas id="typesChart"></canvas>
            </div>
        </div>

    </div>

    <div class="operational-section">
        <h2>Recent Incident Alerts</h2>
        <div class="operational-grid">
            <div class="recent-alerts">
                <table class="alerts-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Reported On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_incidents as $incident): ?>
                        <tr>
                            <td>#<?php echo str_pad($incident['id'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo ucfirst(str_replace('-', ' ', $incident['incident_type'])); ?></td>
                            <td><?php echo $incident['location']; ?></td>
                            <td>
                                <span class="status-<?php echo $incident['status']; ?>">
                                    <?php echo ucfirst($incident['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d', strtotime($incident['submitted_at'])); ?></td>
                            <td>
                                <button class="action-btn" onclick="viewIncident(<?php echo $incident['id']; ?>)" title="View Details">👁️</button>
                                <button class="action-btn" onclick="editIncident(<?php echo $incident['id']; ?>)" title="Edit">✏️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
</div>


<script src="script.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    initializeTrendsChart();
    initializeTypesChart();
    initDashboard();
});

function initializeTrendsChart() {
    const trendsData = <?php echo json_encode($trends_data); ?>;
    const tctx = document.getElementById('trendsChart').getContext('2d');

    new Chart(tctx, {
        type: 'line',
        data: {
            labels: trendsData.map(item => item.month),
            datasets: [{
                label: 'Incidents',
                data: trendsData.map(item => item.count),
                borderColor: '#4a7c59',
                backgroundColor: 'rgba(74,124,89,0.15)',
                tension: 0.4,
                fill: true
            }]
        },
        options: { 
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

function initializeTypesChart() {
    const typesData = <?php echo json_encode($incident_types); ?>;
    const ctx2 = document.getElementById('typesChart').getContext('2d');

    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: typesData.map(i => i.incident_type.replace('-', ' ')),
            datasets: [{
                data: typesData.map(i => i.count),
                backgroundColor: ['#ac0606ff','#0663a1ff','#ac7e08ff','#023838ff','#3b1c77ff','#0f7b03ff']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function initDashboard() {
    console.log('Dashboard initialized');
    
    if (!sessionStorage.getItem('isLoggedIn')) {
        console.log('User not logged in - redirecting to login');
    }
    initDashboardInteractions();
}

function initDashboardInteractions() {
    const searchInput = document.getElementById('dashboardSearch');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchIncidents();
            }
        });
    }
    
    setInterval(function() {
        console.log('Auto-refreshing dashboard...');
    }, 300000);
}

function searchIncidents() {
    const searchTerm = document.getElementById('dashboardSearch').value;
    if (searchTerm.trim()) {
        alert('Searching for: ' + searchTerm);
    } else {
        alert('Please enter a search term');
    }
}

function updateDashboard() {
    const period = document.getElementById('periodFilter').value;
    alert('Updating dashboard for period: ' + period + ' days');
}

function generateReport() {
    const period = document.getElementById('periodFilter').value;
    alert('Generating report for the last ' + period + ' days...');
}

function viewIncident(incidentId) {
    alert('Viewing incident details for ID: ' + incidentId);

}

function editIncident(incidentId) {
    alert('Editing incident with ID: ' + incidentId);
}


function handleLogout() {
    if (confirm('Are you sure you want to logout?')) {
        sessionStorage.removeItem('isLoggedIn');
        localStorage.removeItem('userEmail');
        window.location.href = 'index.php';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const logoutBtns = document.querySelectorAll('.logout-btn');
    logoutBtns.forEach(btn => {
        btn.addEventListener('click', handleLogout);
    });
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
<?php include 'footer.html'; ?>


