<?php
require_once '../config/database.php';
require_once '../config/auth.php';

requireStudent();

$student_id = $_SESSION['student_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades - CCDI SPMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filters-container {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            min-width: 150px;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }
        
        .btn-reset {
            padding: 8px 16px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            align-self: flex-end;
        }
        
        .btn-reset:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <button class="navbar-toggle" id="sidebarToggle">☰</button>
            <span>CCDI SPMS</span>
        </div>
        <div class="navbar-menu">
            <a href="dashboard.php">Dashboard</a>
            <a href="grades.php">My Grades</a>
        </div>
        <div class="navbar-user">
            <span class="navbar-user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../api/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="grades.php" class="active">View Grades</a></li>
            <li><a href="profile.php">My Profile</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <div class="main-container">
        <main class="main-content">
            <div class="dashboard-header">
                <h1>My Grades</h1>
                <p>View your academic performance</p>
            </div>
            
            <!-- Added filters container for search, semester, and academic year -->
            <div class="card">
                <div class="filters-container">
                    <div class="filter-group">
                        <label for="searchInput">Search Course</label>
                        <input type="text" id="searchInput" placeholder="Search by course code or title...">
                    </div>
                    
                    <div class="filter-group">
                        <label for="semesterFilter">Semester</label>
                        <select id="semesterFilter">
                            <option value="">All Semesters</option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="academicYearFilter">Academic Year</label>
                        <select id="academicYearFilter">
                            <option value="">All Years</option>
                        </select>
                    </div>
                    
                    <button class="btn-reset" onclick="resetFilters()">Reset Filters</button>
                </div>
            </div>
            
            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Units</th>
                                <th>Semester Grade</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="gradesBody">
                            <tr>
                                <td colspan="7" class="text-center">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        let allGrades = [];
        
        
        async function loadGrades() {
            try {
                const response = await fetch('../api/get_student_grades.php');
                const data = await response.json();
                
                if (data.success && data.data.length > 0) {
                    allGrades = data.data;
                    
                    // Populate academic year filter
                    const academicYears = [...new Set(allGrades.map(g => g.academic_year))].sort().reverse();
                    const yearSelect = document.getElementById('academicYearFilter');
                    academicYears.forEach(year => {
                        const option = document.createElement('option');
                        option.value = year;
                        option.textContent = year;
                        yearSelect.appendChild(option);
                    });
                    
                    displayGrades(allGrades);
                } else {
                    document.getElementById('gradesBody').innerHTML = '<tr><td colspan="7" class="text-center">No grades available yet</td></tr>';
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        function displayGrades(grades) {
            const tbody = document.getElementById('gradesBody');
            
            if (grades.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">No grades match your filters</td></tr>';
                return;
            }
            
            tbody.innerHTML = '';
            grades.forEach(grade => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${grade.academic_year}</td>
                    <td>${grade.semester}</td>
                    <td>${grade.course_code}</td>
                    <td>${grade.course_title}</td>
                    <td>${grade.units}</td>
                    <td><strong>${grade.sem_grade || '-'}</strong></td>
                    <td>${grade.remarks || '-'}</td>
                `;
                tbody.appendChild(row);
            });
        }
        
        function applyFilters() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const semester = document.getElementById('semesterFilter').value;
            const academicYear = document.getElementById('academicYearFilter').value;
            
            const filtered = allGrades.filter(grade => {
                const matchesSearch = !searchTerm || 
                    grade.course_code.toLowerCase().includes(searchTerm) ||
                    grade.course_title.toLowerCase().includes(searchTerm);
                
                const matchesSemester = !semester || grade.semester === semester;
                const matchesYear = !academicYear || grade.academic_year === academicYear;
                
                return matchesSearch && matchesSemester && matchesYear;
            });
            
            displayGrades(filtered);
        }
        
        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('semesterFilter').value = '';
            document.getElementById('academicYearFilter').value = '';
            displayGrades(allGrades);
        }
        
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        document.getElementById('searchInput').addEventListener('input', applyFilters);
        document.getElementById('semesterFilter').addEventListener('change', applyFilters);
        document.getElementById('academicYearFilter').addEventListener('change', applyFilters);
        
        loadGrades();
    </script>
</body>
</html>
