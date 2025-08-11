<?php
session_start();
require '../includes/config.php';

// Check if user is admin
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['is_admin']) || !$_SESSION['user']['is_admin']) {
    header("Location: login.php");
    exit;
}

// Handle actions
if (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    try {
        switch ($_GET['action']) {
            case 'toggle_user_status':
                $userId = $_POST['user_id'] ?? 0;
                $action = $_POST['action'] ?? '';
                if ($userId && in_array($action, ['block', 'unblock'])) {
                    $status = $action === 'block' ? 'blocked' : 'active';
                    $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $userId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid user ID or action']);
                }
                break;

            case 'delete_user':
                $userId = $_POST['user_id'] ?? 0;
                if ($userId) {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                }
                break;

            case 'delete_video':
                $videoId = $_POST['video_id'] ?? 0;
                if ($videoId) {
                    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
                    $stmt->execute([$videoId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
                }
                break;

            case 'flag_video':
                $videoId = $_POST['video_id'] ?? 0;
                if ($videoId) {
                    $stmt = $pdo->prepare("UPDATE videos SET flagged = 1 WHERE id = ?");
                    $stmt->execute([$videoId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
                }
                break;

            case 'review_video':
                $videoId = $_POST['video_id'] ?? 0;
                if ($videoId) {
                    $stmt = $pdo->prepare("UPDATE videos SET flagged = 0 WHERE id = ?");
                    $stmt->execute([$videoId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
                }
                break;

            case 'mark_report_reviewed':
                $reportId = $_POST['report_id'] ?? 0;
                if ($reportId) {
                    $stmt = $pdo->prepare("UPDATE reports SET status = 'reviewed' WHERE id = ?");
                    $stmt->execute([$reportId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid report ID']);
                }
                break;

            case 'delete_comment':
                $commentId = $_POST['comment_id'] ?? 0;
                if ($commentId) {
                    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
                    $stmt->execute([$commentId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
                }
                break;

            case 'delete_draft':
                $draftId = $_POST['draft_id'] ?? 0;
                if ($draftId) {
                    $stmt = $pdo->prepare("DELETE FROM drafts WHERE id = ?");
                    $stmt->execute([$draftId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid draft ID']);
                }
                break;

            case 'delete_project':
                $projectId = $_POST['project_id'] ?? 0;
                if ($projectId) {
                    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                    $stmt->execute([$projectId]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid project ID']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Fetch dashboard stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalVideos = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
$flaggedVideos = $pdo->query("SELECT COUNT(*) FROM videos WHERE flagged = 1")->fetchColumn();
$activeReports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
$totalComments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$totalFollowers = $pdo->query("SELECT COUNT(*) FROM followers")->fetchColumn();
$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes")->fetchColumn();
$totalShares = $pdo->query("SELECT COUNT(*) FROM shares")->fetchColumn();
$totalDrafts = $pdo->query("SELECT COUNT(*) FROM drafts")->fetchColumn();
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();

// Fetch data
$users = $pdo->query("SELECT id, full_name, username, email, status FROM users")->fetchAll(PDO::FETCH_ASSOC);
$videos = $pdo->prepare("SELECT v.id, v.user_id, v.video_path, v.title, v.hashtags, v.views, v.flagged, u.username FROM videos v JOIN users u ON v.user_id = u.id");
$videos->execute();
$videos = $videos->fetchAll(PDO::FETCH_ASSOC);

$comments = $pdo->prepare("SELECT c.id, c.user_id, c.video_id, c.comment, c.created_at, u.username AS commenter, v.title AS video_title FROM comments c JOIN users u ON c.user_id = u.id JOIN videos v ON c.video_id = v.id");
$comments->execute();
$comments = $comments->fetchAll(PDO::FETCH_ASSOC);

$followers = $pdo->prepare("SELECT f.id, f.user_id, f.follower_id, f.created_at, u1.username AS user, u2.username AS follower FROM followers f JOIN users u1 ON f.user_id = u1.id JOIN users u2 ON f.follower_id = u2.id");
$followers->execute();
$followers = $followers->fetchAll(PDO::FETCH_ASSOC);

$likes = $pdo->prepare("SELECT l.id, l.user_id, l.video_id, l.created_at, u.username, v.title AS video_title FROM likes l JOIN users u ON l.user_id = u.id JOIN videos v ON l.video_id = v.id");
$likes->execute();
$likes = $likes->fetchAll(PDO::FETCH_ASSOC);

$shares = $pdo->prepare("SELECT s.id, s.user_id, s.video_id, s.platform, s.created_at, u.username, v.title AS video_title FROM shares s JOIN users u ON s.user_id = u.id JOIN videos v ON s.video_id = v.id");
$shares->execute();
$shares = $shares->fetchAll(PDO::FETCH_ASSOC);

$drafts = $pdo->prepare("SELECT d.id, d.user_id, d.video_path, d.title, d.hashtags, d.created_at, u.username FROM drafts d JOIN users u ON d.user_id = u.id");
$drafts->execute();
$drafts = $drafts->fetchAll(PDO::FETCH_ASSOC);

$projects = $pdo->prepare("SELECT p.id, p.user_id, p.title, p.description, p.category, p.created_at, u.username FROM projects p JOIN users u ON p.user_id = u.id");
$projects->execute();
$projects = $projects->fetchAll(PDO::FETCH_ASSOC);

$reports = $pdo->prepare("SELECT r.id, r.reported_by_id, r.reason, r.content_type, r.content_id, r.status, u.username AS reported_by FROM reports r JOIN users u ON r.reported_by_id = u.id WHERE r.status = 'pending'");
$reports->execute();
$reports = $reports->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Panel Dashboard</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, sans-serif;
      background-color: #111827;
      color: #f1f5f9;
    }

    .admin-panel {
      display: flex;
      height: 100vh;
    }

    .sidebar {
      width: 220px;
      background-color: #1e293b;
      padding: 20px;
      box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }

    .sidebar h2 {
      text-align: center;
      margin-bottom: 30px;
      color: #f97316;
    }

    .sidebar ul {
      list-style: none;
      padding: 0;
    }

    .sidebar ul li {
      padding: 12px;
      margin-bottom: 10px;
      background-color: #334155;
      border-radius: 6px;
      cursor: pointer;
      transition: background 0.2s;
    }

    .sidebar ul li:hover {
      background-color: #475569;
    }

    .main {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
    }

    .tab {
      display: none;
    }

    .tab.active {
      display: block;
    }

    .cards {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
    }

    .card {
      background-color: #1e40af;
      padding: 20px;
      border-radius: 10px;
      flex: 1;
      min-width: 200px;
      text-align: center;
      color: white;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    .card strong {
      display: block;
      font-size: 24px;
      margin-top: 10px;
      color: #facc15;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }

    th, td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #334155;
    }

    th {
      background-color: #1e293b;
      color: #f97316;
    }

    button {
      padding: 6px 12px;
      margin-right: 6px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }

    button:hover {
      opacity: 0.9;
    }

    button:nth-child(1) {
      background-color: #f97316;
      color: white;
    }

    button:nth-child(2) {
      background-color: #ef4444;
      color: white;
    }

    .search-input {
      padding: 10px;
      border-radius: 6px;
      width: 250px;
      background-color: #0f172a;
      border: 1px solid #334155;
      color: white;
    }
  </style>
</head>
<body>
  <div class="admin-panel" id="adminPanel">
    <aside class="sidebar">
      <h2>Admin</h2>
      <ul>
        <li onclick="showTab('dashboard')">Dashboard</li>
        <li onclick="showTab('users')">Manage Users</li>
        <li onclick="showTab('videos')">Manage Videos</li>
        <li onclick="showTab('comments')">Manage Comments</li>
        <li onclick="showTab('followers')">Manage Followers</li>
        <li onclick="showTab('likes')">Manage Likes</li>
        <li onclick="showTab('shares')">Manage Shares</li>
        <li onclick="showTab('drafts')">Manage Drafts</li>
        <li onclick="showTab('projects')">Manage Projects</li>
        <li onclick="showTab('reports')">Reports</li>
        <li onclick="logout()">Logout</li>
      </ul>
    </aside>

    <main class="main">
      <div id="dashboard" class="tab active">
        <h2>Dashboard Overview</h2>
        <div class="cards">
          <div class="card">Total Users <strong><?= htmlspecialchars($totalUsers) ?></strong></div>
          <div class="card">Total Videos <strong><?= htmlspecialchars($totalVideos) ?></strong></div>
          <div class="card">Flagged Videos <strong><?= htmlspecialchars($flaggedVideos) ?></strong></div>
          <div class="card">Active Reports <strong><?= htmlspecialchars($activeReports) ?></strong></div>
          <div class="card">Total Comments <strong><?= htmlspecialchars($totalComments) ?></strong></div>
          <div class="card">Total Followers <strong><?= htmlspecialchars($totalFollowers) ?></strong></div>
          <div class="card">Total Likes <strong><?= htmlspecialchars($totalLikes) ?></strong></div>
          <div class="card">Total Shares <strong><?= htmlspecialchars($totalShares) ?></strong></div>
          <div class="card">Total Drafts <strong><?= htmlspecialchars($totalDrafts) ?></strong></div>
          <div class="card">Total Projects <strong><?= htmlspecialchars($totalProjects) ?></strong></div>
        </div>
      </div>

      <div id="users" class="tab">
        <h2>Manage Users</h2>
        <input type="text" placeholder="Search user..." class="search-input" onkeyup="searchTable('usersTable', this.value)" />
        <table>
          <thead>
            <tr><th>Name</th><th>Username</th><th>Email</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody id="usersTable">
            <?php foreach ($users as $user): ?>
              <tr data-user-id="<?= htmlspecialchars($user['id']) ?>">
                <td><?= htmlspecialchars($user['full_name']) ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['status']) ?></td>
                <td>
                  <button onclick="toggleUserStatus(<?= $user['id'] ?>, '<?= $user['status'] === 'active' ? 'block' : 'unblock' ?>')">
                    <?= $user['status'] === 'active' ? 'Block' : 'Unblock' ?>
                  </button>
                  <button onclick="deleteUser(<?= $user['id'] ?>)">Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="videos" class="tab">
        <h2>Manage Videos</h2>
        <input type="text" placeholder="Search video..." class="search-input" onkeyup="searchTable('videosTable', this.value)" />
        <table>
          <thead>
            <tr><th>Title</th><th>Uploader</th><th>Hashtags</th><th>Views</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody id="videosTable">
            <?php foreach ($videos as $video): ?>
              <tr data-video-id="<?= htmlspecialchars($video['id']) ?>">
                <td><?= htmlspecialchars($video['title'] ?? 'Untitled') ?></td>
                <td><?= htmlspecialchars($video['username']) ?></td>
                <td><?= htmlspecialchars($video['hashtags'] ?? '') ?></td>
                <td><?= htmlspecialchars($video['views']) ?></td>
                <td><?= $video['flagged'] ? 'Flagged' : 'OK' ?></td>
                <td>
                  <?php if ($video['flagged']): ?>
                    <button onclick="reviewVideo(<?= $video['id'] ?>)">Review</button>
                  <?php else: ?>
                    <button onclick="flagVideo(<?= $video['id'] ?>)">Flag</button>
                  <?php endif; ?>
                  <button onclick="deleteVideo(<?= $video['id'] ?>)">Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="comments" class="tab">
        <h2>Manage Comments</h2>
        <input type="text" placeholder="Search comment..." class="search-input" onkeyup="searchTable('commentsTable', this.value)" />
        <table>
          <thead>
            <tr><th>Commenter</th><th>Video</th><th>Comment</th><th>Created At</th><th>Action</th></tr>
          </thead>
          <tbody id="commentsTable">
            <?php foreach ($comments as $comment): ?>
              <tr data-comment-id="<?= htmlspecialchars($comment['id']) ?>">
                <td><?= htmlspecialchars($comment['commenter']) ?></td>
                <td><?= htmlspecialchars($comment['video_title']) ?></td>
                <td><?= htmlspecialchars($comment['comment']) ?></td>
                <td><?= htmlspecialchars($comment['created_at']) ?></td>
                <td><button onclick="deleteComment(<?= $comment['id'] ?>)">Delete</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="followers" class="tab">
        <h2>Manage Followers</h2>
        <input type="text" placeholder="Search follower..." class="search-input" onkeyup="searchTable('followersTable', this.value)" />
        <table>
          <thead>
            <tr><th>User</th><th>Follower</th><th>Created At</th></tr>
          </thead>
          <tbody id="followersTable">
            <?php foreach ($followers as $follower): ?>
              <tr>
                <td><?= htmlspecialchars($follower['user']) ?></td>
                <td><?= htmlspecialchars($follower['follower']) ?></td>
                <td><?= htmlspecialchars($follower['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="likes" class="tab">
        <h2>Manage Likes</h2>
        <input type="text" placeholder="Search like..." class="search-input" onkeyup="searchTable('likesTable', this.value)" />
        <table>
          <thead>
            <tr><th>User</th><th>Video</th><th>Created At</th></tr>
          </thead>
          <tbody id="likesTable">
            <?php foreach ($likes as $like): ?>
              <tr>
                <td><?= htmlspecialchars($like['username']) ?></td>
                <td><?= htmlspecialchars($like['video_title']) ?></td>
                <td><?= htmlspecialchars($like['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="shares" class="tab">
        <h2>Manage Shares</h2>
        <input type="text" placeholder="Search share..." class="search-input" onkeyup="searchTable('sharesTable', this.value)" />
        <table>
          <thead>
            <tr><th>User</th><th>Video</th><th>Platform</th><th>Created At</th></tr>
          </thead>
          <tbody id="sharesTable">
            <?php foreach ($shares as $share): ?>
              <tr>
                <td><?= htmlspecialchars($share['username']) ?></td>
                <td><?= htmlspecialchars($share['video_title']) ?></td>
                <td><?= htmlspecialchars($share['platform'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($share['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="drafts" class="tab">
        <h2>Manage Drafts</h2>
        <input type="text" placeholder="Search draft..." class="search-input" onkeyup="searchTable('draftsTable', this.value)" />
        <table>
          <thead>
            <tr><th>Title</th><th>Uploader</th><th>Hashtags</th><th>Created At</th><th>Action</th></tr>
          </thead>
          <tbody id="draftsTable">
            <?php foreach ($drafts as $draft): ?>
              <tr data-draft-id="<?= htmlspecialchars($draft['id']) ?>">
                <td><?= htmlspecialchars($draft['title'] ?? 'Untitled') ?></td>
                <td><?= htmlspecialchars($draft['username']) ?></td>
                <td><?= htmlspecialchars($draft['hashtags'] ?? '') ?></td>
                <td><?= htmlspecialchars($draft['created_at']) ?></td>
                <td><button onclick="deleteDraft(<?= $draft['id'] ?>)">Delete</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="projects" class="tab">
        <h2>Manage Projects</h2>
        <input type="text" placeholder="Search project..." class="search-input" onkeyup="searchTable('projectsTable', this.value)" />
        <table>
          <thead>
            <tr><th>Title</th><th>Uploader</th><th>Category</th><th>Created At</th><th>Action</th></tr>
          </thead>
          <tbody id="projectsTable">
            <?php foreach ($projects as $project): ?>
              <tr data-project-id="<?= htmlspecialchars($project['id']) ?>">
                <td><?= htmlspecialchars($project['title'] ?? 'Untitled') ?></td>
                <td><?= htmlspecialchars($project['username']) ?></td>
                <td><?= htmlspecialchars($project['category'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($project['created_at']) ?></td>
                <td><button onclick="deleteProject(<?= $project['id'] ?>)">Delete</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div id="reports" class="tab">
        <h2>Reported Content</h2>
        <input type="text" placeholder="Search report..." class="search-input" onkeyup="searchTable('reportsTable', this.value)" />
        <table>
          <thead>
            <tr><th>Reported By</th><th>Reason</th><th>Content</th><th>Action</th></tr>
          </thead>
          <tbody id="reportsTable">
            <?php foreach ($reports as $report): ?>
              <tr data-report-id="<?= htmlspecialchars($report['id']) ?>">
                <td><?= htmlspecialchars($report['reported_by']) ?></td>
                <td><?= htmlspecialchars($report['reason']) ?></td>
                <td><?= htmlspecialchars($report['content_type'] . ' #' . $report['content_id']) ?></td>
                <td><button onclick="markReportReviewed(<?= $report['id'] ?>)">Mark Reviewed</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    function showTab(tabId) {
      document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
      document.getElementById(tabId).classList.add('active');
    }

    function searchTable(tableId, query) {
      const rows = document.querySelectorAll(`#${tableId} tr`);
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query.toLowerCase()) ? '' : 'none';
      });
    }

    async function toggleUserStatus(userId, action) {
      if (!confirm(`Are you sure you want to ${action} this user?`)) return;
      try {
        const response = await fetch('?action=toggle_user_status', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `user_id=${userId}&action=${action}`
        });
        const result = await response.json();
        if (result.success) {
          const row = document.querySelector(`tr[data-user-id="${userId}"]`);
          row.querySelector('td:nth-child(4)').textContent = action === 'block' ? 'Blocked' : 'Active';
          row.querySelector('button:nth-child(1)').textContent = action === 'block' ? 'Unblock' : 'Block';
          row.querySelector('button:nth-child(1)').onclick = () => toggleUserStatus(userId, action === 'block' ? 'unblock' : 'block');
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error toggling user status:', err);
        alert('Failed to update user status');
      }
    }

    async function deleteUser(userId) {
      if (!confirm('Are you sure you want to delete this user?')) return;
      try {
        const response = await fetch('?action=delete_user', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `user_id=${userId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-user-id="${userId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error deleting user:', err);
        alert('Failed to delete user');
      }
    }

    async function deleteVideo(videoId) {
      if (!confirm('Are you sure you want to delete this video?')) return;
      try {
        const response = await fetch('?action=delete_video', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `video_id=${videoId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-video-id="${videoId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error deleting video:', err);
        alert('Failed to delete video');
      }
    }

    async function flagVideo(videoId) {
      try {
        const response = await fetch('?action=flag_video', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `video_id=${videoId}`
        });
        const result = await response.json();
        if (result.success) {
          const row = document.querySelector(`tr[data-video-id="${videoId}"]`);
          row.querySelector('td:nth-child(5)').textContent = 'Flagged';
          row.querySelector('td:last-child').innerHTML = `<button onclick="reviewVideo(${videoId})">Review</button><button onclick="deleteVideo(${videoId})">Delete</button>`;
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error flagging video:', err);
        alert('Failed to flag video');
      }
    }

    async function reviewVideo(videoId) {
      try {
        const response = await fetch('?action=review_video', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `video_id=${videoId}`
        });
        const result = await response.json();
        if (result.success) {
          const row = document.querySelector(`tr[data-video-id="${videoId}"]`);
          row.querySelector('td:nth-child(5)').textContent = 'OK';
          row.querySelector('td:last-child').innerHTML = `<button onclick="flagVideo(${videoId})">Flag</button><button onclick="deleteVideo(${videoId})">Delete</button>`;
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error reviewing video:', err);
        alert('Failed to review video');
      }
    }

    async function deleteComment(commentId) {
      if (!confirm('Are you sure you want to delete this comment?')) return;
      try {
        const response = await fetch('?action=delete_comment', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `comment_id=${commentId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-comment-id="${commentId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error deleting comment:', err);
        alert('Failed to delete comment');
      }
    }

    async function deleteDraft(draftId) {
      if (!confirm('Are you sure you want to delete this draft?')) return;
      try {
        const response = await fetch('?action=delete_draft', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `draft_id=${draftId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-draft-id="${draftId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error deleting draft:', err);
        alert('Failed to delete draft');
      }
    }

    async function deleteProject(projectId) {
      if (!confirm('Are you sure you want to delete this project?')) return;
      try {
        const response = await fetch('?action=delete_project', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `project_id=${projectId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-project-id="${projectId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error deleting project:', err);
        alert('Failed to delete project');
      }
    }

    async function markReportReviewed(reportId) {
      try {
        const response = await fetch('?action=mark_report_reviewed', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `report_id=${reportId}`
        });
        const result = await response.json();
        if (result.success) {
          document.querySelector(`tr[data-report-id="${reportId}"]`).remove();
          updateDashboardStats();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (err) {
        console.error('Error marking report reviewed:', err);
        alert('Failed to mark report reviewed');
      }
    }

    async function updateDashboardStats() {
      try {
        const response = await fetch('?action=get_stats', {
          method: 'GET',
          headers: { 'Content-Type': 'application/json' }
        });
        const stats = await response.json();
        document.querySelector('#dashboard .cards .card:nth-child(1) strong').textContent = stats.total_users;
        document.querySelector('#dashboard .cards .card:nth-child(2) strong').textContent = stats.total_videos;
        document.querySelector('#dashboard .cards .card:nth-child(3) strong').textContent = stats.flagged_videos;
        document.querySelector('#dashboard .cards .card:nth-child(4) strong').textContent = stats.active_reports;
        document.querySelector('#dashboard .cards .card:nth-child(5) strong').textContent = stats.total_comments;
        document.querySelector('#dashboard .cards .card:nth-child(6) strong').textContent = stats.total_followers;
        document.querySelector('#dashboard .cards .card:nth-child(7) strong').textContent = stats.total_likes;
        document.querySelector('#dashboard .cards .card:nth-child(8) strong').textContent = stats.total_shares;
        document.querySelector('#dashboard .cards .card:nth-child(9) strong').textContent = stats.total_drafts;
        document.querySelector('#dashboard .cards .card:nth-child(10) strong').textContent = stats.total_projects;
      } catch (err) {
        console.error('Error updating dashboard stats:', err);
      }
    }

    function logout() {
      if (confirm('Are you sure you want to logout?')) {
        fetch('?action=logout', { method: 'POST' })
          .then(() => {
            localStorage.removeItem('adminLoggedIn');
            window.location.href = 'login.php';
          })
          .catch(err => {
            console.error('Logout error:', err);
            alert('Failed to logout');
          });
      }
    }

    <?php if (isset($_GET['action']) && $_GET['action'] === 'get_stats'): ?>
      <?php
      header('Content-Type: application/json');
      echo json_encode([
        'total_users' => $totalUsers,
        'total_videos' => $totalVideos,
        'flagged_videos' => $flaggedVideos,
        'active_reports' => $activeReports,
        'total_comments' => $totalComments,
        'total_followers' => $totalFollowers,
        'total_likes' => $totalLikes,
        'total_shares' => $totalShares,
        'total_drafts' => $totalDrafts,
        'total_projects' => $totalProjects
      ]);
      exit;
      ?>
    <?php endif; ?>

    <?php if (isset($_GET['action']) && $_GET['action'] === 'logout'): ?>
      <?php
      session_destroy();
      echo json_encode(['success' => true]);
      exit;
      ?>
    <?php endif; ?>
  </script>
</body>
</html>