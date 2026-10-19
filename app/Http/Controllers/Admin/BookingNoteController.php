<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingNote;
use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Mews\Purifier\Facades\Purifier;

class BookingNoteController extends Controller
{
    public function store(Request $request, BookingRequest $bookingRequest)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([BookingNote::TYPE_NOTE, BookingNote::TYPE_INCIDENT])],
            'category' => ['nullable', 'required_if:type,incident', Rule::in(array_keys(config('reservations.incident_categories')))],
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'category.required_if' => 'Choisissez une catégorie pour l\'incident.',
        ]);

        $body = Purifier::clean($validated['body'], 'rich_text');

        if (blank(strip_tags($body))) {
            return back()->withInput()->with('error', 'La note est vide.');
        }

        $bookingRequest->notes()->create([
            'type' => $validated['type'],
            'category' => $validated['type'] === BookingNote::TYPE_INCIDENT ? $validated['category'] : null,
            'body' => $body,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('status', $validated['type'] === BookingNote::TYPE_INCIDENT ? 'Incident enregistré.' : 'Note ajoutée.');
    }

    public function destroy(Request $request, BookingRequest $bookingRequest, BookingNote $note)
    {
        abort_unless($note->booking_request_id === $bookingRequest->id, 404);
        abort_unless($request->user()->isManager() || $note->user_id === $request->user()->id, 403);

        $note->delete();

        return back()->with('status', 'Note supprimée.');
    }
}
