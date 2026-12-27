<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class Controller
{
    /** Send a private file under a readable name. Check the user's access before calling this. */
    protected function sendFile(?string $path, string $title)
    {
        abort_unless($path && Storage::exists($path), 404, 'File not found');

        $name = (Str::slug($title) ?: 'file').'.'.pathinfo($path, PATHINFO_EXTENSION);

        return Storage::download($path, $name);
    }
}
