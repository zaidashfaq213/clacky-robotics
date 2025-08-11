<?php
session_start();
require './includes/config.php';
require './includes/languages.php';

$currentLang = getCurrentLanguage();
$isLoggedIn = isset($_SESSION['user']);
$currentUser = null;

if ($isLoggedIn) {
    $user_email = $_SESSION['user']['email'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$user_email]);
    $currentUser = $stmt->fetch();
}

// Handle project saving (only for logged-in users)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_project') {
    header('Content-Type: application/json');
    
    if (!$isLoggedIn) {
        echo json_encode(['success' => false, 'message' => 'Please log in to save projects']);
        exit;
    }
    
    $project_name = $_POST['project_name'] ?? '';
    $robot_config = $_POST['robot_config'] ?? '';
    
    if ($project_name && $robot_config) {
        try {
            // Create robot_projects table if it doesn't exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS robot_projects (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                project_name VARCHAR(255) NOT NULL,
                robot_config TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )");
            
            $stmt = $pdo->prepare("INSERT INTO robot_projects (user_id, project_name, robot_config) VALUES (?, ?, ?)");
            $stmt->execute([$currentUser['id'], $project_name, $robot_config]);
            echo json_encode(['success' => true, 'message' => 'Project saved successfully!']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error saving project: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Project name and configuration required']);
    }
    exit;
}

// Handle loading user projects
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'load_projects') {
    header('Content-Type: application/json');
    
    if (!$isLoggedIn) {
        echo json_encode(['success' => false, 'projects' => []]);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM robot_projects WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$currentUser['id']]);
        $projects = $stmt->fetchAll();
        echo json_encode(['success' => true, 'projects' => $projects]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'projects' => []]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Robot Lab - Clacky</title>
    <link rel="stylesheet" href="./assets/css/robot_lab.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="robot-lab-container">
        <!-- Header -->
        <header class="lab-header">
            <div class="header-left">
                <a href="feed.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Feed
                </a>
                <h1><i class="fas fa-robot"></i> Interactive Robot Lab</h1>
            </div>
            <div class="header-right">
                <?php if ($isLoggedIn): ?>
                    <span class="user-info">Welcome, <?= htmlspecialchars($currentUser['username']) ?>!</span>
                    <button id="saveProjectBtn" class="save-btn">
                        <i class="fas fa-save"></i> Save Project
                    </button>
                    <button id="loadProjectBtn" class="load-btn">
                        <i class="fas fa-folder-open"></i> Load Project
                    </button>
                <?php else: ?>
                    <span class="guest-info">
                        <i class="fas fa-info-circle"></i>
                        Guest Mode - <a href="auth/login.php">Login</a> to save projects
                    </span>
                <?php endif; ?>
            </div>
        </header>

        <!-- Main Lab Area -->
        <div class="lab-main">
            <!-- Robot Library Panel -->
            <div class="robot-library">
                <h3><i class="fas fa-th-large"></i> Robot Library</h3>
                
                <!-- Robot Models -->
                <div class="library-section">
                    <h4>Robot Models</h4>
                    <div class="robot-models">
                        <div class="robot-item" data-type="car" data-model="small-car">
                            <div class="robot-preview car-robot"></div>
                            <span>Small Car</span>
                        </div>
                        <div class="robot-item" data-type="walker" data-model="walking-robot">
                            <div class="robot-preview walker-robot"></div>
                            <span>Walking Robot</span>
                        </div>
                        <div class="robot-item" data-type="arm" data-model="robot-arm">
                            <div class="robot-preview arm-robot"></div>
                            <span>Robot Arm</span>
                        </div>
                        <div class="robot-item" data-type="led" data-model="led-robot">
                            <div class="robot-preview led-robot"></div>
                            <span>LED Robot</span>
                        </div>
                    </div>
                </div>

                <!-- Robot Parts -->
                <div class="library-section">
                    <h4>Robot Parts</h4>
                    <div class="robot-parts">
                        <div class="part-item" data-part="head">
                            <div class="part-preview head-part"></div>
                            <span>Head</span>
                        </div>
                        <div class="part-item" data-part="body">
                            <div class="part-preview body-part"></div>
                            <span>Body</span>
                        </div>
                        <div class="part-item" data-part="arms">
                            <div class="part-preview arms-part"></div>
                            <span>Arms</span>
                        </div>
                        <div class="part-item" data-part="wheels">
                            <div class="part-preview wheels-part"></div>
                            <span>Wheels</span>
                        </div>
                        <div class="part-item" data-part="sensors">
                            <div class="part-preview sensors-part"></div>
                            <span>Sensors</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workspace -->
            <div class="workspace">
                <div class="workspace-header">
                    <h3><i class="fas fa-cogs"></i> Robot Workspace</h3>
                    <div class="workspace-controls">
                        <button id="clearWorkspace" class="clear-btn">
                            <i class="fas fa-trash"></i> Clear
                        </button>
                    </div>
                </div>
                <div id="robotCanvas" class="robot-canvas">
                    <div class="drop-zone">
                        <i class="fas fa-plus-circle"></i>
                        <p>Drag robot models or parts here to start building!</p>
                    </div>
                </div>
            </div>

            <!-- Control Panel -->
            <div class="control-panel">
                <h3><i class="fas fa-gamepad"></i> Robot Controls</h3>
                
                <!-- Motion Controls -->
                <div class="control-section">
                    <h4>Motion Control</h4>
                    <div class="motion-controls">
                        <button class="control-btn" data-action="forward">
                            <i class="fas fa-arrow-up"></i> Forward
                        </button>
                        <button class="control-btn" data-action="backward">
                            <i class="fas fa-arrow-down"></i> Backward
                        </button>
                        <button class="control-btn" data-action="left">
                            <i class="fas fa-arrow-left"></i> Left
                        </button>
                        <button class="control-btn" data-action="right">
                            <i class="fas fa-arrow-right"></i> Right
                        </button>
                        <button class="control-btn" data-action="jump">
                            <i class="fas fa-arrow-up"></i> Jump
                        </button>
                        <button class="control-btn" data-action="rotate">
                            <i class="fas fa-sync-alt"></i> Rotate
                        </button>
                    </div>
                </div>

                <!-- Effects Controls -->
                <div class="control-section">
                    <h4>Effects</h4>
                    <div class="effects-controls">
                        <div class="color-control">
                            <label>Color:</label>
                            <input type="color" id="robotColor" value="#ff6b6b">
                        </div>
                        <button class="control-btn" data-action="led-on">
                            <i class="fas fa-lightbulb"></i> LED On
                        </button>
                        <button class="control-btn" data-action="led-off">
                            <i class="fas fa-lightbulb"></i> LED Off
                        </button>
                        <button class="control-btn" data-action="sound">
                            <i class="fas fa-volume-up"></i> Sound
                        </button>
                    </div>
                </div>

                <!-- Mission Controls -->
                <div class="control-section">
                    <h4>Robot Missions</h4>
                    <div class="mission-controls">
                        <button class="mission-btn" data-mission="push-object">
                            <i class="fas fa-cube"></i> Push Object
                        </button>
                        <button class="mission-btn" data-mission="led-sequence">
                            <i class="fas fa-magic"></i> LED Sequence
                        </button>
                        <button class="mission-btn" data-mission="maze-solver">
                            <i class="fas fa-route"></i> Solve Maze
                        </button>
                        <button class="mission-btn" data-mission="dance">
                            <i class="fas fa-music"></i> Dance Mode
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mission Area -->
        <div class="mission-area">
            <h3><i class="fas fa-target"></i> Mission Zone</h3>
            <div id="missionCanvas" class="mission-canvas">
                <div class="mission-objects">
                    <!-- Mission objects will be dynamically added here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Save Project Modal -->
    <div id="saveModal" class="modal">
        <div class="modal-content">
            <h3>Save Robot Project</h3>
            <input type="text" id="projectNameInput" placeholder="Enter project name...">
            <div class="modal-actions">
                <button id="confirmSave" class="save-btn">Save</button>
                <button id="cancelSave" class="cancel-btn">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Load Project Modal -->
    <div id="loadModal" class="modal">
        <div class="modal-content">
            <h3>Load Robot Project</h3>
            <div id="projectsList" class="projects-list">
                <!-- Projects will be loaded here -->
            </div>
            <div class="modal-actions">
                <button id="cancelLoad" class="cancel-btn">Cancel</button>
            </div>
        </div>
    </div>

    <script src="./assets/js/robotlab.js"></script>
    <script>
        // Pass PHP variables to JavaScript
        window.isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
        window.currentUserId = <?php echo $isLoggedIn ? $currentUser['id'] : 'null'; ?>;
    </script>
</body>
</html>