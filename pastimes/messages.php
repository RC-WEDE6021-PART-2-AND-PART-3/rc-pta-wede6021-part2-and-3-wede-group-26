<?php
// ============================================================
// messages.php  –  In-App Messaging
// ============================================================
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include_once 'includes/DBConn.php';

$uid   = $_SESSION['user']['user_id'];
$toId  = (int)($_GET['to']   ?? 0);
$itemId= (int)($_GET['item'] ?? 0);

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['message']??''))) {
    $recv = (int)$_POST['receiver_id'];
    $iid  = (int)$_POST['item_id'];
    $msg  = trim($_POST['message']);
    $stmt = $conn->prepare("INSERT INTO tblMessages (sender_id,receiver_id,clothes_id,message) VALUES (?,?,?,?)");
    $stmt->bind_param("iiis", $uid, $recv, $iid, $msg);
    $stmt->execute();
    $stmt->close();
    header("Location: messages.php?to=$recv&item=$iid");
    exit;
}

// Get all conversations for current user
$convos = $conn->query(
    "SELECT DISTINCT
        CASE WHEN m.sender_id = $uid THEN m.receiver_id ELSE m.sender_id END AS other_id,
        u.name AS other_name,
        u.username AS other_username,
        MAX(m.sent_at) AS last_msg
     FROM tblMessages m
     JOIN tblUser u ON u.user_id = CASE WHEN m.sender_id=$uid THEN m.receiver_id ELSE m.sender_id END
     WHERE m.sender_id=$uid OR m.receiver_id=$uid
     GROUP BY other_id
     ORDER BY last_msg DESC"
)->fetch_all(MYSQLI_ASSOC);

// Get thread with selected user
$thread = [];
if ($toId) {
    // Mark as read
    $conn->query("UPDATE tblMessages SET is_read=1 WHERE receiver_id=$uid AND sender_id=$toId");
    $thread = $conn->query(
        "SELECT m.*, u.name AS sender_name
         FROM tblMessages m
         JOIN tblUser u ON u.user_id = m.sender_id
         WHERE (m.sender_id=$uid AND m.receiver_id=$toId)
            OR (m.sender_id=$toId AND m.receiver_id=$uid)
         ORDER BY m.sent_at ASC"
    )->fetch_all(MYSQLI_ASSOC);

    // Get other user name
    $otherUser = $conn->query("SELECT name,username FROM tblUser WHERE user_id=$toId")->fetch_assoc();
}

$conn->close();
$pageTitle = 'Messages – Pastimes';
$cssPath   = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<div style="display:flex;height:calc(100vh - 58px);">
    <!-- Conversation list -->
    <div style="width:280px;border-right:1px solid var(--border);overflow-y:auto;background:#fff;flex-shrink:0;">
        <div style="padding:14px 16px;font-weight:700;color:var(--navy);border-bottom:1px solid var(--border);">💬 Messages</div>
        <?php if (empty($convos)): ?>
            <div style="padding:20px;font-size:13px;color:var(--muted);">No conversations yet.</div>
        <?php else: ?>
            <?php foreach ($convos as $c): ?>
            <a href="messages.php?to=<?= $c['other_id'] ?>" style="display:block;text-decoration:none;">
                <div style="padding:14px 16px;border-bottom:1px solid var(--border);<?= $toId==$c['other_id']?'background:var(--cream);':'' ?>">
                    <div style="font-weight:600;font-size:14px;color:var(--navy);"><?= htmlspecialchars($c['other_name']) ?></div>
                    <div style="font-size:12px;color:var(--muted);">@<?= htmlspecialchars($c['other_username']) ?></div>
                    <div style="font-size:11px;color:var(--muted);margin-top:3px;"><?= date('d M, H:i', strtotime($c['last_msg'])) ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Thread -->
    <div style="flex:1;display:flex;flex-direction:column;background:#F4F4F4;">
        <?php if ($toId && $otherUser): ?>
            <div style="background:#fff;padding:14px 20px;border-bottom:1px solid var(--border);font-weight:700;color:var(--navy);">
                💬 <?= htmlspecialchars($otherUser['name']) ?> <span style="font-weight:400;font-size:13px;color:var(--muted);">@<?= htmlspecialchars($otherUser['username']) ?></span>
            </div>
            <!-- Messages -->
            <div style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:10px;" id="msgFeed">
                <?php if (empty($thread)): ?>
                    <p style="color:var(--muted);font-size:13px;text-align:center;">Start the conversation about this item.</p>
                <?php else: ?>
                    <?php foreach ($thread as $m): ?>
                    <div style="display:flex;<?= $m['sender_id']==$uid?'justify-content:flex-end':'justify-content:flex-start' ?>;">
                        <div style="max-width:65%;padding:10px 14px;border-radius:14px;font-size:14px;
                            <?= $m['sender_id']==$uid
                                ? 'background:var(--navy);color:#fff;border-bottom-right-radius:4px;'
                                : 'background:#fff;color:var(--text);border-bottom-left-radius:4px;box-shadow:0 1px 4px rgba(0,0,0,.07);' ?>">
                            <?= nl2br(htmlspecialchars($m['message'])) ?>
                            <div style="font-size:10px;opacity:.6;margin-top:4px;text-align:right;"><?= date('H:i', strtotime($m['sent_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <!-- Send form -->
            <form method="POST" style="background:#fff;padding:14px 20px;border-top:1px solid var(--border);display:flex;gap:10px;">
                <input type="hidden" name="receiver_id" value="<?= $toId ?>">
                <input type="hidden" name="item_id" value="<?= $itemId ?>">
                <input type="text" name="message" placeholder="Type a message…" required
                       style="flex:1;padding:10px 14px;border:1.5px solid var(--border);border-radius:20px;font-size:14px;outline:none;">
                <button type="submit" class="btn btn-primary">Send</button>
            </form>
        <?php else: ?>
            <div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:15px;">
                <?= empty($convos) ? 'No messages yet. Message a seller from an item page.' : 'Select a conversation to view messages.' ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
    // Auto-scroll to bottom
    var feed = document.getElementById('msgFeed');
    if (feed) feed.scrollTop = feed.scrollHeight;
</script>
<?php include 'includes/footer.php'; ?>
