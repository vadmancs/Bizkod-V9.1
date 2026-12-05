<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Messages": the in-app copy of every e-mail and SMS sent to the signed-in user. */
class MessageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $messages = $request->user()->messages()->limit(50)->get();
        $request->user()->messages()->whereNull('read_at')->update(['read_at' => now()]);

        return view('messages', ['messages' => $messages]);
    }
}
