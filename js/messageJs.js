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
let lastServerId = 0;
let lastDisplayedId = 0;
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
    const who = (m.sender == userId) ? 'sent' : 'received';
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
    currentOtherId = item.dataset.otherUserId;
    chatWith.textContent = item.querySelector('.username').textContent;
    placeholder.style.display = 'none';
    chatBox.style.display = 'flex';
    messagesList.innerHTML = '<p style="text-align:center">Loading…</p>';

    document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
    item.classList.add('active');

    try {
        const res = await fetch(`../controller/conversationController.php?action=fetch&other_id=${currentOtherId}`);
        const data = await res.json();

        messagesList.innerHTML = data.map(msgHTML).join('');
        scrollToBottom();

        const maxId = data.reduce((mx, m) => Math.max(mx, Number(m.id)), 0);
        lastServerId = maxId;
        lastDisplayedId = maxId;
    } catch (e) {
        messagesList.innerHTML = '<p style="text-align:center;color:red">Error loading messages</p>';
        console.error(e);
    }
}

/* =========================
*  POLLING FOR NEW MESSAGES
* ========================= */
async function pollNew() {
    if (!currentOtherId || isPolling) return;
    isPolling = true;
    try {
        const res = await fetch(`../controller/conversationController.php?action=fetch_new&other_id=${currentOtherId}&after=${lastServerId}`);
        if (!res.ok) throw new Error('poll failed');
        const data = await res.json();

        data.forEach(m => {
            if (!messagesList.querySelector(`.message[data-id="${m.id}"]`)) {
                messagesList.insertAdjacentHTML('beforeend', msgHTML(m));
                refreshSidebarPreview(currentOtherId, m);
                lastDisplayedId = Math.max(lastDisplayedId, Number(m.id));
            }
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
        const res = await fetch('../controller/conversationController.php', {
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
        const r = await res.json();

        refreshSidebarPreview(currentOtherId, {
            sender: userId,
            text: text,
            timeStamp: r.timeStamp
        });
        pollNew();
    } catch (e) {
        console.error(e);
    }
}

function refreshSidebarPreview(otherId, msg) {
    const row = document.querySelector(`.conversation-item[data-other-user-id="${otherId}"]`);
    if (!row) return;
    const prefix = (msg.sender == userId) ? 'Me: ' : '';
    row.querySelector('.message-preview').textContent =
        prefix + (msg.text.length > 20 ? msg.text.slice(0, 20) + '…' : msg.text);
    row.querySelector('.time').textContent = 'now';
    const list = row.parentElement;
    list.insertBefore(row, list.firstElementChild);
}

/* =========================
*  EVENT LISTENERS
* ========================= */
document.querySelectorAll('.conversation-item').forEach(el => el.addEventListener('click', () => loadConversation(el)));

sendBtn.addEventListener('click', sendMessage);

msgInput.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
});

msgInput.addEventListener('input', function () {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 150) + 'px';
});
