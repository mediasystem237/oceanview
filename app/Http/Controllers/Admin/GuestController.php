<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Support\GuestIdentity;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class GuestController extends Controller
{
    private const SORTS = ['recent' => 'Dernier séjour', 'stays' => 'Nombre de séjours', 'spent' => 'Montant réglé', 'name' => 'Nom'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'flag' => ['nullable', Rule::in([...array_keys(config('reservations.guest_flags')), 'loyal', 'at_risk'])],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);
        $sort = $filters['sort'] ?? 'recent';

        $guests = Guest::with('bookingRequests.payments')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $phone = GuestIdentity::phone($term);
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->when($phone, fn ($q) => $q->orWhere('phone_normalized', 'like', "%{$phone}%")));
            })
            ->when(in_array($filters['flag'] ?? null, array_keys(config('reservations.guest_flags')), true), fn ($q) => $q->where('flag', $filters['flag']))
            ->get();

        // Loyal / at-risk come from the stays, so they are filtered after loading.
        $guests = match ($filters['flag'] ?? null) {
            'loyal' => $guests->filter->isLoyal(),
            'at_risk' => $guests->filter->isAtRisk(),
            default => $guests,
        };

        $guests = match ($sort) {
            'stays' => $guests->sortByDesc(fn (Guest $g) => $g->stayCount()),
            'spent' => $guests->sortByDesc(fn (Guest $g) => $g->totalSpent()),
            'name' => $guests->sortBy(fn (Guest $g) => mb_strtolower($g->name)),
            default => $guests->sortByDesc(fn (Guest $g) => $g->bookingRequests->max('check_in')?->timestamp ?? 0),
        };

        $page = max(1, (int) $request->query('page', 1));
        $paginated = new LengthAwarePaginator($guests->values()->forPage($page, 30), $guests->count(), 30, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('admin.guests.index', [
            'guests' => $paginated,
            'filters' => $filters,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'totals' => [
                'all' => Guest::count(),
                'flagged' => Guest::whereNotNull('flag')->count(),
            ],
        ]);
    }

    public function show(Guest $guest)
    {
        $guest->load(['bookingRequests.unit', 'bookingRequests.payments']);

        return view('admin.guests.show', ['guest' => $guest]);
    }

    public function update(Request $request, Guest $guest)
    {
        $rules = ['notes' => ['nullable', 'string', 'max:20000']];
        if ($request->user()->isManager()) {
            $rules += [
                'flag' => ['nullable', Rule::in(array_keys(config('reservations.guest_flags')))],
                'flag_reason' => ['nullable', 'required_if:flag,watch,blacklist', 'string', 'max:255'],
            ];
        }

        $validated = $request->validate($rules, ['flag_reason.required_if' => 'Indiquez la raison du signalement.']);

        if (array_key_exists('notes', $validated)) {
            $clean = filled($validated['notes']) ? Purifier::clean($validated['notes'], 'rich_text') : null;
            $validated['notes'] = filled(strip_tags((string) $clean)) ? $clean : null;
        }
        if (array_key_exists('flag', $validated) && blank($validated['flag'])) {
            $validated['flag'] = null;
            $validated['flag_reason'] = null;
        }

        $guest->update($validated);

        return back()->with('status', 'Fiche client mise à jour.');
    }
}
