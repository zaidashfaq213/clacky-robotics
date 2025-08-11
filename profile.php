<?php
session_start();
require './includes/config.php';
require './includes/languages.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: feed.php");
    exit;
}

$user_id = $_GET['id'];
$currentUserId = $_SESSION['user']['id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    header("Location: feed.php");
    exit;
}

// Fetch counts for profile stats
$followersStmt = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE user_id = ?");
$followersStmt->execute([$user_id]);
$followersCount = $followersStmt->fetchColumn();

$followingStmt = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE follower_id = ?");
$followingStmt->execute([$user_id]);
$followingCount = $followingStmt->fetchColumn();

$likesStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id IN (SELECT id FROM videos WHERE user_id = ?)");
$likesStmt->execute([$user_id]);
$likesCount = $likesStmt->fetchColumn();

// Check follow status
$followCheckStmt = $pdo->prepare("SELECT * FROM followers WHERE follower_id = ? AND user_id = ?");
$followCheckStmt->execute([$currentUserId, $user_id]);
$isFollowing = $followCheckStmt->fetch() ? true : false;

$currentLang = $_SESSION['user']['language'] ?? 'en';
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLang); ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="./assets/images/logo.jpg" type="image/x-icon">
    <title>@<?php echo htmlspecialchars($profileUser['username']); ?>'s Profile</title>
    <link rel="stylesheet" href="./assets/css/profile.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <script defer src="./assets/js/feed.js"></script>
</head>
<body class="splash-body">
<div id="app">
    <!-- Language Selector -->
    <div class="lang-selector-main">
        <select id="langSelect" onchange="changeLanguage(this.value)">
            <option value="en" <?php echo $currentLang === 'en' ? 'selected' : ''; ?>>
                <?php echo getText('english', $currentLang) ?: 'English'; ?>
            </option>
            <option value="fr" <?php echo $currentLang === 'fr' ? 'selected' : ''; ?>>
                <?php echo getText('french', $currentLang) ?: 'Français'; ?>
            </option>
            <option value="ht" <?php echo $currentLang === 'ht' ? 'selected' : ''; ?>>
                <?php echo getText('haitian_creole', $currentLang) ?: 'Kreyòl Ayisyen'; ?>
            </option>
            <option value="sp" <?php echo $currentLang === 'sp' ? 'selected' : ''; ?>>
                <?php echo getText('spanish', $currentLang) ?: 'Español'; ?>
            </option>
        </select>
    </div>
    <div class="page page-profile active">
        <div class="profile-header">
            <div class="profile-info">
                <div class="profile-avatar-edit">
                    <img src="<?php echo htmlspecialchars($profileUser['profile_pic'] ?: 'default-pic.jpg'); ?>" class="profile-pic-lg" />
                </div>
                <h2 class="profile-name"><?php echo htmlspecialchars($profileUser['full_name']); ?></h2>
                <h4 class="profile-username">@<?php echo htmlspecialchars($profileUser['username']); ?></h4>
                <p class="user-bio"><?php echo htmlspecialchars($profileUser['bio'] ?? ''); ?></p>
                <div class="profile-buttons">
                    <?php if ($user_id != $currentUserId): ?>
                        <button class="follow-btn <?php echo $isFollowing ? 'following' : ''; ?>" data-user-id="<?php echo $profileUser['id']; ?>">
                            <?php echo $isFollowing ? getText('following', $currentLang) : getText('follow', $currentLang); ?>
                        </button>
                        <button class="message-btn" onclick="window.location.href='./messages.php?user_id=<?php echo $profileUser['id']; ?>'">
                            <?php echo getText('message', $currentLang); ?>
                        </button>
                    <?php endif; ?>
                    <button class="share-profile-btn" data-user-id="<?php echo $profileUser['id']; ?>">
                        <?php echo getText('share_profile', $currentLang); ?>
                    </button>
                </div>
            </div>
            <a href="feed.php" class="back-btn"><i class="fas fa-chevron-left"></i></a>
        </div>

        <div class="profile-stats">
            <div><strong class="follower-count"><?php echo $followersCount; ?></strong><span><?php echo getText('followers', $currentLang); ?></span></div>
            <div><strong><?php echo $followingCount; ?></strong><span><?php echo getText('following', $currentLang); ?></span></div>
            <div><strong><?php echo $likesCount; ?></strong><span><?php echo getText('likes_count', $currentLang); ?></span></div>
        </div>

        <div class="profile-videos">
            <?php
            $userVideos = $pdo->prepare("SELECT * FROM videos WHERE user_id = ?");
            $userVideos->execute([$user_id]);
            foreach ($userVideos as $uvideo):
            ?>
                <div class="video-box">
                    <video src="<?php echo htmlspecialchars($uvideo['video_path']); ?>" loop playsinline preload="metadata"
                           poster=""
                           onloadeddata="if(this.readyState>=2){this.currentTime=1;this.pause();}">
                    </video>
                    <span class="video-views"><?php echo getText('views', $currentLang); ?>: <?php echo htmlspecialchars($uvideo['views'] ?? 0); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function changeLanguage(lang) {
    fetch('/api/change_language.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `language=${lang}`
    }).then(() => location.reload());
}

// Translations for JavaScript
const translations = {
    follow: "<?php echo getText('follow', $currentLang); ?>",
    following: "<?php echo getText('following', $currentLang); ?>",
    share_error: "<?php echo getText('share_error', $currentLang); ?>"
};

// Follow/Unfollow button logic
document.querySelectorAll('.follow-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const userId = btn.dataset.userId;
        const isFollowing = btn.classList.contains('following');
        fetch('/api/follow.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `user_id=${userId}&action=${isFollowing ? 'unfollow' : 'follow'}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.classList.toggle('following');
                    btn.textContent = isFollowing ? translations.follow : translations.following;
                    const followerCount = document.querySelector('.follower-count');
                    followerCount.textContent = parseInt(followerCount.textContent) + (isFollowing ? -1 : 1);
                }
            });
    });
});

// Share profile logic
document.querySelectorAll('.share-profile-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const userId = btn.dataset.userId;
        fetch(`/api/get_user.php?user_id=${userId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const shareUrl = `${window.location.origin}/profile.php?id=${userId}`;
                    navigator.clipboard.writeText(shareUrl)
                        .then(() => alert('Profile URL copied to clipboard!'))
                        .catch(() => alert(translations.share_error));
                } else {
                    alert(translations.share_error);
                }
            });
    });
});
</script>
</body>
</html>