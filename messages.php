<?php


$conversations = [];
try {
    $stmt = $pdo->prepare("
    WITH latest AS (
        SELECT id,
               CASE WHEN sender = :me THEN receiver ELSE sender END AS other_id
        FROM Messages
        WHERE sender = :me OR receiver = :me
        GROUP BY other_id
        HAVING MAX(timeStamp)
    )
    SELECT m.id,
           m.text,
           m.timeStamp,
           m.sender,
           -- figure out who the other user is for this row
           CASE WHEN m.sender = :me THEN m.receiver ELSE m.sender END AS other_user_id,
           u.username,
           u.profileImage
    FROM Messages m
    JOIN latest l ON l.id = m.id
    JOIN User u   ON u.id = (CASE WHEN m.sender = :me THEN m.receiver ELSE m.sender END)
    ORDER BY m.timeStamp DESC
");
    $stmt->execute(['me' => $user_id]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error fetching conversations: " . $e->getMessage();
    exit;
}
?>

<body>    
    <main class="messages-container">
            <aside class="conversation-sidebar shadow rounded pad-md">
                <h2 class="messages-header">All Messages</h2>
                <ul class="conversation-list">
                    <?php if (empty($conversations)): ?>
                        <li class="no-conversations">No conversations yet.</li>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <?php
                            // Determine if the logged-in user is the sender
                            $is_sender = $conv['sender'] == $user_id;
                            $prefix = $is_sender ? 'Me: ' : '';
                            // Truncate the message preview to 20 characters
                            $preview = strlen($conv['text']) > 20 ? substr($conv['text'], 0, 20) . '...' : $conv['text'];
                            // Calculate time difference
                            $time_diff = time() - strtotime($conv['timeStamp']);
                            $time_display = $time_diff < 3600 ? round($time_diff / 60) . 'm' : round($time_diff / 3600) . 'h';
                            ?>
                            <li class="conversation-item transition" data-conversation-id="<?php echo $conv['id']; ?>" data-other-user-id="<?php echo $conv['other_user_id']; ?>">
                                <div class="conversation-avatar">
                                    <img src="<?php echo htmlspecialchars($conv['profileImage'] ?? 'images/default_user.png'); ?>" alt="Avatar">
                                    <span class="online-status"></span>
                                </div>
                                <div class="conversation-details">
                                    <div class="conversation-header">
                                        <span class="username"><?php echo htmlspecialchars($conv['username']); ?></span>
                                        <span class="time"><?php echo $time_display; ?></span>
                                    </div>
                                    <p class="message-preview"><?php echo $prefix . htmlspecialchars($preview); ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </aside>

            <!-- Main Chat Area -->
            <section class="chat-area" id="chatArea">
                <div class="chat-placeholder" id="chatPlaceholder">
                    <img src="images/chat-placeholder.png" alt="Chat Placeholder" class="placeholder-image">
                    <h3>Pick up where you left off</h3>
                    <p>Select a conversation and chat away.</p>
                </div>
                <div class="chat-messages" id="chatMessages" style="display: none;">
                    <div class="chat-header">
                        <h3 id="chatWith"></h3>
                    </div>
                    <div class="messages-list" id="messagesList">
                        <!-- Messages will be loaded here -->
                    </div>
                    <div class="message-input">
                        <textarea id="messageInput" placeholder="Type a message..."></textarea>
                        <button id="sendMessage" class="transition rounded pad-md">Send</button>
                    </div>
                </div>
            </section>
        </main>


    </div>
</body>

</html>