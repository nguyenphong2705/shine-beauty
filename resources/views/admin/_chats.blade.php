<!-- ========================================================= -->
<!-- TAB 7: QUẢN LÝ TIN NHẮN HỖ TRỢ KHÁCH HÀNG (ADMIN CHAT)  -->
<!-- ========================================================= -->
<section class="space-y-4">
    <div class="bg-white rounded-3xl border border-stone-200/80 shadow-xs p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-serif text-xl sm:text-2xl font-bold text-stone-800">Hộp Thoại Hỗ Trợ Khách Hàng</h2>
            <p class="text-xs text-stone-500 mt-0.5">Trả lời trực tiếp tin nhắn từ cả khách vãng lai (chưa đăng nhập) và thành viên đã đăng nhập. Toàn bộ nội dung được lưu trữ trong cơ sở dữ liệu.</p>
        </div>
        <button type="button" onclick="adminChatRefreshConversations()" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition cursor-pointer">
            🔄 Làm mới danh sách
        </button>
    </div>

    <div class="bg-white rounded-3xl border border-stone-200/80 shadow-xs overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[540px] max-h-[72vh]">
        <!-- Danh sách cuộc hội thoại -->
        <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-stone-200 flex flex-col bg-stone-50/60 overflow-hidden">
            <div class="px-4 py-3 border-b border-stone-200 bg-white flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-stone-600">Khách hàng nhắn tin</span>
                <span id="admin-chat-total-unread" class="hidden px-2 py-0.5 rounded-full bg-red-500 text-white text-[10px] font-bold">0 chưa đọc</span>
            </div>
            <div id="admin-chat-conv-list" class="flex-1 overflow-y-auto divide-y divide-stone-100">
                <div class="p-6 text-center text-xs text-stone-400">Đang tải danh sách hội thoại...</div>
            </div>
        </div>

        <!-- Khung chat chi tiết -->
        <div class="lg:col-span-8 flex flex-col bg-[#F9FCFA] overflow-hidden">
            <div id="admin-chat-header" class="px-5 py-3.5 border-b border-stone-200 bg-white flex items-center justify-between gap-3">
                <div>
                    <p id="admin-chat-active-name" class="text-sm font-bold text-stone-800">Chọn một cuộc hội thoại để xem</p>
                    <p id="admin-chat-active-meta" class="text-[11px] text-stone-400">Tin nhắn mới sẽ tự động cập nhật</p>
                </div>
                <span id="admin-chat-active-badge" class="hidden px-2.5 py-1 rounded-full text-[10px] font-bold"></span>
            </div>

            <div id="admin-chat-messages" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3">
                <div class="h-full flex items-center justify-center text-xs text-stone-400">
                    ← Vui lòng chọn một khách hàng ở danh sách bên trái để bắt đầu trả lời.
                </div>
            </div>

            <form id="admin-chat-form" class="p-3.5 bg-white border-t border-stone-200 flex items-center gap-2.5">
                <input type="text"
                       id="admin-chat-input"
                       maxlength="2000"
                       disabled
                       autocomplete="off"
                       placeholder="Nhập nội dung trả lời khách hàng..."
                       class="flex-1 px-4 py-2.5 text-sm rounded-2xl border border-stone-200 bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400 disabled:opacity-50">
                <button type="submit"
                        id="admin-chat-submit"
                        disabled
                        class="px-5 py-2.5 rounded-2xl bg-sage-600 hover:bg-sage-700 disabled:opacity-50 text-white text-xs sm:text-sm font-bold transition cursor-pointer flex-shrink-0">
                    Gửi trả lời
                </button>
            </form>
        </div>
    </div>
</section>

<script>
(function () {
    const CONV_URL = "{{ route('admin.chats.conversations') }}";
    const MSG_URL_TEMPLATE = "{{ route('admin.chats.messages', ['conversation' => '__ID__']) }}";
    const SEND_URL_TEMPLATE = "{{ route('admin.chats.send', ['conversation' => '__ID__']) }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";

    const convListEl = document.getElementById('admin-chat-conv-list');
    const totalUnreadEl = document.getElementById('admin-chat-total-unread');
    const activeNameEl = document.getElementById('admin-chat-active-name');
    const activeMetaEl = document.getElementById('admin-chat-active-meta');
    const activeBadgeEl = document.getElementById('admin-chat-active-badge');
    const messagesEl = document.getElementById('admin-chat-messages');
    const formEl = document.getElementById('admin-chat-form');
    const inputEl = document.getElementById('admin-chat-input');
    const submitBtn = document.getElementById('admin-chat-submit');

    let activeConvId = null;
    let lastMsgId = 0;
    const renderedIds = new Set();

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function renderConversations(conversations, totalUnread) {
        if (totalUnreadEl) {
            if (totalUnread > 0) {
                totalUnreadEl.textContent = totalUnread + ' chưa đọc';
                totalUnreadEl.classList.remove('hidden');
            } else {
                totalUnreadEl.classList.add('hidden');
            }
        }

        if (!conversations || conversations.length === 0) {
            convListEl.innerHTML = '<div class="p-6 text-center text-xs text-stone-400">Chưa có tin nhắn nào từ khách hàng.</div>';
            return;
        }

        convListEl.innerHTML = conversations.map(c => {
            const isActive = Number(c.id) === Number(activeConvId);
            const activeCls = isActive ? 'bg-sage-50 border-l-4 border-l-sage-600' : 'bg-white hover:bg-stone-50';
            const typeBadge = c.is_guest
                ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Khách</span>'
                : '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold">Thành viên</span>';
            const unreadDot = c.unread_admin_count > 0
                ? `<span class="min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">${c.unread_admin_count}</span>`
                : '';
            const prefix = c.last_sender_type === 'admin' ? 'Bạn: ' : '';

            return `
                <button type="button"
                        onclick="selectAdminChatConversation(${c.id})"
                        class="w-full text-left px-4 py-3 transition flex items-start justify-between gap-2 cursor-pointer ${activeCls}">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-stone-800 truncate">${escapeHtml(c.display_name)}</span>
                            ${typeBadge}
                        </div>
                        <p class="text-[11px] text-stone-500 truncate mt-1">${escapeHtml(prefix + (c.last_message || ''))}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1 flex-shrink-0">
                        <span class="text-[10px] text-stone-400">${escapeHtml(c.last_message_at || '')}</span>
                        ${unreadDot}
                    </div>
                </button>
            `;
        }).join('');
    }

    function appendMessage(msg) {
        if (!msg || renderedIds.has(msg.id)) return;
        renderedIds.add(msg.id);
        lastMsgId = Math.max(lastMsgId, Number(msg.id) || 0);

        const isAdmin = msg.sender_type === 'admin';
        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col ' + (isAdmin ? 'items-end' : 'items-start');

        const bubbleClass = isAdmin
            ? 'bg-sage-600 text-white rounded-2xl rounded-tr-sm'
            : 'bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-tl-sm';

        wrapper.innerHTML = `
            <div class="max-w-[78%] px-4 py-2.5 text-xs sm:text-sm leading-relaxed shadow-2xs ${bubbleClass}">
                <p class="whitespace-pre-wrap break-words">${escapeHtml(msg.message)}</p>
            </div>
            <span class="text-[10px] text-stone-400 mt-1 px-1">${escapeHtml(msg.sender_name || '')} • ${escapeHtml(msg.time || '')} ${escapeHtml(msg.date || '')}</span>
        `;

        messagesEl.appendChild(wrapper);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    window.adminChatRefreshConversations = async function () {
        try {
            const res = await fetch(CONV_URL, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            renderConversations(data.conversations || [], data.total_unread || 0);
        } catch (e) {}
    };

    window.selectAdminChatConversation = async function (convId) {
        activeConvId = convId;
        lastMsgId = 0;
        renderedIds.clear();
        messagesEl.innerHTML = '';
        inputEl.disabled = false;
        submitBtn.disabled = false;

        await loadActiveMessages(true);
        adminChatRefreshConversations();
        inputEl.focus();
    };

    async function loadActiveMessages(initial = false) {
        if (!activeConvId) return;
        try {
            const url = new URL(MSG_URL_TEMPLATE.replace('__ID__', String(activeConvId)), window.location.origin);
            if (!initial && lastMsgId > 0) {
                url.searchParams.set('after_id', String(lastMsgId));
            }
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();

            if (data.conversation) {
                activeNameEl.textContent = data.conversation.display_name;
                const metaParts = [];
                if (data.conversation.phone) metaParts.push('SĐT: ' + data.conversation.phone);
                if (data.conversation.email) metaParts.push('Email: ' + data.conversation.email);
                activeMetaEl.textContent = metaParts.length ? metaParts.join(' • ') : 'Khách vãng lai (trò chuyện ẩn danh)';

                if (activeBadgeEl) {
                    activeBadgeEl.classList.remove('hidden', 'bg-amber-100', 'text-amber-800', 'bg-emerald-100', 'text-emerald-800');
                    if (data.conversation.is_guest) {
                        activeBadgeEl.textContent = 'Khách chưa đăng nhập';
                        activeBadgeEl.classList.add('bg-amber-100', 'text-amber-800');
                    } else {
                        activeBadgeEl.textContent = 'Tài khoản thành viên';
                        activeBadgeEl.classList.add('bg-emerald-100', 'text-emerald-800');
                    }
                }
            }

            if (Array.isArray(data.messages)) {
                data.messages.forEach(appendMessage);
            }
        } catch (e) {}
    }

    formEl.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!activeConvId) return;
        const text = (inputEl.value || '').trim();
        if (!text) return;

        submitBtn.disabled = true;
        try {
            const res = await fetch(SEND_URL_TEMPLATE.replace('__ID__', String(activeConvId)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text }),
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.message) {
                appendMessage(data.message);
                inputEl.value = '';
                inputEl.focus();
                adminChatRefreshConversations();
            }
        } finally {
            submitBtn.disabled = false;
        }
    });

    adminChatRefreshConversations();
    setInterval(() => {
        adminChatRefreshConversations();
        if (activeConvId) loadActiveMessages(false);
    }, 3500);
})();
</script>
