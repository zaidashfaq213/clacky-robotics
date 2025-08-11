/**
 * Feed page JavaScript functionality
 * Handles video interactions, comments, likes, navigation, profile functionality, and language switching
 */

document.addEventListener('DOMContentLoaded', function() {
    const navIcons = document.querySelectorAll(".nav-icon");
    const pages = document.querySelectorAll(".page");
    const feedVideos = document.querySelectorAll(".page-feed .video-card video");

    // Global variable for current user ID (will be set by PHP)
    // window.currentUserId is already set in the HTML

    // Language switching
    window.changeLanguage = function(lang) {
        console.log('Attempting to change language to:', lang);
        fetch("./change_language.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `language=${encodeURIComponent(lang)}`
        })
            .then(r => {
                console.log('Response status:', r.status, r.statusText);
                return r.json();
            })
            .then(res => {
                console.log('Response data:', res);
                if (res.success) {
                    console.log('Language changed successfully, reloading page');
                    window.location.reload();
                } else {
                    console.error('Language change failed:', res.error || 'Unknown error');
                    alert(`Failed to change language: ${res.error || 'Unknown error'}`);
                }
            })
            .catch(err => {
                console.error('Language change error:', err.message);
                alert(`Failed to change language: ${err.message}`);
            });
    };

    // Navigation tab switching
    navIcons.forEach(icon => {
        icon.addEventListener("click", () => {
            const tab = icon.dataset.tab;
            navIcons.forEach(i => i.classList.remove("active"));
            icon.classList.add("active");
            pages.forEach(page => page.classList.remove("active"));
            document.querySelector(`.page-${tab}`).classList.add("active");
            
            // Update search bar visibility and handle responsive layout
            setTimeout(() => {
                updateSearchBarVisibility();
                handleResponsiveLayout();
            }, 50);
        });
    });

    // Video upload preview
    const videoInput = document.querySelector(".page-upload input[type='file']");
    const videoEditSection = document.getElementById("videoEditSection");
    if (videoInput && videoEditSection) {
        videoInput.addEventListener("change", e => {
            const file = e.target.files[0];
            if (file) {
                const preview = document.createElement("video");
                preview.src = URL.createObjectURL(file);
                preview.controls = true;
                videoEditSection.insertBefore(preview, videoEditSection.firstChild);
                videoEditSection.style.display = "block";
            }
        });
    }

    // Helper: Play only the specified video
    const playOnlyThisVideo = targetVideo => {
        feedVideos.forEach(video => {
            if (video !== targetVideo) {
                video.pause();
                video.currentTime = 0;
            }
        });
        if (targetVideo) {
            targetVideo.muted = false;
            targetVideo.volume = 1;
            targetVideo.play().catch(err => console.log("Play error:", err));
        }
    };

    // Intersection Observer for autoplay on scroll
    const observer = new IntersectionObserver(
        entries => {
            let mostVisibleVideo = null;
            let maxRatio = 0;
            entries.forEach(entry => {
                if (entry.isIntersecting && entry.intersectionRatio > maxRatio) {
                    mostVisibleVideo = entry.target;
                    maxRatio = entry.intersectionRatio;
                }
            });
            playOnlyThisVideo(mostVisibleVideo);
        },
        {
            threshold: [0.5, 0.6, 0.7, 0.8, 0.9, 1.0],
            rootMargin: "0px",
            root: document.querySelector(".page-feed")
        }
    );

    // Observe videos and set up click handlers
    feedVideos.forEach(video => {
        video.muted = true;
        observer.observe(video);
        video.addEventListener("loadeddata", () => {
            video.currentTime = 0.5;
        });
        video.addEventListener("click", e => {
            e.stopPropagation();
            if (video.paused) {
                playOnlyThisVideo(video);
            } else {
                video.pause();
            }
        });
        video.addEventListener("canplay", () => {
            video.muted = false;
            video.volume = 1;
        });
    });

    // Force play first visible video on load
    const playFirstVideo = () => {
        const firstVideo = Array.from(feedVideos).find(video => {
            const rect = video.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            return rect.top >= 0 && rect.bottom <= viewportHeight && rect.top < viewportHeight / 2;
        }) || feedVideos[0];
        if (firstVideo) {
            firstVideo.currentTime = 0.5;
            playOnlyThisVideo(firstVideo);
        }
    };

    playFirstVideo();
    window.addEventListener("load", () => setTimeout(playFirstVideo, 100));
    document.querySelector(".page-feed")?.addEventListener("scroll", () => {
        setTimeout(playFirstVideo, 100);
    });

    // Profile editing
    window.editBio = () => {
        const modal = document.getElementById("editProfileModal");
        modal.style.display = "flex";
        const profileImg = document.getElementById("profileImage")?.src || "";
        document.getElementById("modalProfilePreview").src = profileImg;
        document.getElementById("profilePicInput").addEventListener("change", e => {
            const file = e.target.files[0];
            if (file) {
                document.getElementById("modalProfilePreview").src = URL.createObjectURL(file);
            }
        });
    };

    window.closeEditModal = () => {
        document.getElementById("editProfileModal").style.display = "none";
    };

    // Project upload
    const submitProjectBtn = document.getElementById("submitProjectBtn");
    if (submitProjectBtn) {
        submitProjectBtn.addEventListener("click", () => {
            const title = document.getElementById("projectTitle").value;
            const description = document.getElementById("projectDescription").value;
            const steps = document.getElementById("projectSteps").value;
            const mediaInput = document.getElementById("projectMedia");
            const circuitInput = document.getElementById("circuitDiagram");

            if (!title || !description || !mediaInput.files[0]) {
                alert("Please fill required fields");
                return;
            }

            const mediaURL = URL.createObjectURL(mediaInput.files[0]);
            const circuitURL = circuitInput.files[0] ? URL.createObjectURL(circuitInput.files[0]) : "";
            const card = document.createElement("div");
            card.classList.add("project-card");
            card.innerHTML = `
                <h3>${title}</h3>
                <p>${description}</p>
                ${mediaInput.files[0].type.includes("video") ? `<video src="${mediaURL}" controls></video>` : `<img src="${mediaURL}" alt="Project Media">`}
                ${circuitURL ? `<img src="${circuitURL}" alt="Circuit Diagram" class="circuit-img">` : ""}
                ${steps ? `<div class="project-steps"><strong>Instructions:</strong><p>${steps}</p></div>` : ""}
                <div class="robot-sim">🤖 (Virtual Robot Output Placeholder)</div>
            `;
            document.getElementById("projectList").prepend(card);

            // Reset form
            document.getElementById("projectTitle").value = "";
            document.getElementById("projectDescription").value = "";
            document.getElementById("projectMedia").value = "";
            document.getElementById("circuitDiagram").value = "";
            document.getElementById("projectSteps").value = "";
        });
    }

    // Search functionality
    document.getElementById("searchBtn")?.addEventListener("click", () => {
        const query = document.getElementById("searchInput").value.toLowerCase();
        document.querySelectorAll(".video-caption").forEach(caption => {
            const text = caption.innerText.toLowerCase();
            caption.closest(".video-card").style.display = text.includes(query) ? "block" : "none";
        });
        document.querySelectorAll(".project-card").forEach(card => {
            const content = card.innerText.toLowerCase();
            card.style.display = content.includes(query) ? "block" : "none";
        });
        const profileInfo = document.querySelector(".profile-info");
        if (profileInfo) {
            const name = profileInfo.querySelector("h2")?.innerText.toLowerCase() || "";
            const username = profileInfo.querySelector("h4")?.innerText.toLowerCase() || "";
            const bio = document.getElementById("userBio")?.innerText.toLowerCase() || "";
            document.querySelector(".page-profile").style.display = name.includes(query) || username.includes(query) || bio.includes(query) || !query ? "block" : "none";
        }
    });

    // Like functionality
    document.querySelectorAll(".action-icon[data-action='like']").forEach(icon => {
        icon.addEventListener("click", function() {
            const videoId = this.dataset.videoId;
            const heart = this;
            fetch("api/like_video.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "video_id=" + videoId
            })
                .then(r => r.json())
                .then(res => {
                    heart.classList.toggle("liked", res.status === "liked");
                    heart.style.color = res.status === "liked" ? "#ef4444" : "";
                    const likeCountElem = heart.parentElement.querySelector(".like-count");
                    if (likeCountElem) {
                        likeCountElem.textContent = res.likes + " likes";
                    }
                })
                .catch(err => console.error("Like error:", err));
        });
    });

    // Follow/Unfollow button logic for video cards
    document.querySelectorAll(".video-card").forEach(card => {
        const uploaderId = card.dataset.uploaderId;
        const followBtn = card.querySelector(".follow-btn");
        if (uploaderId == window.currentUserId) {
            if (followBtn) followBtn.style.display = "none";
            return;
        }
        fetch(`api/is_following.php?uploader_id=${uploaderId}`)
            .then(r => r.json())
            .then(res => {
                if (followBtn) {
                    followBtn.textContent = res.following ? "Unfollow" : "+";
                    followBtn.classList.toggle("following", res.following);
                }
            });
    });

    document.querySelectorAll(".follow-btn").forEach(btn => {
        btn.addEventListener("click", function(e) {
            e.stopPropagation();
            const uploaderId = this.closest(".video-card")?.dataset.uploaderId || this.dataset.userId;
            const isFollowing = this.classList.contains("following");
            const followerCountElem = document.querySelector(".follower-count");
            let currentCount = followerCountElem ? parseInt(followerCountElem.textContent) : 0;
            fetch("api/follow_user.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `target_id=${uploaderId}&action=${isFollowing ? "unfollow" : "follow"}`
            })
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.status === "followed") {
                        this.textContent = "Unfollow";
                        this.classList.add("following");
                        if (followerCountElem) followerCountElem.textContent = currentCount + 1;
                    } else if (res.success && res.status === "unfollowed") {
                        this.textContent = this.closest(".video-card") ? "+" : "Follow";
                        this.classList.remove("following");
                        if (followerCountElem) followerCountElem.textContent = currentCount - 1;
                    }
                })
                .catch(err => console.error("Follow error:", err));
        });
    });

    // Comment modal
    const createCommentModal = videoId => {
        const modal = document.getElementById("commentModal");
        modal.style.display = "flex";
        const commentsList = document.getElementById("commentsList");
        commentsList.innerHTML = "";

        const renderComments = () => {
            fetch(`api/get_comments.php?video_id=${videoId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        commentsList.innerHTML = `<div style="color:#ef4444;text-align:center;padding:20px;">Error: ${data.error}</div>`;
                        return;
                    }
                    const comments = Array.isArray(data) ? data : [];
                    comments.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
                    commentsList.innerHTML = comments.length
                        ? comments.map(c => `
                            <div class="comment-item">
                                <div style="display:flex;gap:10px;align-items:flex-start;">
                                    <img src="${c.profile_pic || 'default-pic.jpg'}" alt="Profile">
                                    <div style="flex:1;">
                                        <b>@${c.username}</b>
                                        <p>${c.comment}</p>
                                        ${c.reply_to ? `<div style="margin:5px 0 0 20px;color:#aaa;font-size:0.85em;">↳ Replying to @${c.reply_username}: ${c.reply_text}</div>` : ""}
                                        <div class="comment-meta">
                                            <span>${new Date(c.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                                            <button class="reply-btn" data-id="${c.id}">Reply</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join("")
                        : '<div style="color:#888;text-align:center;padding:20px;">No comments yet.</div>';

                    commentsList.querySelectorAll(".reply-btn").forEach(btn => {
                        btn.addEventListener("click", () => {
                            const replyTo = btn.dataset.id;
                            const input = document.getElementById("commentInput");
                            input.value = `@${comments.find(c => c.id == replyTo).username} `;
                            input.focus();
                            input.dataset.replyTo = replyTo;
                        });
                    });
                })
                .catch(err => {
                    console.error("Error fetching comments:", err);
                    commentsList.innerHTML = '<div style="color:#ef4444;text-align:center;padding:20px;">Failed to load comments.</div>';
                });
        };
        renderComments();

        const addCommentForm = document.getElementById("addCommentForm");
        addCommentForm.onsubmit = e => {
            e.preventDefault();
            e.stopPropagation();
            const input = document.getElementById("commentInput");
            const comment = input.value.trim();
            const replyTo = input.dataset.replyTo || "";
            if (!comment) return;

            const formData = new FormData();
            formData.append("video_id", videoId);
            formData.append("comment", comment);
            if (replyTo) formData.append("reply_to", replyTo);

            fetch("api/comment_video.php", {
                method: "POST",
                body: formData
            })
                .then(r => r.text())
                .then(status => {
                    if (status === "success") {
                        input.value = "";
                        input.dataset.replyTo = "";
                        renderComments();
                        fetch(`api/get_comment_count.php?video_id=${videoId}`)
                            .then(r => r.json())
                            .then(res => {
                                const commentCountElem = document.querySelector(`.video-card[data-video-id="${videoId}"] .comment-count`);
                                if (commentCountElem) {
                                    commentCountElem.textContent = res.comments + " comments";
                                }
                            });
                        window.history.replaceState({}, document.title, window.location.pathname);
                    } else {
                        alert("Failed to post comment: " + status);
                    }
                })
                .catch(err => {
                    console.error("Comment post error:", err);
                    alert("Failed to post comment");
                });
        };

        document.getElementById("closeCommentModal").onclick = () => {
            modal.style.display = "none";
        };
        document.getElementById("cancelCommentBtn").onclick = () => {
            modal.style.display = "none";
        };
        modal.onclick = e => {
            if (e.target === modal) modal.style.display = "none";
        };
    };

    document.querySelectorAll(".action-icon[data-action='comment']").forEach(icon => {
        icon.addEventListener("click", e => {
            e.stopPropagation();
            const videoId = icon.dataset.videoId;
            createCommentModal(videoId);
        });
    });

    // Share modal for videos and profiles
    const createShareModal = (url, title) => {
        let modal = document.getElementById("shareModal");
        if (modal) modal.remove();
        modal = document.createElement("div");
        modal.id = "shareModal";
        modal.className = "modal";
        modal.innerHTML = `
            <div class="modal-content">
                <button class="close-btn" id="closeShareModal"><i class="fas fa-times"></i></button>
                <h3>${title}</h3>
                <div class="share-icons">
                    <a href="https://wa.me/?text=${encodeURIComponent(url)}" target="_blank" title="WhatsApp" class="share-icon"><i class="fab fa-whatsapp" style="color:#25D366;"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}" target="_blank" title="Facebook" class="share-icon"><i class="fab fa-facebook" style="color:#1877F3;"></i></a>
                    <a href="https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=Check out this ${title.toLowerCase()}!" target="_blank" title="Twitter/X" class="share-icon"><i class="fab fa-x-twitter" style="color:#fff;"></i></a>
                    <a href="https://t.me/share/url?url=${encodeURIComponent(url)}&text=Check out this ${title.toLowerCase()}!" target="_blank" title="Telegram" class="share-icon"><i class="fab fa-telegram" style="color:#0088cc;"></i></a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}" target="_blank" title="LinkedIn" class="share-icon"><i class="fab fa-linkedin" style="color:#0A66C2;"></i></a>
                    <a href="mailto:?subject=Check out this ${title.toLowerCase()}&body=${encodeURIComponent(url)}" target="_blank" title="Email" class="share-icon"><i class="fas fa-envelope" style="color:#facc15;"></i></a>
                    <a href="https://www.instagram.com/?url=${encodeURIComponent(url)}" target="_blank" title="Instagram" class="share-icon"><i class="fab fa-instagram" style="color:#E4405F;"></i></a>
                    <a href="https://www.snapchat.com/scan?attachmentUrl=${encodeURIComponent(url)}" target="_blank" title="Snapchat" class="share-icon"><i class="fab fa-snapchat" style="color:#FFFC00;"></i></a>
                </div>
                <div style="position:relative;">
                    <input type="text" id="shareUrl" value="${url}" readonly>
                    <button id="copyShareUrl">Copy</button>
                </div>
                <div id="copyConfirmation" style="display:none;">Link copied to clipboard!</div>
            </div>
        `;
        document.body.appendChild(modal);
        modal.style.display = "flex";
        setTimeout(() => modal.querySelector(".modal-content").classList.add("loaded"), 10);

        document.getElementById("closeShareModal").onclick = () => modal.remove();
        modal.onclick = e => { if (e.target === modal) modal.remove(); };

        document.getElementById("copyShareUrl").onclick = () => {
            const input = document.getElementById("shareUrl");
            input.select();
            document.execCommand("copy");
            const confirmation = document.getElementById("copyConfirmation");
            confirmation.style.display = "block";
            setTimeout(() => confirmation.style.display = "none", 2000);
        };
    };

    document.querySelectorAll(".action-icon[data-action='share']").forEach(icon => {
        icon.addEventListener("click", () => {
            const videoId = icon.dataset.videoId;
            const videoUrl = window.location.origin + "/video.php?id=" + videoId;
            createShareModal(videoUrl, "Share Video");
        });
    });

    document.querySelectorAll(".share-profile-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            const userId = btn.dataset.userId;
            const profileUrl = window.location.origin + "/profile.php?id=" + userId;
            createShareModal(profileUrl, "Share Profile");
        });
    });

    // Profile navigation
    document.querySelectorAll(".profile-pic").forEach(pic => {
        pic.addEventListener("click", e => {
            e.preventDefault();
            e.stopPropagation();
            const videoCard = pic.closest(".video-card");
            if (videoCard) {
                const uploaderId = videoCard.dataset.uploaderId;
                if (uploaderId) {
                    console.log("Navigating to profile:", uploaderId);
                    window.location.href = `profile.php?id=${uploaderId}`;
                } else {
                    console.error("Uploader ID not found for video card");
                }
            } else {
                console.error("Video card not found for profile pic");
            }
        });
    });

    // Video view tracking
    const viewedVideos = new Set();
    feedVideos.forEach(video => {
        video.addEventListener("play", () => {
            const videoCard = video.closest(".video-card");
            if (!videoCard) return;
            const videoId = videoCard.dataset.videoId;
            if (!viewedVideos.has(videoId)) {
                viewedVideos.add(videoId);
                fetch("api/add_view.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "video_id=" + videoId
                })
                    .then(r => r.json())
                    .then(res => {
                        const viewElem = videoCard.querySelector(".video-views");
                        if (viewElem && res.views !== undefined) {
                            viewElem.textContent = `Views: ${res.views}`;
                        }
                    });
            }
        });
    });

    // ============ ADDITIONAL FUNCTIONALITY FROM PHP SCRIPT ============

    // Report modal handling
    window.openReportModal = function(videoId) {
        const modal = document.getElementById('reportModal');
        document.getElementById('reportVideoId').value = videoId;
        document.getElementById('reportReason').value = '';
        modal.style.display = 'flex';
    };
    
    window.closeReportModal = function() {
        document.getElementById('reportModal').style.display = 'none';
    };
    
    // Report icon click handlers
    document.querySelectorAll('.action-icon[data-action="report"]').forEach(icon => {
        icon.addEventListener('click', () => {
            const videoId = icon.dataset.videoId;
            window.openReportModal(videoId);
        });
    });
    
    // Report form submission
    const reportForm = document.getElementById('reportForm');
    if (reportForm) {
        reportForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const videoId = document.getElementById('reportVideoId').value;
            const reason = document.getElementById('reportReason').value;
            try {
                const response = await fetch('?action=report_video', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `video_id=${videoId}&reason=${encodeURIComponent(reason)}`
                });
                const result = await response.json();
                if (result.success) {
                    alert('Report submitted successfully!');
                    window.closeReportModal();
                } else {
                    alert('Report error: ' + result.message);
                }
            } catch (err) {
                console.error('Report error:', err);
                alert('Failed to submit report');
            }
        });
    }
    
    // Tab switching for activities
    document.querySelectorAll('.activity-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.activity-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            document.querySelectorAll('.activity-list').forEach(list => list.classList.remove('active'));
            const targetList = document.querySelector('.activity-list-' + tab.dataset.type);
            if (targetList) {
                targetList.classList.add('active');
            }
        });
    });
    
    // Scroll to video on activity click
    document.querySelectorAll('.activity-item[data-video-id]').forEach(item => {
        item.addEventListener('click', function() {
            const videoId = this.getAttribute('data-video-id');
            if (videoId) {
                document.querySelector('.nav-icon[data-tab="feed"]').click();
                setTimeout(() => {
                    const videoCard = document.querySelector(`.video-card[data-video-id="${videoId}"]`);
                    if (videoCard) videoCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 200);
            }
        });
    });
    
    // Open chat modal from activity messages
    document.querySelectorAll('.activity-item[data-sender-id]').forEach(item => {
        item.addEventListener('click', function(e) {
            if (e.target.closest('.delete-message-btn')) return; // Ignore clicks on delete button
            const senderId = this.getAttribute('data-sender-id');
            openChatModal(senderId);
        });
    });

    // Close chat modal
    const closeChatModal = document.getElementById('closeChatModal');
    if (closeChatModal) {
        closeChatModal.addEventListener('click', () => {
            document.getElementById('chatModal').style.display = 'none';
            document.getElementById('messageInput').value = '';
        });
    }

    // Send message
    const sendMessageForm = document.getElementById('sendMessageForm');
    if (sendMessageForm) {
        sendMessageForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const receiverId = document.getElementById('chatReceiverId').value;
            const messageText = document.getElementById('messageInput').value;
            
            try {
                const response = await fetch('./api/send_message.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `receiver_id=${receiverId}&message_text=${encodeURIComponent(messageText)}`
                });
                const result = await response.json();
                if (result.success) {
                    document.getElementById('messageInput').value = '';
                    openChatModal(receiverId); // Refresh messages
                } else {
                    alert('Send message error: ' + result.message);
                }
            } catch (err) {
                console.error('Send message error:', err);
                alert('Failed to send message');
            }
        });
    }

    // Delete message
    document.querySelectorAll('.delete-message-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation(); // Prevent opening chat modal
            const messageId = btn.dataset.messageId;
            if (confirm('Are you sure you want to delete this message?')) {
                try {
                    const response = await fetch('./api/delete_message.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `message_id=${messageId}`
                    });
                    const result = await response.json();
                    if (result.success) {
                        btn.closest('.activity-item').remove();
                    } else {
                        alert('Delete message error: ' + result.message);
                    }
                } catch (err) {
                    console.error('Delete message error:', err);
                    alert('Failed to delete message');
                }
            }
        });
    });
    
    // Hide search bar on profile tab, show on others
    function updateSearchBarVisibility() {
        const activePage = document.querySelector('.page.active');
        const searchBar = document.querySelector('.search-bar-main');
        if (activePage && searchBar) {
            if (activePage.classList.contains('page-profile')) {
                searchBar.style.display = 'none';
            } else {
                searchBar.style.display = 'block';
            }
        }
    }
    
    // Update search bar visibility on load
    window.addEventListener('DOMContentLoaded', updateSearchBarVisibility);
    
    // Real-time notification system
    let lastNotificationTime = Date.now();
    let notificationCheckInterval;
    
    function showNotification(message, type = 'info') {
        const toast = document.getElementById('notificationToast');
        if (!toast) return; // Exit if notification toast doesn't exist
        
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
    
    function checkForNewNotifications() {
        fetch('./api/get_unread_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.unread_count > 0) {
                    const timeSinceLastCheck = Date.now() - lastNotificationTime;
                    if (timeSinceLastCheck > 5000) { // Only show if 5+ seconds passed
                        showNotification(`${data.unread_count} new message${data.unread_count > 1 ? 's' : ''}`, 'message');
                        lastNotificationTime = Date.now();
                    }
                }
            })
            .catch(err => console.error('Notification check error:', err));
    }
    
    // Start notification checking when activity tab is active
    function startNotificationChecking() {
        if (notificationCheckInterval) clearInterval(notificationCheckInterval);
        notificationCheckInterval = setInterval(checkForNewNotifications, 10000); // Check every 10 seconds
    }
    
    function stopNotificationChecking() {
        if (notificationCheckInterval) {
            clearInterval(notificationCheckInterval);
            notificationCheckInterval = null;
        }
    }
    
    // Start notifications when activity tab is clicked
    const activityNavIcon = document.querySelector('.nav-icon[data-tab="activity"]');
    if (activityNavIcon) {
        activityNavIcon.addEventListener('click', () => {
            setTimeout(startNotificationChecking, 100);
        });
    }
    
    // Stop notifications when leaving activity tab
    document.querySelectorAll('.nav-icon:not([data-tab="activity"])').forEach(icon => {
        icon.addEventListener('click', stopNotificationChecking);
    });
    
    // Responsive design improvements
    function handleResponsiveLayout() {
        const isMobile = window.innerWidth <= 768;
        const isTablet = window.innerWidth <= 1024;
        
        // Adjust video card layout
        const videoCards = document.querySelectorAll('.video-card');
        videoCards.forEach(card => {
            if (isMobile) {
                card.style.maxWidth = '100%';
                card.style.margin = '10px 0';
            } else if (isTablet) {
                card.style.maxWidth = '90%';
                card.style.margin = '15px auto';
            } else {
                card.style.maxWidth = '400px';
                card.style.margin = '20px auto';
            }
        });
        
        // Adjust activity tabs
        const activityTabs = document.querySelector('.activity-tabs');
        if (activityTabs) {
            if (isMobile) {
                activityTabs.style.flexDirection = 'column';
                activityTabs.style.gap = '5px';
            } else {
                activityTabs.style.flexDirection = 'row';
                activityTabs.style.gap = '10px';
            }
        }
        
        // Adjust modal sizes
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
    
    // Call responsive function on load and resize
    window.addEventListener('load', handleResponsiveLayout);
    window.addEventListener('resize', handleResponsiveLayout);
    
    // Improve chat modal functionality
    const chatModal = document.getElementById('chatModal');
    if (chatModal) {
        // Close modal when clicking outside
        chatModal.addEventListener('click', (e) => {
            if (e.target.id === 'chatModal') {
                chatModal.style.display = 'none';
                document.getElementById('messageInput').value = '';
            }
        });
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const chatModal = document.getElementById('chatModal');
            if (chatModal && chatModal.style.display === 'flex') {
                chatModal.style.display = 'none';
                const messageInput = document.getElementById('messageInput');
                if (messageInput) messageInput.value = '';
            }
        }
    });

    // Expose updateSearchBarVisibility function globally
    window.updateSearchBarVisibility = updateSearchBarVisibility;
    
    // Expose handleResponsiveLayout function globally
    window.handleResponsiveLayout = handleResponsiveLayout;
});

// Open chat modal and load messages (global function)
async function openChatModal(receiverId) {
    const modal = document.getElementById('chatModal');
    const chatMessages = document.getElementById('chatMessages');
    const chatUsername = document.getElementById('chatUsername');
    const chatReceiverId = document.getElementById('chatReceiverId');
    
    if (!modal || !chatMessages || !chatUsername || !chatReceiverId) {
        console.error('Chat modal elements not found');
        return;
    }
    
    try {
        // Fetch receiver's username
        const userResponse = await fetch(`./api/get_user.php?id=${receiverId}`);
        const user = await userResponse.json();
        if (!user.success) throw new Error(user.message || 'Failed to get user data');
        chatUsername.textContent = user.user.username;
        chatReceiverId.value = receiverId;

        // Fetch messages
        const messagesResponse = await fetch(`./api/get_messages.php?receiver_id=${receiverId}`);
        const messagesData = await messagesResponse.json();
        if (!messagesData.success) throw new Error(messagesData.message || 'Failed to get messages');
        const messages = messagesData.messages;
        chatMessages.innerHTML = '';
        messages.forEach(msg => {
            const isSender = msg.sender_id == window.currentUserId;
            const messageClass = isSender ? 'message-sent' : 'message-received';
            chatMessages.innerHTML += `
                <div class="chat-message ${messageClass}">
                    <span class="chat-message-text">${msg.message_text}</span>
                    <span class="chat-message-meta">${new Date(msg.created_at).toLocaleTimeString()}</span>
                </div>`;
        });
        chatMessages.scrollTop = chatMessages.scrollHeight;
        modal.style.display = 'flex';
    } catch (err) {
        console.error('Error opening chat:', err);
        alert('Failed to load chat');
    }
}

// Delete message functionality (global function)
document.addEventListener('click', function(e) {
    if (e.target.closest('.delete-message-btn')) {
        const messageId = e.target.closest('.delete-message-btn').dataset.messageId;
        if (confirm('Are you sure you want to delete this message?')) {
            fetch('api/delete_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `message_id=${messageId}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        e.target.closest('.activity-item').remove();
                    } else {
                        alert('Failed to delete message: ' + data.message);
                    }
                })
                .catch(() => alert('Failed to delete message'));
        }
    }
});