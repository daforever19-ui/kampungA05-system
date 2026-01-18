<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- ===== LUXURY FONTS ===== -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap"
    rel="stylesheet">

<!-- ===== Top Navbar ===== -->
<div class="navbar">
    <div class="navbar-brand">
        <span style="font-size:1.5rem;">✨</span> Kampung Penia Staff
    </div>

    <!-- Dashboard -->
    <form action="03.03-committee_dashboard.php" method="POST">
        <input type="submit" value="Dashboard">
    </form>

    <!-- Agenda -->
    <div class="dropdown">
        <button>Agenda ▾</button>
        <div class="dropdown-content">
            <a href="03.05-committee_approve_complaints.php">Issues</a>
            <a href="03.09-committee_add_activities.php">Activities</a>
            <a href="03.10-committee_post_notifications.php">Notification</a>
        </div>
    </div>

    <!-- Manage -->
    <div class="dropdown">
        <button>Manage ▾</button>
        <div class="dropdown-content">
            <a href="03.07-committee_manage_complaint.php">Issues</a>
            <a href="03.08-committee_manage_activities.php">Activities</a>
            <a href="03.12-committee_manage_notifications.php">Notification</a>
            <a href="03.16-committee_approve_withdraw.php">Withdraw Approve</a>
            <a href="03.21-committee_withdraw_participant.php">Withdraw Participant</a>
        </div>
    </div>

    <!-- Report -->
    <div class="dropdown">
        <button>Report ▾</button>
        <div class="dropdown-content">
            <a href="03.13-committee_report_complaint.php">Issue Report</a>
            <a href="03.14-committee_report_activities.php">Activity Report</a>
            <a href="03.15-committee_report_participants.php">Participants Report</a>
            <a href="03.17-committee_view_feedback.php">Feedback Report</a>
            <a href="03.22-committee_report_financial.php">Financial Report</a>
            <a href="03.18-committee_generate_report.php">Final Report</a>
            <div style="border-top:1px solid #eee; margin:5px 0;"></div>
            <a href="03.19-committee_financial.php" style="color:#c5a059; font-weight:bold;">Financial Tracker</a>
        </div>
    </div>

    <!-- Villagers -->
    <form action="03.20-committee_view_villagers.php" method="POST">
        <input type="submit" value="Villagers List">
    </form>

    <!-- Logout -->
    <form action="01-login.php" method="POST">
        <input type="submit" value="Log Out" class="logout-btn">
    </form>
</div>

<!-- ===== Side Navbar ===== -->
<div class="side-navbar" id="sideNavbar">
    <div class="hamburger" onclick="toggleSideNavbar()">☰</div>
    <div class="side-navbar-links">
        <div
            style="color:#c5a059; font-size:0.8rem; text-align:center; margin-bottom:10px; text-transform:uppercase; letter-spacing:1px;">
            Account</div>
        <a href="03.01-update_committee_password.php">Update Password</a>
        <a href="03.04-update_committee_details.php">Update Details</a>
    </div>
</div>

<!-- ===== Styles ===== -->
<style>
    /* PALETTE: Deep Emerald & Gold */
    :root {
        --nav-bg: #0f3d32;
        /* Deep Emerald */
        --nav-text: #fcfbf8;
        /* Ivory */
        --gold-accent: #c5a059;
        /* Gold */
        --gold-hover: #d4b06a;
        /* Lighter Gold */
        --btn-text: #0f3d32;
        /* Dark Text for buttons */
    }

    /* Base Navbar */
    .navbar {
        display: flex;
        align-items: center;
        gap: 15px;
        background-color: var(--nav-bg);
        padding: 15px 30px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        font-family: 'Lato', sans-serif;
        position: relative;
        z-index: 1000;
        flex-wrap: wrap;
    }

    .navbar-brand {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 1.4rem;
        margin-right: auto;
        /* Push links to right */
        color: var(--gold-accent);
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Unified Button Styles */
    .navbar form {
        margin: 0;
    }

    .navbar form input,
    .dropdown button {
        background-color: transparent;
        color: var(--gold-accent);
        border: 1px solid var(--gold-accent);
        border-radius: 30px;
        /* Pill shape for luxury */
        padding: 8px 20px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        font-family: 'Lato', sans-serif;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Hover States: Fill with Gold */
    .navbar form input:hover,
    .dropdown button:hover {
        background-color: var(--gold-accent);
        color: var(--nav-bg);
        box-shadow: 0 0 15px rgba(197, 160, 89, 0.4);
    }

    /* Logout Special Style */
    .navbar input.logout-btn {
        border-color: #e74c3c;
        color: #e74c3c;
    }

    .navbar input.logout-btn:hover {
        background-color: #e74c3c;
        color: white;
        box-shadow: 0 0 15px rgba(231, 76, 60, 0.4);
    }

    /* Dropdowns */
    .dropdown {
        position: relative;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        top: 100%;
        /* CLOSER to the button */
        left: 50%;
        transform: translateX(-50%);
        background: white;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        min-width: 220px;
        z-index: 1001;
        overflow: visible;
        /* Changed from hidden to allow pseudo-element */
        border-top: 3px solid var(--gold-accent);
        margin-top: 10px;
        /* Visual Gap */
        animation: fadeIn 0.2s ease;
    }

    /* INVISIBLE BRIDGE to keep menu open */
    .dropdown-content::before {
        content: '';
        position: absolute;
        top: -20px;
        /* Covers the gap */
        left: 0;
        width: 100%;
        height: 20px;
        background: transparent;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translate(-50%, 10px);
        }

        to {
            opacity: 1;
            transform: translate(-50%, 0);
        }
    }

    .dropdown-content a {
        display: block;
        padding: 12px 20px;
        text-decoration: none;
        color: #333;
        font-size: 0.95rem;
        transition: 0.2s;
        border-bottom: 1px solid #f5f5f5;
    }

    .dropdown-content a:hover {
        background: #fff9ed;
        /* Pale Gold Tint */
        color: var(--nav-bg);
        padding-left: 25px;
        /* Subtle slide */
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    /* Side Navbar (Account) */
    .side-navbar {
        position: fixed;
        top: 120px;
        left: 0;
        width: 50px;
        background: white;
        border-radius: 0 12px 12px 0;
        box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.1);
        transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 900;
        overflow: hidden;
        border-left: 5px solid var(--nav-bg);
    }

    .side-navbar .hamburger {
        font-size: 24px;
        padding: 15px 0;
        cursor: pointer;
        text-align: center;
        color: var(--nav-bg);
        transition: 0.2s;
    }

    .side-navbar:hover {
        width: 220px;
    }

    /* Expand on hover */
    .side-navbar.expanded {
        width: 220px;
    }

    .side-navbar-links {
        display: flex;
        flex-direction: column;
        padding: 0 15px 20px 15px;
        min-width: 180px;
        /* Prevent text wrap during expansion */
        opacity: 0;
        transition: opacity 0.2s 0.1s;
    }

    .side-navbar:hover .side-navbar-links,
    .side-navbar.expanded .side-navbar-links {
        opacity: 1;
    }

    .side-navbar-links a {
        margin: 5px 0;
        padding: 10px;
        background: var(--nav-bg);
        color: var(--gold-accent);
        text-align: center;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 700;
        font-size: 0.9rem;
        transition: 0.2s;
    }

    .side-navbar-links a:hover {
        background: var(--gold-accent);
        color: var(--nav-bg);
    }

    /* Mobile Tweaks */
    @media (max-width: 900px) {
        .navbar {
            justify-content: center;
            gap: 10px;
            padding: 15px;
        }

        .navbar-brand {
            width: 100%;
            text-align: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .side-navbar {
            top: auto;
            bottom: 20px;
            border-radius: 0 12px 12px 0;
        }
    }
</style>

<script>
    function toggleSideNavbar() {
        document.getElementById('sideNavbar').classList.toggle('expanded');
    }
</script>