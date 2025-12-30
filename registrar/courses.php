<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$current_page = 'courses';
$page_title = 'Programs/Courses';

$programs = $conn->query("SELECT p.*, pt.programType FROM Programs p LEFT JOIN ProgramTypes pt ON p.program_type = pt.id WHERE p.status = TRUE ORDER BY p.code ASC");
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
        .student-list { max-height: 400px; overflow-y: auto; }
        .student-item { padding: 8px; border-bottom: 1px solid #e0e0e0; }
        .student-item:hover { background-color: #f5f5f5; }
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
            <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 class="h3 mb-1"><i class="bi bi-graduation-cap"></i> Programs/Courses</h1>
                    <p class="text-muted">View all available programs</p>
                </div>
                <a href="add-course.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add New Program
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Program</th>
                                    <th>Program Type</th>
                                    <!-- Removed Block column -->
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($programs->num_rows > 0): ?>
                                    <?php while ($program = $programs->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($program['code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($program['title']); ?></td>
                                            <td><?php echo htmlspecialchars($program['programType'] ?? 'N/A'); ?></td>
                                            <!-- Removed Block cell -->
                                            <td><?php echo htmlspecialchars(substr($program['description'] ?? '', 0, 50) . (strlen($program['description'] ?? '') > 50 ? '...' : '')); ?></td>
                                            <!-- Removed Manage Students button -->
                                            <td>
                                                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editProgramModal" onclick="loadProgramForEdit('<?php echo htmlspecialchars($program['code']); ?>', '<?php echo htmlspecialchars($program['title']); ?>', '<?php echo htmlspecialchars($program['description'] ?? ''); ?>', '<?php echo htmlspecialchars($program['id'] ?? ''); ?>')">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox"></i> No programs found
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

    <!-- Edit Modal to edit and remove programs -->
    <div class="modal fade" id="editProgramModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil"></i> Edit Program
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editProgramForm">
                        <input type="hidden" id="editProgramId" name="program_id">
                        <input type="hidden" id="editProgramCode" name="program_code">

                        <div class="mb-3">
                            <label class="form-label">Program Code</label>
                            <input type="text" class="form-control" id="editCode" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Program Name *</label>
                            <input type="text" class="form-control" id="editTitle" name="title" required>
                        </div>

                        <!-- Removed Block field from edit form -->

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="editDescription" name="description" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="deleteProgram()">
                        <i class="bi bi-trash"></i> Delete Program
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="updateProgram()">
                        <i class="bi bi-check"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>
    
    <script>
        let currentProgramCode = '';

        function loadProgramForEdit(code, title, description, id) {
            document.getElementById('editProgramId').value = id;
            document.getElementById('editProgramCode').value = code;
            document.getElementById('editCode').value = code;
            document.getElementById('editTitle').value = title;
            document.getElementById('editDescription').value = description;
        }

        function updateProgram() {
            const formData = {
                program_code: document.getElementById('editProgramCode').value,
                title: document.getElementById('editTitle').value,
                description: document.getElementById('editDescription').value
            };

            fetch('../api/update_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Program updated successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('editProgramModal')).hide();
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to update program'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating program');
            });
        }

        function deleteProgram() {
            if (!confirm('Are you sure you want to delete this program? This action cannot be undone.')) return;

            fetch('../api/delete_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    program_code: document.getElementById('editProgramCode').value
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Program deleted successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('editProgramModal')).hide();
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to delete program'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting program');
            });
        }
    </script>
</body>
</html>
