<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admissions';
$page_title = 'Admissions';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_year = isset($_GET['year']) ? trim($_GET['year']) : '';
$filter_semester = isset($_GET['semester']) ? trim($_GET['semester']) : '';
$filter_blocking = isset($_GET['blocking']) ? trim($_GET['blocking']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Build search and filter query
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

// Search by student name or ID
if (!empty($search)) {
    $where_clause .= " AND (s.first LIKE ? OR s.last LIKE ? OR s.idnumber LIKE ? OR s.email LIKE ?)";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

// Filter by year
if (!empty($filter_year)) {
    $where_clause .= " AND a.year = ?";
    $params[] = intval($filter_year);
    $types .= 'i';
}

// Filter by semester
if (!empty($filter_semester)) {
    $where_clause .= " AND a.semester = ?";
    $params[] = $filter_semester;
    $types .= 's';
}

// Filter by blocking
if (!empty($filter_blocking)) {
    $where_clause .= " AND a.blocking = ?";
    $params[] = $filter_blocking;
    $types .= 's';
}

// Count total admissions
$count_query = "SELECT COUNT(*) as total FROM Admissions a 
                JOIN Students s ON a.student_id = s.id 
                JOIN Programs p ON a.program = p.code {$where_clause}";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_admissions = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_admissions / $items_per_page);

// Get paginated admissions results
$query = "SELECT a.id, a.semester, a.academic_year, a.year, a.blocking, 
                 s.id as student_id, s.first, s.last, s.idnumber, 
                 p.code as program_code, p.title as program_title
          FROM Admissions a 
          JOIN Students s ON a.student_id = s.id 
          JOIN Programs p ON a.program = p.code 
          {$where_clause}
          ORDER BY s.last, s.first 
          LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $all_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->bind_param($types . 'ii', ...$all_params);
} else {
    $stmt->bind_param('ii', $items_per_page, $offset);
}

$stmt->execute();
$admissions = $stmt->get_result();

// Get unique years for filter
$years_result = $conn->query("SELECT DISTINCT year FROM Admissions ORDER BY year DESC");

// Get semesters for filter
$semesters = ['1st', '2nd'];

// Get blocking options
$blockings = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../components/layout.css">
    <style>
        .stats-card {
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }
        .stats-card .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 10px 0;
        }
        .stats-card .stats-label {
            font-size: 0.95rem;
            opacity: 0.9;
        }
        .filter-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .search-input-wrapper {
            position: relative;
        }
        .search-input-wrapper .bi-search {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        .search-input-wrapper input {
            padding-left: 40px;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            transition: border-color 0.3s ease;
        }
        .search-input-wrapper input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
        }
        .table-container {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .pagination {
            margin-top: 2rem;
        }
        .page-link {
            border-radius: 6px;
            margin: 0 2px;
            border: none;
            color: #667eea;
        }
        .page-link:hover {
            background-color: #f0f0f0;
            color: #764ba2;
        }
        .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        .empty-state i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        .blocking-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .blocking-badge.A { background-color: #ff6b6b; color: white; }
        .blocking-badge.B { background-color: #ee5a6f; color: white; }
        .blocking-badge.C { background-color: #c92a2a; color: white; }
        .blocking-badge.D { background-color: #ffa94d; color: white; }
        .blocking-badge.E { background-color: #ffd43b; color: black; }
        .blocking-badge.F { background-color: #a9e34b; color: black; }
        .blocking-badge.G { background-color: #69db7c; color: black; }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .btn-action {
            padding: 0.375rem 0.75rem;
            font-size: 0.85rem;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-edit {
            background-color: #667eea;
            color: white;
        }
        .btn-edit:hover {
            background-color: #5568d3;
            color: white;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        .btn-delete:hover {
            background-color: #c82333;
            color: white;
        }
    </style>
</head>
<body>
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-registrar.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1"><i class="bi bi-clipboard-check"></i> Admissions</h1>
                    <p class="text-muted">Manage student admissions records</p>
                </div>
                <!-- Added Create Admission button -->
                <a href="create-admission.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Admission
                </a>
            </div>

            <!-- Total Admissions Card -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <div class="stats-number"><?php echo $total_admissions; ?></div>
                            <div class="stats-label">Total Admissions</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="filter-section">
                        <div class="row gap-3">
                            <!-- Search Input -->
                            <div class="col-12">
                                <div class="search-input-wrapper">
                                    <i class="bi bi-search"></i>
                                    <input type="text" name="search" class="form-control" placeholder="Search by student name, ID, or email..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>

                            <!-- Filters -->
                            <div class="col-md-3 col-sm-6">
                                <select name="year" class="form-select">
                                    <option value="">All Years</option>
                                    <?php while ($year_row = $years_result->fetch_assoc()): ?>
                                        <option value="<?php echo $year_row['year']; ?>" <?php echo $filter_year == $year_row['year'] ? 'selected' : ''; ?>>
                                            Year <?php echo $year_row['year']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <select name="semester" class="form-select">
                                    <option value="">All Semesters</option>
                                    <?php foreach ($semesters as $sem): ?>
                                        <option value="<?php echo $sem; ?>" <?php echo $filter_semester == $sem ? 'selected' : ''; ?>>
                                            <?php echo $sem; ?> Semester
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <select name="blocking" class="form-select">
                                    <option value="">All Blockings</option>
                                    <?php foreach ($blockings as $block): ?>
                                        <option value="<?php echo $block; ?>" <?php echo $filter_blocking == $block ? 'selected' : ''; ?>>
                                            Block <?php echo $block; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-6 d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1">
                                    <i class="bi bi-search"></i> Search
                                </button>
                                <?php if (!empty($search) || !empty($filter_year) || !empty($filter_semester) || !empty($filter_blocking)): ?>
                                    <a href="admissions.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Admissions Table -->
            <div class="card table-container">
                <div class="card-body">
                    <?php if ($admissions->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Student Name</th>
                                        <th>Program Code</th>
                                        <th>Year</th>
                                        <th>Semester</th>
                                        <th>Blocking</th>
                                        <!-- Added Actions column -->
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($admission = $admissions->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($admission['id']); ?></td>
                                            <td><?php echo htmlspecialchars($admission['last'] . ', ' . $admission['first']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($admission['program_code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($admission['year']); ?></td>
                                            <td><?php echo htmlspecialchars($admission['semester']); ?></td>
                                            <td>
                                                <?php if ($admission['blocking']): ?>
                                                    <span class="blocking-badge <?php echo htmlspecialchars($admission['blocking']); ?>">
                                                        Block <?php echo htmlspecialchars($admission['blocking']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Added action buttons for edit -->
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit-admission.php?id=<?php echo $admission['id']; ?>" class="btn-action btn-edit">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <a href="delete-admission.php?id=<?php echo $admission['id']; ?>" class="btn-action btn-delete">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="d-flex justify-content-center">
                                <ul class="pagination">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_year) ? '&year=' . urlencode($filter_year) : ''; ?><?php echo !empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : ''; ?><?php echo !empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : ''; ?>">
                                            <i class="bi bi-chevron-double-left"></i>
                                        </a>
                                    </li>
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1 ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_year) ? '&year=' . urlencode($filter_year) : ''; ?><?php echo !empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : ''; ?><?php echo !empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : ''; ?>">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>

                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);

                                    if ($start_page > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1' . (!empty($search) ? '&search=' . urlencode($search) : '') . (!empty($filter_year) ? '&year=' . urlencode($filter_year) : '') . (!empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : '') . (!empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : '') . '">1</a></li>';
                                        if ($start_page > 2) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                    }

                                    for ($i = $start_page; $i <= $end_page; $i++) {
                                        if ($i == $page) {
                                            echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                                        } else {
                                            echo '<li class="page-item"><a class="page-link" href="?page=' . $i . (!empty($search) ? '&search=' . urlencode($search) : '') . (!empty($filter_year) ? '&year=' . urlencode($filter_year) : '') . (!empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : '') . (!empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : '') . '">' . $i . '</a></li>';
                                        }
                                    }

                                    if ($end_page < $total_pages) {
                                        if ($end_page < $total_pages - 1) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . (!empty($search) ? '&search=' . urlencode($search) : '') . (!empty($filter_year) ? '&year=' . urlencode($filter_year) : '') . (!empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : '') . (!empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : '') . '">' . $total_pages . '</a></li>';
                                    }
                                    ?>

                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1 ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_year) ? '&year=' . urlencode($filter_year) : ''; ?><?php echo !empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : ''; ?><?php echo !empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : ''; ?>">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $total_pages ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_year) ? '&year=' . urlencode($filter_year) : ''; ?><?php echo !empty($filter_semester) ? '&semester=' . urlencode($filter_semester) : ''; ?><?php echo !empty($filter_blocking) ? '&blocking=' . urlencode($filter_blocking) : ''; ?>">
                                            <i class="bi bi-chevron-double-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No admissions found</h5>
                            <p class="text-muted">
                                <?php echo !empty($search) || !empty($filter_year) || !empty($filter_semester) || !empty($filter_blocking) ? 'No admissions match your search criteria.' : 'No admissions available in the system.'; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
</body>
</html>
