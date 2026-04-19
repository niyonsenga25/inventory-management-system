<?php
require 'includes/db_connect.php';
include 'includes/header.php';

$success = '';
$error = '';

// Handle Sending a Message from the page
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    $sender_id = $_SESSION['user_id'];

    if (!empty($message) && !empty($receiver_id)) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $message]);
        $success = "Message sent successfully!";
    } else {
        $error = "Please select a user and type a message.";
    }
}

// Fetch all users (excluding the currently logged-in user) WITH THEIR ROLES
$users_stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, r.role_name 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id 
    WHERE u.id != ?
");
$users_stmt->execute([$_SESSION['user_id']]);
$users = $users_stmt->fetchAll();

// Fetch message history for the logged-in user WITH ROLES
$history_stmt = $pdo->prepare("
    SELECT m.*, 
           sender.name as sender_name, r_sender.role_name as sender_role,
           receiver.name as receiver_name, r_receiver.role_name as receiver_role
    FROM messages m
    JOIN users sender ON m.sender_id = sender.id
    LEFT JOIN roles r_sender ON sender.role_id = r_sender.id
    JOIN users receiver ON m.receiver_id = receiver.id
    LEFT JOIN roles r_receiver ON receiver.role_id = r_receiver.id
    WHERE m.sender_id = ? OR m.receiver_id = ?
    ORDER BY m.created_at DESC LIMIT 50
");
$history_stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$history = $history_stmt->fetchAll();
?>

<div class="d-flex justify-content-between mb-4">
    <h2 class="text-dark"><i class="fas fa-envelope text-primary"></i> System Communications</h2>
</div>

<?php if($success) echo "<div class='alert alert-success shadow-sm'><i class='fas fa-check'></i> $success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger shadow-sm'><i class='fas fa-times'></i> $error</div>"; ?>

<div class="row">
    <!-- Compose Message Box -->
    <div class="col-md-5 mb-4">
        <div class="card shadow border-primary h-100">
            <div class="card-header bg-primary text-white fs-5"><i class="fas fa-paper-plane"></i> Compose Message</div>
            <div class="card-body bg-light">
                <form method="POST">
                    <div class="mb-3">
                        <label class="fw-bold">Send To:</label>
                        <select name="receiver_id" class="form-select border-primary" required>
                            <option value="">-- Select Staff Member --</option>
                            <?php foreach($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['name']); ?> - [<?php echo htmlspecialchars($u['role_name'] ?? 'User'); ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">Message:</label>
                        <textarea name="message" class="form-control border-primary" rows="5" placeholder="Type your message here..." required></textarea>
                    </div>
                    <button type="submit" name="send_message" class="btn btn-primary w-100 fs-5 fw-bold shadow"><i class="fas fa-paper-plane"></i> Send Message</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Message History -->
    <div class="col-md-7 mb-4">
        <div class="card shadow h-100">
            <div class="card-header bg-dark text-white fs-5"><i class="fas fa-history"></i> Conversation History</div>
            <div class="card-body p-0" style="max-height: 500px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    <?php foreach($history as $msg): ?>
                        <?php 
                            $is_sent_by_me = ($msg['sender_id'] == $_SESSION['user_id']); 
                            $bg_class = $is_sent_by_me ? 'bg-light' : 'bg-white';
                        ?>
                        <li class="list-group-item <?php echo $bg_class; ?> p-3 border-bottom">
                            <div class="d-flex justify-content-between w-100 mb-2">
                                <h6 class="mb-1 fw-bold">
                                    <?php if($is_sent_by_me): ?>
                                        <span class="text-primary"><i class="fas fa-arrow-right"></i> Sent to: <?php echo htmlspecialchars($msg['receiver_name']); ?></span>
                                        <span class="badge bg-secondary ms-1" style="font-size: 10px;"><?php echo htmlspecialchars($msg['receiver_role'] ?? 'User'); ?></span>
                                    <?php else: ?>
                                        <span class="text-success"><i class="fas fa-arrow-left"></i> From: <?php echo htmlspecialchars($msg['sender_name']); ?></span>
                                        <span class="badge bg-secondary ms-1" style="font-size: 10px;"><?php echo htmlspecialchars($msg['sender_role'] ?? 'User'); ?></span>
                                    <?php endif; ?>
                                </h6>
                                <small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($msg['created_at'])); ?></small>
                            </div>
                            
                            <p class="mb-2 text-dark" style="background: #f8f9fa; padding: 10px; border-radius: 5px; border-left: 3px solid #ccc;">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </p>
                            
                            <div class="d-flex justify-content-end">
                                <small class="fw-bold">
                                    <?php if($msg['is_read']): ?>
                                        <span class="text-success"><i class="fas fa-check-double"></i> Read</span>
                                    <?php else: ?>
                                        <span class="text-danger"><i class="fas fa-envelope"></i> Unread</span>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    <?php if(!$history): ?>
                        <li class="list-group-item text-center py-4 text-muted">No messages found. Start a conversation!</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>