<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->window($request);

        return view('admin.news.index', [
            'items' => News::with('author:id,username')
                ->whereBetween('created_at', [$from, $to])
                ->orderByDesc('created_at')
                ->paginate((int) $request->input('per_page', 25))
                ->withQueryString(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        News::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return back()->with('status', 'News published.');
    }

    public function update(Request $request, News $news): RedirectResponse
    {
        $news->update($this->validated($request));

        return back()->with('status', 'News updated.');
    }

    public function destroy(News $news): RedirectResponse
    {
        $news->delete();

        return back()->with('status', 'News deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'headline' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:20000'],
            'audience' => ['required', 'in:' . implode(',', array_keys(News::AUDIENCES))],
        ]);
    }

    private function window(Request $request): array
    {
        return [
            $request->input('from') ?: now()->subDays(60)->startOfDay()->format('Y-m-d H:i:s'),
            $request->input('to') ?: now()->endOfDay()->format('Y-m-d H:i:s'),
        ];
    }
}
