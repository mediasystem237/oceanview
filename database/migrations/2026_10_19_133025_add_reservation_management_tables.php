<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->string('reference')->nullable()->unique()->after('id');
            $table->string('source')->default('website')->after('status');
            $table->decimal('total_amount', 12, 2)->nullable()->after('source');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('total_amount');
            $table->decimal('deposit_amount', 12, 2)->nullable()->after('discount_amount');
            $table->string('guest_nationality')->nullable()->after('phone');
            $table->string('guest_id_type')->nullable()->after('guest_nationality');
            $table->string('guest_id_number')->nullable()->after('guest_id_type');
            $table->string('cancellation_reason')->nullable();
            $table->string('cancelled_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('no_show_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_request_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('payment');
            $table->decimal('amount', 12, 2);
            $table->string('method');
            $table->string('reference')->nullable();
            $table->date('paid_at');
            $table->string('note')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('paid_at');
        });

        Schema::create('booking_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('note');
            $table->string('category')->nullable();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('booking_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_request_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->text('cancellation_policy')->nullable();
            $table->text('house_rules')->nullable();
            $table->unsignedTinyInteger('deposit_percentage')->default(30);
        });

        $this->backfillExistingRequests();
    }

    public function down(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn(['cancellation_policy', 'house_rules', 'deposit_percentage']);
        });

        Schema::dropIfExists('booking_status_changes');
        Schema::dropIfExists('booking_notes');
        Schema::dropIfExists('payments');

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropUnique(['reference']);
            $table->dropColumn([
                'reference', 'source', 'total_amount', 'discount_amount', 'deposit_amount',
                'guest_nationality', 'guest_id_type', 'guest_id_number',
                'cancellation_reason', 'cancelled_by',
                'confirmed_at', 'checked_in_at', 'checked_out_at', 'cancelled_at', 'no_show_at',
            ]);
        });
    }

    /**
     * Give requests created before this migration a reference, a price snapshot
     * and a first history entry, so every reservation looks the same afterwards.
     */
    private function backfillExistingRequests(): void
    {
        $prices = DB::table('units')->pluck('price_per_night', 'id');

        DB::table('booking_requests')->orderBy('id')->get()->each(function ($row) use ($prices) {
            $nights = max(1, Carbon::parse($row->check_in)->diffInDays(Carbon::parse($row->check_out)));
            $price = $prices[$row->unit_id] ?? null;

            DB::table('booking_requests')->where('id', $row->id)->update([
                'reference' => 'OV-'.Carbon::parse($row->created_at)->format('ym').'-'.str_pad((string) $row->id, 4, '0', STR_PAD_LEFT),
                'total_amount' => $price ? $price * $nights : null,
                'confirmed_at' => $row->status === 'confirmed' ? $row->updated_at : null,
            ]);

            DB::table('booking_status_changes')->insert([
                'booking_request_id' => $row->id,
                'from_status' => null,
                'to_status' => $row->status,
                'created_at' => $row->created_at,
                'updated_at' => $row->created_at,
            ]);
        });
    }
};
