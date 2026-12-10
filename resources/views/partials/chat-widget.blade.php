@if(!request()->is('quan-tri*'))
<!-- Floating Support Chat Widget (Khách vãng lai & Khách đã đăng nhập) -->
<div id="shine-chat-root" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 font-sans">
    <!-- Nút mở Box Chat -->
    <button type="button"
            id="shine-chat-toggle"
            onclick="toggleShineChat()"
            aria-label="Mở hộp thoại tư vấn với Admin"
            class="group relative flex items-center gap-2.5 bg-sage-600 hover:bg-sage-700 text-white pl-4 pr-4 sm:pr-5 py-3 rounded-full shadow-xl shadow-sage-900/20 border border-sage-500 transition transform hover:-translate-y-0.5 cursor-pointer">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        <span class="hidden sm:inline text-xs font-bold tracking-wide">Chat Tư Vấn</span>
        <span id="shine-chat-unread-badge"
              class="hidden absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center shadow ring-2 ring-white">
            0
        </span>
    </button>

    <!-- Cửa sổ Box Chat -->
    <div id="shine-chat-box"
         class="hidden fixed bottom-20 right-4 sm:right-6 w-[calc(100vw-2rem)] sm:w-[370px] max-w-[390px] h-[480px] max-h-[75vh] bg-white rounded-3xl shadow-2xl border border-sage-200 flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-sage-600 to-sage-700 text-white px-4 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-white/95 p-1 flex items-center justify-center flex-shrink-0 shadow-xs">
                    <img src="{{ asset('favicon.png') }}?v=6" alt="SHINE Beauty" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold truncate">Tư Vấn SHINE Beauty</p>
                    <p class="text-[11px] text-sage-100 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-300 inline-block"></span>
                        @auth
                            <span>Đang chat: {{ Auth::user()->name }}</span>
                        @else
                            <span>Hỗ trợ trực tuyến (Khách)</span>
                        @endauth
                    </p>
                </div>
            </div>
            <button type="button"
                    onclick="toggleShineChat(false)"
                    aria-label="Đóng hộp thoại chat"
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-sm transition cursor-pointer flex-shrink-0">
                ✕
            </button>
        </div>

        <!-- Thông tin tên khách (chỉ hiện nếu chưa đăng nhập & chưa có tin nhắn) -->
        @guest
        <div id="shine-chat-guest-bar" class="px-3.5 py-2 bg-[#F5FAF7] border-b border-sage-100 flex items-center gap-2">
            <input type="text"
                   id="shine-chat-guest-name"
                   maxlength="100"
                   placeholder="Tên của bạn (không bắt buộc)..."
                   class="w-full text-xs px-3 py-1.5 rounded-xl border border-sage-200 bg-white focus:outline-none focus:ring-2 focus:ring-sage-300">
        </div>
        @endguest

        <!-- Danh sách tin nhắn -->
        <div id="shine-chat-messages" class="flex-1 overflow-y-auto p-3.5 space-y-2.5 bg-[#F9FCFA]">
            <div id="shine-chat-welcome" class="bg-white border border-sage-100 rounded-2xl p-3 text-xs text-stone-600 shadow-2xs">
                <p class="font-bold text-sage-700 mb-1">👋 Xin chào bạn đến với SHINE Beauty!</p>
                <p class="leading-relaxed">Bạn cần tư vấn về sản phẩm dưỡng da, chọn loại da phù hợp hay kiểm tra đơn hàng? Hãy nhắn tin cho Admin nhé!</p>
            </div>
        </div>

        <!-- Form gửi tin nhắn -->
        <form id="shine-chat-form" class="p-3 bg-white border-t border-sage-100 flex items-center gap-2">
            <input type="text"
                   id="shine-chat-input"
                   maxlength="2000"
                   autocomplete="off"
                   placeholder="Nhập tin nhắn gửi Admin..."
                   class="flex-1 text-xs sm:text-sm px-3.5 py-2.5 rounded-2xl border border-sage-200 bg-[#F5FAF7] focus:outline-none focus:ring-2 focus:ring-sage-300">
            <button type="submit"
                    id="shine-chat-submit"
                    class="px-4 py-2.5 rounded-2xl bg-sage-600 hover:bg-sage-700 disabled:opacity-50 text-white text-xs font-bold transition cursor-pointer flex-shrink-0">
                Gửi
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    const FETCH_URL = "{{ route('chat.fetch') }}";
    const SEND_URL = "{{ route('chat.send') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";

    const boxEl = document.getElementById('shine-chat-box');
    const messagesEl = document.getElementById('shine-chat-messages');
    const welcomeEl = document.getElementById('shine-chat-welcome');
    const guestBarEl = document.getElementById('shine-chat-guest-bar');
    const guestNameInput = document.getElementById('shine-chat-guest-name');
    const formEl = document.getElementById('shine-chat-form');
    const inputEl = document.getElementById('shine-chat-input');
    const submitBtn = document.getElementById('shine-chat-submit');
    const badgeEl = document.getElementById('shine-chat-unread-badge');

    if (!boxEl || !messagesEl || !formEl) return;

    let isOpen = false;
    let lastMessageId = 0;
    let pollTimer = null;
    const renderedIds = new Set();

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function updateBadge(count) {
        if (!badgeEl) return;
        const n = Number(count) || 0;
        if (n > 0 && !isOpen) {
            badgeEl.textContent = n > 99 ? '99+' : String(n);
            badgeEl.classList.remove('hidden');
        } else {
            badgeEl.classList.add('hidden');
        }
    }

    function appendMessage(msg) {
        if (!msg || renderedIds.has(msg.id)) return;
        renderedIds.add(msg.id);
        lastMessageId = Math.max(lastMessageId, Number(msg.id) || 0);

        if (welcomeEl && renderedIds.size > 0) {
            welcomeEl.classList.add('hidden');
        }
        if (guestBarEl && renderedIds.size > 0) {
            guestBarEl.classList.add('hidden');
        }

        const isAdmin = msg.sender_type === 'admin';
        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col ' + (isAdmin ? 'items-start' : 'items-end');

        const bubbleClass = isAdmin
            ? 'bg-white border border-sage-200 text-stone-800 rounded-2xl rounded-tl-sm'
            : 'bg-sage-600 text-white rounded-2xl rounded-tr-sm';

        const senderLabel = isAdmin ? (msg.sender_name || 'Admin') : 'Bạn';
        wrapper.innerHTML = `
            <div class="max-w-[82%] px-3.5 py-2 text-xs leading-relaxed shadow-2xs ${bubbleClass}">
                <p class="whitespace-pre-wrap break-words">${escapeHtml(msg.message)}</p>
            </div>
            <span class="text-[10px] text-stone-400 mt-0.5 px-1">${escapeHtml(senderLabel)} • ${escapeHtml(msg.time || '')}</span>
        `;

        messagesEl.appendChild(wrapper);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    async function fetchMessages(markRead = false) {
        try {
            const url = new URL(FETCH_URL, window.location.origin);
            if (lastMessageId > 0) url.searchParams.set('after_id', String(lastMessageId));
            if (markRead) url.searchParams.set('mark_read', '1');

            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();

            if (Array.isArray(data.messages)) {
                data.messages.forEach(appendMessage);
            }
            updateBadge(data.unread_count);
        } catch (e) {
            // Bỏ qua lỗi mạng tạm thời khi polling
        }
    }

    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(() => {
            fetchMessages(isOpen);
        }, isOpen ? 3500 : 12000);
    }

    window.toggleShineChat = function (forceState) {
        isOpen = typeof forceState === 'boolean' ? forceState : boxEl.classList.contains('hidden');
        boxEl.classList.toggle('hidden', !isOpen);

        if (isOpen) {
            updateBadge(0);
            fetchMessages(true).then(() => {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            });
            setTimeout(() => inputEl && inputEl.focus(), 80);
        }
        startPolling();
    };

    formEl.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = (inputEl.value || '').trim();
        if (!text) return;

        submitBtn.disabled = true;
        try {
            const payload = {
                message: text,
                guest_name: guestNameInput ? (guestNameInput.value || '').trim() : null,
            };

            const res = await fetch(SEND_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });

            if (!res.ok) return;
            const data = await res.json();
            if (data.message) {
                appendMessage(data.message);
                inputEl.value = '';
                inputEl.focus();
            }
        } finally {
            submitBtn.disabled = false;
        }
    });

    // Tải lịch sử chat ban đầu (và số tin nhắn chưa đọc nếu có)
    fetchMessages(false);
    startPolling();
})();
</script>
@endif
