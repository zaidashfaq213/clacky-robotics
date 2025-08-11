// Language change handler
function changeLanguage() {
    const lang = document.getElementById('language-selector').value;
    console.log('Changing language to:', lang);
    fetch('./change_language.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `language=${lang}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                console.error('Language change failed:', data.message);
            }
        })
        .catch(error => console.error('Language change error:', error));
}

// Load conversations
function loadConversations() {
    const conversationsList = document.getElementById('conversationsList');
    console.log('Loading conversations for user:', currentUserId);
    fetch('./api/get_conversations.php')
        .then(response => {
            console.log('Get conversations response status:', response.status);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                conversationsList.innerHTML = '';
                if (data.conversations.length === 0) {
                    conversationsList.innerHTML = '<p class="no-conversations">No conversations yet. Start chatting with other users!</p>';
                    return;
                }
                data.conversations.forEach(conv => {
                    const item = document.createElement('div');
                    item.className = `conversation-item ${conv.user_id == getSelectedUserId() ? 'active' : ''}`;
                    item.dataset.userId = conv.user_id;
                    item.innerHTML = `
                        <img src="${conv.profile_pic || './assets/images/default_avatar.jpg'}" alt="Avatar" onerror="this.src='./assets/images/default_avatar.jpg'">
                        <div class="conversation-info">
                            <div class="conversation-username">@${conv.username}</div>
                            <div class="conversation-preview">${conv.last_message || 'No messages yet'}</div>
                            ${conv.unread_count > 0 ? `<div class="unread-indicator">${conv.unread_count}</div>` : ''}
                        </div>
                    `;
                    item.addEventListener('click', () => openChat(conv.user_id, conv.username));
                    conversationsList.appendChild(item);
                });
            } else {
                conversationsList.innerHTML = `<p>${translations.chat_error}: ${data.message}</p>`;
                console.error('Conversations load failed:', data.message);
            }
        })
        .catch(error => {
            conversationsList.innerHTML = `<p>${translations.chat_error}</p>`;
            console.error('Conversations load error:', error);
        });
}

// Get selected user ID from URL
function getSelectedUserId() {
    const params = new URLSearchParams(window.location.search);
    const userId = params.get('user_id');
    console.log('Selected user ID:', userId);
    return userId;
}

// Get user data by ID
async function getUserData(userId) {
    try {
        console.log('Fetching user data for ID:', userId);
        const response = await fetch(`./api/get_user.php?id=${userId}`);
        console.log('Response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        console.log('User data response:', data);
        
        if (data.success) {
            return data.user;
        } else {
            throw new Error(data.message || 'Failed to get user data');
        }
    } catch (error) {
        console.error('Error getting user data:', error);
        return null;
    }
}

// Open chat with a user
function openChat(userId, username) {
    console.log('Opening chat with user:', userId, username);
    const chatWithUser = document.getElementById('chatWithUser');
    chatWithUser.innerHTML = `${translations.chat_with} @${username}`;
    document.getElementById('chatUsername').textContent = username;
    
    // Update active conversation
    document.querySelectorAll('.conversation-item').forEach(item => item.classList.remove('active'));
    const conversationItem = document.querySelector(`.conversation-item[data-user-id="${userId}"]`);
    if (conversationItem) {
        conversationItem.classList.add('active');
    }
    
    // Update URL
    history.pushState(null, '', `./messages.php?user_id=${userId}`);
    
    // Load messages
    loadMessages(userId);
}

// Load messages for a user
function loadMessages(receiverId) {
    const chatMessages = document.getElementById('chatMessages');
    console.log('Loading messages for receiver:', receiverId);
    fetch(`./api/get_messages.php?receiver_id=${receiverId}`)
        .then(response => {
            console.log('Get messages response status:', response.status);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                chatMessages.innerHTML = '';
                if (data.messages.length === 0) {
                    chatMessages.innerHTML = '<p class="no-messages">No messages yet. Start the conversation!</p>';
                    return;
                }
                data.messages.forEach(message => {
                    const isSent = message.sender_id == currentUserId;
                    const messageElement = document.createElement('div');
                    messageElement.className = `chat-message ${isSent ? 'chat-message-sent' : 'chat-message-received'}`;
                    messageElement.innerHTML = `
                        <span class="chat-message-text">${message.message_text}</span>
                        <span class="chat-message-meta">${new Date(message.created_at).toLocaleString()}</span>
                        ${isSent ? `<button class="delete-message-btn" data-message-id="${message.id}"><i class="fas fa-trash"></i></button>` : ''}
                    `;
                    chatMessages.appendChild(messageElement);
                });
                chatMessages.scrollTop = chatMessages.scrollHeight;
            } else {
                chatMessages.innerHTML = `<p>${translations.chat_error}: ${data.message}</p>`;
                console.error('Messages load failed:', data.message);
            }
        })
        .catch(error => {
            chatMessages.innerHTML = `<p>${translations.chat_error}</p>`;
            console.error('Messages load error:', error);
        });
}

// Send message
document.getElementById('sendMessageForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const receiverId = getSelectedUserId();
    const messageText = document.getElementById('messageInput').value.trim();
    console.log('Sending message to:', receiverId, 'Text:', messageText);
    
    if (!receiverId) {
        alert(translations.select_user || 'Please select a user to chat with');
        return;
    }
    if (!messageText) {
        alert(translations.send_message_error || 'Message cannot be empty');
        return;
    }
    
    fetch('./api/send_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `receiver_id=${receiverId}&message_text=${encodeURIComponent(messageText)}`
    })
        .then(response => {
            console.log('Send message response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Send message response:', data);
            if (data.success) {
                console.log('Message sent successfully:', data.message);
                document.getElementById('messageInput').value = '';
                loadMessages(receiverId);
                loadConversations();
            } else {
                alert(`${translations.send_message_error}: ${data.message}`);
                console.error('Send message failed:', data.message);
            }
        })
        .catch(error => {
            console.error('Send message error:', error);
            alert(`${translations.send_message_error}: ${error.message}`);
        });
});

// Delete message
document.addEventListener('click', function(e) {
    if (e.target.closest('.delete-message-btn')) {
        const messageId = e.target.closest('.delete-message-btn').dataset.messageId;
        console.log('Deleting message:', messageId);
        if (confirm(translations.confirm_delete_message)) {
            fetch('./api/delete_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `message_id=${messageId}`
            })
                .then(response => {
                    console.log('Delete message response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        e.target.closest('.chat-message').remove();
                        loadConversations();
                    } else {
                        alert(`${translations.delete_message_error}: ${data.message}`);
                        console.error('Delete message failed:', data.message);
                    }
                })
                .catch(error => {
                    alert(translations.delete_message_error);
                    console.error('Delete message error:', error);
                });
        }
    }
});

// Initialize page
document.addEventListener('DOMContentLoaded', async () => {
    console.log('Initializing messages page');
    loadConversations();
    
    const userId = getSelectedUserId();
    if (userId) {
        console.log('User ID from URL:', userId);
        try {
            const userData = await getUserData(userId);
            if (userData) {
                console.log('Opening chat with user:', userData.username);
                openChat(userId, userData.username);
            } else {
                console.error('Failed to get user data');
                // Don't show alert, just log the error
                console.log('User not found, showing conversations list');
            }
        } catch (error) {
            console.error('Error initializing chat:', error);
        }
    } else {
        console.log('No user ID in URL, showing conversations list');
    }
});