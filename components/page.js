// This is a placeholder for the v0 Code Project environment
// The actual CCDI SPMS application is a PHP-based system
// Access the application at: registrar/dashboard.php, faculty/dashboard.php, or student/dashboard.php

export default function Page() {
  return (
    <div style={{ padding: "2rem", textAlign: "center", fontFamily: "sans-serif" }}>
      <h1>CCDI Student Performance Management System</h1>
      <p>This is a PHP-based application.</p>
      <p>To use the system, access the following entry points:</p>
      <ul style={{ listStyle: "none", padding: 0 }}>
        <li>
          <strong>Registrar:</strong> registrar/dashboard.php
        </li>
        <li>
          <strong>Faculty:</strong> faculty/dashboard.php
        </li>
        <li>
          <strong>Student:</strong> student/dashboard.php
        </li>
        <li>
          <strong>Login:</strong> login.php
        </li>
      </ul>
      <p style={{ marginTop: "2rem", color: "#666" }}>
        Latest Enhancement: Teacher Subject Assignment System with semester, academic year, units, program, and block
        tracking
      </p>
    </div>
  )
}
