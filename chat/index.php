<?php
require_once '../includes/auth_check.php';
require_role(['pembeli', 'sales', 'admin', 'owner']);
require_once '../config/database.php';
require_once '../includes/header.php';
$vehicle_id = filter_input(INPUT_GET, 'vehicle_id', FILTER_VALIDATE_INT) ?: 0;
$conversation_id = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT) ?: 0;
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<div class="max-w-7xl mx-auto px-4 lg:px-8 py-8">
    <h1 class="text-3xl font-bold mb-2">Pesan & Negosiasi</h1>
    <p class="text-on-surface-variant mb-6">Chat diperbarui otomatis setiap beberapa detik.</p>
    <div class="grid lg:grid-cols-3 gap-5 min-h-[65vh]">
        <aside class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <h2 class="font-bold p-4 border-b border-gray-100">Percakapan</h2>
            <div id="conversation-list" class="divide-y divide-gray-100"><p class="p-4 text-sm text-gray-500">Memuat pesan...</p></div>
        </aside>
        <section class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm flex flex-col min-h-[65vh]">
            <header id="chat-title" class="p-4 font-bold border-b border-gray-100">Pilih percakapan untuk mulai</header>
            <div id="message-list" class="flex-1 overflow-y-auto p-4 space-y-3 bg-surface-container-low/40">
                <p class="text-sm text-gray-500">Pilih percakapan di sebelah kiri.</p>
            </div>
            <form id="send-form" class="p-4 border-t border-gray-100 flex gap-2">
                <input id="message-input" maxlength="2000" placeholder="Tulis pesan atau penawaran harga..." class="flex-1 min-w-0 px-4 py-3 rounded-lg bg-surface-container-low" disabled>
                <button id="send-button" class="px-5 py-3 bg-primary text-white rounded-lg font-bold disabled:opacity-50" disabled>Kirim</button>
            </form>
            <p id="chat-error" class="text-sm text-error px-4 pb-3" role="alert"></p>
        </section>
    </div>
</div>
<script>
(() => {
    const api = '../api/chat.php';
    const csrfToken = <?php echo json_encode($_SESSION['csrf_token']); ?>;
    const vehicleId = <?php echo (int)$vehicle_id; ?>;
    let selectedId = <?php echo (int)$conversation_id; ?>;
    let lastMessageId = 0;
    let busy = false;
    const list = document.getElementById('conversation-list');
    const messages = document.getElementById('message-list');
    const title = document.getElementById('chat-title');
    const errorBox = document.getElementById('chat-error');
    const input = document.getElementById('message-input');
    const sendButton = document.getElementById('send-button');

    async function request(url, options = {}) {
        const response = await fetch(url, options);
        const data = await response.json();
        if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Permintaan chat gagal.');
        return data;
    }

    function showError(error) {
        errorBox.textContent = error.message;
    }

    async function loadConversations() {
        const data = await request(api + '?action=list');
        list.replaceChildren();
        if (!data.conversations.length) {
            list.innerHTML = '<p class="p-4 text-sm text-gray-500">Belum ada percakapan.</p>';
            return;
        }
        data.conversations.forEach(conversation => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'block w-full text-left p-4 hover:bg-surface-container-low ' + (Number(conversation.id) === selectedId ? 'bg-surface-container-low' : '');
            const name = <?php echo json_encode($_SESSION['role'] === 'pembeli' ? 'sales_name' : 'buyer_name'); ?>;
            const person = document.createElement('strong');
            person.className = 'block text-sm';
            person.textContent = conversation[name] + ' · ' + conversation.model;
            const preview = document.createElement('span');
            preview.className = 'block text-xs text-gray-500 mt-1 truncate';
            preview.textContent = conversation.last_message || 'Belum ada pesan';
            item.append(person, preview);
            item.addEventListener('click', () => openConversation(Number(conversation.id), conversation.model).catch(showError));
            list.append(item);
        });
    }

    function appendMessage(message) {
        const row = document.createElement('div');
        row.className = 'flex ' + (Number(message.sender_id) === <?php echo (int)$_SESSION['user_id']; ?> ? 'justify-end' : 'justify-start');
        const bubble = document.createElement('div');
        bubble.className = 'max-w-[85%] rounded-xl px-4 py-3 shadow-sm ' + (Number(message.sender_id) === <?php echo (int)$_SESSION['user_id']; ?> ? 'bg-primary text-white' : 'bg-white');
        const sender = document.createElement('div');
        sender.className = 'text-xs font-bold opacity-75 mb-1';
        sender.textContent = message.sender_name + ' · ' + message.created_at;
        const body = document.createElement('div');
        body.className = 'whitespace-pre-wrap break-words';
        body.textContent = message.body;
        bubble.append(sender, body);
        row.append(bubble);
        messages.append(row);
        messages.scrollTop = messages.scrollHeight;
        lastMessageId = Math.max(lastMessageId, Number(message.id));
    }

    async function loadMessages() {
        if (!selectedId || busy) return;
        busy = true;
        try {
            const data = await request(api + '?action=messages&conversation_id=' + selectedId + '&after=' + lastMessageId);
            data.messages.forEach(appendMessage);
        } finally {
            busy = false;
        }
    }

    async function openConversation(id, model) {
        selectedId = id;
        lastMessageId = 0;
        messages.replaceChildren();
        title.textContent = 'Negosiasi: ' + model;
        input.disabled = false;
        sendButton.disabled = false;
        await loadConversations();
        await loadMessages();
    }

    document.getElementById('send-form').addEventListener('submit', async event => {
        event.preventDefault();
        if (!selectedId || !input.value.trim()) return;
        sendButton.disabled = true;
        try {
            await request(api, {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrfToken}, body: new URLSearchParams({action: 'send', conversation_id: selectedId, body: input.value.trim()})});
            input.value = '';
            await loadMessages();
            await loadConversations();
            errorBox.textContent = '';
        } catch (error) { showError(error); }
        finally { sendButton.disabled = false; }
    });

    (async () => {
        try {
            if (vehicleId) {
                const data = await request(api, {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrfToken}, body: new URLSearchParams({action: 'start', vehicle_id: vehicleId})});
                selectedId = Number(data.conversation_id);
            }
            await loadConversations();
            if (selectedId) {
                const data = await request(api + '?action=list');
                const conversation = data.conversations.find(item => Number(item.id) === selectedId);
                if (!conversation) throw new Error('Percakapan tidak ditemukan atau Anda tidak berhak membukanya.');
                await openConversation(selectedId, conversation.model);
            }
        } catch (error) { showError(error); }
    })();
    setInterval(() => {
        loadMessages().catch(showError);
        loadConversations().catch(showError);
    }, 2500);
})();
</script>
<?php require_once '../includes/footer.php'; ?>
