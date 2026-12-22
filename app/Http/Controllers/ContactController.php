<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessageMail;
use App\Notifications\ContactMessageNotification;
use App\Notifications\ExtranetNotification;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function create()
    {
        return view('contact.create');
    }

    public function store(StoreContactRequest $request)
    {
        Mail::to(config('mail.admin_address'))->send(new ContactMessageMail(
            $request->string('name'),
            $request->string('email'),
            $request->string('message'),
        ));

        ExtranetNotification::dispatchToTeam(fn () => new ContactMessageNotification(
            $request->string('name'),
            $request->string('email'),
            $request->string('message'),
        ));

        return redirect()->route('contact.create')->with('status', __('Votre message a bien été envoyé.'));
    }
}
