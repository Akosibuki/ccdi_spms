<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CCDI - Student Performance Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
    :root {
      --primary-blue: #1e40af;
      --primary-blue-light: #3b82f6;
      --primary-blue-dark: #1e3a8a;
      --bg-gradient-start: #1e40af;
      --bg-gradient-end: #1e3a8a;
      --container-max-width: 1200px;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html, body {
      height: 100%;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    .landing-container {
      width: 100%;
      max-width: var(--container-max-width);
      padding: 20px;
    }

    .landing-content {
      background: #fff;
      border-radius: 15px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
      overflow: hidden;
      display: block;
    }

    .landing-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0;
      min-height: 520px;
    }

    /* Left column (branding) */
    .landing-left {
      padding: 60px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      background: linear-gradient(135deg, rgba(30, 64, 175, 0.04) 0%, rgba(30, 64, 175, 0.08) 100%);
    }

    /* circular logo container */
    .landing-logo {
      width: 150px;
      height: 150px;
      /* margin-bottom: 24px; */
      /* border-radius: 50%; */
      /* background: var(--primary-blue); */
      display: flex;
      align-items: center;
      justify-content: center;
      /* color: white; */
      font-size: 80px;
      /* box-shadow: 0 10px 30px rgba(30, 64, 175, 0.25); */
      /* overflow: hidden; important so img does not overflow the circle */
      flex-shrink: 0;
    }

    /* image fills the circle perfectly */
    .landing-logo img {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      object-fit: cover;
      display: block;
      /* subtle white border inside the circle */
      box-shadow: inset 0 0 0 3px rgba(255,255,255,0.12);
    }

    .landing-title {
      font-size: 28px;
      font-weight: 700;
      color: var(--primary-blue);
      margin-bottom: 12px;
      line-height: 1.25;
    }

    .landing-subtitle {
      font-size: 15px;
      color: #666;
      margin-bottom: 20px;
      max-width: 360px;
    }

    .landing-features {
      text-align: left;
      margin-top: 24px;
      display: flex;
      flex-direction: column;
      gap: 12px;
      width: 100%;
      max-width: 420px;
    }

    .feature-item {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 14px;
      color: #444;
    }

    .feature-icon {
      width: 34px;
      height: 34px;
      background: var(--primary-blue);
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
      flex-shrink: 0;
      box-shadow: 0 6px 16px rgba(30,64,175,0.12);
    }

    /* Right column (login form) */
    .landing-right {
      padding: 60px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .login-form-container {
      width: 100%;
      max-width: 420px;
      margin: 0 auto;
    }

    .login-form-container h2 {
      font-size: 24px;
      font-weight: 700;
      color: var(--primary-blue);
      margin-bottom: 6px;
    }

    .login-form-container p {
      color: #666;
      margin-bottom: 20px;
      font-size: 14px;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group label {
      font-weight: 600;
      color: #333;
      margin-bottom: 8px;
      display: block;
      font-size: 13px;
    }

    /* Added password input wrapper for eye icon positioning */
    .password-input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
    }

    .form-group input {
      width: 100%;
      padding: 12px 14px;
      border: 2px solid #e8e8e8;
      border-radius: 8px;
      font-size: 14px;
      transition: all 0.18s ease;
      background: #fff;
    }

    /* Added padding to password input for eye icon space */
    .form-group input[type="password"],
    .form-group input[type="text"].password-visible {
      padding-right: 40px;
    }

    .form-group input::placeholder {
      color: #aaa;
    }

    .form-group input:focus {
      outline: none;
      border-color: var(--primary-blue);
      box-shadow: 0 0 0 5px rgba(30, 64, 175, 0.06);
    }

    /* Added eye icon button styling */
    .password-toggle-btn {
      position: absolute;
      right: 12px;
      background: none;
      border: none;
      cursor: pointer;
      color: #999;
      font-size: 18px;
      padding: 4px 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: color 0.2s ease;
    }

    .password-toggle-btn:hover {
      color: var(--primary-blue);
    }

    .btn-login {
      width: 100%;
      padding: 12px;
      background: linear-gradient(90deg, var(--primary-blue-light), var(--primary-blue));
      color: white;
      border: none;
      border-radius: 8px;
      font-weight: 700;
      font-size: 16px;
      cursor: pointer;
      transition: transform .18s ease, box-shadow .18s ease;
      margin-top: 6px;
    }

    .btn-login:hover {
      transform: translateY(-3px);
      box-shadow: 0 14px 30px rgba(30, 64, 175, 0.22);
    }

    .error-message {
      padding: 12px 15px;
      background-color: #feecec;
      color: #991b1b;
      border-radius: 8px;
      font-size: 14px;
      margin-bottom: 12px;
      display: none;
      border-left: 4px solid #ef4444;
    }

    .demo-credentials {
      background: #f0f9ff;
      border-left: 4px solid var(--primary-blue);
      padding: 12px;
      border-radius: 8px;
      margin-top: 18px;
      font-size: 13px;
    }

    .demo-credentials h5 {
      font-weight: 700;
      color: var(--primary-blue);
      margin-bottom: 8px;
      font-size: 13px;
    }

    .demo-credentials p {
      margin: 4px 0;
      color: #444;
      font-size: 13px;
    }

    /* small screen adjustments */
    @media (max-width: 900px) {
      .landing-row {
        grid-template-columns: 1fr;
      }

      .landing-left, .landing-right {
        padding: 36px 26px;
      }

      .landing-logo {
        width: 120px;
        height: 120px;
      }

      .landing-title {
        font-size: 22px;
      }

      .landing-subtitle {
        font-size: 14px;
      }

      .landing-features {
        display: none; /* hide extra details on small screens */
      }

      .landing-content {
        border-radius: 12px;
      }
    }

    /* very small devices */
    @media (max-width: 420px) {
      .landing-logo {
        width: 96px;
        height: 96px;
      }
      .landing-title { font-size: 20px; }
    }
  </style>
</head>
<body>
    <div class="landing-container">
        <div class="landing-content">
            <div class="landing-row">
                <!-- Left Side - Logo and Welcome -->
                <div class="landing-left">
                    <div class="landing-logo">
                        <img src="uploads\logo\ccdilogo.png" alt="ccdiLogo">
                    </div>
                    <h1 class="landing-title">Welcome to Student Performance Management System</h1>
                    <p class="landing-subtitle">CCDI Sorsogon</p>
                    
                    <div class="landing-features">
                        <div class="feature-item">
                            <div class="feature-icon"><i class="bi bi-check-circle"></i></div>
                            <span>Where Quality IT Happens</span>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="bi bi-check-circle"></i></div>
                            <span>Where Excellence is not a dream but a System</span>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Login Form -->
                <div class="landing-right">
                    <div class="login-form-container">
                        <h2>Sign In</h2>
                        <p>Enter your credentials to access the system</p>

                        <form id="loginForm">
                            <div id="errorMessage" class="error-message"></div>

                            <div class="form-group">
                                <label for="username"><i class="bi bi-person"></i> Username</label>
                                <input type="text" id="username" name="username" required placeholder="Enter your username">
                            </div>

                            <!-- Added password input wrapper with eye icon toggle -->
                            <div class="form-group">
                                <label for="password"><i class="bi bi-lock"></i> Password</label>
                                <div class="password-input-wrapper">
                                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                                    <button type="button" class="password-toggle-btn" id="passwordToggle" onclick="togglePasswordVisibility()">
                                        <i class="bi bi-eye-slash"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn-login">
                                <i class="bi bi-box-arrow-in-right"></i> Sign In
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /* Added password visibility toggle function */
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('passwordToggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.innerHTML = '<i class="bi bi-eye"></i>';
            } else {
                passwordInput.type = 'password';
                toggleBtn.innerHTML = '<i class="bi bi-eye-slash"></i>';
            }
        }

        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(document.getElementById('loginForm'));
            
            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.user_type === 'student') {
                        window.location.href = 'student/dashboard.php';
                    } else if (data.user_type === 'faculty') {
                        window.location.href = 'faculty/dashboard.php';
                    } else if (data.user_type === 'registrar' || data.user_type === 'admin') {
                        window.location.href = 'registrar/dashboard.php';
                    }
                } else {
                    document.getElementById('errorMessage').textContent = data.message;
                    document.getElementById('errorMessage').style.display = 'block';
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('errorMessage').textContent = 'An error occurred. Please try again.';
                document.getElementById('errorMessage').style.display = 'block';
            }
        });
    </script>
</body>
</html>
