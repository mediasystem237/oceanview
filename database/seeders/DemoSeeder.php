<?php

namespace Database\Seeders;

use App\Models\BlockedDate;
use App\Models\BookingNote;
use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Demo content for local testing only — never run in production.
 *   php artisan db:seed --class=DemoSeeder
 *
 * Re-runnable: units are reused, and only demo reservations
 * (emails ending in @example.com) are replaced.
 */
class DemoSeeder extends Seeder
{
    private const UNITS = [
        [
            'type' => Unit::TYPE_APPARTEMENT,
            'name' => ['fr' => 'Appartement Vue Océan', 'en' => 'Ocean View Apartment'],
            'description' => [
                'fr' => '<p>Appartement lumineux avec salon, chambre séparée et <strong>kitchenette équipée</strong>, accès direct au jardin.</p>',
                'en' => '<p>Bright apartment with living room, separate bedroom and an <strong>equipped kitchenette</strong>, direct garden access.</p>',
            ],
            'capacity' => 2,
            'price_per_night' => 25000,
            'photos' => [25, 6, 11],
        ],
        [
            'type' => Unit::TYPE_APPARTEMENT,
            'name' => ['fr' => 'Appartement Cocotier', 'en' => 'Coconut Apartment'],
            'description' => [
                'fr' => '<p>Appartement familial avec canapé-lit au salon, idéal pour un couple avec enfant.</p>',
                'en' => '<p>Family apartment with a sofa bed in the living room, ideal for a couple with a child.</p>',
            ],
            'capacity' => 3,
            'price_per_night' => 30000,
            'photos' => [22, 33, 1],
        ],
        [
            'type' => Unit::TYPE_CHAMBRE,
            'name' => ['fr' => 'Chambre Jardin', 'en' => 'Garden Room'],
            'description' => [
                'fr' => '<p>Chambre calme donnant sur le jardin tropical et la piscine.</p>',
                'en' => '<p>Quiet room overlooking the tropical garden and pool.</p>',
            ],
            'capacity' => 2,
            'price_per_night' => 18000,
            'photos' => [29, 37, 14],
        ],
        [
            'type' => Unit::TYPE_CHAMBRE,
            'name' => ['fr' => 'Chambre Piscine', 'en' => 'Pool Room'],
            'description' => [
                'fr' => '<p>Chambre avec terrasse privative face à la piscine.</p>',
                'en' => '<p>Room with a private terrace facing the pool.</p>',
            ],
            'capacity' => 2,
            'price_per_night' => 20000,
            'photos' => [34, 35, 2],
        ],
    ];

    public function run(): void
    {
        $manager = User::where('role', User::ROLE_MANAGER)->orderBy('id')->first();
        $staff = User::updateOrCreate(
            ['email' => 'staff@oceanviewkribi.test'],
            [
                'name' => 'Réception (démo)',
                'password' => Hash::make('staff-demo-2026'),
                'role' => User::ROLE_STAFF,
                'email_verified_at' => now(),
                'invitation_accepted_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'invite@oceanviewkribi.test'],
            [
                'name' => 'Invité en attente (démo)',
                'password' => Hash::make(str()->random(40)),
                'role' => User::ROLE_STAFF,
                'invitation_token' => str()->random(48),
                'invitation_expires_at' => now()->addDays(7),
            ],
        );

        $units = $this->seedUnits();
        $this->seedReservations($units, $manager, $staff);

        BlockedDate::firstOrCreate(
            ['unit_id' => $units[2]->id, 'reason' => 'Maintenance climatisation'],
            ['start_date' => now()->addDays(25)->toDateString(), 'end_date' => now()->addDays(28)->toDateString()],
        );
    }

    private function seedUnits(): Collection
    {
        return collect(self::UNITS)->map(function (array $data) {
            $photos = $data['photos'];
            unset($data['photos']);

            $legacyName = str_replace('Appartement', 'Studio', $data['name']['fr']);
            $unit = Unit::where('name->fr', $data['name']['fr'])->orWhere('name->fr', $legacyName)->first()
                ?? Unit::create($data + ['is_active' => true, 'amenities' => config('amenities.type_defaults.'.$data['type'])]);

            // Refresh demo photos only (never touch photos uploaded by the manager).
            $unit->photos()->where('path', 'like', 'units/demo-%')->get()->each(function ($photo) {
                Storage::disk('public')->delete($photo->path);
                $photo->delete();
            });

            foreach ($photos as $order => $number) {
                $source = public_path('images/gallery/gallery-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).'.jpg');
                if (! File::exists($source)) {
                    continue;
                }

                $path = 'units/demo-'.$unit->id.'-'.$order.'.jpg';
                Storage::disk('public')->put($path, File::get($source));
                $unit->photos()->create(['path' => $path, 'sort_order' => $order]);
            }

            return $unit;
        });
    }

    private function seedReservations(Collection $units, ?User $manager, User $staff): void
    {
        BookingRequest::where('email', 'like', '%@example.com')->get()->each->delete();

        // [unit, name, check-in offset, check-out offset, guests, status, source, paid share (0..1), extras]
        $scenarios = [
            // Past stays — feed the reports.
            [0, 'Marie Dupont', -40, -36, 2, 'checked_out', 'website', 1.0, ['nationality' => 'Française', 'id' => ['passport', '19FR45821']]],
            [2, 'Hervé Abena', -33, -30, 1, 'checked_out', 'phone', 1.0, ['method' => 'orange_money']],
            [1, 'Famille Nkoulou', -28, -21, 3, 'checked_out', 'whatsapp', 0.9, []],
            [3, 'Sandrine Mvogo', -20, -18, 2, 'checked_out', 'booking_com', 1.0, ['method' => 'card']],
            [0, 'Thomas Weber', -15, -10, 2, 'checked_out', 'website', 1.0, ['method' => 'bank_transfer', 'nationality' => 'Allemande', 'id' => ['passport', 'C4X7Y2Z91']]],
            [2, 'Bruno Essomba', -12, -11, 1, 'no_show', 'phone', 0.3, []],
            [3, 'Carine Ondoa', -8, -5, 2, 'cancelled', 'website', 0.3, ['cancel' => ['guest', 'Voyage reporté']]],
            [1, 'Patrick Ella', -6, -3, 2, 'checked_out', 'walk_in', 1.0, ['incident' => ['damage', '<p>Verre de la table basse cassé au salon. Remplacement facturé <strong>15 000 FCFA</strong>, réglé en espèces.</p>']]],
            // In house and today.
            [0, 'Aïcha Bello', -2, 2, 2, 'checked_in', 'whatsapp', 0.3, ['method' => 'mtn_momo']],
            [3, 'Samuel Etoa', -3, 0, 2, 'checked_in', 'phone', 0.5, []],
            [2, 'Jean Mbarga', 0, 3, 1, 'confirmed', 'website', 0.3, ['method' => 'mtn_momo', 'message' => 'Arrivée prévue vers 20h.']],
            [1, 'Claire Fotso', -1, 4, 3, 'confirmed', 'website', 0.3, ['message' => 'Anniversaire de mariage.']],
            // Upcoming.
            [2, 'Paul Ngono', 4, 6, 1, 'confirmed', 'phone', 0.0, ['message' => 'Possible de garer une voiture ?']],
            [0, 'Eric Kamga', 5, 8, 2, 'confirmed', 'airbnb', 0.3, ['method' => 'bank_transfer']],
            [3, 'Nadia Owona', 6, 9, 2, 'pending', 'website', 0.0, []],
            [1, 'Linda Tchoua', 8, 11, 2, 'refused', 'website', 0.0, []],
            [3, 'Jean-Marc Fouda', 12, 15, 2, 'pending', 'whatsapp', 0.0, []],
            [0, 'Grace Manga', 15, 20, 2, 'pending', 'website', 0.0, []],
        ];

        foreach ($scenarios as [$unitIndex, $name, $in, $out, $guests, $status, $source, $paidShare, $extra]) {
            $unit = $units[$unitIndex];
            $checkIn = now()->startOfDay()->addDays($in);
            $checkOut = now()->startOfDay()->addDays($out);
            $total = (float) $unit->price_per_night * ($out - $in);
            $createdAt = $checkIn->copy()->subDays(random_int(5, 20))->setTime(random_int(8, 21), random_int(0, 59));
            $byStaff = $source !== 'website';

            $booking = (new BookingRequest)->forceFill([
                'unit_id' => $unit->id,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'guests' => $guests,
                'name' => $name,
                'email' => str($name)->ascii()->lower()->replace([' ', "'"], '.')->append('@example.com')->toString(),
                'phone' => '2376'.random_int(50000000, 99999999),
                'message' => $extra['message'] ?? null,
                'status' => $status,
                'source' => $source,
                'total_amount' => $total,
                'discount_amount' => 0,
                'deposit_amount' => round($total * 0.3, -2),
                'guest_nationality' => in_array($status, ['checked_in', 'checked_out'], true) ? ($extra['nationality'] ?? 'Camerounaise') : null,
                'guest_id_type' => in_array($status, ['checked_in', 'checked_out'], true) ? ($extra['id'][0] ?? 'cni') : null,
                'guest_id_number' => in_array($status, ['checked_in', 'checked_out'], true) ? ($extra['id'][1] ?? (string) random_int(100000000, 999999999)) : null,
                'created_by' => $byStaff ? $staff->id : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $booking->save();

            $this->seedHistory($booking, $createdAt, $byStaff ? $staff : null, $manager, $staff, $extra);
            $this->seedPayments($booking, $total, $paidShare, $extra['method'] ?? 'cash', $createdAt, $staff, $manager);

            if (isset($extra['incident'])) {
                $booking->notes()->create([
                    'type' => BookingNote::TYPE_INCIDENT,
                    'category' => $extra['incident'][0],
                    'body' => $extra['incident'][1],
                    'user_id' => $staff->id,
                ]);
            }
        }
    }

    private function seedHistory(BookingRequest $booking, $createdAt, ?User $creator, ?User $manager, User $staff, array $extra): void
    {
        $steps = [[null, 'pending', $creator, $createdAt]];
        $confirmAt = $createdAt->copy()->addHours(3);

        $path = match ($booking->status) {
            'confirmed' => ['confirmed'],
            'checked_in' => ['confirmed', 'checked_in'],
            'checked_out' => ['confirmed', 'checked_in', 'checked_out'],
            'no_show' => ['confirmed', 'no_show'],
            'cancelled' => ['confirmed', 'cancelled'],
            'refused' => ['refused'],
            default => [],
        };

        $updates = [];
        $previous = 'pending';
        foreach ($path as $status) {
            $at = match ($status) {
                'confirmed', 'refused' => $confirmAt,
                'checked_in' => $booking->check_in->copy()->setTime(15, 30),
                'checked_out' => $booking->check_out->copy()->setTime(11, 0),
                'no_show' => $booking->check_in->copy()->addDay()->setTime(10, 0),
                'cancelled' => $booking->check_in->copy()->subDays(2)->setTime(9, 0),
            };
            $steps[] = [$previous, $status, in_array($status, ['confirmed', 'refused', 'cancelled'], true) ? $manager : $staff, $at];
            $previous = $status;

            $column = ['confirmed' => 'confirmed_at', 'checked_in' => 'checked_in_at', 'checked_out' => 'checked_out_at', 'no_show' => 'no_show_at', 'cancelled' => 'cancelled_at'][$status] ?? null;
            if ($column) {
                $updates[$column] = $at;
            }
        }

        if ($booking->status === 'cancelled') {
            $updates['cancelled_by'] = $extra['cancel'][0];
            $updates['cancellation_reason'] = $extra['cancel'][1];
        }

        if ($updates) {
            $booking->forceFill($updates)->saveQuietly();
        }

        foreach ($steps as [$from, $to, $user, $at]) {
            $booking->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $user?->id,
                'note' => $to === 'cancelled' ? $booking->cancellation_reason : ($from === null ? ($user ? 'Saisie par '.$user->name.' ('.$booking->sourceLabel().')' : 'Demande reçue via le site') : null),
            ])->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        }
    }

    private function seedPayments(BookingRequest $booking, float $total, float $share, string $method, $createdAt, User $staff, ?User $manager): void
    {
        if ($share <= 0) {
            return;
        }

        $deposit = round($total * 0.3, -2);
        $paid = round($total * $share, -2);
        $depositDate = $createdAt->copy()->addDay();

        $booking->payments()->create([
            'type' => Payment::TYPE_PAYMENT,
            'amount' => min($deposit, $paid),
            'method' => $method,
            'reference' => in_array($method, ['mtn_momo', 'orange_money'], true) ? 'TX'.random_int(10000000, 99999999) : null,
            'paid_at' => ($depositDate->isFuture() ? now() : $depositDate)->toDateString(),
            'note' => 'Acompte',
            'received_by' => $staff->id,
        ]);

        if ($paid > $deposit) {
            $booking->payments()->create([
                'type' => Payment::TYPE_PAYMENT,
                'amount' => $paid - $deposit,
                'method' => 'cash',
                'paid_at' => ($booking->check_in->isFuture() ? now() : $booking->check_in)->toDateString(),
                'note' => 'Solde',
                'received_by' => $staff->id,
            ]);
        }

        if ($booking->status === 'cancelled') {
            $booking->payments()->create([
                'type' => Payment::TYPE_REFUND,
                'amount' => round(min($deposit, $paid) / 2, -2),
                'method' => $method,
                'paid_at' => $booking->cancelled_at?->toDateString() ?? now()->toDateString(),
                'note' => 'Remboursement de 50 % de l\'acompte (annulation tardive)',
                'received_by' => $manager?->id,
            ]);
        }
    }
}
