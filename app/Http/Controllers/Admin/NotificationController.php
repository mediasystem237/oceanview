<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use Illuminate\Http\Request;

/** The bell icon: stored notifications plus today's live to-dos (arrivals, departures). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(30),
        ]);
    }

    /** Small JSON used by the bell to refresh itself every minute. */
    public function summary(Request $request)
    {
        $user = $request->user();
        $tasks = self::todayTasks();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'todo' => count($tasks),
            'items' => $user->notifications()->limit(8)->get()->map(fn ($n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? 'info',
                'title' => $n->data['title'] ?? '',
                'body' => $n->data['body'] ?? '',
                'url' => route('admin.notifications.open', $n->id),
                'readUrl' => route('admin.notifications.read', $n->id),
                'deleteUrl' => route('admin.notifications.destroy', $n->id),
                'read' => $n->read_at !== null,
                'ago' => $n->created_at->locale('fr')->diffForHumans(),
            ]),
            'tasks' => $tasks,
        ]);
    }

    /** Mark as read, then go to what the notification is about. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('admin.dashboard');

        // Stored URLs are relative paths of this site ("/x", never "//x" or "/\x", which browsers read as another host).
        return redirect(preg_match('#^/(?![/\\\\])#', $url) && ! str_contains($url, '\\') ? $url : route('admin.dashboard'));
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Notifications marquées comme lues.');
    }

    public function markRead(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Notification effacée.');
    }

    /** Only the current user's own list: the other accounts keep theirs. */
    public function destroyAll(Request $request)
    {
        $request->user()->notifications()->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Notifications effacées.');
    }

    /**
     * Same number as count(todayTasks()) but in 3 cheap COUNT queries: used for the badge on every admin page.
     */
    public static function todayTaskCount(?int $pending = null): int
    {
        $today = today()->toDateString();

        return BookingRequest::where('status', BookingRequest::STATUS_CONFIRMED)->where('check_in', $today)->count()
            + BookingRequest::where('status', BookingRequest::STATUS_CHECKED_IN)->where('check_out', '<=', $today)->count()
            + (($pending ?? BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count()) > 0 ? 1 : 0);
    }

    /**
     * Computed every time (never stored): arrivals not yet checked in and departures of the day.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function todayTasks(): array
    {
        $today = today()->toDateString();

        $arrivals = BookingRequest::where('status', BookingRequest::STATUS_CONFIRMED)->where('check_in', $today)->get();
        $departures = BookingRequest::where('status', BookingRequest::STATUS_CHECKED_IN)->where('check_out', '<=', $today)->with('payments')->get();
        $pending = BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count();

        $tasks = [];
        foreach ($arrivals as $b) {
            $tasks[] = ['label' => 'Arrivée aujourd\'hui · '.$b->name, 'url' => route('admin.booking-requests.show', $b)];
        }
        foreach ($departures as $b) {
            $balance = $b->balance() ?? 0;
            $tasks[] = [
                'label' => 'Départ · '.$b->name.($balance > 0 ? ' · solde '.number_format($balance, 0, ',', ' ').' FCFA' : ''),
                'url' => route('admin.booking-requests.show', $b),
            ];
        }
        if ($pending > 0) {
            $tasks[] = ['label' => $pending.' demande(s) en attente de réponse', 'url' => route('admin.booking-requests.index', ['status' => 'pending'])];
        }

        return $tasks;
    }
}
