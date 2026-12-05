<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/** Photo credits: author, licence and source of every picture on the site. */
class CreditsController extends Controller
{
    public function __invoke(): View
    {
        $file = resource_path('data/photo-credits.json');
        $credits = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];

        return view('credits', [
            // Only pictures that are really on disk, sorted by name.
            'credits' => collect($credits)->filter(fn ($credit, string $path) => is_file(public_path($path)))->sortBy('name'),
        ]);
    }
}
