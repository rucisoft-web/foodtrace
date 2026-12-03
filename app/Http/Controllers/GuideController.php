<?php

namespace App\Http\Controllers;

class GuideController extends Controller
{
    public function index()
    {
        return view('guide.index', ['help' => config('help'), 'chapters' => config('guide')]);
    }

    public function show(string $slug)
    {
        $chapters = config('guide');
        abort_unless(isset($chapters[$slug]) || $slug === 'layar', 404);

        return view('guide.show', ['slug' => $slug, 'chapter' => $chapters[$slug] ?? null, 'chapters' => $chapters, 'help' => config('help')]);
    }
}
