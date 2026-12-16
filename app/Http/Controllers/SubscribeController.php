<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscribeController extends Controller
{
    public function show(string $publicId): View
    {
        return view('subscribe.show', ['owner' => $this->owner($publicId)]);
    }

    public function store(Request $request, string $publicId): RedirectResponse
    {
        $owner = $this->owner($publicId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $subscriber = Subscriber::firstOrNew([
            'user_id' => $owner->id,
            'email' => $validated['email'],
        ]);

        if ($subscriber->exists && $subscriber->isActive()) {
            return back()->with('subscribe_status', 'This email address is already subscribed.');
        }

        $subscriber->fill([
            'name' => $validated['name'],
            'status' => Subscriber::STATUS_ACTIVE,
            'unsubscribed_at' => null,
        ])->save();

        return back()->with('subscribe_status', 'Thanks for subscribing! You’re on the list.');
    }

    private function owner(string $publicId): User
    {
        return User::where('public_id', $publicId)->firstOrFail();
    }
}
