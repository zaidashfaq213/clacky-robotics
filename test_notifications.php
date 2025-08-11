<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentLang = $_SESSION['language'] ?? 'en';
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Notifications & Responsive Design</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/feed.css">
    <style>
        .test-section {
            background: #1f2937;
            margin: 20px;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #374151;
        }
        .test-button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin: 5px;
        }
        .test-button:hover {
            background: var(--primary-dark);
        }
        .responsive-test {
            background: #374151;
            padding: 15px;
            margin: 10px 0;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    <div id="app">
        <div class="test-section">
            <h2>🧪 Test Notifications & Responsive Design</h2>
            
            <div class="responsive-test">
                <h3>📱 Responsive Design Test</h3>
                <p>Current screen width: <span id="screenWidth"></span>px</p>
                <p>Device type: <span id="deviceType"></span></p>
                <p>Try resizing your browser window to see responsive changes!</p>
            </div>
            
            <div class="responsive-test">
                <h3>🔔 Notification System Test</h3>
                <button class="test-button" onclick="testNotification('like', 'John liked your video!')">
                    Test Like Notification
                </button>
                <button class="test-button" onclick="testNotification('comment', 'Sarah commented on your video!')">
                    Test Comment Notification
                </button>
                <button class="test-button" onclick="testNotification('follow', 'Mike started following you!')">
                    Test Follow Notification
                </button>
                <button class="test-button" onclick="testNotification('message', 'You have 3 new messages!')">
                    Test Message Notification
                </button>
            </div>
            
            <div class="responsive-test">
                <h3>💬 Chat Modal Test</h3>
                <button class="test-button" onclick="testChatModal()">
                    Test Chat Modal
                </button>
            </div>
            
            <div class="responsive-test">
                <h3>📊 API Test</h3>
                <button class="test-button" onclick="testUnreadCount()">
                    Test Unread Count API
                </button>
                <div id="apiResult"></div>
            </div>
            
            <div class="responsive-test">
                <h3>🔗 Navigation</h3>
                <a href="feed.php" class="test-button" style="text-decoration: none; display: inline-block;">
                    Back to Feed
                </a>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div id="notificationToast" class="notification-toast">
        <div class="notification-content">
            <i class="notification-icon"></i>
            <span class="notification-text"></span>
        </div>
    </div>

    <!-- Test Chat Modal -->
    <div id="testChatModal" class="modal">
        <div class="modal-content">
            <div class="chat-header">
                <h3>Test Chat</h3>
                <button class="close-btn" onclick="closeTestModal()"><i class="fas fa-times"></i></button>
            </div>
            <div style="padding: 20px; background: #111827; flex: 1;">
                <p>This is a test chat modal to verify responsive design.</p>
                <p>Try resizing your browser to see how it adapts!</p>
            </div>
            <form style="display: flex; gap: 10px; padding: 15px; border-top: 1px solid #374151;">
                <input type="text" placeholder="Type a test message..." style="flex: 1; padding: 10px; border-radius: 20px; border: 1px solid #374151; background: #374151; color: white;">
                <button type="button" style="padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 20px;">Send</button>
            </form>
        </div>
    </div>

    <script>
        // Update screen info
        function updateScreenInfo() {
            const width = window.innerWidth;
            const height = window.innerHeight;
            document.getElementById('screenWidth').textContent = width;
            
            let deviceType = 'Desktop';
            if (width <= 480) deviceType = 'Mobile (Small)';
            else if (width <= 768) deviceType = 'Mobile';
            else if (width <= 1024) deviceType = 'Tablet';
            
            document.getElementById('deviceType').textContent = deviceType;
        }
        
        // Test notification system
        function testNotification(type, message) {
            const toast = document.getElementById('notificationToast');
            const icon = toast.querySelector('.notification-icon');
            const text = toast.querySelector('.notification-text');
            
            // Set icon based on type
            icon.className = 'notification-icon fas';
            switch(type) {
                case 'like':
                    icon.classList.add('fa-heart');
                    break;
                case 'comment':
                    icon.classList.add('fa-comment');
                    break;
                case 'follow':
                    icon.classList.add('fa-user-plus');
                    break;
                case 'message':
                    icon.classList.add('fa-envelope');
                    break;
                default:
                    icon.classList.add('fa-bell');
            }
            
            text.textContent = message;
            toast.classList.add('show', type);
            
            setTimeout(() => {
                toast.classList.remove('show', type);
            }, 3000);
        }
        
        // Test chat modal
        function testChatModal() {
            document.getElementById('testChatModal').style.display = 'flex';
        }
        
        function closeTestModal() {
            document.getElementById('testChatModal').style.display = 'none';
        }
        
        // Test API
        async function testUnreadCount() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Testing API...';
            
            try {
                const response = await fetch('./api/get_unread_count.php');
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `✅ API Success! Unread count: ${data.unread_count}`;
                } else {
                    resultDiv.innerHTML = `❌ API Error: ${data.message}`;
                }
            } catch (err) {
                resultDiv.innerHTML = `❌ Network Error: ${err.message}`;
            }
        }
        
        // Close modal when clicking outside
        document.getElementById('testChatModal').addEventListener('click', (e) => {
            if (e.target.id === 'testChatModal') {
                closeTestModal();
            }
        });
        
        // Initialize
        updateScreenInfo();
        window.addEventListener('resize', updateScreenInfo);
        
        // Test responsive layout function
        function handleResponsiveLayout() {
            const isMobile = window.innerWidth <= 768;
            const isTablet = window.innerWidth <= 1024;
            
            const modals = document.querySelectorAll('.modal-content');
            modals.forEach(modal => {
                if (isMobile) {
                    modal.style.width = '95%';
                    modal.style.maxHeight = '90vh';
                } else if (isTablet) {
                    modal.style.width = '80%';
                    modal.style.maxHeight = '85vh';
                } else {
                    modal.style.width = '500px';
                    modal.style.maxHeight = '80vh';
                }
            });
        }
        
        window.addEventListener('load', handleResponsiveLayout);
        window.addEventListener('resize', handleResponsiveLayout);
    </script>
</body>
</html> 