<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CarabaoHub Marinduque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" type="image/png" href="../images/logo.png">
    <style>
        :root {
            --primary-green: #2e7d32;
            --dark-green: #1b5e20;
            --glass-white: rgba(255, 255, 255, 0.9);
        }
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .auth-card { 
            border-radius: 2.5rem; 
            overflow: hidden; 
            border: none; 
            min-height: 600px;
        }
        .auth-img { 
            background: linear-gradient(rgba(46, 125, 50, 0.88), rgba(46, 125, 50, 0.88)), url('../images/slider1.jpg');
            background-size: cover; 
            background-position: center;
        }
        .form-control { 
            border-radius: 0.8rem; 
            padding: 0.75rem 1.2rem; 
            border: 1px solid #dee2e6; 
            background: #fdfdfd;
            transition: all 0.2s ease-in-out;
        }
        .form-control:focus { 
            box-shadow: 0 0 0 0.25rem rgba(46, 125, 50, 0.1); 
            border-color: var(--primary-green); 
        }
        .input-group-text {
            border-radius: 0.8rem 0 0 0.8rem;
            background-color: #f8f9fa;
            border-right: none;
            color: var(--primary-green);
        }
        .password-toggle {
            border-radius: 0 0.8rem 0.8rem 0;
            background-color: #fdfdfd;
            border-left: none;
            cursor: pointer;
        }
        .btn-login { 
            background: var(--primary-green); 
            color: white;
            border: none; 
            border-radius: 0.8rem; 
            padding: 0.9rem; 
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .btn-login:hover {
            background: var(--dark-green);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(46, 125, 50, 0.2);
        }
        .back-btn {
            border: 1px solid rgba(255,255,255,0.5);
            backdrop-filter: blur(8px);
            background: rgba(255,255,255,0.1);
        }
        .back-btn:hover { background: white; color: var(--primary-green) !important; }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card auth-card shadow-lg">
                <div class="row g-0 h-100">
                    <div class="col-md-5 d-none d-md-flex auth-img p-5 text-white flex-column justify-content-between text-center">
                        <div class="mt-4">
                            <img src="../images/logo.png" alt="Logo" style="height: 100px; width: auto; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));" class="mb-4">
                            <h2 class="fw-bold">CarabaoHub</h2>
                            <p class="opacity-75">Provincial Agriculture Office Portal</p>
                        </div>
                        
                        <div>
                            <p class="lead fs-6 mb-5">Secure access to Marinduque's Agricultural Management Systems.</p>
                            <a href="../index.php" class="btn back-btn rounded-pill px-4 py-2 text-white text-decoration-none transition">
                                <i class="fa-solid fa-arrow-left me-2"></i> Back to Home
                            </a>
                        </div>
                    </div>

                    <div class="col-md-7 p-4 p-md-5 bg-white d-flex align-items-center">
                        <div class="w-100 px-lg-4">
                            <div class="text-center text-md-start mb-4">
                                <h3 class="fw-bold text-dark">Welcome Back!</h3>
                                <p class="text-muted">Sign in to your authorized account</p>
                            </div>

                            <?php if(isset($_GET['error'])): ?>
                                <div class="alert alert-danger border-0 rounded-3 small py-2 mb-4">
                                    <i class="fa-solid fa-circle-exclamation me-2"></i> Invalid email or password.
                                </div>
                            <?php endif; ?>

                            <form action="process_login.php" method="POST">
                                <div class="mb-4">
                                    <label class="form-label small fw-bold text-uppercase text-secondary" style="letter-spacing: 1px;">Email Address/Username</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="text" name="email" class="form-control" placeholder="name@email.com" required style="border-left: none;">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-uppercase text-secondary" style="letter-spacing: 1px;">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                        <input type="password" name="password" id="passwordField" class="form-control" placeholder="••••••••" required style="border-left: none; border-right: none;">
                                        <span class="input-group-text password-toggle" onclick="togglePassword()">
                                            <i class="fa-solid fa-eye" id="toggleIcon"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remember">
                                        <label class="form-check-label small text-muted" for="remember">Stay signed in</label>
                                    </div>
                                    
                                </div>

                                <button type="submit" class="btn btn-login w-100 shadow-sm">
                                    LOGIN TO PORTAL <i class="fa-solid fa-right-to-bracket ms-2"></i>
                                </button>
                                
                                <div class="text-center mt-4">
                                    <p class="text-muted small">Need an account? <a href="register.php" class="text-success fw-bold text-decoration-none">Contact PAO Admin</a></p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // 1. PASSWORD VISIBILITY TOGGLE
    function togglePassword() {
        const passwordField = document.getElementById('passwordField');
        const toggleIcon = document.getElementById('toggleIcon');
        
        // Gamit tayo ng ternary operator para mas malinis
        const isPassword = passwordField.type === 'password';
        passwordField.type = isPassword ? 'text' : 'password';
        
        // Smooth icon replacement
        if (isPassword) {
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }

    // 2. ERROR HANDLING (SweetAlert Integration)
    document.addEventListener('DOMContentLoaded', function() {
        // Kunin ang error parameter sa URL
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');

        if (error) {
            let config = {
                confirmButtonColor: '#2e7d32', // CarabaoHub Green
                confirmButtonText: 'Try Again'
            };

            if (error === 'suspended') {
                config.icon = 'error';
                config.title = 'Access Denied';
                config.text = 'Your account has been suspended. Please contact the Marinduque IT Department or your AEW Supervisor.';
            } else if (error === 'auth_failed') {
                config.icon = 'warning';
                config.title = 'Login Failed';
                config.text = 'Invalid username or password. Double-check your credentials and try again.';
            }

            Swal.fire(config).then(() => {
                // Linisin ang URL para hindi mag-pop up ulit ang alert sa refresh
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        }
    });

    // 3. UX IMPROVEMENT: Enter Key Submission
    // Minsan sa mobile, kailangan nating masiguro na nagsu-submit ang form nang maayos
    const loginForm = document.querySelector('form');
    if(loginForm) {
        loginForm.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            if(btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Authenticating...';
            }
        });
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>