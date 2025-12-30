<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireRegistrar();

$program_code = isset($_GET['program']) ? $_GET['program'] : null;

if (!$program_code) {
    header('Location: courses.php');
    exit;
}

$program = $conn->query("SELECT p.*, pt.programType FROM Programs p LEFT JOIN ProgramTypes pt ON p.program_type = pt.id WHERE p.code = '" . $conn->real_escape_string($program_code) . "' AND p.status = TRUE");

if ($program->num_rows === 0) {
    header('Location: courses.php');
    exit;
}

$program_data = $program->fetch_assoc();
$current_page = 'courses';
$page_title = 'Add Students to ' . htmlspecialchars($program_data['title']);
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
        :root {
            --primary-color: #4f46e5;
            --primary-light: #f0f4ff;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
            --hover-bg: #f9fafb;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #6366f1 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0;
        }

        .page-header h1 {
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-header .breadcrumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 0.5rem;
            padding: 0.5rem 1rem;
            display: inline-block;
            margin-top: 1rem;
        }

        .page-header .breadcrumb-item.active {
            color: white;
        }

        .page-header a {
            color: rgba(255, 255, 255, 0.8);
        }

        .tabs-modern {
            display: flex;
            gap: 1rem;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .tabs-modern .tab-btn {
            padding: 1rem;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-muted);
            position: relative;
            transition: color 0.2s;
        }

        .tabs-modern .tab-btn:hover {
            color: var(--primary-color);
        }

        .tabs-modern .tab-btn.active {
            color: var(--primary-color);
        }

        .tabs-modern .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-color);
        }

        .card-modern {
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: box-shadow 0.2s;
        }

        .card-modern:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .student-card {
            padding: 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            transition: all 0.2s;
        }

        .student-card:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }

        .student-card.enrolled {
            background-color: #ecfdf5;
            border-color: var(--success-color);
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.25rem;
        }

        .student-details {
            flex: 1;
        }

        .student-details h6 {
            margin-bottom: 0.25rem;
            font-weight: 600;
            color: #000;
        }

        .student-id {
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        .search-container {
            margin-bottom: 2rem;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .student-list {
            max-height: 600px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .student-list::-webkit-scrollbar {
            width: 6px;
        }

        .student-list::-webkit-scrollbar-track {
            background: var(--hover-bg);
            border-radius: 3px;
        }

        .student-list::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 3px;
        }

        .actions-container {
            display: flex;
            gap: 0.75rem;
        }

        .btn-modern {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.875rem;
        }

        .btn-primary-modern {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary-modern:hover {
            background-color: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .btn-danger-modern {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-danger-modern:hover {
            background-color: #dc2626;
        }

        .btn-success-modern {
            background-color: var(--success-color);
            color: white;
        }

        .btn-success-modern:hover {
            background-color: #059669;
        }

        .selection-bar {
            background: var(--primary-light);
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .selection-count {
            font-weight: 600;
            color: var(--primary-color);
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .badge-enrolled {
            background-color: var(--success-color);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            padding: 1.5rem;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-weight: 600;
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
        <!-- Page Header -->
        <div class="page-header">
            <div class="container-fluid">
                <div>
                    <h1 class="mb-2">
                        <i class="bi bi-people-fill"></i> Manage Students
                    </h1>
                    <p class="mb-0">Add or remove students from: <strong><?php echo htmlspecialchars($program_data['title']); ?> (<?php echo htmlspecialchars($program_data['code']); ?>)</strong></p>
                </div>
                <nav aria-label="breadcrumb" class="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="courses.php"><i class="bi bi-graduation-cap"></i> Programs</a></li>
                        <li class="breadcrumb-item active"><i class="bi bi-people"></i> Manage Students</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container-fluid">
            <!-- Stats -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number" id="enrolledCount">0</div>
                    <div class="stat-label">Students Enrolled</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="availableCount">0</div>
                    <div class="stat-label">Available Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="selectedCount">0</div>
                    <div class="stat-label">Students Selected</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs-modern">
                <button class="tab-btn active" onclick="switchTab('enrolled')">
                    <i class="bi bi-check-circle"></i> Enrolled Students
                </button>
                <button class="tab-btn" onclick="switchTab('available')">
                    <i class="bi bi-person-plus"></i> Add Students
                </button>
            </div>

            <!-- Enrolled Students Tab -->
            <div id="enrolled-tab" class="tab-content">
                <div class="card-modern p-4">
                    <h5 class="mb-4"><i class="bi bi-people"></i> Currently Enrolled Students</h5>
                    <div class="student-list" id="enrolledStudentsList">
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>Loading enrolled students...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Available Students Tab -->
            <div id="available-tab" class="tab-content" style="display: none;">
                <div class="card-modern p-4">
                    <h5 class="mb-3"><i class="bi bi-person-plus"></i> Add Students to Program</h5>
                    
                    <!-- Selection Bar -->
                    <div class="selection-bar" id="selectionBar" style="display: none;">
                        <div>
                            <span class="selection-count">
                                <span id="selectedCountBar">0</span> student(s) selected
                            </span>
                        </div>
                        <div class="actions-container">
                            <button class="btn-modern btn-danger-modern" onclick="clearSelection()">
                                <i class="bi bi-x-circle"></i> Clear
                            </button>
                            <button class="btn-modern btn-success-modern" onclick="addSelectedStudents()">
                                <i class="bi bi-plus-circle"></i> Add Selected
                            </button>
                        </div>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-container">
                        <input type="text" class="search-input" id="studentSearch" placeholder="Search by first name, last name, or ID...">
                    </div>

                    <!-- Select All -->
                    <div class="form-check mb-4">
                        <input type="checkbox" class="form-check-input" id="selectAllCheckbox" onchange="toggleSelectAll()">
                        <label class="form-check-label fw-600" for="selectAllCheckbox">
                            Select All Available Students
                        </label>
                    </div>

                    <!-- Student List -->
                    <div class="student-list" id="availableStudentsList">
                        <div class="empty-state">
                            <i class="bi bi-hourglass-split"></i>
                            <p>Loading available students...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../components/layout.js"></script>

    <script>
        const programCode = '<?php echo htmlspecialchars($program_code); ?>';
        let allStudents = [];
        let enrolledStudentIds = new Set();
        let selectedStudents = new Set();

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadEnrolledStudents();
            loadAvailableStudents();
        });

        function switchTab(tab) {
            // Hide all tabs
            document.getElementById('enrolled-tab').style.display = 'none';
            document.getElementById('available-tab').style.display = 'none';

            // Show selected tab
            if (tab === 'enrolled') {
                document.getElementById('enrolled-tab').style.display = 'block';
            } else {
                document.getElementById('available-tab').style.display = 'block';
            }

            // Update active button
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function loadEnrolledStudents() {
            fetch(`../api/get_program_students.php?program=${encodeURIComponent(programCode)}`)
                .then(response => response.json())
                .then(data => {
                    enrolledStudentIds.clear();
                    data.forEach(student => enrolledStudentIds.add(student.id));

                    document.getElementById('enrolledCount').textContent = data.length;

                    const container = document.getElementById('enrolledStudentsList');

                    if (data.length === 0) {
                        container.innerHTML = `
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p>No students enrolled yet</p>
                            </div>
                        `;
                        return;
                    }

                    let html = '';
                    data.forEach(student => {
                        const initials = (student.first.charAt(0) + student.last.charAt(0)).toUpperCase();
                        html += `
                            <div class="student-card enrolled">
                                <div class="student-info">
                                    <div class="student-avatar">${initials}</div>
                                    <div class="student-details flex-grow-1">
                                        <h6>${htmlEscape(student.first)} ${htmlEscape(student.last)}</h6>
                                        <div class="student-id">ID: ${htmlEscape(student.idnumber)}</div>
                                    </div>
                                    <div>
                                        <span class="badge-enrolled">Enrolled</span>
                                    </div>
                                    <button class="btn-modern btn-danger-modern" onclick="removeStudentFromProgram(${student.admission_id})">
                                        <i class="bi bi-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('enrolledStudentsList').innerHTML = '<div class="alert alert-danger">Error loading students</div>';
                });
        }

        function loadAvailableStudents() {
            fetch('../api/get_all_students.php')
                .then(response => response.json())
                .then(data => {
                    allStudents = data;
                    document.getElementById('availableCount').textContent = data.filter(s => !enrolledStudentIds.has(s.id)).length;
                    displayAvailableStudents(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('availableStudentsList').innerHTML = '<div class="alert alert-danger">Error loading students</div>';
                });
        }

        function displayAvailableStudents(students) {
            const container = document.getElementById('availableStudentsList');
            const filtered = students.filter(s => !enrolledStudentIds.has(s.id));

            if (filtered.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-check-circle"></i>
                        <p>All students are already enrolled!</p>
                    </div>
                `;
                return;
            }

            let html = '';
            filtered.forEach(student => {
                const initials = (student.first.charAt(0) + student.last.charAt(0)).toUpperCase();
                html += `
                    <div class="student-card">
                        <div class="student-info">
                            <input type="checkbox" class="student-checkbox" value="${student.id}" id="student_${student.id}" onchange="updateSelection()">
                            <div class="student-avatar">${initials}</div>
                            <div class="student-details flex-grow-1">
                                <h6>${htmlEscape(student.first)} ${htmlEscape(student.last)}</h6>
                                <div class="student-id">ID: ${htmlEscape(student.idnumber)}</div>
                            </div>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;

            // Re-attach search listener
            document.getElementById('studentSearch').removeEventListener('input', filterStudents);
            document.getElementById('studentSearch').addEventListener('input', filterStudents);
        }

        function filterStudents() {
            const searchTerm = document.getElementById('studentSearch').value.toLowerCase();
            const filtered = allStudents.filter(student => 
                !enrolledStudentIds.has(student.id) && (
                    student.first.toLowerCase().includes(searchTerm) ||
                    student.last.toLowerCase().includes(searchTerm) ||
                    student.idnumber.toLowerCase().includes(searchTerm)
                )
            );
            displayAvailableStudents(filtered);
            updateSelection();
        }

        function updateSelection() {
            const checkboxes = document.querySelectorAll('.student-checkbox:checked');
            selectedStudents.clear();
            checkboxes.forEach(cb => selectedStudents.add(cb.value));

            const count = selectedStudents.size;
            document.getElementById('selectedCount').textContent = count;
            document.getElementById('selectedCountBar').textContent = count;
            document.getElementById('selectionBar').style.display = count > 0 ? 'flex' : 'none';

            // Update select all checkbox
            const allCheckboxes = document.querySelectorAll('.student-checkbox');
            document.getElementById('selectAllCheckbox').checked = allCheckboxes.length > 0 && Array.from(allCheckboxes).every(cb => cb.checked);
        }

        function toggleSelectAll() {
            const isChecked = document.getElementById('selectAllCheckbox').checked;
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(cb => cb.checked = isChecked);
            updateSelection();
        }

        function clearSelection() {
            document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = false);
            document.getElementById('selectAllCheckbox').checked = false;
            updateSelection();
        }

        function addSelectedStudents() {
            if (selectedStudents.size === 0) {
                alert('Please select at least one student');
                return;
            }

            const studentIds = Array.from(selectedStudents);

            fetch('../api/add_students_to_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    program_code: programCode,
                    student_ids: studentIds
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Students added successfully!');
                    clearSelection();
                    loadEnrolledStudents();
                    loadAvailableStudents();
                } else {
                    alert('Error: ' + (data.message || 'Failed to add students'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding students');
            });
        }

        function removeStudentFromProgram(admissionId) {
            if (!confirm('Are you sure you want to remove this student from the program?')) return;

            fetch('../api/remove_student_from_program.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    admission_id: admissionId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Student removed successfully!');
                    loadEnrolledStudents();
                    loadAvailableStudents();
                } else {
                    alert('Error: ' + (data.message || 'Failed to remove student'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error removing student');
            });
        }

        function htmlEscape(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
