<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private const GUEST_COOKIE_NAME = 'shine_chat_token';
    private const GUEST_COOKIE_MINUTES = 43200; // 30 ngày

    /**
     * Lấy hoặc khởi tạo cuộc hội thoại cho người dùng hiện tại (đã đăng nhập hoặc khách vãng lai).
     *
     * @return array{conversation: ?ChatConversation, new_guest_token: ?string}
     */
    private function resolveConversation(Request $request, bool $createIfMissing = false, ?string $guestName = null, ?string $guestEmail = null): array
    {
        $cookieToken = $request->cookie(self::GUEST_COOKIE_NAME);
        $cookieToken = is_string($cookieToken) && preg_match('/^[A-Za-z0-9]{20,64}$/', $cookieToken)
            ? $cookieToken
            : null;

        if (Auth::check()) {
            $user = Auth::user();
            $conversation = ChatConversation::where('user_id', $user->id)->first();

            // Nếu trước khi đăng nhập khách đã chat bằng guest_token, gộp về tài khoản hiện tại
            if (!$conversation && $cookieToken !== null) {
                $guestConv = ChatConversation::where('guest_token', $cookieToken)
                    ->whereNull('user_id')
                    ->first();
                if ($guestConv) {
                    $guestConv->update([
                        'user_id' => $user->id,
                        'guest_name' => $user->name,
                        'guest_email' => $user->email,
                    ]);
                    $conversation = $guestConv;
                }
            }

            if (!$conversation && $createIfMissing) {
                $conversation = ChatConversation::create([
                    'user_id' => $user->id,
                    'guest_name' => $user->name,
                    'guest_email' => $user->email,
                ]);
            }

            return [
                'conversation' => $conversation,
                'new_guest_token' => null,
            ];
        }

        // Khách chưa đăng nhập
        $conversation = $cookieToken
            ? ChatConversation::where('guest_token', $cookieToken)->first()
            : null;

        $newGuestToken = null;
        if (!$conversation && $createIfMissing) {
            $newGuestToken = $cookieToken ?: Str::random(40);
            $conversation = ChatConversation::create([
                'guest_token' => $newGuestToken,
                'guest_name' => $guestName ?: 'Khách vãng lai',
                'guest_email' => $guestEmail ?: null,
            ]);
        } elseif ($conversation && ($guestName || $guestEmail)) {
            $updates = [];
            if ($guestName && $conversation->guest_name !== $guestName) {
                $updates['guest_name'] = $guestName;
            }
            if ($guestEmail && $conversation->guest_email !== $guestEmail) {
                $updates['guest_email'] = $guestEmail;
            }
            if (!empty($updates)) {
                $conversation->update($updates);
            }
        }

        return [
            'conversation' => $conversation,
            'new_guest_token' => $newGuestToken,
        ];
    }

    /**
     * API cho khách hàng: Lấy danh sách tin nhắn và số tin chưa đọc.
     */
    public function fetch(Request $request): JsonResponse
    {
        $resolved = $this->resolveConversation($request, false);
        $conversation = $resolved['conversation'];

        if (!$conversation) {
            return response()->json([
                'conversation_id' => null,
                'is_logged_in' => Auth::check(),
                'guest_name' => Auth::check() ? Auth::user()->name : null,
                'unread_count' => 0,
                'messages' => [],
            ]);
        }

        $afterId = (int) $request->query('after_id', 0);
        $markRead = $request->boolean('mark_read', false);

        $query = $conversation->messages()->orderBy('id');
        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        } else {
            $query->limit(100);
        }

        $messages = $query->get()->map(fn (ChatMessage $m) => $this->formatMessage($m));

        if ($markRead && $conversation->unread_user_count > 0) {
            $conversation->messages()
                ->where('sender_type', 'admin')
                ->where('is_read', false)
                ->update(['is_read' => true]);
            $conversation->update(['unread_user_count' => 0]);
        }

        return response()->json([
            'conversation_id' => $conversation->id,
            'is_logged_in' => Auth::check(),
            'guest_name' => $conversation->display_name,
            'unread_count' => $markRead ? 0 : (int) $conversation->unread_user_count,
            'messages' => $messages,
        ]);
    }

    /**
     * API cho khách hàng: Gửi tin nhắn mới tới Admin (lưu DB).
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'guest_name' => ['nullable', 'string', 'max:100'],
            'guest_email' => ['nullable', 'email', 'max:150'],
        ]);

        $text = trim($validated['message']);
        if ($text === '') {
            return response()->json(['message' => 'Nội dung tin nhắn không được để trống.'], 422);
        }

        $guestName = isset($validated['guest_name']) ? trim($validated['guest_name']) : null;
        $guestEmail = isset($validated['guest_email']) ? trim($validated['guest_email']) : null;

        $resolved = $this->resolveConversation($request, true, $guestName ?: null, $guestEmail ?: null);
        /** @var ChatConversation $conversation */
        $conversation = $resolved['conversation'];

        $isLoggedIn = Auth::check();
        $senderName = $isLoggedIn
            ? Auth::user()->name
            : ($guestName ?: ($conversation->guest_name ?: 'Khách vãng lai'));

        $msg = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => $isLoggedIn ? 'user' : 'guest',
            'sender_id' => $isLoggedIn ? Auth::id() : null,
            'sender_name' => $senderName,
            'message' => $text,
            'is_read' => false,
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'unread_admin_count' => $conversation->unread_admin_count + 1,
        ]);

        $response = response()->json([
            'status' => 'ok',
            'conversation_id' => $conversation->id,
            'message' => $this->formatMessage($msg),
        ]);

        if (!empty($resolved['new_guest_token'])) {
            $response->cookie(
                self::GUEST_COOKIE_NAME,
                $resolved['new_guest_token'],
                self::GUEST_COOKIE_MINUTES,
                '/',
                null,
                false,
                true,
                false,
                'Lax'
            );
        }

        return $response;
    }

    /**
     * API cho Admin: Danh sách các cuộc hội thoại.
     */
    public function adminConversations(): JsonResponse
    {
        if (!Auth::check() || !Auth::user()->is_admin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $conversations = ChatConversation::with(['user:id,name,email,phone', 'latestMessage'])
            ->whereHas('messages')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (ChatConversation $conv) {
                $latest = $conv->latestMessage;
                return [
                    'id' => $conv->id,
                    'display_name' => $conv->display_name,
                    'is_guest' => $conv->user_id === null,
                    'email' => $conv->user?->email ?? $conv->guest_email,
                    'phone' => $conv->user?->phone,
                    'unread_admin_count' => (int) $conv->unread_admin_count,
                    'last_message' => $latest?->message,
                    'last_sender_type' => $latest?->sender_type,
                    'last_message_at' => $conv->last_message_at?->format('H:i d/m'),
                ];
            });

        return response()->json([
            'conversations' => $conversations,
            'total_unread' => (int) $conversations->sum('unread_admin_count'),
        ]);
    }

    /**
     * API cho Admin: Lấy tin nhắn của một cuộc hội thoại và đánh dấu đã đọc.
     */
    public function adminMessages(Request $request, ChatConversation $conversation): JsonResponse
    {
        if (!Auth::check() || !Auth::user()->is_admin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $afterId = (int) $request->query('after_id', 0);

        $query = $conversation->messages()->orderBy('id');
        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $messages = $query->get()->map(fn (ChatMessage $m) => $this->formatMessage($m));

        if ($conversation->unread_admin_count > 0) {
            $conversation->messages()
                ->whereIn('sender_type', ['user', 'guest'])
                ->where('is_read', false)
                ->update(['is_read' => true]);
            $conversation->update(['unread_admin_count' => 0]);
        }

        $conversation->loadMissing('user:id,name,email,phone');

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'display_name' => $conversation->display_name,
                'is_guest' => $conversation->user_id === null,
                'email' => $conversation->user?->email ?? $conversation->guest_email,
                'phone' => $conversation->user?->phone,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * API cho Admin: Gửi tin nhắn trả lời khách hàng.
     */
    public function adminSend(Request $request, ChatConversation $conversation): JsonResponse
    {
        if (!Auth::check() || !Auth::user()->is_admin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $text = trim($validated['message']);
        if ($text === '') {
            return response()->json(['message' => 'Nội dung tin nhắn không được để trống.'], 422);
        }

        $msg = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'admin',
            'sender_id' => Auth::id(),
            'sender_name' => Auth::user()->name ?: 'SHINE Beauty',
            'message' => $text,
            'is_read' => false,
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'unread_user_count' => $conversation->unread_user_count + 1,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => $this->formatMessage($msg),
        ]);
    }

    private function formatMessage(ChatMessage $m): array
    {
        return [
            'id' => $m->id,
            'sender_type' => $m->sender_type,
            'sender_name' => $m->sender_name,
            'message' => $m->message,
            'time' => $m->created_at?->format('H:i'),
            'date' => $m->created_at?->format('d/m/Y'),
        ];
    }
}
