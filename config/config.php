<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ccdi_spms');

// Base URL
define('BASE_URL', 'http://localhost/ccdi-spms/');

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);
define('MAX_FILE_SIZE', 5242880); // 5MB

// Pagination
define('ITEMS_PER_PAGE', 10);

// Academic Settings
define('CURRENT_SEMESTER', 2);
define('CURRENT_ACADEMIC_YEAR', '2024-2025');
