<?php
session_start();

// If already logged in, send to the correct dashboard
if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_type'])) {
    if ($_SESSION['user_type'] === 'admin') {
        header('Location: admin_dashboard/admin_dashboard.php');
        exit();
    }
    header('Location: dashboard/dashboard.php');
    exit();
}

// Store all session messages
$messages = [
    'login_error' => $_SESSION['login_error'] ?? '',
    'register_error' => $_SESSION['register_error'] ?? '',
    'login_success' => $_SESSION['login_success'] ?? '',
    'register_success' => $_SESSION['register_success'] ?? '',
    'errors' => $_SESSION['errors'] ?? [], // For multiple errors
    'form_data' => $_SESSION['form_data'] ?? [] // For form refill
];

// Which form to show active
$activeForm = $_SESSION['active_form'] ?? 'login';

// Clear all session messages after retrieving them
foreach (['login_error', 'register_error', 'login_success', 'register_success', 'errors', 'form_data', 'active_form'] as $key) {
    unset($_SESSION[$key]);
}

// Function to show error message
function showError($error) {
    if (!empty($error)) {
        return "<div class='error-message'><i class='fas fa-exclamation-circle'></i> {$error}</div>";
    }
    return '';
}

// Function to show success message
function showSuccess($message) {
    if (!empty($message)) {
        return "<div class='success-message'><i class='fas fa-check-circle'></i> {$message}</div>";
    }
    return '';
}

// Function to check if form is active
function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}

// Function to get old form data (for refill)
function old($field, $default = '') {
    global $messages;
    return htmlspecialchars($messages['form_data'][$field] ?? $default);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Smart Fare Collection</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=<?php echo time() + 1000; ?>">
</head>

<body>
    <div class="app-container">
        <!-- Display messages -->
        <?php
        // Show messages via Custom Alert
        $alertScript = "";
        
        if (!empty($messages['login_success'])) {
            $alertScript .= "showAlert('Success', '" . addslashes($messages['login_success']) . "', 'success');";
        }
        
        if (!empty($messages['login_error'])) {
            $alertScript .= "showAlert('Login Failed', '" . addslashes($messages['login_error']) . "', 'error');";
        }
        
        if (!empty($messages['register_success'])) {
            $alertScript .= "showAlert('Success', '" . addslashes($messages['register_success']) . "', 'success');";
        }
        
        if (!empty($messages['register_error'])) {
            $alertScript .= "showAlert('Registration Failed', '" . addslashes($messages['register_error']) . "', 'error');";
        }
        
        if (!empty($messages['errors'])) {
            foreach ($messages['errors'] as $error) {
                $alertScript .= "showAlert('Error', '" . addslashes($error) . "', 'error');";
            }
        }
        
        // Output script if any alerts exist
        if (!empty($alertScript)) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    setTimeout(function() {
                        " . $alertScript . "
                    }, 500); // Small delay for effect
                });
            </script>";
        }
        ?>
        
        <!-- Splash Screen (Only show if no alerts) -->
        <?php if (empty($alertScript)): ?>
        <div class="splash-screen">
            <div class="app-logo">
                <i class="fas fa-bus"></i>
            </div>
            <div class="app-title">Smart Fare Collection</div>
            <div class="app-subtitle">Driver Companion App</div>
            <div class="loading-bar">
                <div class="loading-progress"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Login Screen -->
        <div class="auth-screen <?php echo $activeForm === 'login' ? 'active' : ''; ?>" id="loginScreen">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-bus"></i>
                </div>
                <div class="auth-title">Driver Login</div>
                <div class="auth-subtitle">Sign in to your driver account</div>
            </div>

            <!-- Login Form -->
            <form action="login_register.php" method="POST">
                <input type="hidden" name="action" value="login">
                
                <div class="input-group">
                    <label class="input-label">Username</label>
                    <input type="text" class="input-field" id="loginUsername" name="username" 
                           placeholder="Enter your username" 
                           value="<?php echo old('username'); ?>">
                </div>

                <div class="input-group">
                    <label class="input-label">Password</label>
                    <div class="password-container">
                        <input type="password" class="input-field" id="loginPassword" name="password" 
                               placeholder="Enter your password">
                        <button type="button" class="password-toggle" id="loginPasswordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="remember-forgot-row">
                    <label class="remember-me">
                        <input type="checkbox" name="remember_me">
                        <span>Remember Me</span>
                    </label>
                    <a href="#" class="forgot-pass-link-inline" id="forgotPassLink">Forgot Password?</a>
                </div>

                <button type="submit" class="btn btn-primary">Login</button>

                <!-- Social Login -->
                <div class="divider-container">
                    <div class="divider-line"></div>
                    <div class="divider-text">Or login with</div>
                    <div class="divider-line"></div>
                </div>

                <div class="social-group">
                    <button type="button" class="social-btn facebook" onclick="alert('Facebook Login coming soon')">
                        <i class="fab fa-facebook-f"></i>
                    </button>
                    <button type="button" class="social-btn google" onclick="alert('Google Login coming soon')">
                        <i class="fab fa-google"></i>
                    </button>
                </div>
            </form>

            <!-- Register button -->
            <button class="btn btn-secondary" id="goToRegisterBtn">Register</button>

            <!-- Footer -->
            <div class="auth-footer">
                Don't have an account? <span class="link" id="goToLogin">Sign Up</span>
            </div>
        </div>

        <!-- Register Screen -->
        <div class="auth-screen <?php echo $activeForm === 'register' ? 'active' : ''; ?>" id="registerScreen">
            <button class="back-btn" id="backToLogin">
                <i class="fas fa-arrow-left"></i>
            </button>

            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-bus"></i>
                </div>
                <div class="auth-title">Driver Registration</div>
                <div class="auth-subtitle">Create your driver account</div>
            </div>

            <form action="login_register.php" method="POST">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="user_type" value="driver">

                <div class="input-group">
                    <label class="input-label">Username</label>
                    <input type="text" class="input-field" id="registerUsername" name="username" 
                           placeholder="Choose a username" required
                           value="<?php echo old('username'); ?>">
                </div>

                <div class="input-group">
                    <label class="input-label">Full Name</label>
                    <input type="text" class="input-field" id="registerName" name="full_name" 
                           placeholder="Enter your full name" required
                           value="<?php echo old('full_name'); ?>">
                </div>

                <div class="input-group">
                    <label class="input-label">License Number</label>
                    <input type="text" class="input-field" id="registerLicense" name="license_number" 
                           placeholder="Enter your driver's license number" required
                           value="<?php echo old('license_number'); ?>">
                </div>

                <div class="input-group">
                    <label class="input-label">Jeepney Route</label>
                    <div class="select-container" style="position:relative;">
                        <select class="input-field" id="registerRoute" name="jeepney_route" required style="-webkit-appearance: none; appearance: none; background: white;">
                            <option value="" disabled selected>Select a Route</option>
                            <option value="Baclaran - Sucat/SSH via Quirino Ave" <?php echo old('jeepney_route') === 'Baclaran - Sucat/SSH via Quirino Ave' ? 'selected' : ''; ?>>Route 1: Baclaran - Sucat/SSH via Quirino Ave</option>
                            <!-- Future Routes -->
                        </select>
                        <i class="fas fa-chevron-down" style="position:absolute; right:15px; top:50%; transform:translateY(-50%); color:var(--text-secondary); pointer-events:none;"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label class="input-label">Password</label>
                    <div class="password-container">
                        <input type="password" class="input-field" id="registerPassword" name="password" 
                               placeholder="Create a password" required>
                        <button type="button" class="password-toggle" id="registerPasswordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Register</button>

                <!-- Social Register -->
                <div class="divider-container">
                    <div class="divider-line"></div>
                    <div class="divider-text">Or sign up with</div>
                    <div class="divider-line"></div>
                </div>

                <div class="social-group">
                    <button type="button" class="social-btn facebook" onclick="alert('Facebook Sign up coming soon')">
                        <i class="fab fa-facebook-f"></i>
                    </button>
                    <button type="button" class="social-btn google" onclick="alert('Google Sign up coming soon')">
                        <i class="fab fa-google"></i>
                    </button>
                </div>
            </form>

            <!-- Footer -->
            <div class="auth-footer">
                Already have an account? <span class="link" id="goToLoginFromRegister">Sign In</span>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal-backdrop" id="forgotPassModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Reset Password</h3>
                <button class="modal-close" id="closeForgotPass">&times;</button>
            </div>
            <div class="modal-body">
                <p>Enter your email address and we'll send you a link to reset your password.</p>
                <form id="forgotPassForm">
                    <div class="input-group">
                        <label class="input-label">Email Address</label>
                        <input type="email" class="input-field" placeholder="Enter your email" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Send Reset Link</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Custom Alert Modal -->
    <div class="custom-alert-backdrop" id="customAlert">
        <div class="custom-alert-box">
            <div class="alert-icon-circle">
                <i class="fas fa-info" id="alertIcon"></i>
            </div>
            <h3 id="alertTitle">Alert</h3>
            <p id="alertMessage">This is a custom alert message.</p>
            <button class="btn btn-primary alert-btn" id="closeAlertBtn">Okay</button>
        </div>
    </div>

    <script src="script.js?v=<?php echo time(); ?>"></script>
</body>

</html>