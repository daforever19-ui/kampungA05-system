<?php
// =========================
// Villagers Navbar
// =========================
// NOTE: No blank lines or spaces before <?php!
// This ensures no "headers already sent" errors occur.
?>

<style>
/* ===== NAVBAR BASE ===== */
.navbar {
    display: flex;
    align-items: center;
    gap: 15px;
    background-color: #0B1E3B; /* deep sapphire */
    padding: 12px 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    flex-wrap: wrap;
    border-bottom: 4px solid #cd7f32; /* bronze accent */
}

.navbar-brand {
    font-weight: bold;
    margin-right: 20px;
    color: #F3E5AB; /* champagne text */
    font-size: 20px;
    text-shadow: 1px 1px 4px rgba(0,0,0,0.4);
}

/* ===== BUTTONS ===== */
.navbar form input[type="submit"],
.dropdown button {
    padding: 6px 14px;
    background: linear-gradient(135deg, #cd7f32, #f3e5ab);
    color: #0B1E3B;
    font-weight: bold;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(205,127,50,0.5);
}

.navbar form input[type="submit"]:hover,
.dropdown button:hover {
    background: linear-gradient(135deg, #f3e5ab, #cd7f32);
    box-shadow: 0 6px 18px rgba(205,127,50,0.6);
    transform: translateY(-2px) scale(1.05);
}

.active-page {
    border: 2px solid #F3E5AB;
    box-shadow: 0 0 10px rgba(243,229,171,0.6);
}

/* ===== DROPDOWN ===== */
.dropdown {
    position: relative;
}

.dropdown-content {
    display: none;
    position: absolute;
    background-color: #F3E5AB;
    border: 1px solid #cd7f32;
    min-width: 180px;
    z-index: 1000;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.dropdown-content a {
    display: block;
    padding: 10px 12px;
    text-decoration: none;
    color: #0B1E3B;
    font-weight: bold;
    transition: 0.2s;
}

.dropdown-content a:hover {
    background-color: #cd7f32;
    color: #F3E5AB;
}

.dropdown:hover .dropdown-content {
    display: block;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .navbar {
        flex-direction: column;
        align-items: flex-start;
    }
    .navbar form, .dropdown {
        width: 100%;
    }
    .navbar form input[type="submit"], .dropdown button {
        width: 100%;
        text-align: left;
    }
    .dropdown-content {
        position: relative;
        width: 100%;
        border-radius: 0;
        box-shadow: none;
    }
}

@media (max-width: 480px) {
    .navbar-brand {
        font-size: 18px;
    }
    .navbar form input[type="submit"], .dropdown button {
        font-size: 13px;
        padding: 8px 12px;
    }
    .dropdown-content a {
        padding: 8px 10px;
    }
}
</style>

<div class="navbar">
    <div class="navbar-brand">🏘️ Kampung Penia</div>

    <!-- Dashboard Button -->
    <form action="04.03-villagers_dashboard.php" method="POST">
        <input type="submit" value="Dashboard" name="villagersDashboard">
    </form>

    <!-- Agenda Dropdown -->
    <div class="dropdown">
        <button>Agenda</button>
        <div class="dropdown-content">
            <a href="04.04-villagers_complaint.php">Submit Issues</a>
            <a href="04.05-villagers_view_complaint.php">View Issues Status</a>
        </div>
    </div>

    <!-- Activities Dropdown -->
    <div class="dropdown">
        <button>Activities</button>
        <div class="dropdown-content">
            <a href="04.06-villagers_activities.php">View Activities</a>
            <a href="04.07-villagers_registered_activities.php">Registered Activities</a>
        </div>
    </div>

    <!-- Profile & Logout -->
    <form action="04.08-villagers_update_profile.php" method="POST">
        <input type="submit" value="Profile Setting" name="profileSetting">
    </form>
    <form action="01-login.php" method="POST">
        <input type="submit" value="Logout" name="logOut">
    </form>
</div>