<?php
session_start();

// Handle session setting for AJAX call
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_session'])) {
    header('Content-Type: application/json');
    $_SESSION['user'] = [
        'email' => 'admin@example.com',
        'is_admin' => true
    ];
    echo json_encode(['success' => true]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login</title>
  <link rel="stylesheet" href="style.css" />
  <script defer src="script.js"></script>
</head>
<body class="login-body">
  <div class="login-container">
    <h2>Admin Login</h2>
    <form id="adminLoginForm">
      <input type="email" id="adminEmail" placeholder="Admin Email" required />
      <input type="password" id="adminPassword" placeholder="Password" required />
      <button type="submit">Login</button>
      <p id="loginError" class="error-text"></p>
    </form>
  </div>
</body>
</html>