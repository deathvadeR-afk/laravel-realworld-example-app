<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tag\IndexRequest;
use App\Models\Tag;

class TagController extends Controller
{
    public function index(IndexRequest $request, Tag $tag): array
    {
        $query = $tag->newQuery();

        $prefix = $request->input('prefix');
        if (is_string($prefix) && $prefix !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $prefix);
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [strtolower($escaped) . '%']);
        }

        return ['tags' => $query->orderByRaw('LOWER(name)')->orderBy('id')->pluck('name')];
    }
}
