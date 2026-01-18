<?php
session_start();
include "dbconnect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'committee') {
    header("Location: 01-login.php");
    exit();
}

/* =====================
   FILTER DATA
===================== */
$filterMonth = $_GET['month'] ?? date('m');
$filterYear = $_GET['year'] ?? date('Y');

/* =====================
   DATA FETCHING
===================== */

// 1. KEY METRICS
$activityCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM activity WHERE MONTH(activity_datetime) = '$filterMonth' AND YEAR(activity_datetime) = '$filterYear'"))['total'];
$participantCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM participant p JOIN activity a ON p.activity_id = a.activity_id WHERE MONTH(a.activity_datetime) = '$filterMonth' AND YEAR(a.activity_datetime) = '$filterYear'"))['total'];
$issueCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM issue_reporting WHERE MONTH(issue_date) = '$filterMonth' AND YEAR(issue_date) = '$filterYear'"))['total'];

// 2. LEADERBOARD: TOP 5 POPULAR ACTIVITIES
$topActivities = [];
$q1 = mysqli_query($conn, "
    SELECT a.activity_name, COUNT(p.participation_id) AS total
    FROM activity a
    LEFT JOIN participant p ON a.activity_id = p.activity_id
    WHERE MONTH(a.activity_datetime) = '$filterMonth' 
      AND YEAR(a.activity_datetime) = '$filterYear'
    GROUP BY a.activity_id
    ORDER BY total DESC
    LIMIT 5
");
$maxParticipants = 0;
while ($row = mysqli_fetch_assoc($q1)) {
    $topActivities[] = $row;
    if ($row['total'] > $maxParticipants)
        $maxParticipants = $row['total'];
}

// 3. ISSUE BREAKDOWN (For Donut)
$statusCounts = ['Resolved' => 0, 'Pending' => 0]; // Simplified categories
$q2 = mysqli_query($conn, "SELECT current_status, COUNT(*) as total FROM issue_reporting WHERE MONTH(issue_date) = '$filterMonth' AND YEAR(issue_date) = '$filterYear' GROUP BY current_status");
while ($row = mysqli_fetch_assoc($q2)) {
    $st = strtolower($row['current_status']);
    if ($st == 'resolved' || $st == 'approved')
        $statusCounts['Resolved'] += $row['total'];
    else
        $statusCounts['Pending'] += $row['total'];
}

// 4. NEXT UPCOMING ACTIVITY
$nextActivity = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM activity WHERE activity_datetime >= NOW() ORDER BY activity_datetime ASC LIMIT 1"));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Dashboard</title>
    <!-- LUXURY FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Lato:wght@300;400;700&display=swap"
        rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* ===== PALETTE (Royal Emerald & Champagne) ===== */
        :root {
            --emerald-deep: #0f3d32;
            --emerald-light: #1b4d3e;
            --gold-mute: #c5a059;
            --gold-light: #e6d5b8;
            --ivory: #fcfbf8;
            --text-main: #2c2c2c;
            --white: #ffffff;
            --shadow-lux: 0 10px 40px rgba(15, 61, 50, 0.1);
            --radius: 12px;
        }

        body {
            font-family: 'Lato', sans-serif;
            background: var(--ivory);
            margin: 0;
            color: var(--text-main);
            overflow-x: hidden;
        }

        .dashboard-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        /* ===== ANIMATION ENGINE ===== */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 1s cubic-bezier(0.2, 0.8, 0.2, 1);
        }

        .reveal-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ===== HEADER (Cinematic) ===== */
        .cinematic-header {
            position: relative;
            height: 250px;
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            box-shadow: var(--shadow-lux);
            color: var(--white);
        }

        .cinematic-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .bg-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.5s ease-in-out;
            transform: scale(1);
            animation: slowPan 20s infinite alternate;
        }

        .bg-slide.active {
            opacity: 1;
        }

        @keyframes slowPan {
            0% {
                transform: scale(1);
            }

            100% {
                transform: scale(1.1);
            }
        }

        .cinematic-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(15, 61, 50, 0.7), rgba(15, 61, 50, 0.4));
            z-index: 2;
        }

        .header-content {
            position: relative;
            z-index: 3;
        }

        .header-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            color: var(--gold-light);
            margin: 0;
            font-weight: 700;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .header-content p {
            font-size: 1.3rem;
            color: var(--ivory);
            margin-top: 10px;
            font-weight: 300;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .welcome-badge {
            display: inline-block;
            background: rgba(197, 160, 89, 0.2);
            border: 1px solid var(--gold-mute);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            color: var(--gold-light);
            margin-bottom: 15px;
            backdrop-filter: blur(5px);
        }

        /* ===== FILTER ===== */
        .filter-bar {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 40px;
        }

        .custom-select {
            padding: 12px 24px;
            border: 1px solid var(--gold-light);
            border-radius: 30px;
            background: var(--white);
            color: var(--emerald-deep);
            font-family: 'Lato', sans-serif;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .custom-select:hover {
            border-color: var(--gold-mute);
        }

        .filter-btn {
            padding: 12px 30px;
            background: var(--emerald-deep);
            color: var(--gold-light);
            border: none;
            border-radius: 30px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(15, 61, 50, 0.2);
            transition: 0.3s;
        }

        .filter-btn:hover {
            background: var(--emerald-light);
            transform: translateY(-2px);
        }

        /* ===== STAT CARDS ===== */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .stat-ticket {
            background: var(--white);
            padding: 40px 30px;
            border: 1px solid var(--gold-light);
            border-radius: var(--radius);
            text-align: center;
            transition: 0.4s;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            display: block;
        }

        .stat-ticket::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(90deg, var(--emerald-deep), var(--gold-mute));
        }

        .stat-ticket:hover {
            box-shadow: var(--shadow-lux);
            transform: translateY(-5px);
            border-color: var(--gold-mute);
        }

        .stat-val {
            font-family: 'Playfair Display', serif;
            font-size: 4rem;
            color: var(--emerald-deep);
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-label {
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 0.85rem;
            color: #888;
            margin-bottom: 20px;
        }

        .stat-link {
            color: var(--gold-mute);
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* ===== GRID LAYOUT ===== */
        .content-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 40px;
        }

        @media (max-width: 900px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .section-box {
            background: var(--white);
            padding: 40px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-lux);
            border: 1px solid rgba(0, 0, 0, 0.02);
        }

        .box-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--emerald-deep);
            margin-bottom: 30px;
            border-bottom: 1px solid var(--gold-light);
            padding-bottom: 15px;
        }

        /* ===== LEADERBOARD ===== */
        .leaderboard-item {
            margin-bottom: 25px;
        }

        .lb-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-weight: 700;
            color: #444;
        }

        .lb-bar-bg {
            width: 100%;
            height: 12px;
            background: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .lb-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--emerald-deep), var(--emerald-light));
            border-radius: 10px;
            width: 0;
            transition: width 1s ease-out;
        }

        .empty-state {
            color: #999;
            font-style: italic;
            text-align: center;
            padding: 30px;
        }

        /* ===== FOOTER ===== */
        .lux-footer {
            background: var(--emerald-deep);
            color: var(--gold-light);
            padding: 60px 20px 40px;
            margin-top: 80px;
            text-align: center;
            border-top: 4px solid var(--gold-accent);
        }

        .footer-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .footer-info {
            display: flex;
            justify-content: center;
            gap: 40px;
            flex-wrap: wrap;
            margin-bottom: 30px;
            font-size: 0.95rem;
            opacity: 0.8;
        }

        .footer-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .divider-line {
            width: 100px;
            height: 1px;
            background: rgba(197, 160, 89, 0.3);
            margin: 0 auto 30px;
        }

        .footer-copy {
            font-size: 0.8rem;
            opacity: 0.6;
        }

        .footer-copy {
            font-size: 0.8rem;
            opacity: 0.6;
        }

        /* ===== SMART STRIP (Weather & Countdown) ===== */
        .smart-strip {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .smart-card {
            background: linear-gradient(135deg, var(--emerald-deep), var(--emerald-light));
            color: var(--white);
            padding: 25px 30px;
            border-radius: var(--radius);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lux);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Glass effect for weather */
        .weather-card {
            background: linear-gradient(135deg, #4b6cb7, #182848);
            /* Night sky gradient */
        }

        .smart-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--gold-mute);
            margin-bottom: 5px;
        }

        .smart-val {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .smart-sub {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .time-box {
            display: flex;
            gap: 15px;
            text-align: center;
        }

        .t-unit {
            display: flex;
            flex-direction: column;
        }

        .t-num {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gold-light);
            line-height: 1;
        }

        .t-txt {
            font-size: 0.7rem;
            text-transform: uppercase;
            opacity: 0.7;
        }

        .weather-icon {
            font-size: 2.5rem;
            margin-right: 15px;
        }

        .temp-display {
            font-size: 2.5rem;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
    </style>
</head>

<body>

    <?php include "committee_navbar.php"; ?>

    <div class="dashboard-container">

        <!-- CINEMATIC HEADER -->
        <div class="cinematic-header reveal-on-scroll">
            <div class="cinematic-bg">
                <div class="bg-slide active" style="background-image: url('https://picsum.photos/id/1039/1200/400');">
                </div>
                <div class="bg-slide" style="background-image: url('https://picsum.photos/id/1043/1200/400');"></div>
                <div class="bg-slide" style="background-image: url('https://picsum.photos/id/1018/1200/400');"></div>
                <div class="bg-slide" style="background-image: url('https://picsum.photos/id/1015/1200/400');"></div>
            </div>
            <div class="cinematic-overlay"></div>
            <div class="header-content">
                <div class="welcome-badge">✨ Welcome, Committee Staff</div>
                <h1>Kampung Penia</h1>
                <p><?= date('F Y', mktime(0, 0, 0, $filterMonth, 1, $filterYear)) ?> Report</p>
            </div>
        </div>

        <form class="filter-bar reveal-on-scroll" style="transition-delay: 0.2s;" method="get">
            <select name="month" class="custom-select">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ($filterMonth == $m) ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                <?php endfor; ?>
            </select>
            <select name="year" class="custom-select">
                <?php for ($y = date('Y') - 2; $y <= date('Y'); $y++): ?>
                    <option value="<?= $y ?>" <?= ($filterYear == $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="filter-btn">Update View</button>
        </form>

        <!-- SMART WIDGETS STRIP (New) -->
        <div class="smart-strip">

            <!-- 1. NEXT EVENT COUNTDOWN -->
            <div class="smart-card reveal-on-scroll" style="transition-delay: 0.2s;">
                <?php if ($nextActivity):
                    $targetDate = strtotime($nextActivity['activity_datetime']);
                    ?>
                    <div>
                        <div class="smart-label">Upcoming Event</div>
                        <div class="smart-val"><?= htmlspecialchars($nextActivity['activity_name']) ?></div>
                        <div class="smart-sub">📍 <?= htmlspecialchars($nextActivity['activity_venue']) ?></div>
                    </div>
                    <div class="time-box">
                        <div class="t-unit"><span class="t-num" id="d-day">0</span><span class="t-txt">Days</span></div>
                        <div class="t-unit"><span class="t-num" id="d-hour">00</span><span class="t-txt">Hrs</span></div>
                        <div class="t-unit"><span class="t-num" id="d-min">00</span><span class="t-txt">Mins</span></div>
                    </div>
                    <script>
                        // Pass PHP date to JS
                        const targetDate = new Date("<?= $nextActivity['activity_datetime'] ?>").getTime();
                    </script>
                <?php else: ?>
                    <div>
                        <div class="smart-label">Upcoming Event</div>
                        <div class="smart-val">No Upcoming Events</div>
                        <div class="smart-sub">Relax and enjoy tea! 🍵</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. KAMPUNG WEATHER (Jitra) -->
            <div class="smart-card weather-card reveal-on-scroll" style="transition-delay: 0.3s;">
                <div style="display:flex; align-items:center;">
                    <div class="weather-icon" id="w-icon">⛅</div>
                    <div>
                        <div class="smart-label">Jitra, Kedah</div>
                        <div class="smart-val" id="w-desc">Loading...</div>
                    </div>
                </div>
                <div class="temp-display" id="w-temp">--°</div>
            </div>

        </div>

        <!-- STAT CARDS -->
        <div class="stats-row">
            <a href="03.14-committee_report_activities.php" class="stat-ticket reveal-on-scroll"
                style="transition-delay: 0.3s;">
                <div class="stat-val"><?= $activityCount ?></div>
                <div class="stat-label">Total Activities</div>
                <div class="stat-link">View Report</div>
            </a>
            <a href="03.15-committee_report_participants.php" class="stat-ticket reveal-on-scroll"
                style="transition-delay: 0.4s;">
                <div class="stat-val"><?= $participantCount ?></div>
                <div class="stat-label">Total Participants</div>
                <div class="stat-link">See List</div>
            </a>
            <a href="03.13-committee_report_complaint.php" class="stat-ticket reveal-on-scroll"
                style="transition-delay: 0.5s;">
                <div class="stat-val"><?= $issueCount ?></div>
                <div class="stat-label">Community Issues</div>
                <div class="stat-link">Resolve Now</div>
            </a>
        </div>

        <!-- CHARTS & LISTS -->
        <div class="content-grid">
            <div class="section-box reveal-on-scroll" style="transition-delay: 0.6s;">
                <h2 class="box-title">Top Performing Activities</h2>
                <?php if (count($topActivities) > 0): ?>
                    <?php foreach ($topActivities as $act):
                        $percent = ($maxParticipants > 0) ? ($act['total'] / $maxParticipants) * 100 : 0;
                        ?>
                        <div class="leaderboard-item">
                            <div class="lb-info">
                                <span><?= htmlspecialchars($act['activity_name']) ?></span>
                                <span style="color:var(--gold-mute);"><?= $act['total'] ?> people</span>
                            </div>
                            <div class="lb-bar-bg">
                                <div class="lb-bar-fill" style="width: <?= $percent ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">No activity data available for this period.</div>
                <?php endif; ?>
            </div>

            <div class="section-box reveal-on-scroll" style="transition-delay: 0.7s;">
                <h2 class="box-title">Issue Resolution</h2>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="chart-legend">
                    <strong><?= $statusCounts['Resolved'] ?></strong> Resolved /
                    <strong><?= $statusCounts['Pending'] ?></strong> Pending
                </div>
            </div>
        </div>

    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="lux-footer reveal-on-scroll">
        <div class="footer-logo">Kampung Penia</div>
        <div class="divider-line"></div>
        <div class="footer-info">
            <div class="footer-item">
                <span>📍</span>
                <span>Kampung Penia, Malau, 06000 Jitra, Kedah</span>
            </div>
            <div class="footer-item">
                <span>🛠️</span>
                <span>Help Desk: support@kampungpenia.com (Developer)</span>
            </div>
        </div>
        <div class="footer-copy">© 2026 Kampung Penia Committee Management. All Rights Reserved.</div>
    </footer>

    <script>
        // Header Slideshow
        const slides = document.querySelectorAll('.bg-slide');
        let currentSlide = 0;
        setInterval(() => {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }, 6000);

        // Donut Chart
        const ctx = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Resolved', 'Pending'],
                datasets: [{
                    data: [<?= $statusCounts['Resolved'] ?>, <?= $statusCounts['Pending'] ?>],
                    backgroundColor: ['#1b4d3e', '#e6d5b8'],
                    borderWidth: 0, hoverOffset: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '70%',
                plugins: { legend: { position: 'bottom', labels: { font: { family: "'Lato', sans-serif", size: 14 } } } }
            }
        });

        // Intersection Observer
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });
        document.querySelectorAll('.reveal-on-scroll').forEach(el => observer.observe(el));

        // === COUNTDOWN LOGIC ===
        if (typeof targetDate !== 'undefined') {
            setInterval(() => {
                const now = new Date().getTime();
                const distance = targetDate - now;

                if (distance < 0) {
                    document.getElementById("d-day").innerText = "0";
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));

                document.getElementById("d-day").innerText = days;
                document.getElementById("d-hour").innerText = hours.toString().padStart(2, '0');
                document.getElementById("d-min").innerText = minutes.toString().padStart(2, '0');
            }, 1000);
        }

        // === WEATHER LOGIC (Open-Meteo API for Jitra) ===
        // Jitra Coords: 6.2692° N, 100.4167° E
        fetch('https://api.open-meteo.com/v1/forecast?latitude=6.2692&longitude=100.4167&current_weather=true')
            .then(response => response.json())
            .then(data => {
                const temp = Math.round(data.current_weather.temperature);
                const code = data.current_weather.weathercode;

                document.getElementById('w-temp').innerText = temp + "°C";

                // Simple WMO code mapping
                let desc = "Clear Sky";
                let icon = "☀️";

                if (code >= 1 && code <= 3) { desc = "Partly Cloudy"; icon = "⛅"; }
                else if (code >= 45 && code <= 48) { desc = "Foggy"; icon = "🌫️"; }
                else if (code >= 51 && code <= 67) { desc = "Rainy"; icon = "🌧️"; }
                else if (code >= 80 && code <= 99) { desc = "Stormy"; icon = "⛈️"; }

                document.getElementById('w-desc').innerText = desc;
                document.getElementById('w-icon').innerText = icon;
            })
            .catch(err => {
                console.error("Weather connect error");
                document.getElementById('w-desc').innerText = "Offline";
            });

    </script>
</body>

</html>