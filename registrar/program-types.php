<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'program-types';
$page_title = 'Program Types';

// Fetch Program Types
$types_query = $conn->query("SELECT * FROM ProgramTypes ORDER BY id DESC");
$program_types = $types_query->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $page_title; ?> - CCDI SPMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link rel="stylesheet" href="../components/layout.css">

<style>
:root {
    --primary-blue: #1e40af;
    --primary-blue-light: #3b82f6;
    --primary-blue-dark: #1e3a8a;
    --success-green: #10b981;
    --warning-amber: #f59e0b;
}

body {
    background-color: #f8f9fa;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
}

/* Header Title */
.page-header h1 {
    font-size: 1.6rem;
    font-weight: 700;
}

/* Card UI */
.card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    transition: 0.3s;
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.15);
}

.table thead {
    background: #f1f5f9;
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

    <!-- Added success/error message display -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <!-- Header -->
    <div class="page-header mb-4">
        <h1 class="h3"><i class="bi bi-list-check"></i> Program Types</h1>
        <p class="text-muted">Manage available program types for academic programs.</p>
    </div>

    <!-- Add New Button -->
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Add Program Type
        </button>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-grid"></i> List of Program Types</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Program Type</th>
                            <th>Status</th>
                            <th>Created Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($program_types as $i => $pt): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($pt['programType']) ?></td>

                            <td>
                                <?php if ($pt['status']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td><?= date("M d, Y", strtotime($pt['created_date'])) ?></td>

                            <td>
                                <button 
                                    class="btn btn-sm btn-warning editBtn"
                                    data-id="<?= $pt['id']; ?>"
                                    data-name="<?= htmlspecialchars($pt['programType']); ?>"
                                    data-status="<?= $pt['status']; ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal"
                                >
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>
</div>
</main>

<!-- ADD MODAL -->
<div class="modal fade" id="addModal" tabindex="-1">
<div class="modal-dialog">
    <!-- Updated form action path and added status field -->
    <form action="../registrar_actions/program-type-add.php" method="POST" class="modal-content">

        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Add Program Type</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <label class="form-label">Program Type</label>
            <input type="text" name="programType" class="form-control" required>

            <!-- Added status field for consistency -->
            <label class="form-label mt-3">Status</label>
            <select name="status" class="form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>

        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-primary">Save</button>
        </div>

    </form>
</div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editModal" tabindex="-1">
<div class="modal-dialog">
    <form action="../registrar_actions/program-type-add.php" method="POST" class="modal-content">
        <!-- Added hidden id and status fields for update -->
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="status" id="edit_status">

        <div class="modal-header bg-warning">
            <h5 class="modal-title">Edit Program Type</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <label class="form-label">Program Type</label>
            <input type="text" name="programType" id="edit_name" class="form-control" required>

            <!-- Made status field visible in edit modal -->
            <label class="form-label mt-3">Status</label>
            <select id="edit_status_select" class="form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>

        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-warning">Update</button>
        </div>

    </form>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../components/layout.js"></script>

<script>
document.querySelectorAll(".editBtn").forEach(btn => {
    btn.addEventListener("click", () => {
        document.getElementById("edit_id").value = btn.dataset.id;
        document.getElementById("edit_name").value = btn.dataset.name;
        document.getElementById("edit_status_select").value = btn.dataset.status;
        document.getElementById("edit_status").value = btn.dataset.status;
    });
});
</script>

</body>
</html>
