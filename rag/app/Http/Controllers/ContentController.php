<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeTutorial;

class ContentController extends Controller
{
    public function article(string $slug)
    {
        $article = KnowledgeArticle::where('slug', $slug)->where('status', 'published')->with('cover')->firstOrFail();

        return view('content-article', ['article' => $article]);
    }

    public function tutorial(string $slug)
    {
        $tutorial = KnowledgeTutorial::where('slug', $slug)->where('active', true)->where('status', 'published')->with(['steps.sources', 'mainVideo'])->firstOrFail();

        return view('content-tutorial', ['tutorial' => $tutorial]);
    }
}
