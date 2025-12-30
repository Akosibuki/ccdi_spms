<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'teachers';
$page_title = 'Teachers';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Build search query
$where_clause = "WHERE e.status = TRUE";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (e.first LIKE ? OR e.last LIKE ? OR e.email LIKE ? OR e.idnumber LIKE ?)";
    $search_param = "%{$search}%";
    $params = [$search_param, $search_param, $search_param, $search_param];
    $types = 'ssss';
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM Employee e LEFT JOIN Teachers t ON e.id = t.employee_id LEFT JOIN EmployeeDepartments d ON t.department_id = d.id {$where_clause}";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_teachers = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_teachers / $items_per_page);

// Get paginated results
$query = "SELECT e.*, d.name as department 
          FROM Employee e 
          LEFT JOIN Teachers t ON e.id = t.employee_id 
          LEFT JOIN EmployeeDepartments d ON t.department_id = d.id 
          {$where_clause} 
          ORDER BY e.last, e.first 
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $all_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->bind_param($types . 'ii', ...$all_params);
} else {
    $stmt->bind_param('ii', $items_per_page, $offset);
}

$stmt->execute();
$teachers = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Import shared layout CSS -->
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
        .search-section {
            margin-bottom: 2rem;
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
        .table thead {
            background: #f8f9fa;
        }
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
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
    </style>
</head>
<body>
    <!-- Include navbar and sidebar components -->
    <?php
    $user_name = $_SESSION['name'];
    $logout_url = '../api/logout.php';
    include '../components/navbar.php';
    include '../components/sidebar-registrar.php';
    ?>

    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 class="h3 mb-1"><i class="bi bi-person-chalkboard"></i> Teachers</h1>
                    <p class="text-muted">Manage and view all teacher records</p>
                </div>
                <a href="add-teacher.php" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> Add New Teacher
                </a>
            </div>

            <!-- Added stats card showing total teachers -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <div class="stats-number"><?php echo $total_teachers; ?></div>
                            <div class="stats-label">Total Teachers</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Added search section -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="search-section">
                        <form method="GET" class="d-flex gap-2 flex-wrap">
                            <div class="search-input-wrapper flex-grow-1" style="min-width: 250px;">
                                <i class="bi bi-search"></i>
                                <input type="text" name="search" class="form-control" placeholder="Search by name, email, ID number..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Search
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="teachers.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Clear
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Teachers Table -->
            <div class="card table-container">
                <div class="card-body">
                    <?php if ($teachers->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Contact</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($teacher = $teachers->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($teacher['idnumber']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['last'] . ', ' . $teacher['first']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['position']); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['department'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($teacher['contact_number'] ?? 'N/A'); ?></td>
                                            <td>
                                                <a href="view-teacher.php?id=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Added pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="d-flex justify-content-center">
                                <ul class="pagination">
                                    <!-- Previous button -->
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            <i class="bi bi-chevron-double-left"></i>
                                        </a>
                                    </li>
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1 ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>

                                    <!-- Page numbers -->
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);

                                    if ($start_page > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1' . (!empty($search) ? '&search=' . urlencode($search) : '') . '">1</a></li>';
                                        if ($start_page > 2) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                    }

                                    for ($i = $start_page; $i <= $end_page; $i++) {
                                        if ($i == $page) {
                                            echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                                        } else {
                                            echo '<li class="page-item"><a class="page-link" href="?page=' . $i . (!empty($search) ? '&search=' . urlencode($search) : '') . '">' . $i . '</a></li>';
                                        }
                                    }

                                    if ($end_page < $total_pages) {
                                        if ($end_page < $total_pages - 1) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . (!empty($search) ? '&search=' . urlencode($search) : '') . '">' . $total_pages . '</a></li>';
                                    }
                                    ?>

                                    <!-- Next button -->
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1 ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $total_pages ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                            <i class="bi bi-chevron-double-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Added empty state message -->
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No teachers found</h5>
                            <p class="text-muted">
                                <?php echo !empty($search) ? 'No teachers match your search criteria.' : 'No teachers available in the system.'; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
</body>
</html>
