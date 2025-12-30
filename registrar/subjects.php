<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'subjects';
$page_title = 'Subjects';

$subjects = $conn->query("SELECT * FROM Courses WHERE status = TRUE ORDER BY code ASC");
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
                    <h1 class="h3 mb-1"><i class="bi bi-book"></i> Subjects/Courses</h1>
                    <p class="text-muted">View all available subjects</p>
                </div>
                <a href="add-subject.php" class="btn btn-primary">
                    <i class="bi bi-book-plus"></i> Add New Subject
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Title</th>
                                    <th>Units</th>
                                    <th>Lecture Units</th>
                                    <th>Lab Units</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($subjects->num_rows > 0): ?>
                                    <?php while ($subject = $subjects->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($subject['code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($subject['title']); ?></td>
                                            <td><?php echo htmlspecialchars($subject['units']); ?></td>
                                            <td><?php echo htmlspecialchars($subject['lec_units']); ?></td>
                                            <td><?php echo htmlspecialchars($subject['lab_units']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($subject['description'] ?? '', 0, 50) . (strlen($subject['description'] ?? '') > 50 ? '...' : '')); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox"></i> No subjects found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Include shared layout JS -->
    <script src="../components/layout.js"></script>
</body>
</html>
