<?php
session_start();
require './includes/config.php';
require './includes/languages.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: auth/login.php");
    exit;
}

$user_email = $_SESSION['user']['email'];
$currentLang = getCurrentLanguage();

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$user_email]);
$currentUser = $stmt->fetch();

// Handle report submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'report_video') {
    header('Content-Type: application/json');
    $video_id = $_POST['video_id'] ?? 0;
    $reason = $_POST['reason'] ?? '';
    
    if ($video_id && $reason && $currentUser) {
        try {
            $stmt = $pdo->prepare("INSERT INTO reports (reported_by_id, reason, content_type, content_id, status) VALUES (?, ?, 'video', ?, 'pending')");
            $stmt->execute([$currentUser['id'], $reason, $video_id]);
            echo json_encode(['success' => true, 'message' => getText('report_submitted', $currentLang)]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => getText('invalid_report', $currentLang)]);
    }
    exit;
}

// Fetch all videos for feed (randomized like TikTok)
$videosStmt = $pdo->query("SELECT videos.*, users.username, users.profile_pic FROM videos JOIN users ON videos.user_id = users.id ORDER BY RAND()");
$videos = $videosStmt->fetchAll();

// Fetch counts for profile stats
$followersStmt = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE user_id = ?");
$followersStmt->execute([$currentUser['id']]);
$followersCount = $followersStmt->fetchColumn();

$followingStmt = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE follower_id = ?");
$followingStmt->execute([$currentUser['id']]);
$followingCount = $followingStmt->fetchColumn();

$likesStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id IN (SELECT id FROM videos WHERE user_id = ?)");
$likesStmt->execute([$currentUser['id']]);
$likesCount = $likesStmt->fetchColumn();

// Get liked videos for current user
$likedStmt = $pdo->prepare("SELECT video_id FROM likes WHERE user_id = ?");
$likedStmt->execute([$currentUser['id']]);
$likedVideos = $likedStmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="./assets/images/logo.jpg" type="image/x-icon">
    <title>Clacky Feed</title>
    <link rel="stylesheet" href="./assets/css/feed.css" />
    <link rel="stylesheet" href="./assets/css/messages.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body class="splash-body">
<div id="app">
    <!-- Language Selector -->
    <div class="lang-selector-main">
        <select id="langSelect" onchange="changeLanguage(this.value)">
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

    <!-- Search Bar -->
    <div class="search-bar-main">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="<?php echo getText('search_placeholder', $currentLang); ?>" />
            <button id="searchBtn">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </div>

    <!-- Feed -->
    <div class="page page-feed active">
        <?php foreach ($videos as $video): ?>
            <div class="video-card" 
                 data-video-id="<?= htmlspecialchars($video['id']) ?>" 
                 data-uploader-id="<?= htmlspecialchars($video['user_id']) ?>">
                
                <!-- Instagram-style profile header at top -->
                <div class="profile-follow">
                    <img src="<?= htmlspecialchars($video['profile_pic'] ?: 'default-pic.jpg') ?>" class="profile-pic" style="cursor:pointer;" />
                    <span class="username">@<?= htmlspecialchars($video['username']) ?></span>
                    <?php if ($video['user_id'] != $currentUser['id']): ?>
                        <button class="follow-btn">
                            <span class="follow-text"><?php echo getText('follow', $currentLang); ?></span>
                            <span class="follow-icon">+</span>
                        </button>
                    <?php endif; ?>
                </div>
                
                <!-- Video container -->
                <div class="video-container">
                    <video src="<?= htmlspecialchars($video['video_path']) ?>" loop playsinline></video>
                </div>
                
                <!-- Instagram-style actions below video -->
                <div class="video-actions">
                    <i class="fas fa-heart action-icon<?= in_array($video['id'], $likedVideos) ? ' liked' : '' ?>" 
                       data-action="like" data-video-id="<?= htmlspecialchars($video['id']) ?>"></i>
                    <span class="like-count"><?php
                        $likeCountStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id = ?");
                        $likeCountStmt->execute([$video['id']]);
                        $likeCount = $likeCountStmt->fetchColumn();
                        echo $likeCount;
                    ?></span>
                    <i class="fas fa-comment action-icon" data-action="comment" data-video-id="<?= htmlspecialchars($video['id']) ?>"></i>
                    <span class="comment-count"><?php
                        $commentCountStmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE video_id = ?");
                        $commentCountStmt->execute([$video['id']]);
                        $commentCount = $commentCountStmt->fetchColumn();
                        echo $commentCount;
                    ?></span>
                    <i class="fas fa-share action-icon" data-action="share" data-video-id="<?= htmlspecialchars($video['id']) ?>"></i>
                    <i class="fas fa-flag action-icon" data-action="report" data-video-id="<?= htmlspecialchars($video['id']) ?>"></i>
                </div>
                
                <!-- Video caption and hashtags -->
                <div class="video-caption">
                    <p><?= htmlspecialchars($video['title'] . ' ' . $video['hashtags']) ?></p>
                </div>
                
                <!-- Video views count -->
                <div class="video-views"><?php echo getText('views', $currentLang); ?>: <?= htmlspecialchars($video['views'] ?? 0) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Comment Modal -->
    <div id="commentModal" class="modal">
        <div class="modal-content">
            <button id="closeCommentModal" class="close-btn"><i class="fas fa-times"></i></button>
            <h3><?php echo getText('comments', $currentLang); ?></h3>
            <div id="commentsList"></div>
            <form id="addCommentForm">
                <input type="text" id="commentInput" name="comment" placeholder="<?php echo getText('add_comment', $currentLang); ?>" required>
                <button type="submit"><?php echo getText('post', $currentLang); ?></button>
                <button type="button" id="cancelCommentBtn"><?php echo getText('cancel', $currentLang); ?></button>
            </form>
        </div>
    </div>

    <!-- Report Modal -->
    <div id="reportModal" class="modal">
        <form class="modal-content" id="reportForm">
            <h2><?php echo getText('report_video', $currentLang); ?></h2>
            <input type="hidden" name="video_id" id="reportVideoId" />
            <label><?php echo getText('reason_for_report', $currentLang); ?></label>
            <textarea name="reason" id="reportReason" placeholder="<?php echo getText('enter_reason', $currentLang); ?>" required></textarea>
            <div class="modal-actions">
                <button type="submit"><?php echo getText('submit_report', $currentLang); ?></button>
                <button type="button" onclick="closeReportModal()"><?php echo getText('cancel', $currentLang); ?></button>
            </div>
        </form>
    </div>

    <!-- Chat Modal -->
    <div id="chatModal" class="modal">
        <div class="modal-content">
            <div class="chat-header">
                <h3 id="chatWithUser"><?php echo getText('chat_with', $currentLang); ?> @<span id="chatUsername"></span></h3>
                <button id="closeChatModal" class="close-btn"><i class="fas fa-times"></i></button>
            </div>
            <div id="chatMessages" class="chat-messages"></div>
            <form id="sendMessageForm">
                <input type="hidden" id="chatReceiverId" name="receiver_id">
                <input type="text" id="messageInput" name="message_text" placeholder="<?php echo getText('type_message', $currentLang); ?>" required>
                <button type="submit"><?php echo getText('send', $currentLang); ?></button>
            </form>
        </div>
    </div>

    <!-- Notification Toast -->
    <div id="notificationToast" class="notification-toast">
        <div class="notification-content">
            <i class="notification-icon"></i>
            <span class="notification-text"></span>
        </div>
    </div>

    <!-- Upload -->
    <div class="page page-upload">
        <h2><?php echo getText('upload', $currentLang); ?></h2>
        <form action="upload_video.php" method="post" enctype="multipart/form-data">
            <input type="file" accept="video/*" name="videoFile" required />
            <div id="videoEditSection">
                <input type="text" placeholder="<?php echo getText('add_title', $currentLang); ?>" name="title" required />
                <input type="text" placeholder="<?php echo getText('add_hashtags', $currentLang); ?>" name="hashtags" required />
                <button type="submit" name="uploadBtn"><?php echo getText('upload_btn', $currentLang); ?></button>
            </div>
        </form>
    </div>

    <!-- Activity -->
    <div class="page page-activity">
        <h2><?php echo getText('activity', $currentLang); ?></h2>
        <?php
        // Calculate unread count first
        $unreadCount = 0;
        $unreadStmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM messages 
            WHERE receiver_id = ? AND (is_read = FALSE OR is_read IS NULL) AND is_deleted = FALSE
        ");
        $unreadStmt->execute([$currentUser['id']]);
        $unreadResult = $unreadStmt->fetch();
        $unreadCount = (int)$unreadResult['count'];
        ?>
        <div class="activity-tabs">
            <button class="activity-tab active" data-type="likes"><?php echo getText('likes', $currentLang); ?></button>
            <button class="activity-tab" data-type="comments"><?php echo getText('comments', $currentLang); ?></button>
            <button class="activity-tab" data-type="follows"><?php echo getText('follows', $currentLang); ?></button>
            <button class="activity-tab" data-type="messages">
                <?php echo getText('messages', $currentLang); ?>
                <?php if ($unreadCount > 0): ?>
                    <span class="unread-badge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </button>
        </div>
        
        <div class="activity-lists">
            <ul class="activity-list activity-list-likes active">
                <?php
                $likeStmt = $pdo->prepare("SELECT l.video_id, v.video_path, GROUP_CONCAT(u.username) as usernames, COUNT(*) as total FROM likes l JOIN users u ON l.user_id = u.id JOIN videos v ON l.video_id = v.id WHERE l.video_id IN (SELECT id FROM videos WHERE user_id = ?) GROUP BY l.video_id ORDER BY MAX(l.created_at) DESC LIMIT 20");
                $likeStmt->execute([$currentUser['id']]);
                foreach ($likeStmt as $row) {
                    $usernames = explode(',', $row['usernames']);
                    $mainUser = $usernames[0];
                    $others = count($usernames) - 1;
                    $text = $others > 0
                        ? "<b>$mainUser</b> " . getText('and', $currentLang) . " <b>$others</b> " . ($others > 1 ? getText('others', $currentLang) : getText('other', $currentLang)) . " " . getText('liked_your_video', $currentLang)
                        : "<b>$mainUser</b> " . getText('liked_your_video', $currentLang);
                    $thumb = '<video src="' . htmlspecialchars($row['video_path']) . '" class="activity-thumb" muted playsinline preload="metadata"></video>';
                    echo "<li class=\"activity-item\" data-video-id=\"{$row['video_id']}\">
                            <span class=\"activity-icon\"><i class=\"fas fa-heart\" style=\"color:#ef4444\"></i></span>
                            <span class=\"activity-text\">$text</span>
                            $thumb
                          </li>";
                }
                ?>
            </ul>
            
            <ul class="activity-list activity-list-comments">
                <?php
                $stmt = $pdo->prepare("SELECT c.*, u.username, v.video_path FROM comments c JOIN users u ON c.user_id = u.id JOIN videos v ON c.video_id = v.id WHERE c.video_id IN (SELECT id FROM videos WHERE user_id = ?) ORDER BY c.created_at DESC LIMIT 20");
                $stmt->execute([$currentUser['id']]);
                foreach ($stmt as $row) {
                    $text = "<b>{$row['username']}</b> " . getText('commented', $currentLang) . ": <span class=\"activity-comment\">{$row['comment']}</span>";
                    $thumb = '<video src="' . htmlspecialchars($row['video_path']) . '" class="activity-thumb" muted playsinline preload="metadata"></video>';
                    echo "<li class=\"activity-item\" data-video-id=\"{$row['video_id']}\">
                            <span class=\"activity-icon\"><i class=\"fas fa-comment\" style=\"color:#f97316\"></i></span>
                            <span class=\"activity-text\">$text</span>
                            $thumb
                          </li>";
                }
                ?>
            </ul>
            
            <ul class="activity-list activity-list-follows">
                <?php
                $stmt = $pdo->prepare("SELECT f.*, u.username FROM followers f JOIN users u ON f.follower_id = u.id WHERE f.user_id = ? ORDER BY f.created_at DESC LIMIT 20");
                $stmt->execute([$currentUser['id']]);
                foreach ($stmt as $row) {
                    $text = "<b>{$row['username']}</b> " . getText('followed_you', $currentLang);
                    echo "<li class=\"activity-item\">
                            <span class=\"activity-icon\"><i class=\"fas fa-user-plus\" style=\"color:#3b82f6\"></i></span>
                            <span class=\"activity-text\">$text</span>
                          </li>";
                }
                ?>
            </ul>
            
            <ul class="activity-list activity-list-messages">
                <?php
                $messageStmt = $pdo->prepare("
                    SELECT m.*, u.username, u.profile_pic 
                    FROM messages m 
                    JOIN users u ON m.sender_id = u.id 
                    WHERE m.receiver_id = ? AND m.is_deleted = FALSE 
                    ORDER BY m.created_at DESC LIMIT 20
                ");
                $messageStmt->execute([$currentUser['id']]);
                foreach ($messageStmt as $row) {
                    $isUnread = !isset($row['is_read']) || !$row['is_read'];
                    $unreadClass = $isUnread ? ' unread-message' : '';
                    $text = "<b>{$row['username']}</b> " . getText('sent_message', $currentLang) . ": <span class=\"activity-message\">" . htmlspecialchars(substr($row['message_text'], 0, 50)) . (strlen($row['message_text']) > 50 ? '...' : '') . "</span>";
                    echo "<li class=\"activity-item{$unreadClass}\" data-sender-id=\"{$row['sender_id']}\" data-message-id=\"{$row['id']}\">
                            <span class=\"activity-icon\"><i class=\"fas fa-envelope\" style=\"color:#10b981\"></i></span>
                            <span class=\"activity-text\">$text</span>
                            <button class=\"delete-message-btn\" data-message-id=\"{$row['id']}\">
                                <i class=\"fas fa-trash\" style=\"color:#ef4444\"></i>
                            </button>
                          </li>";
                }
                ?>
            </ul>
        </div>
    </div>

    <!-- Profile -->
    <div class="page page-profile">
        <div class="profile-header">
            <div class="profile-avatar-edit">
                <img src="<?= htmlspecialchars($currentUser['profile_pic'] ?: 'default-pic.jpg') ?>" class="profile-pic-lg" id="profileImage" />
                <input type="file" id="profilePicInput" accept="image/*" hidden />
                <label for="profilePicInput" class="edit-profile-pic">
                    <i class="fas fa-camera"></i>
                </label>
            </div>
            
            <div class="profile-info">
                <h2><?= htmlspecialchars($currentUser['full_name']) ?></h2>
                <h4>@<?= htmlspecialchars($currentUser['username']) ?></h4>
                <p id="userBio" class="user-bio"><?= htmlspecialchars($currentUser['bio'] ?? '') ?></p>
                <button onclick="editBio()"><?php echo getText('edit_profile', $currentLang); ?></button>
            </div>
            
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>

        <div class="profile-stats">
            <div>
                <strong><?= $followersCount ?></strong>
                <span><?php echo getText('followers', $currentLang); ?></span>
            </div>
            <div>
                <strong><?= $followingCount ?></strong>
                <span><?php echo getText('following', $currentLang); ?></span>
            </div>
            <div>
                <strong><?= $likesCount ?></strong>
                <span><?php echo getText('likes_count', $currentLang); ?></span>
            </div>
        </div>

        <div class="profile-videos">
            <?php
            $userVideos = $pdo->prepare("SELECT * FROM videos WHERE user_id = ?");
            $userVideos->execute([$currentUser['id']]);
            foreach ($userVideos as $uvideo):
                $videoSrc = htmlspecialchars($uvideo['video_path']);
                $videoId = (int)$uvideo['id'];
                $views = (int)$uvideo['views'];
            ?>
                <div class="video-box" style="position:relative;">
                    <div style="position:relative;">
                        <video src="<?= $videoSrc ?>" loop playsinline preload="metadata"
                               style="width:120px;height:180px;object-fit:cover;border-radius:10px;border:1px solid #4b5563;"
                               poster=""
                               onloadeddata="if(this.readyState>=2){this.currentTime=1;this.pause();}">
                        </video>
                    </div>
                    <span class="video-views">
                        <?php echo getText('views', $currentLang); ?>: <?= $views ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="editProfileModal" class="modal">
            <form class="modal-content" action="update_profile.php" method="post" enctype="multipart/form-data">
                <h2><?php echo getText('edit_profile', $currentLang); ?></h2>
                <label><?php echo getText('name', $currentLang); ?></label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($currentUser['full_name']) ?>" required />
                <label><?php echo getText('username', $currentLang); ?></label>
                <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" required />
                <label><?php echo getText('bio', $currentLang); ?></label>
                <textarea name="bio" rows="3"><?= htmlspecialchars($currentUser['bio'] ?? '') ?></textarea>
                <label><?php echo getText('profile_picture', $currentLang); ?></label>
                <input type="file" name="profile_pic" accept="image/*" />
                <img id="modalProfilePreview" src="<?= htmlspecialchars($currentUser['profile_pic'] ?: 'default-pic.jpg') ?>" alt="Preview" />
                <div class="modal-actions">
                    <button type="submit" name="saveProfile"><?php echo getText('save', $currentLang); ?></button>
                    <button type="button" onclick="closeEditModal()"><?php echo getText('cancel', $currentLang); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Project Zone (Altered to redirect to robotic interface) -->
    <div class="page page-projects">
        <h2><?php echo getText('project_zone', $currentLang); ?></h2>
        <div class="robot-interface-entry">
            <button class="robot-entry-btn" onclick="window.location.href='robot_lab.php'">
                <i class="fas fa-robot fa-3x"></i>
                <span>Enter Interactive Robot Lab</span>
            </button>
        </div>
        
        <div id="projectList" class="project-list"></div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <i class="fas fa-home nav-icon active" data-tab="feed"></i>
        <i class="fas fa-bolt nav-icon" data-tab="activity"></i>
        <i class="fas fa-plus-circle nav-icon" data-tab="upload"></i>
        <i class="fas fa-tools nav-icon" data-tab="projects"></i>
        <i class="fas fa-user nav-icon" data-tab="profile"></i>
    </nav>
</div>

<script src="./assets/js/feed.js"></script>
</body>
</html>