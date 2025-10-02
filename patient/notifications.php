<?php
// Mark notification as read if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'], $_POST['id'])) {
    include '../includes/db_connect.php';
    try {
        $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?');
        $stmt->execute([$_POST['id']]);
    } catch (PDOException $e) {
        // Handle error silently
    }
    exit;
}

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
$student_id = $_SESSION['student_row_id'];
$notifications = [];
try {
    $stmt = $db->prepare('SELECT id, message, is_read, created_at FROM notifications WHERE student_id = ? ORDER BY created_at DESC');
    $stmt->execute([$student_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $notifications = [];
}
?>

<main class="flex-1 overflow-y-auto bg-gray-50 p-6 ml-16 md:ml-64 mt-[56px] scrollbar-hide">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Notifications</h2>
    <div class="bg-white rounded shadow p-6">
        <h3 class="text-lg font-semibold mb-4">Notification Feed</h3>
        <ul class="divide-y divide-gray-200 scrollbar-hide">
            <?php foreach ($notifications as $notif): ?>
            <?php
                $is_appointment = preg_match('/appointment|approved|declined|cancelled|canceled|rescheduled/i', $notif['message']);
                $is_message = preg_match('/message|agenda/i', $notif['message']);
                $redirect_url = '';
                if ($is_appointment) {
                    $redirect_url = 'appointments.php';
                } elseif ($is_message) {
                    $redirect_url = 'inbox.php';
                }
            ?>
            <li class="flex items-start gap-4 py-4<?= $notif['is_read'] ? ' opacity-50' : '' ?>">
                <div class="flex-1">
                    <?php if ($redirect_url): ?>
                        <a href="<?= $redirect_url ?>?notif_id=<?= $notif['id'] ?>" class="block text-gray-800 hover:text-primary transition underline" onclick="markNotificationRead(<?= $notif['id'] ?>)">
                            <?= $notif['message'] ?>
                        </a>
                    <?php else: ?>
                        <span class="text-gray-800"><?= $notif['message'] ?></span>
                    <?php endif; ?>
                    <div class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($notif['created_at']) ?></div>
                </div>
            </li>
            <?php endforeach; ?>
            <?php if (empty($notifications)): ?>
            <li class="py-4 text-gray-500">No notifications found.</li>
            <?php endif; ?>
        </ul>
        <script>
        function markNotificationRead(id) {
            fetch('notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'mark_read=1&id=' + encodeURIComponent(id)
            });
        }
    </script>
    </div>
</main>

<?php
include '../includep/footer.php';
?>