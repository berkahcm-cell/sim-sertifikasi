<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Models\NotificationPreference;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('notifications.view'), 403);

        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'string', 'in:unread,read'],
        ]);

        $query = Notification::query()
            ->where('user_id', $request->user()->getKey())
            ->when($filters['category'] ?? null, fn ($q, string $category) => $q->where('category', $category))
            ->when(($filters['status'] ?? null) === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when(($filters['status'] ?? null) === 'read', fn ($q) => $q->whereNotNull('read_at'));

        $notifications = (clone $query)
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $unreadCount = Notification::query()
            ->where('user_id', $request->user()->getKey())
            ->whereNull('read_at')
            ->count();

        $categories = Notification::query()
            ->where('user_id', $request->user()->getKey())
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('notifications.index', [
            'notifications' => $notifications,
            'filters' => $filters,
            'categories' => $categories,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.view'), 403);

        $this->notifications->markAsRead($notification, $request->user());

        $target = $notification->url;

        return $target
            ? redirect()->to($target)
            : redirect()->route('notifications.index')->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.view'), 403);

        $this->notifications->markAllAsRead($request->user());

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function preferences(Request $request): View
    {
        abort_unless($request->user()->can('notifications.preferences'), 403);

        $preference = NotificationPreference::query()->firstOrCreate(
            ['user_id' => $request->user()->getKey()],
            [
                'email_enabled' => true,
                'database_enabled' => true,
                'payment_notifications' => true,
                'certificate_notifications' => true,
                'assessment_notifications' => true,
            ],
        );

        return view('notifications.preferences', [
            'preference' => $preference,
            'emailChannelAvailable' => (bool) config('sim_serti.notification_email_enabled', true),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.preferences'), 403);

        $preference = NotificationPreference::query()->firstOrCreate(
            ['user_id' => $request->user()->getKey()],
        );

        $preference->fill([
            'email_enabled' => $request->boolean('email_enabled'),
            'database_enabled' => $request->boolean('database_enabled'),
            'payment_notifications' => $request->boolean('payment_notifications'),
            'certificate_notifications' => $request->boolean('certificate_notifications'),
            'assessment_notifications' => $request->boolean('assessment_notifications'),
        ])->save();

        return back()->with('success', 'Preferensi notifikasi disimpan.');
    }
}
