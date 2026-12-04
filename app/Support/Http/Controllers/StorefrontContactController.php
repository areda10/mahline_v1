<?php

declare(strict_types=1);

namespace App\Support\Http\Controllers;

use App\Mail\StorefrontContactMessage;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

final class StorefrontContactController
{
    public function show(): View
    {
        return view('storefront.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\\s().-]{7,30}$/'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $startedAt = (int) $request->input('form_started_at', 0);
        $elapsedSeconds = now()->timestamp - $startedAt;

        // Quietly discard likely bots. The public response does not reveal spam rules.
        if (
            $request->filled('website')
            || $startedAt <= 0
            || $elapsedSeconds < 3
            || $elapsedSeconds > 86400
        ) {
            return back()->with('success', __('storefront.contact_success'));
        }

        Mail::to(config('mail.contact.address'))->send(new StorefrontContactMessage(
            name: $data['name'],
            phone: $data['phone'],
            email: $data['email'],
            messageSubject: $data['subject'],
            messageBody: $data['message'],
        ));

        return back()->with('success', __('storefront.contact_success'));
    }
}
