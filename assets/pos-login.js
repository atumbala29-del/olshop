// Modern Login Page Enhancement
(function() {
    'use strict';

    const form = document.querySelector('.signin form');
    if (!form) return;

    const passwordInput = form.querySelector('input[type="password"]');
    const submitButton = form.querySelector('button[type="submit"]');

    // Password visibility toggle
    if (passwordInput) {
        const wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        passwordInput.parentNode.insertBefore(wrapper, passwordInput);
        wrapper.appendChild(passwordInput);

        const toggleButton = document.createElement('button');
        toggleButton.type = 'button';
        toggleButton.className = 'password-toggle';
        toggleButton.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
        toggleButton.setAttribute('aria-label', 'Tampilkan kata sandi');
        wrapper.appendChild(toggleButton);

        toggleButton.addEventListener('click', function() {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleButton.innerHTML = isPassword
                ? '<i class="fa-regular fa-eye-slash" aria-hidden="true"></i>'
                : '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
            toggleButton.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            passwordInput.focus();
        });
    }

    // Loading state on submit
    form.addEventListener('submit', function(e) {
        if (submitButton && !submitButton.disabled) {
            const originalText = submitButton.innerHTML;
            submitButton.disabled = true;
            submitButton.innerHTML = 'Memproses<span class="spinner"></span>';

            // Re-enable if form validation fails (browser native validation)
            setTimeout(function() {
                if (!form.checkValidity()) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalText;
                }
            }, 100);
        }
    });

    // Auto-focus username on load
    const usernameInput = form.querySelector('input[name="username"]');
    if (usernameInput && !usernameInput.value) {
        setTimeout(function() {
            usernameInput.focus();
        }, 300);
    }

    // Shake animation on error
    const errorAlert = document.querySelector('.signin .alert-danger');
    if (errorAlert && passwordInput) {
        passwordInput.focus();
        passwordInput.select();
    }

    // Enter key optimization - ensure form submits properly
    form.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            const activeElement = document.activeElement;
            if (activeElement && activeElement.tagName === 'INPUT') {
                e.preventDefault();
                form.requestSubmit();
            }
        }
    });

    // Clear error message on input
    const inputs = form.querySelectorAll('input');
    inputs.forEach(function(input) {
        input.addEventListener('input', function() {
            if (errorAlert) {
                errorAlert.style.opacity = '0';
                errorAlert.style.maxHeight = '0';
                errorAlert.style.marginBottom = '0';
                errorAlert.style.overflow = 'hidden';
                setTimeout(function() {
                    if (errorAlert.parentNode) {
                        errorAlert.parentNode.removeChild(errorAlert);
                    }
                }, 300);
            }
        });
    });

    // Add subtle parallax effect on mouse move
    const loginPage = document.querySelector('.login-page');
    const signin = document.querySelector('.signin');

    if (loginPage && signin && window.matchMedia('(min-width: 768px)').matches) {
        loginPage.addEventListener('mousemove', function(e) {
            const xAxis = (window.innerWidth / 2 - e.pageX) / 50;
            const yAxis = (window.innerHeight / 2 - e.pageY) / 50;
            signin.style.transform = `rotateY(${xAxis}deg) rotateX(${yAxis}deg)`;
        });

        loginPage.addEventListener('mouseleave', function() {
            signin.style.transform = 'rotateY(0deg) rotateX(0deg)';
        });

        signin.style.transition = 'transform 0.3s ease';
    }

})();
