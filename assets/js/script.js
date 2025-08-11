// ========== SPLASH SCREEN REDIRECT ==========
window.addEventListener('load', () => {
  if (document.body.classList.contains('splash-body')) {
    setTimeout(() => {
      window.location.href = "auth/signup.php";
    }, 3000);
  }
});
