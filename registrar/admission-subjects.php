<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'admission-subjects';
$page_title = 'Admission Subjects';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_admission_id = isset($_GET['admission_id']) ? intval($_GET['admission_id']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Pagination setup
$items_per_page = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $items_per_page;

// Build query with filters
$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(a.id LIKE ? OR s.last LIKE ? OR s.first LIKE ? OR c.code LIKE ? OR c.title LIKE ?)";
    $search_term = '%' . $search . '%';
    array_push($params, $search_term, $search_term, $search_term, $search_term, $search_term);
    $types .= 'sssss';
}

if (!empty($filter_admission_id)) {
    $where_conditions[] = "a.id = ?";
    $params[] = $filter_admission_id;
    $types .= 'i';
}

if (!empty($filter_status)) {
    $where_conditions[] = "ads.approval_status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM AdmissionSubjects ads
                JOIN Admissions a ON ads.admissions_id = a.id
                JOIN Students s ON a.student_id = s.id
                JOIN Courses c ON ads.course_id = c.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $items_per_page);

// Get admission subjects with pagination
$query = "SELECT 
            ads.id,
            ads.admissions_id,
            ads.course_id,
            ads.day,
            ads.time_from,
            ads.time_to,
            ads.room_id,
            ads.block,
            ads.teacher_id,
            ads.midterm_grade,
            ads.final_grade,
            ads.sem_grade,
            ads.marks,
            ads.submission_status,
            ads.approval_status,
            ads.submitted_date,
            ads.approved_date,
            a.id as admission_id,
            s.last,
            s.first,
            c.code as course_code,
            c.title as course_title,
            r.name as room_name,
            CONCAT(e.last, ', ', e.first) as teacher_name
         FROM AdmissionSubjects ads
         JOIN Admissions a ON ads.admissions_id = a.id
         JOIN Students s ON a.student_id = s.id
         JOIN Courses c ON ads.course_id = c.id
         LEFT JOIN Rooms r ON ads.room_id = r.id
         LEFT JOIN Teachers t ON ads.teacher_id = t.id
         LEFT JOIN Employee e ON t.employee_id = e.id
         $where_clause
         ORDER BY a.id DESC, c.code ASC
         LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $params[] = $items_per_page;
    $params[] = $offset;
    $types .= 'ii';
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param('ii', $items_per_page, $offset);
}
$stmt->execute();
$admission_subjects = $stmt->get_result();

// Get approval statuses for filter
$approval_statuses = ['pending', 'approved', 'rejected'];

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
        .table {
            font-size: 0.9rem;
        }
        .table thead th {
            background-color: #f8f9fa;
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
            padding: 0.875rem;
        }
        .table tbody td {
            padding: 0.875rem;
            vertical-align: middle;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.8rem;
        }
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        .status-approved {
            background-color: #28a745;
            color: white;
        }
        .status-rejected {
            background-color: #dc3545;
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
                    <h1 class="h3 mb-1"><i class="bi bi-book"></i> Admission Subjects</h1>
                    <p class="text-muted">Manage subjects assigned to admissions</p>
                </div>
                <a href="create-admission-subject.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Assign Subject
                </a>
            </div>

            <!-- Total Admission Subjects Card -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <div class="stats-number"><?php echo $total_records; ?></div>
                            <div class="stats-label">Total Subjects</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="filter-section">
                        <div class="row gap-3">
                            <div class="col-12">
                                <div class="search-input-wrapper">
                                    <i class="bi bi-search"></i>
                                    <input type="text" name="search" class="form-control" placeholder="Search by admission ID, student name, or course code..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>

                            <div class="col-md-4 col-sm-6">
                                <select name="status" class="form-select">
                                    <option value="">All Approval Status</option>
                                    <?php foreach ($approval_statuses as $status): ?>
                                        <option value="<?php echo $status; ?>" <?php echo $filter_status === $status ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($status); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6 d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-grow-1">
                                    <i class="bi bi-search"></i> Search
                                </button>
                                <?php if (!empty($search) || !empty($filter_status)): ?>
                                    <a href="admission-subjects.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Admission Subjects Table -->
            <div class="card table-container">
                <div class="card-body">
                    <?php if ($admission_subjects->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Admission ID</th>
                                        <th>Student Name</th>
                                        <th>Course</th>
                                        <th>Day/Time</th>
                                        <th>Room</th>
                                        <th>Teacher</th>
                                        <th>Grades</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($subject = $admission_subjects->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($subject['id']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($subject['admissions_id']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($subject['last'] . ', ' . $subject['first']); ?></td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($subject['course_code']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($subject['course_title']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo htmlspecialchars($subject['day'] ?? 'N/A'); ?><br>
                                                    <?php echo htmlspecialchars($subject['time_from'] ?? ''); ?> - <?php echo htmlspecialchars($subject['time_to'] ?? ''); ?>
                                                </small>
                                            </td>
                                            <td><?php echo htmlspecialchars($subject['room_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($subject['teacher_name'] ?? 'N/A'); ?></td>
                                            <td>
                                                <small>
                                                    MT: <?php echo $subject['midterm_grade'] ? number_format($subject['midterm_grade'], 2) : 'N/A'; ?><br>
                                                    FN: <?php echo $subject['final_grade'] ? number_format($subject['final_grade'], 2) : 'N/A'; ?><br>
                                                    SG: <?php echo $subject['sem_grade'] ? number_format($subject['sem_grade'], 2) : 'N/A'; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo htmlspecialchars($subject['approval_status']); ?>">
                                                    <?php echo ucfirst(htmlspecialchars($subject['approval_status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit-admission-subject.php?id=<?php echo $subject['id']; ?>" class="btn-action btn-edit">
                                                        <i class="bi bi-pencil"></i> Edit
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
                                        <a class="page-link" href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?>">First</a>
                                    </li>
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?>">Last</a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p class="mb-0">No admission subjects found</p>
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
