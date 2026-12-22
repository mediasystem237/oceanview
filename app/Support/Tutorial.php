<?php

namespace App\Support;

use App\Models\BookingRequest;
use App\Models\BookingStatusChange;
use App\Models\ExtranetVisit;
use App\Models\GalleryPhoto;
use App\Models\Payment;
use App\Models\PushSubscription;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Checklists of the help page. Nothing is ticked by hand: each task is read from what really happened. */
final class Tutorial
{
    public const MORNING_BEFORE = 11;

    public const EVENING_FROM = 17;

    public function __construct(private User $user)
    {
    }

    /** @return list<array{label: string, when: string, done: bool, detail: string, url: string}> */
    public function today(): array
    {
        $today = today()->toDateString();
        $pending = BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count();
        $arrivals = BookingRequest::where('status', BookingRequest::STATUS_CONFIRMED)->where('check_in', '<=', $today)->count();
        $departures = BookingRequest::where('status', BookingRequest::STATUS_CHECKED_IN)->where('check_out', '<=', $today)->count();
        $unpaid = BookingRequest::with('payments')->where('status', BookingRequest::STATUS_CHECKED_OUT)
            ->whereDate('checked_out_at', $today)->get()->filter(fn (BookingRequest $b) => $b->balance() > 0)->count();
        $hours = $this->visits(today())->pluck('hour');

        return [
            $this->task('Ouvrir l\'extranet le matin', '07 h', $hours->contains(fn ($h) => $h < self::MORNING_BEFORE), 'Avant '.self::MORNING_BEFORE.' h', route('admin.dashboard')),
            $this->task('Répondre aux demandes', 'Sous 2 h', $pending === 0, $pending ? $pending.' en attente' : 'Aucune en attente', route('admin.booking-requests.index', ['status' => 'pending'])),
            $this->task('Enregistrer les arrivées', 'À l\'arrivée', $arrivals === 0, $arrivals ? $arrivals.' attendue(s)' : 'Tout est enregistré', route('admin.dashboard')),
            $this->task('Enregistrer les départs', 'Avant 12 h', $departures === 0, $departures ? $departures.' à libérer' : 'Tout est enregistré', route('admin.dashboard')),
            $this->task('Encaisser les soldes des départs', 'Au départ', $unpaid === 0, $unpaid ? $unpaid.' solde(s) oublié(s)' : 'Aucun solde oublié', route('admin.booking-requests.index', ['status' => 'checked_out'])),
            $this->task('Faire le point du soir', self::EVENING_FROM.' h', $hours->contains(fn ($h) => $h >= self::EVENING_FROM), 'Rouvrir après '.self::EVENING_FROM.' h', route('admin.dashboard')),
        ];
    }

    public function week(): array
    {
        $monday = today()->startOfWeek();
        $tasks = [
            $this->opened('Vérifier les disponibilités', 'Lundi', 'availability', $monday, route('admin.availability')),
            $this->opened('Consulter le registre et les rapports', 'Vendredi', 'reports', $monday, route('admin.reports.index')),
        ];

        if ($this->user->isManager()) {
            $tasks[] = $this->opened('Contrôler le journal des connexions', 'Lundi', 'login-events', $monday, route('admin.login-events.index'));
            $tasks[] = $this->opened('Revoir les tarifs', 'Le 1er du mois', 'rates', today()->startOfMonth(), route('admin.rates.index'));
        }

        return $tasks;
    }

    /** Done once, when someone starts. */
    public function firstSteps(): array
    {
        $id = $this->user->id;
        $steps = [
            $this->task('Activer les notifications sur un appareil', 'Une fois', PushSubscription::where('user_id', $id)->exists(), 'Mon profil', route('profile.edit')),
            $this->task('Traiter ou saisir une réservation', 'Une fois', BookingStatusChange::where('user_id', $id)->exists(), 'Confirmer, arrivée, saisie…', route('admin.booking-requests.index')),
            $this->task('Enregistrer un encaissement', 'Une fois', Payment::where('received_by', $id)->exists(), 'Dans la réservation', route('admin.booking-requests.index')),
        ];

        if ($this->user->isManager()) {
            $steps[] = $this->task('Créer les hébergements avec leurs photos', 'Une fois', Unit::whereHas('photos')->exists(), 'Hébergements', route('admin.units.index'));
            $steps[] = $this->task('Inviter un membre de l\'équipe', 'Une fois', User::whereKeyNot($id)->whereNull('deactivated_at')->exists(), 'Utilisateurs', route('admin.users.index'));
            $steps[] = $this->task('Vérifier les photos de la galerie', 'Une fois', GalleryPhoto::exists() && $this->visits(null)->where('section', 'gallery')->isNotEmpty(), 'Galerie', route('admin.gallery.index'));
        }

        return $steps;
    }

    /**
     * Openings of the extranet by each active user over the last seven days.
     *
     * @return list<array{name: string, role: string, days: array<string, bool>, morning: int, afternoon: int, evening: int, last: ?string}>
     */
    public static function team(): array
    {
        $from = today()->subDays(6);
        $visits = ExtranetVisit::where('visited_on', '>=', $from->toDateString())->get()->groupBy('user_id');

        return User::whereNull('deactivated_at')
            ->where(fn ($q) => $q->whereNull('invitation_token')->orWhereNotNull('invitation_accepted_at'))
            ->orderBy('name')->get()
            ->map(function (User $user) use ($visits, $from) {
                // One opening = one hour of one day, however many pages were seen.
                $hours = ($visits[$user->id] ?? collect())
                    ->map(fn ($v) => ['day' => substr((string) $v->visited_on, 0, 10), 'hour' => (int) $v->hour])
                    ->unique(fn ($v) => $v['day'].' '.$v['hour']);
                $last = $hours->sortBy(fn ($v) => sprintf('%s %02d', $v['day'], $v['hour']))->last();

                $days = [];
                for ($i = 0; $i < 7; $i++) {
                    $day = $from->copy()->addDays($i)->toDateString();
                    $days[$day] = $hours->contains('day', $day);
                }

                return [
                    'name' => $user->name,
                    'role' => $user->roleLabel(),
                    'days' => $days,
                    'morning' => $hours->where('hour', '<', 12)->count(),
                    'afternoon' => $hours->whereBetween('hour', [12, self::EVENING_FROM - 1])->count(),
                    'evening' => $hours->where('hour', '>=', self::EVENING_FROM)->count(),
                    'last' => $last ? Carbon::parse($last['day'])->format('d/m').' vers '.$last['hour'].' h' : null,
                ];
            })->all();
    }

    private function task(string $label, string $when, bool $done, string $detail, string $url): array
    {
        return compact('label', 'when', 'done', 'detail', 'url');
    }

    private function opened(string $label, string $when, string $section, Carbon $since, string $url): array
    {
        $done = ExtranetVisit::where('user_id', $this->user->id)->where('section', $section)
            ->where('visited_on', '>=', $since->toDateString())->exists();

        return $this->task($label, $when, $done, $done ? 'Fait' : 'À ouvrir', $url);
    }

    private function visits(?Carbon $day): \Illuminate\Support\Collection
    {
        return ExtranetVisit::where('user_id', $this->user->id)
            ->when($day, fn ($q) => $q->where('visited_on', $day->toDateString()))
            ->get();
    }
}
