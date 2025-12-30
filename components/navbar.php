<?php
/**
 * Navbar Component - Reusable navbar for all pages
 * Usage: 
 * - Registrar: include 'components/navbar.php';
 * - Faculty: include 'components/navbar.php';
 * 
 * Variables needed in parent page:
 * - $page_title (string): Title shown in navbar
 * - $user_name (string): Display name of logged-in user
 * - $logout_url (string): URL for logout
 */
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <button class="btn-toggle-sidebar" id="sidebarToggle" type="button">
            <i class="bi bi-list"></i>
        </button>
        <a class="navbar-brand ms-2" href="#">
            <i class="bi bi-mortarboard"></i> CCDI SPMS
        </a>
        <span class="navbar-text ms-3 d-none d-md-inline">
            <span class="text-white-50"><?php echo htmlspecialchars($page_title ?? ''); ?></span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-white d-none d-md-inline">
                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($user_name ?? 'User'); ?>
            </span>
            <a href="<?php echo htmlspecialchars($logout_url ?? '#'); ?>" class="btn btn-sm btn-outline-light">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</nav>
