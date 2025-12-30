<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireFaculty();

$teacher_id = $_SESSION['teacher_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Grades - CCDI SPMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-blue: #1e40af;
            --primary-blue-light: #3b82f6;
            --primary-blue-dark: #1e3a8a;
        }

        body {
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-blue-dark) 100%);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .sidebar {
            background: #2d3748;
            min-height: calc(100vh - 60px);
            position: fixed;
            left: -250px;
            top: 60px;
            width: 250px;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
        }

        .sidebar.show {
            left: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            margin: 0;
        }

        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #cbd5e0;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: var(--primary-blue);
            color: white;
            border-left-color: var(--primary-blue-light);
        }

        .main-content {
            margin-left: 0;
            padding: 30px 20px;
            transition: margin-left 0.3s ease;
        }

        .main-content.with-sidebar {
            margin-left: 250px;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .upload-area {
            border: 2px dashed var(--primary-blue);
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: #f0f9ff;
        }

        .upload-area:hover {
            background-color: #e0f2fe;
            border-color: var(--primary-blue-light);
        }

        .upload-area.dragover {
            background-color: #e0f2fe;
            border-color: var(--primary-blue-light);
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .main-content.with-sidebar {
                margin-left: 0;
            }

            .sidebar {
                width: 100%;
                left: -100%;
            }

            .sidebar.show {
                left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <button class="btn-toggle-sidebar" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand ms-2" href="dashboard.php">
                <i class="bi bi-mortarboard"></i> CCDI SPMS - Faculty
            </a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-white">
                    <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['name']); ?>
                </span>
                <a href="../api/logout.php" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="submit-grades.php"><i class="bi bi-file-earmark-text"></i> Submit Grades</a></li>
            <li><a href="download-template.php"><i class="bi bi-download"></i> Download Template</a></li>
            <li><a href="upload-grades.php" class="active"><i class="bi bi-upload"></i> Upload Grades</a></li>
            <li><a href="profile.php"><i class="bi bi-person"></i> My Profile</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid">
            <!-- Header -->
            <div class="mb-4">
                <h1 class="h3 mb-1"><i class="bi bi-upload"></i> Upload Grades</h1>
                <p class="text-muted">Upload grades from an Excel file</p>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <!-- Upload Card -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-file-earmark-excel"></i> Upload Excel File</h5>
                        </div>
                        <div class="card-body">
                            <div class="upload-area" id="uploadArea">
                                <div class="upload-icon">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                </div>
                                <h5>Drag and drop your Excel file here</h5>
                                <p class="text-muted mb-3">or click to select a file</p>
                                <input type="file" id="fileInput" accept=".xlsx,.xls,.csv" style="display: none;">
                                <button class="btn btn-primary" onclick="document.getElementById('fileInput').click()">
                                    <i class="bi bi-folder-open"></i> Select File
                                </button>
                            </div>

                            <div id="uploadProgress" style="display: none;" class="mt-4">
                                <div class="progress mb-3">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" role="progressbar" style="width: 0%"></div>
                                </div>
                                <p class="text-muted" id="progressText">Uploading...</p>
                            </div>

                            <div id="uploadSuccess" style="display: none;" class="mt-4">
                                <div class="alert alert-success" role="alert">
                                    <i class="bi bi-check-circle"></i> File uploaded successfully!
                                </div>
                                <div id="previewTable"></div>
                            </div>

                            <div id="uploadError" style="display: none;" class="mt-4">
                                <div class="alert alert-danger" role="alert">
                                    <i class="bi bi-exclamation-circle"></i> <span id="errorMessage"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Instructions Card -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Instructions</h5>
                        </div>
                        <div class="card-body">
                            <ol class="mb-0">
                                <li>Download the grade template from the "Download Template" page</li>
                                <li>Fill in the midterm and final grades for each student</li>
                                <li>Save the file as Excel format (.xlsx or .xls)</li>
                                <li>Upload the file using the form above</li>
                                <li>Review the preview and confirm the upload</li>
                                <li>Grades will be submitted for approval</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- File Format Card -->
                    <div class="card mb-4">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="bi bi-file-earmark"></i> File Format</h5>
                        </div>
                        <div class="card-body">
                            <p class="small mb-2"><strong>Required Columns:</strong></p>
                            <ul class="small mb-0">
                                <li>Student ID</li>
                                <li>First Name</li>
                                <li>Last Name</li>
                                <li>Course Code</li>
                                <li>Midterm Grade</li>
                                <li>Final Grade</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Download Template Card -->
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-download" style="font-size: 2rem; color: var(--primary-blue);"></i>
                            <h5 class="mt-3">Need a Template?</h5>
                            <p class="text-muted small">Download the grade template to get started</p>
                            <a href="download-template.php" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-download"></i> Download Template
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            mainContent.classList.toggle('with-sidebar');
        });

        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('show');
                    mainContent.classList.remove('with-sidebar');
                }
            });
        });

        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');

        uploadArea.addEventListener('click', () => fileInput.click());

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileUpload(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileUpload(e.target.files[0]);
            }
        });

        function handleFileUpload(file) {
            const formData = new FormData();
            formData.append('file', file);

            document.getElementById('uploadProgress').style.display = 'block';
            document.getElementById('uploadSuccess').style.display = 'none';
            document.getElementById('uploadError').style.display = 'none';

            fetch('../api/upload_grades.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('uploadProgress').style.display = 'none';

                if (data.success) {
                    document.getElementById('uploadSuccess').style.display = 'block';
                    // Display preview table
                    if (data.preview) {
                        let previewHTML = '<h6 class="mt-3 mb-2">Preview:</h6><div class="table-responsive"><table class="table table-sm"><thead class="table-light"><tr>';
                        Object.keys(data.preview[0]).forEach(key => {
                            previewHTML += `<th>${key}</th>`;
                        });
                        previewHTML += '</tr></thead><tbody>';
                        data.preview.forEach(row => {
                            previewHTML += '<tr>';
                            Object.values(row).forEach(val => {
                                previewHTML += `<td>${val}</td>`;
                            });
                            previewHTML += '</tr>';
                        });
                        previewHTML += '</tbody></table></div>';
                        document.getElementById('previewTable').innerHTML = previewHTML;
                    }
                } else {
                    document.getElementById('uploadError').style.display = 'block';
                    document.getElementById('errorMessage').textContent = data.message || 'Error uploading file';
                }
            })
            .catch(error => {
                document.getElementById('uploadProgress').style.display = 'none';
                document.getElementById('uploadError').style.display = 'block';
                document.getElementById('errorMessage').textContent = 'Error: ' + error.message;
            });
        }
    </script>
</body>
</html>
