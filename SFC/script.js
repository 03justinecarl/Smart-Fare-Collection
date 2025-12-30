document.addEventListener('DOMContentLoaded', function () {
    // ===== AUTO-HIDE MESSAGES =====
    autoHideMessages();

    // ===== SPLASH SCREEN =====
    // Hide splash screen after animation
    setTimeout(function () {
        const splashScreen = document.querySelector('.splash-screen');
        if (splashScreen) {
            splashScreen.style.display = 'none';
        }
    }, 2500);

    // ===== PASSWORD TOGGLE FUNCTIONALITY =====
    // Login password toggle
    const loginPasswordToggle = document.getElementById('loginPasswordToggle');
    const loginPasswordInput = document.getElementById('loginPassword');

    if (loginPasswordToggle && loginPasswordInput) {
        loginPasswordToggle.addEventListener('click', function () {
            const icon = this.querySelector('i');
            if (loginPasswordInput.type === 'password') {
                loginPasswordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                loginPasswordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    }

    // Register password toggle
    const registerPasswordToggle = document.getElementById('registerPasswordToggle');
    const registerPasswordInput = document.getElementById('registerPassword');

    if (registerPasswordToggle && registerPasswordInput) {
        registerPasswordToggle.addEventListener('click', function () {
            const icon = this.querySelector('i');
            if (registerPasswordInput.type === 'password') {
                registerPasswordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                registerPasswordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    }

    // ===== SCREEN NAVIGATION =====
    const loginScreen = document.getElementById('loginScreen');
    const registerScreen = document.getElementById('registerScreen');
    const goToRegisterBtn = document.getElementById('goToRegisterBtn');
    const goToLoginBtn = document.getElementById('goToLogin');
    const goToLoginFromRegister = document.getElementById('goToLoginFromRegister');
    const backToLoginBtn = document.getElementById('backToLogin');

    // Function to switch screens
    function showScreen(screenToShow, screenToHide) {
        if (screenToHide) screenToHide.classList.remove('active');
        screenToShow.classList.add('active');
    }

    // Go to Register screen
    if (goToRegisterBtn) {
        goToRegisterBtn.addEventListener('click', function () {
            showScreen(registerScreen, loginScreen);
        });
    }

    // Go to Login screen from Register footer
    if (goToLoginFromRegister) {
        goToLoginFromRegister.addEventListener('click', function () {
            showScreen(loginScreen, registerScreen);
        });
    }

    // Go to Login screen from Login footer
    if (goToLoginBtn) {
        goToLoginBtn.addEventListener('click', function () {
            showScreen(loginScreen, registerScreen);
        });
    }

    // Back button in Register screen
    if (backToLoginBtn) {
        backToLoginBtn.addEventListener('click', function () {
            showScreen(loginScreen, registerScreen);
        });
    }

    // ===== FORM VALIDATION =====
    const loginForm = document.querySelector('#loginScreen form');
    const registerForm = document.querySelector('#registerScreen form');

    // Login form validation
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const email = document.getElementById('loginEmail');
            const password = document.getElementById('loginPassword');

            if (!email || !password) return;

            const emailValue = email.value.trim();
            const passwordValue = password.value.trim();

            if (!emailValue || !passwordValue) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }

            // You can add more validation here
            console.log('Login attempt:', { email: emailValue, password: passwordValue });
        });
    }

    // Register form validation
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            const fullName = document.getElementById('registerName');
            const licenseNumber = document.getElementById('registerLicense');
            const email = document.getElementById('registerEmail');
            const route = document.getElementById('registerRoute');
            const password = document.getElementById('registerPassword');

            if (!fullName || !licenseNumber || !email || !route || !password) return;

            const fullNameValue = fullName.value.trim();
            const licenseValue = licenseNumber.value.trim();
            const emailValue = email.value.trim();
            const routeValue = route.value.trim();
            const passwordValue = password.value.trim();

            if (!fullNameValue || !licenseValue || !emailValue || !routeValue || !passwordValue) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }

            if (passwordValue.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                return false;
            }

            if (!validateEmail(emailValue)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return false;
            }

            console.log('Registration attempt:', {
                fullName: fullNameValue,
                license: licenseValue,
                email: emailValue,
                route: routeValue,
                password: passwordValue
            });
        });
    }

    // ===== KEYBOARD HANDLING =====
    // Close keyboard when tapping outside inputs
    document.addEventListener('click', function (e) {
        if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'SELECT') {
            document.activeElement.blur();
        }
    });

    // ===== SCREEN ORIENTATION =====
    // Prevent zooming on double-tap
    let lastTouchEnd = 0;
    document.addEventListener('touchend', function (event) {
        const now = new Date().getTime();
        if (now - lastTouchEnd <= 300) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, false);

    // ===== ERROR HANDLING =====
    window.addEventListener('error', function (e) {
        console.error('App error:', e.error);
    });

    // ===== FORGOT PASSWORD MODAL =====
    const forgotPassLink = document.getElementById('forgotPassLink');
    const forgotPassModal = document.getElementById('forgotPassModal');
    const closeForgotPass = document.getElementById('closeForgotPass');
    const forgotPassForm = document.getElementById('forgotPassForm');

    if (forgotPassLink && forgotPassModal) {
        forgotPassLink.addEventListener('click', function (e) {
            e.preventDefault();
            forgotPassModal.classList.add('active');
        });
    }

    if (closeForgotPass && forgotPassModal) {
        closeForgotPass.addEventListener('click', function () {
            forgotPassModal.classList.remove('active');
        });

        // Close on backdrop click
        forgotPassModal.addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    }

    // ===== CUSTOM ALERT =====
    const customAlert = document.getElementById('customAlert');
    const closeAlertBtn = document.getElementById('closeAlertBtn');
    const alertTitle = document.getElementById('alertTitle');
    const alertMessage = document.getElementById('alertMessage');
    const alertIcon = document.getElementById('alertIcon');

    // Make showAlert globally accessible
    window.showAlert = function (title, message, type = 'info') {
        if (!customAlert) return alert(message); // Fallback

        alertTitle.textContent = title;
        alertMessage.textContent = message;

        // Reset icon classes
        alertIcon.className = 'fas';

        if (type === 'success') {
            alertIcon.classList.add('fa-check');
            document.querySelector('.alert-icon-circle').style.backgroundColor = '#e8f5e9';
            document.querySelector('.alert-icon-circle').style.color = '#2ecc71';
        } else if (type === 'error') {
            alertIcon.classList.add('fa-exclamation');
            document.querySelector('.alert-icon-circle').style.backgroundColor = '#ffebee';
            document.querySelector('.alert-icon-circle').style.color = '#e74c3c';
        } else {
            alertIcon.classList.add('fa-info');
            document.querySelector('.alert-icon-circle').style.backgroundColor = '#e3f2fd';
            document.querySelector('.alert-icon-circle').style.color = '#3498db';
        }

        customAlert.classList.add('active');
    };

    if (closeAlertBtn) {
        closeAlertBtn.addEventListener('click', function () {
            customAlert.classList.remove('active');
        });
    }

    // Close alert on backdrop click
    if (customAlert) {
        customAlert.addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    }

    // Override Social Buttons to use Custom Alert
    const socialBtns = document.querySelectorAll('.social-btn');
    socialBtns.forEach(btn => {
        // Remove old onclick attribute
        btn.removeAttribute('onclick');

        btn.addEventListener('click', function () {
            const platform = this.classList.contains('facebook') ? 'Facebook' : 'Google';
            window.showAlert(`${platform} Login`, `Social login with ${platform} is coming soon!`, 'info');
        });
    });

    if (forgotPassForm) {
        forgotPassForm.addEventListener('submit', function (e) {
            e.preventDefault();
            forgotPassModal.classList.remove('active');
            window.showAlert('Email Sent', 'We have sent a password reset link to your email address.', 'success');
            this.reset();
        });
    }

    console.log('Smart Fare Collection App loaded successfully!');
});

// ===== UTILITY FUNCTIONS =====

// Auto-hide messages after 5 seconds
function autoHideMessages() {
    const messages = document.querySelectorAll('.error-message, .success-message');

    messages.forEach(message => {
        // Add auto-hide class after 2 seconds
        setTimeout(() => {
            message.classList.add('auto-hide');
        }, 2000); // Wait 2 seconds before starting fade

        // Remove from DOM after animation completes
        setTimeout(() => {
            if (message.parentNode) {
                message.remove();
            }
        }, 5000); // Total 5 seconds (2s delay + 3s animation)
    });
}

// Close message on click (optional enhancement)
function setupMessageCloseButtons() {
    // Create close buttons for messages
    const messages = document.querySelectorAll('.error-message, .success-message');

    messages.forEach(message => {
        // Check if message already has a close button
        if (!message.querySelector('.message-close')) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'message-close';
            closeBtn.innerHTML = '&times;';
            closeBtn.style.cssText = `
                margin-left: auto;
                background: none;
                border: none;
                color: rgba(255, 255, 255, 0.8);
                font-size: 20px;
                cursor: pointer;
                padding: 0;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                transition: all 0.2s;
            `;

            closeBtn.addEventListener('mouseenter', function () {
                this.style.background = 'rgba(255, 255, 255, 0.2)';
                this.style.color = 'white';
            });

            closeBtn.addEventListener('mouseleave', function () {
                this.style.background = 'none';
                this.style.color = 'rgba(255, 255, 255, 0.8)';
            });

            closeBtn.addEventListener('click', function () {
                message.style.animation = 'fadeOutMessage 0.3s ease forwards';
                setTimeout(() => {
                    if (message.parentNode) {
                        message.remove();
                    }
                }, 300);
            });

            message.appendChild(closeBtn);
        }
    });
}

// Form validation functions
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

// Add touch feedback to buttons
function addTouchFeedback() {
    const buttons = document.querySelectorAll('.btn, .action-card, .nav-item');

    buttons.forEach(button => {
        button.addEventListener('touchstart', function () {
            this.style.transform = 'scale(0.95)';
            this.style.transition = 'transform 0.1s';
        });

        button.addEventListener('touchend', function () {
            this.style.transform = 'scale(1)';
        });

        button.addEventListener('touchcancel', function () {
            this.style.transform = 'scale(1)';
        });
    });
}

// Initialize all features
function initializeApp() {
    autoHideMessages();
    setupMessageCloseButtons();
    addTouchFeedback();
}

// Initialize when DOM is fully loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApp);
} else {
    initializeApp();
}