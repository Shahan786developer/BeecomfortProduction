<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessRateRequest;
use App\Models\Article;
use App\Models\Process;
use App\Models\ProcessRate;
use Illuminate\Http\Request;

class ProcessRateController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $articleId = $request->query('article_id');
        $processId = $request->query('process_id');

        $rates = ProcessRate::query()
            ->with(['article', 'process'])
            ->when($articleId, fn ($query) => $query->where('article_id', $articleId))
            ->when($processId, fn ($query) => $query->where('process_id', $processId))
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('article', fn ($article) => $article->where('name', 'like', "%{$q}%"));
            })
            ->orderBy('article_id')
            ->orderBy('process_id')
            ->paginate(15)
            ->withQueryString();

        $articles = Article::query()->orderBy('name')->get();
        $processes = Process::query()->orderBy('sort_order')->get();

        return view('rates.index', compact('rates', 'articles', 'processes', 'q', 'articleId', 'processId'));
    }

    public function create()
    {
        $articles = Article::query()->active()->orderBy('name')->get();
        $processes = Process::query()->orderBy('sort_order')->get();

        return view('rates.create', compact('articles', 'processes'));
    }

    public function store(ProcessRateRequest $request)
    {
        ProcessRate::create($request->validated());

        return redirect()->route('rates.index')->with('success', 'Rate saved successfully.');
    }

    public function edit(ProcessRate $rate)
    {
        $articles = Article::query()->orderBy('name')->get();
        $processes = Process::query()->orderBy('sort_order')->get();

        return view('rates.edit', compact('rate', 'articles', 'processes'));
    }

    public function update(ProcessRateRequest $request, ProcessRate $rate)
    {
        $rate->update($request->validated());

        return redirect()->route('rates.index')->with('success', 'Rate updated successfully.');
    }

    public function destroy(ProcessRate $rate)
    {
        $rate->delete();

        return redirect()->route('rates.index')->with('success', 'Rate deleted successfully.');
    }
}
