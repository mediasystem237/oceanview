<?php

use App\Support\GuestIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('phone_normalized', 30)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('email_normalized')->nullable()->index();
            $table->string('nationality', 100)->nullable();
            $table->string('id_type', 30)->nullable();
            $table->string('id_number', 100)->nullable();
            $table->string('flag', 20)->nullable()->index();
            $table->string('flag_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->foreignId('guest_id')->nullable()->after('unit_id')->constrained()->nullOnDelete();
        });

        $this->backfill();
    }

    /** Group the existing reservations into guest files (oldest first, latest details win). */
    private function backfill(): void
    {
        $byPhone = [];
        $byEmail = [];

        DB::table('booking_requests')->orderBy('created_at')->orderBy('id')->get()->each(function ($booking) use (&$byPhone, &$byEmail) {
            $phone = GuestIdentity::phone($booking->phone);
            $email = GuestIdentity::email($booking->email);
            $guestId = ($phone ? ($byPhone[$phone] ?? null) : null) ?? ($email ? ($byEmail[$email] ?? null) : null);

            $details = array_filter([
                'name' => $booking->name,
                'phone' => $booking->phone,
                'phone_normalized' => $phone,
                'email' => $booking->email,
                'email_normalized' => $email,
                'nationality' => $booking->guest_nationality,
                'id_type' => $booking->guest_id_type,
                'id_number' => $booking->guest_id_number,
            ], fn ($value) => filled($value));

            if ($guestId) {
                DB::table('guests')->where('id', $guestId)->update([...$details, 'updated_at' => now()]);
            } else {
                $guestId = DB::table('guests')->insertGetId([...$details, 'created_at' => $booking->created_at, 'updated_at' => now()]);
            }

            if ($phone) {
                $byPhone[$phone] = $guestId;
            }
            if ($email) {
                $byEmail[$email] ??= $guestId;
            }

            DB::table('booking_requests')->where('id', $booking->id)->update(['guest_id' => $guestId]);
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guest_id');
        });
        Schema::dropIfExists('guests');
    }
};
