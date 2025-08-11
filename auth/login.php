<?php
session_start();
require '../includes/config.php';
require '../includes/languages.php';

$currentLang = getCurrentLanguage();

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($email && $password) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                $_SESSION['user_language'] = $user['language'] ?? 'en';
                
                echo "<script>
                    alert('" . getText('login_success', $currentLang) . "');
                    window.location.href = '../feed.php';
                </script>";
                exit;
            } else {
                $error = getText('invalid_email_password', $currentLang);
            }
        } catch (Exception $e) {
            $error = getText('invalid_email_password', $currentLang);
        }
    } else {
        $error = getText('all_fields_required', $currentLang);
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getText('welcome_back', $currentLang); ?> - Clacky</title>
    <link rel="shortcut icon" href="../assets/images/logo.jpg" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: block;
        }
        
        h2 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #fff;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .signup-link {
            margin-top: 20px;
            color: #666;
        }
        
        .signup-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .signup-link a:hover {
            text-decoration: underline;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }
        
        .language-selector {
            margin-bottom: 20px;
        }
        
        .language-selector select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <img src="../assets/images/logo.jpg" alt="Clacky Logo" class="logo">
        
        <h2><?php echo getText('welcome_back', $currentLang); ?></h2>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="language-selector">
                <label for="language"><?php echo getText('select_language', $currentLang); ?></label>
                <select id="language" name="language" onchange="changeLanguage(this.value)">
                    <option value="en" <?php echo $currentLang === 'en' ? 'selected' : ''; ?>>
                        <?php echo getText('english', $currentLang); ?>
                    </option>
                    <option value="fr" <?php echo $currentLang === 'fr' ? 'selected' : ''; ?>>
                        <?php echo getText('french', $currentLang); ?>
                    </option>
                    <option value="ht" <?php echo $currentLang === 'ht' ? 'selected' : ''; ?>>
                        <?php echo getText('haitian_creole', $currentLang); ?>
                    </option>
                    <option value="sp" <?php echo $currentLang === 'sp' ? 'selected' : ''; ?>>
                        <?php echo getText('spanish', $currentLang); ?>
                    </option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="email"><?php echo getText('email_address', $currentLang); ?></label>
                <input type="email" id="email" name="email" 
                       placeholder="<?php echo getText('email_address', $currentLang); ?>" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="password"><?php echo getText('password', $currentLang); ?></label>
                <input type="password" id="password" name="password" 
                       placeholder="<?php echo getText('password', $currentLang); ?>" 
                       required>
            </div>
            
            <button type="submit" class="login-btn">
                <?php echo getText('login', $currentLang); ?>
            </button>
        </form>
        
        <div class="signup-link">
            <p><?php echo getText('dont_have_account', $currentLang); ?> 
               <a href="signup.php"><?php echo getText('sign_up_link', $currentLang); ?></a>
            </p>
        </div>
    </div>

    <script>
        function changeLanguage(lang) {
            fetch('change_language.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'language=' + lang
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    console.error('Language change failed:', data.message);
                }
            }).catch(error => {
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>