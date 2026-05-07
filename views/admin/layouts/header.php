<?php
// Ensure bootstrap and database are loaded
require_once __DIR__ . '/../../../bootstrap.php';
require_once __DIR__ . '/../../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
use App\Core\Shield;

// Global Security Logic (Wordfence Style)
Shield::checkIP();
Shield::logTraffic();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Botica Modern Pharmacy</title>
    
    <!-- Admin MNC Architecture CSS (With dynamic cache busting) -->
    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/admin-forms.css?v=<?php echo time(); ?>">
    
    <!-- Google Fonts: Inter & Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="admin-layout-wrapper">

    <!-- Include Sidebar components -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="admin-main-content">
        
        <!-- Top Navbar -->
        <header class="admin-header">
            <div class="header-left">
                <button class="mobile-nav-toggle" id="mobile-nav-toggle">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="header-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Search orders, products, customers...">
                </div>
            </div>

            <div class="header-right">
                <button class="header-icon-btn">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
                
                <div class="admin-profile">
                    <div class="profile-info">
                        <span class="profile-name">Super Admin</span>
                        <span class="profile-role">Manager</span>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=Super+Admin&background=0f172a&color=fff" alt="Admin" class="profile-img">
                </div>
            </div>
        </header>

        <!-- Page Body starts here (included in individual files) -->
        <main class="admin-page-body">
