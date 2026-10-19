<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsAndNotesTest extends TestCase
{
    use RefreshDatabase;

    private function booking(): BookingRequest
    {
        return BookingRequest::factory()->status('confirmed')->create(['total_amount' => 60000, 'discount_amount' => 0]);
    }

    public function test_payment_status_moves_from_unpaid_to_partial_to_paid(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = $this->booking();
        $this->assertSame('unpaid', $booking->paymentStatus());

        $pay = fn ($amount) => $this->actingAs($staff)->post(route('admin.payments.store', $booking), [
            'type' => 'payment', 'amount' => $amount, 'method' => 'mtn_momo', 'paid_at' => now()->toDateString(), 'reference' => 'TX123',
        ]);

        $pay(18000)->assertSessionHasNoErrors();
        $this->assertSame('partial', $booking->fresh()->paymentStatus());
        $this->assertSame(42000.0, $booking->fresh()->balance());

        $pay(42000)->assertSessionHasNoErrors();
        $this->assertSame('paid', $booking->fresh()->paymentStatus());
        $this->assertSame($staff->id, Payment::first()->received_by);
    }

    public function test_payment_in_the_future_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.payments.store', $this->booking()), [
            'type' => 'payment', 'amount' => 1000, 'method' => 'cash', 'paid_at' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('paid_at');
    }

    public function test_only_manager_can_refund_and_not_more_than_collected(): void
    {
        $booking = $this->booking();
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 20000]);

        $refund = ['type' => 'refund', 'amount' => 10000, 'method' => 'cash', 'paid_at' => now()->toDateString()];

        $this->actingAs(User::factory()->staff()->create())->post(route('admin.payments.store', $booking), $refund)->assertForbidden();

        $manager = User::factory()->create();
        $this->actingAs($manager)->post(route('admin.payments.store', $booking), ['amount' => 50000] + $refund)->assertSessionHas('error');
        $this->actingAs($manager)->post(route('admin.payments.store', $booking), $refund)->assertSessionMissing('error');

        $this->assertSame(10000.0, $booking->fresh()->amountPaid());
    }

    public function test_only_manager_can_delete_a_payment_and_it_is_traced(): void
    {
        $booking = $this->booking();
        $payment = Payment::factory()->create(['booking_request_id' => $booking->id]);

        $this->actingAs(User::factory()->staff()->create())->delete(route('admin.payments.destroy', [$booking, $payment]))->assertForbidden();

        $this->actingAs(User::factory()->create())->delete(route('admin.payments.destroy', [$booking, $payment]))->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertStringContainsString('supprimé', $booking->statusChanges()->first()->note);
    }

    public function test_payment_of_another_booking_cannot_be_deleted_through_this_one(): void
    {
        $booking = $this->booking();
        $other = Payment::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('admin.payments.destroy', [$booking, $other]))->assertNotFound();
    }

    public function test_incident_requires_category_and_body_is_sanitized(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = $this->booking();

        $this->actingAs($staff)->post(route('admin.notes.store', $booking), ['type' => 'incident', 'body' => '<p>Casse</p>'])
            ->assertSessionHasErrors('category');

        $this->actingAs($staff)->post(route('admin.notes.store', $booking), [
            'type' => 'incident',
            'category' => 'damage',
            'body' => '<p onclick="x()">Lampe cassée</p><script>alert(1)</script>',
        ])->assertSessionHasNoErrors();

        $note = $booking->notes()->first();
        $this->assertTrue($note->isIncident());
        $this->assertStringNotContainsString('script', $note->body);
        $this->assertStringNotContainsString('onclick', $note->body);
        $this->assertStringContainsString('Lampe cassée', $note->body);
    }

    public function test_staff_cannot_delete_someone_elses_note(): void
    {
        $booking = $this->booking();
        $note = $booking->notes()->create(['type' => 'note', 'body' => '<p>Note du gérant</p>', 'user_id' => User::factory()->create()->id]);

        $this->actingAs(User::factory()->staff()->create())->delete(route('admin.notes.destroy', [$booking, $note]))->assertForbidden();
    }
}
