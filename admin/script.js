document.addEventListener('DOMContentLoaded', () => {
  const loginForm = document.getElementById('adminLoginForm');
  const emailInput = document.getElementById('adminEmail');
  const passwordInput = document.getElementById('adminPassword');
  const errorText = document.getElementById('loginError');

  // Hardcoded credentials
  const adminEmail = 'admin@example.com';
  const adminPassword = 'admin123';

  if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (emailInput.value === adminEmail && passwordInput.value === adminPassword) {
        try {
          // Set session via AJAX
          const response = await fetch('login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'set_session=true'
          });
          const result = await response.json();

          if (result.success) {
            localStorage.setItem('adminLoggedIn', 'true'); // Optional, for compatibility
            window.location.href = 'dashboard.php';
          } else {
            errorText.textContent = 'Failed to set session';
          }
        } catch (err) {
          console.error('Login error:', err);
          errorText.textContent = 'Login failed';
        }
      } else {
        errorText.textContent = 'Invalid credentials';
      }
    });
  }

  // Redirect if not logged in
  if (window.location.pathname.includes('dashboard.php')) {
    if (!localStorage.getItem('adminLoggedIn')) {
      window.location.href = 'login.php';
    }
  }
});