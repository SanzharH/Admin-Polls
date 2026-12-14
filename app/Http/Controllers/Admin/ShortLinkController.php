<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Страница коротких ссылок опроса.
 */
class ShortLinkController extends Controller
{
    public function __construct(private ShortLinkService $links) {}

    public function index(Poll $poll): View
    {
        Gate::authorize('viewAny', ShortLink::class);

        return view('admin.links.index', [
            'poll' => $poll,
            'links' => $this->links->listForPoll($poll),
        ]);
    }

    public function store(ShortLinkRequest $request, Poll $poll): RedirectResponse
    {
        try {
            $link = $this->links->create($poll, $request->linkData(), $request->user());
        } catch (DomainRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        // Flash-данные живут один запрос: после обновления страницы блок с новой ссылкой исчезает.
        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('created_link_url', $link->url());
    }

    public function activate(Poll $poll, ShortLink $shortLink): RedirectResponse
    {
        Gate::authorize('update', $shortLink);
        $this->links->setActive($shortLink, true);

        return back()->with('success', "Ссылка «{$shortLink->title}» активирована.");
    }

    public function deactivate(Poll $poll, ShortLink $shortLink): RedirectResponse
    {
        Gate::authorize('update', $shortLink);
        $this->links->setActive($shortLink, false);

        return back()->with('success', "Ссылка «{$shortLink->title}» деактивирована.");
    }

    public function destroy(Poll $poll, ShortLink $shortLink): RedirectResponse
    {
        Gate::authorize('delete', $shortLink);
        $this->links->delete($shortLink);

        return back()->with('success', "Ссылка «{$shortLink->title}» удалена. Ответы, полученные по ней, сохранены.");
    }
}
