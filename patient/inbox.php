<?php
include '../includep/header.php';
?>
<style>
/* Hide scrollbar for main content - More comprehensive approach */
.scrollbar-hide {
    /* Firefox */
    scrollbar-width: none !important;
    /* Internet Explorer and Edge */
    -ms-overflow-style: none !important;
    /* Webkit browsers (Chrome, Safari, newer Edge) */
    overflow: -moz-scrollbars-none !important;
}

/* Webkit scrollbar hiding */
.scrollbar-hide::-webkit-scrollbar {
    width: 0 !important;
    height: 0 !important;
    display: none !important;
}

.scrollbar-hide::-webkit-scrollbar-track {
    display: none !important;
}

.scrollbar-hide::-webkit-scrollbar-thumb {
    display: none !important;
}

.scrollbar-hide::-webkit-scrollbar-corner {
    display: none !important;
}

/* Ensure smooth scrolling */
.scrollbar-hide {
    scroll-behavior: smooth;
}

/* Additional scrollbar hiding for table containers */
.overflow-x-auto.scrollbar-hide {
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
    overflow: -moz-scrollbars-none !important;
}

.overflow-x-auto.scrollbar-hide::-webkit-scrollbar {
    width: 0 !important;
    height: 0 !important;
    display: none !important;
}

.overflow-x-auto.scrollbar-hide::-webkit-scrollbar-track {
    display: none !important;
}

.overflow-x-auto.scrollbar-hide::-webkit-scrollbar-thumb {
    display: none !important;
}

/* Force hide scrollbars on all elements */
* {
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
}

*::-webkit-scrollbar {
    width: 0 !important;
    height: 0 !important;
    display: none !important;
}

*::-webkit-scrollbar-track {
    display: none !important;
}

*::-webkit-scrollbar-thumb {
    display: none !important;
}

*::-webkit-scrollbar-corner {
    display: none !important;
}

/* Specific targeting for body and html */
html, body {
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
    overflow: -moz-scrollbars-none !important;
}

html::-webkit-scrollbar, body::-webkit-scrollbar {
    width: 0 !important;
    height: 0 !important;
    display: none !important;
}

html::-webkit-scrollbar-track, body::-webkit-scrollbar-track {
    display: none !important;
}

html::-webkit-scrollbar-thumb, body::-webkit-scrollbar-thumb {
    display: none !important;
}

html::-webkit-scrollbar-corner, body::-webkit-scrollbar-corner {
    display: none !important;
}
</style>

<?php
try {
    // Create messages table if not exists
    $db->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        sender_name VARCHAR(255) NOT NULL,
        sender_role VARCHAR(50) NOT NULL,
        recipient_id INT NOT NULL,
        recipient_name VARCHAR(255) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_recipient (recipient_id),
        INDEX idx_sender (sender_id),
        INDEX idx_created_at (created_at)
    )");
    
    // Get patient ID from session
    $patient_id = isset($_SESSION['student_row_id']) ? $_SESSION['student_row_id'] : null;
    
    if ($patient_id) {
        // Fetch messages for this patient
        $stmt = $db->prepare('SELECT * FROM messages WHERE recipient_id = ? ORDER BY created_at DESC');
        $stmt->execute([$patient_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Mark messages as read when viewed
        if (!empty($messages)) {
            $update_stmt = $db->prepare('UPDATE messages SET is_read = TRUE WHERE recipient_id = ? AND is_read = FALSE');
            $update_stmt->execute([$patient_id]);
        }
    } else {
        $messages = [];
    }
    
} catch (PDOException $e) {
    $messages = [];
    $error_message = "Database connection failed: " . $e->getMessage();
}
?>
<main class="flex-1 overflow-y-auto bg-gray-50 p-6 ml-16 md:ml-64 mt-[56px] scrollbar-hide">
    <!-- Modern Email Interface Design -->
    
        <!-- Header Section -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Inbox</h1>
            <p class="text-gray-600">Messages from clinic staff</p>
        </div>
        
        <?php if (isset($error_message)): ?>
            <?php showErrorModal(htmlspecialchars($error_message), 'Error'); ?>
        <?php endif; ?>
        
        <!-- Two-Column Layout -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="flex h-[600px]">
                <!-- Left Pane - Message List -->
                <div class="w-1/3 border-r border-gray-200 bg-gray-50">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900 mb-1">Messages</h2>
                        <p class="text-sm text-gray-500"><?php echo count($messages); ?> messages</p>
                    </div>
                    
                    <?php if (empty($messages)): ?>
                        <div class="flex flex-col items-center justify-center h-full text-center p-8">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                <i class="ri-mail-line text-2xl text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No messages yet</h3>
                            <p class="text-sm text-gray-500">Messages from clinic staff will appear here</p>
                </div>
            <?php else: ?>
                        <div class="overflow-y-auto scrollbar-hide h-full pb-20">
                    <?php foreach ($messages as $index => $msg): ?>
                                <div class="message-item <?php echo $index < count($messages) - 1 ? 'border-b border-gray-200' : 'mb-4'; ?> hover:bg-white transition-colors cursor-pointer" onclick="showMessageModal(<?php echo $index; ?>)">
                                    <div class="p-4">
                                        <div class="flex items-start space-x-3">
                                            <!-- Checkbox -->
                                            <div class="flex-shrink-0 mt-1">
                                                <input type="checkbox" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            </div>
                                            
                                            <!-- Message Content -->
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center justify-between mb-1">
                                                    <div class="flex items-center space-x-2">
                                                        <span class="font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($msg['sender_name']); ?></span>
                                            <?php if (!$msg['is_read']): ?>
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Unread</span>
                                            <?php endif; ?>
                                        </div>
                                                    <div class="flex items-center space-x-2">
                                                        <span class="text-xs text-gray-500"><?php echo date('M j', strtotime($msg['created_at'])); ?></span>
                                                        <button class="text-gray-400 hover:text-yellow-500 transition-colors" onclick="toggleStar(<?php echo $index; ?>, event)">
                                                            <i class="ri-star-line text-sm" id="star-<?php echo $index; ?>"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <h3 class="font-semibold text-gray-900 mb-1 truncate"><?php echo htmlspecialchars($msg['subject']); ?></h3>
                                                
                                                <p class="text-sm text-gray-600 truncate">
                                                    <?php 
                                                    $message_preview = strip_tags($msg['message']);
                                                    echo htmlspecialchars(substr($message_preview, 0, 60)) . (strlen($message_preview) > 60 ? '...' : '');
                                                    ?>
                                                </p>
                                                
                                                <div class="flex items-center justify-between mt-2">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                        <?php echo ucfirst(htmlspecialchars($msg['sender_role'])); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Pane - Message Content -->
                <div class="flex-1 bg-white">
                    <div class="h-full flex flex-col">
                        <!-- Message Header -->
                        <div class="p-6 border-b border-gray-200" id="messageHeader">
                            <div class="flex items-start justify-between">
                                <div class="flex items-start space-x-4">
                                    <!-- Avatar -->
                                    <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center" id="messageAvatar">
                                        <span class="text-sm font-medium text-gray-600">MS</span>
                                    </div>
                                    
                                    <div class="flex-1">
                                        <h2 class="text-xl font-semibold text-gray-900 mb-1" id="messageSubject">Select a message to view</h2>
                                        <p class="text-sm text-gray-500" id="messageSender">Choose a message from the list to see its content</p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center space-x-2">
                                    <button class="p-2 text-gray-400 hover:text-yellow-500 transition-colors" onclick="toggleStarFromHeader()">
                                        <i class="ri-star-line text-lg" id="headerStar"></i>
                                    </button>
                                    <button class="p-2 text-gray-400 hover:text-red-500 transition-colors" onclick="deleteMessage()">
                                        <i class="ri-delete-bin-line text-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>


                        <!-- Message Content -->
                        <div class="flex-1 p-6 overflow-y-auto scrollbar-hide" id="messageContent">
                            <div class="flex items-center justify-center h-full" id="messagePlaceholder">
                                <div class="text-center">
                                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i class="ri-mail-line text-2xl text-gray-400"></i>
                                    </div>
                                    <h3 class="text-lg font-medium text-gray-900 mb-2">No message selected</h3>
                                    <p class="text-sm text-gray-500">Choose a message from the list to view its content</p>
                                </div>
        </div>
                            
                            <!-- Actual Message Content (hidden by default) -->
                            <div class="hidden" id="messageBody">
                                <div class="flex items-center gap-2 mb-6">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800" id="messageRole"></span>
                                    <span class="text-sm text-gray-500">From clinic staff</span>
                                </div>
                                <div class="text-gray-800 leading-relaxed" id="messageText"></div>
                            </div>
        </div>
            </div>
        </div>
    </div>
</div>
    
</main>


<script>
// Message data for modal
const messageData = <?php echo json_encode($messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

// Track current selected message index
let currentSelectedIndex = -1;

// Initialize starred messages from localStorage
function initializeStarredMessages() {
    const starredMessages = JSON.parse(localStorage.getItem('starredMessages') || '[]');
    
    // Apply starred states to message list
    starredMessages.forEach(index => {
        if (index < messageData.length) {
            const starIcon = document.getElementById(`star-${index}`);
            if (starIcon) {
                starIcon.classList.remove('ri-star-line', 'text-gray-400');
                starIcon.classList.add('ri-star-fill', 'text-yellow-500');
            }
        }
    });
}

// Save starred messages to localStorage
function saveStarredMessages() {
    const starredMessages = [];
    document.querySelectorAll('.ri-star-fill').forEach(starIcon => {
        const id = starIcon.id;
        if (id.startsWith('star-')) {
            const index = parseInt(id.replace('star-', ''));
            starredMessages.push(index);
        }
    });
    localStorage.setItem('starredMessages', JSON.stringify(starredMessages));
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeStarredMessages();
});

// Show message in right pane
function showMessageModal(index) {
    const msg = messageData[index];
    currentSelectedIndex = index;
    
    // Remove active state from all message items
    document.querySelectorAll('.message-item').forEach(item => {
        item.classList.remove('bg-blue-50', 'border-blue-200');
        item.classList.add('hover:bg-white');
    });
    
    // Add active state to selected message
    const selectedItem = document.querySelectorAll('.message-item')[index];
    selectedItem.classList.add('bg-blue-50', 'border-blue-200');
    selectedItem.classList.remove('hover:bg-white');
    
    // Update message header
    document.getElementById('messageSubject').textContent = msg.subject;
    document.getElementById('messageSender').textContent = `${msg.sender_name} • ${new Date(msg.created_at).toLocaleString()}`;
    
    // Update avatar with sender initials
    const initials = msg.sender_name.split(' ').map(name => name.charAt(0)).join('').toUpperCase();
    document.getElementById('messageAvatar').innerHTML = `<span class="text-sm font-medium text-gray-600">${initials}</span>`;
    
    // Update message content
    document.getElementById('messageRole').textContent = msg.sender_role.charAt(0).toUpperCase() + msg.sender_role.slice(1);
    document.getElementById('messageText').innerHTML = msg.message.replace(/\n/g, '<br>');
    
    // Sync header star with message list star
    syncHeaderStar();
    
    // Show message content and hide placeholder
    document.getElementById('messagePlaceholder').classList.add('hidden');
    document.getElementById('messageBody').classList.remove('hidden');
}

// Toggle star functionality
function toggleStar(index, event) {
    event.stopPropagation(); // Prevent message selection when clicking star
    
    const starIcon = document.getElementById(`star-${index}`);
    const isStarred = starIcon.classList.contains('ri-star-fill');
    
    if (isStarred) {
        // Unstar the message
        starIcon.classList.remove('ri-star-fill', 'text-yellow-500');
        starIcon.classList.add('ri-star-line', 'text-gray-400');
    } else {
        // Star the message
        starIcon.classList.remove('ri-star-line', 'text-gray-400');
        starIcon.classList.add('ri-star-fill', 'text-yellow-500');
    }
    
    // Save starred state to localStorage
    saveStarredMessages();
    
    // Sync header star if this is the currently selected message
    if (currentSelectedIndex === index) {
        syncHeaderStar();
    }
}

// Sync header star with message list star
function syncHeaderStar() {
    if (currentSelectedIndex >= 0) {
        const listStar = document.getElementById(`star-${currentSelectedIndex}`);
        const headerStar = document.getElementById('headerStar');
        
        if (listStar.classList.contains('ri-star-fill')) {
            // Message is starred
            headerStar.classList.remove('ri-star-line', 'text-gray-400');
            headerStar.classList.add('ri-star-fill', 'text-yellow-500');
        } else {
            // Message is not starred
            headerStar.classList.remove('ri-star-fill', 'text-yellow-500');
            headerStar.classList.add('ri-star-line', 'text-gray-400');
        }
    }
}

// Toggle star from header
function toggleStarFromHeader() {
    if (currentSelectedIndex >= 0) {
        // Trigger the same toggle as clicking the star in the message list
        const listStar = document.getElementById(`star-${currentSelectedIndex}`);
        const event = new Event('click');
        listStar.parentElement.click();
        
        // Save starred state to localStorage
        saveStarredMessages();
    }
}

// Delete message functionality
function deleteMessage() {
    if (currentSelectedIndex >= 0) {
        const msg = messageData[currentSelectedIndex];
        
        // Show custom confirmation modal
        showConfirmModal(
            `Are you sure you want to delete the message "${msg.subject}"?`,
            function() {
                // Call delete endpoint
                deleteMessageFromDatabase(msg.id, function(success) {
                    if (success) {
                        // Remove message from DOM
                        const messageItem = document.querySelectorAll('.message-item')[currentSelectedIndex];
                        if (messageItem) {
                            messageItem.remove();
                        }
                        
                        // Remove from localStorage starred messages if it was starred
                        const starredMessages = JSON.parse(localStorage.getItem('starredMessages') || '[]');
                        const updatedStarredMessages = starredMessages.filter(index => index !== currentSelectedIndex);
                        localStorage.setItem('starredMessages', JSON.stringify(updatedStarredMessages));
                        
                        // Reset to placeholder state
                        resetToPlaceholder();
                        
                        // Update message count
                        updateMessageCount();
                        
                        // Show success message
                        showSimpleSuccessMessage('Message deleted successfully');
                        
                        // Refresh the page after a short delay
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        // Show error message
                        showSimpleErrorMessage('Failed to delete message');
                    }
                });
            },
            function() {
                // User cancelled deletion
            }
        );
    }
}

// Delete message from database
function deleteMessageFromDatabase(messageId, callback) {
    const formData = new FormData();
    formData.append('message_id', messageId);
    
    fetch('delete_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            callback(true);
        } else {
            console.error('Delete error:', data.message);
            callback(false);
        }
    })
    .catch(error => {
        console.error('Network error:', error);
        callback(false);
    });
}

// Reset to placeholder state
function resetToPlaceholder() {
    document.getElementById('messagePlaceholder').classList.remove('hidden');
    document.getElementById('messageBody').classList.add('hidden');
    document.getElementById('messageSubject').textContent = 'Select a message to view';
    document.getElementById('messageSender').textContent = 'Choose a message from the list to see its content';
    document.getElementById('messageAvatar').innerHTML = '<span class="text-sm font-medium text-gray-600">MS</span>';
    currentSelectedIndex = -1;
}

// Update message count
function updateMessageCount() {
    const messageCount = document.querySelectorAll('.message-item').length;
    const countElement = document.querySelector('.text-sm.text-gray-500');
    if (countElement) {
        countElement.textContent = `${messageCount} message${messageCount !== 1 ? 's' : ''}`;
    }
}

// Custom confirmation modal function that matches the design
function showConfirmModal(message, onConfirm, onCancel) {
    const modalId = 'confirmModal_' + Date.now();
    const modal = document.createElement('div');
    modal.id = modalId;
    modal.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;z-index:9999;display:flex;align-items:center;justify-content:center;pointer-events:none;background:rgba(255,255,255,0.18);';

    modal.innerHTML = `
    <div style='background:rgba(255,255,255,0.95); color:#d97706; min-width:300px; max-width:90vw; padding:24px 32px; border-radius:16px; box-shadow:0 4px 32px rgba(217,119,6,0.15); font-size:1.1rem; font-weight:500; text-align:center; border:1.5px solid #d97706; display:flex; flex-direction:column; gap:16px; pointer-events:auto;'>
        <div style='display:flex; align-items:center; justify-content:center; gap:12px;'>
            <span style='font-size:2rem;line-height:1;color:#d97706;'>&#9888;</span>
            <span style='color:#374151;'>${message}</span>
        </div>
        <div style='display:flex; gap:12px; justify-content:center;'>
            <button id='confirmBtn' style='background:#d97706; color:white; padding:8px 16px; border-radius:8px; font-weight:500; border:none; cursor:pointer;'>Confirm</button>
            <button id='cancelBtn' style='background:#f3f4f6; color:#374151; padding:8px 16px; border-radius:8px; font-weight:500; border:1px solid #d1d5db; cursor:pointer;'>Cancel</button>
        </div>
    </div>
`;

    document.body.appendChild(modal);

    const confirmBtn = modal.querySelector('#confirmBtn');
    const cancelBtn = modal.querySelector('#cancelBtn');

    confirmBtn.onclick = function() {
        modal.style.opacity = '0';
        setTimeout(() => {
            if (modal && modal.parentNode) {
                modal.parentNode.removeChild(modal);
            }
            if (typeof onConfirm === 'function') onConfirm();
        }, 300);
    };

    cancelBtn.onclick = function() {
        modal.style.transition = 'opacity 0.3s';
        modal.style.opacity = '0';
        setTimeout(() => {
            if (modal && modal.parentNode) {
                modal.parentNode.removeChild(modal);
            }
            if (typeof onCancel === 'function') onCancel();
        }, 300);
    };
}

// Simple success message function (no buttons, auto-dismiss)
function showSimpleSuccessMessage(message) {
    // Remove any existing notification
    const existingToast = document.getElementById('messageToast');
    if (existingToast) {
        existingToast.remove();
    }

    const notification = document.createElement('div');
    notification.id = 'messageToast';
    notification.style.cssText = `
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    background: rgba(255,255,255,0.18);
`;

    notification.innerHTML = `
    <div style="background:rgba(255,255,255,0.7); color:#2563eb; min-width:220px; max-width:90vw; padding:20px 36px; border-radius:16px; box-shadow:0 4px 32px rgba(37,99,235,0.10); font-size:1.1rem; font-weight:500; text-align:center; border:1.5px solid #2563eb; display:flex; align-items:center; gap:12px; pointer-events:auto;">
        <span style="font-size:2rem;line-height:1;color:#2563eb;">&#10003;</span>
        <span>${message}</span>
    </div>
`;

    document.body.appendChild(notification);

    // Auto-dismiss after 1.2 seconds with fade out
    setTimeout(() => {
        notification.style.transition = 'opacity 0.3s';
        notification.style.opacity = '0';
        setTimeout(() => {
            if (notification && notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 1200);
}

// Simple error message function
function showSimpleErrorMessage(message) {
    // Remove any existing notification
    const existingToast = document.getElementById('errorToast');
    if (existingToast) {
        existingToast.remove();
    }

    const notification = document.createElement('div');
    notification.id = 'errorToast';
    notification.style.cssText = `
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    background: rgba(255,255,255,0.18);
`;

    notification.innerHTML = `
    <div style="background:rgba(255,255,255,0.7); color:#dc2626; min-width:220px; max-width:90vw; padding:20px 36px; border-radius:16px; box-shadow:0 4px 32px rgba(220,38,38,0.10); font-size:1.1rem; font-weight:500; text-align:center; border:1.5px solid #dc2626; display:flex; align-items:center; gap:12px; pointer-events:auto;">
        <span style="font-size:2rem;line-height:1;color:#dc2626;">&#10060;</span>
        <span>${message}</span>
    </div>
`;

    document.body.appendChild(notification);

    // Auto-dismiss after 2 seconds with fade out
    setTimeout(() => {
        notification.style.transition = 'opacity 0.3s';
        notification.style.opacity = '0';
        setTimeout(() => {
            if (notification && notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 2000);
}



</script>

<?php includeModalSystem(); ?>

<?php
include '../includep/footer.php';
?>
