<?php
// messages.php
session_start();
require_once "database/db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch conversations (group by user1 and user2, get the latest message for each conversation)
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

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - FreeLance</title>
    <link rel="icon" href="images/Captura de ecrã 2025-04-16 174318.png">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="messages-wrapper">

        <header id="TopBar" class="pad-lg">
            <h1>FreeLance</h1>
            <form action="search.php" method="get" role="search">
                <input class="searchbar rounded" type="search" name="search" placeholder="Search…">
            </form>
            <nav class="user-nav">
                <ul id="user-controls">
                    <li><a href="messages.php">Messages</a></li>
                    <li class="profile-dropdown">
                        <div class="profile-icon">
                            <img src="<?php echo htmlspecialchars($_SESSION['profileImage'] ?? 'images/default_user.jpg'); ?>" alt="Avatar">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </div>
                        <ul class="dropdown-menu shadow rounded">
                            <li><a href="profile.php" class="transition pad-md">Profile</a></li>
                            <li><a href="logout.php" class="logout transition pad-md">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </nav>
        </header>

        <!-- Messages Section -->
        <main class="messages-container">
            <!-- Sidebar: Conversation List -->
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

        <script>
            /* =========================
             *  ELEMENT REFERENCES
             * ========================= */
            const placeholder = document.getElementById('chatPlaceholder');
            const chatBox = document.getElementById('chatMessages');
            const messagesList = document.getElementById('messagesList');
            const chatWith = document.getElementById('chatWith');
            const msgInput = document.getElementById('messageInput');
            const sendBtn = document.getElementById('sendMessage');

            /* =========================
             *  STATE
             * ========================= */
            let currentOtherId = null;
            let lastServerId = 0; // só atualiza vindo do fetch_new
            let lastDisplayedId = 0; // atualiza sempre que inserimos algo
            let isPolling = false;


            /* =========================
             *  HELPERS
             * ========================= */
            function fmtTime(iso) {
                const d = new Date(iso);
                return d.toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }


            function msgHTML(m) {
                const who = (m.sender == <?php echo $user_id; ?>) ? 'sent' : 'received';
                const sanitized = m.text.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `
    <div class="message ${who}" data-id="${m.id}">
      <p>${sanitized}</p>
      <span class="timestamp">${fmtTime(m.timeStamp)}</span>
    </div>`;
            }


            function scrollToBottom() {
                setTimeout(() => {
                    messagesList.scrollTop = messagesList.scrollHeight;
                }, 10);
            }

            /* =========================
             *  LOAD FULL CONVERSATION
             * ========================= */
            async function loadConversation(item) {
                // UI state
                currentOtherId = item.dataset.otherUserId;
                chatWith.textContent = item.querySelector('.username').textContent;
                placeholder.style.display = 'none';
                chatBox.style.display = 'flex';
                messagesList.innerHTML = '<p style="text-align:center">Loading…</p>';

                // highlight active row
                document.querySelectorAll('.conversation-item')
                    .forEach(el => el.classList.remove('active'));
                item.classList.add('active');

                /* fetch */
                try {
                    const res = await fetch(`messages_api.php?action=fetch&other_id=${currentOtherId}`);
                    const data = await res.json();

                    messagesList.innerHTML = data.map(msgHTML).join('');
                    scrollToBottom();

                    // seta ambos para o maior ID que veio do servidor
                    const maxId = data.reduce((mx, m) => Math.max(mx, Number(m.id)), 0);
                    lastServerId = maxId;
                    lastDisplayedId = maxId;
                } catch (e) {
                    messagesList.innerHTML =
                        '<p style="text-align:center;color:red">Error loading messages</p>';
                    console.error(e);
                }
            }

            /* =========================
             *  POLLING FOR NEW MESSAGES
             * ========================= */

            function msgHTML(m) {
                // agora inclui data-id
                const who = (m.sender == <?php echo $user_id; ?>) ? 'sent' : 'received';
                const sanitized = m.text.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `
      <div class="message ${who}" data-id="${m.id}">
        <p>${sanitized}</p>
        <span class="timestamp">${fmtTime(m.timeStamp)}</span>
      </div>`;
            }

            async function pollNew() {
                if (!currentOtherId || isPolling) return;
                isPolling = true;
                try {
                    const res = await fetch(
                        `messages_api.php?action=fetch_new&other_id=${currentOtherId}&after=${lastServerId}`
                    );
                    if (!res.ok) throw new Error('poll failed');
                    const data = await res.json();

                    // para cada mensagem que **o servidor** devolver:
                    data.forEach(m => {
                        // só insere se ainda não exibimos
                        if (!messagesList.querySelector(`.message[data-id="${m.id}"]`)) {
                            messagesList.insertAdjacentHTML('beforeend', msgHTML(m));
                            refreshSidebarPreview(currentOtherId, m);
                            lastDisplayedId = Math.max(lastDisplayedId, Number(m.id));
                        }
                        // ATENÇÃO: só atualiza o lastServerId com base no servidor
                        lastServerId = Math.max(lastServerId, Number(m.id));
                    });

                    if (data.length) scrollToBottom();
                } catch (e) {
                    console.error(e);
                } finally {
                    isPolling = false;
                }
            }
            setInterval(pollNew, 2000);


            async function sendMessage() {
                const text = msgInput.value.trim();
                if (!text || !currentOtherId) return;
                msgInput.value = '';

                try {
                    const res = await fetch('messages_api.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            action: 'send',
                            other_id: currentOtherId,
                            text
                        })
                    });
                    if (!res.ok) throw new Error('send failed');
                    const r = await res.json(); // { ok:1, id:…, timeStamp:… }

                    // só atualiza a preview da sidebar
                    refreshSidebarPreview(currentOtherId, {
                        sender: <?php echo $user_id; ?>,
                        text: text,
                        timeStamp: r.timeStamp
                    });
                    ~

                    pollNew(); // atualiza a conversa ativa
                    // **não** inserir nada no chat aqui e **não** tocar no lastServerId
                } catch (e) {
                    console.error(e);
                }
            }



            function refreshSidebarPreview(otherId, msg) {
                const row = document.querySelector(
                    `.conversation-item[data-other-user-id="${otherId}"]`
                );
                if (!row) return; // should not happen
                // prefix ("Me: ") only if current user sent it
                const prefix = (msg.sender == <?php echo $user_id; ?>) ? 'Me: ' : '';
                row.querySelector('.message-preview').textContent =
                    prefix + (msg.text.length > 20 ? msg.text.slice(0, 20) + '…' : msg.text);

                // update relative time
                row.querySelector('.time').textContent = 'now';

                // OPTIONAL: move row to top of list so newest chats bubble up
                const list = row.parentElement;
                list.insertBefore(row, list.firstElementChild);
            }

            /* =========================
             *  EVENT LISTENERS
             * ========================= */
            document.querySelectorAll('.conversation-item')
                .forEach(el => el.addEventListener('click', () => loadConversation(el)));

            sendBtn.addEventListener('click', sendMessage);
            msgInput.addEventListener('keydown', e => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            msgInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 150) + 'px';
            });
        </script>


    </div>
</body>

</html>