<?php

namespace App\Http\Controllers;

use App\Services\PollAnswerValidator;
use App\Services\PollSubmissionService;
use App\Services\PublicPollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Прохождение опроса участником по короткой ссылке /{code}.
 */
class PublicPollController extends Controller
{
    /**
     * Cookie с идентификатором браузера. Шифруется middleware EncryptCookies,
     * поэтому подделать или подобрать чужой идентификатор нельзя.
     */
    public const VISITOR_COOKIE = 'poll_visitor';

    private const VISITOR_COOKIE_MINUTES = 60 * 24 * 365;

    public function __construct(private PublicPollService $access) {}

    public function show(Request $request, string $code): Response
    {
        $link = $this->access->findLink($code);

        // PRG: после успешной отправки — одноразовая страница благодарности,
        // при обновлении страницы участник увидит «Вы уже прошли этот опрос».
        if ($request->session()->get('poll_completed') === $code) {
            return response()->view('public.message', [
                'title' => 'Спасибо за прохождение опроса',
                'details' => 'Ваши ответы сохранены.',
            ]);
        }

        $visitorId = $this->visitorId($request);
        $this->access->ensureCanAnswer($link, $visitorId);
        $this->access->recordVisit($link, $visitorId, $request->ip());

        return response()->view('public.poll', [
            'link' => $link,
            'poll' => $link->poll,
            'questions' => $link->poll->questions()->with('options')->get(),
            'formToken' => $this->access->issueFormToken($link, $visitorId)->token,
        ]);
    }

    public function submit(
        Request $request,
        string $code,
        PollAnswerValidator $validator,
        PollSubmissionService $submissions,
    ): RedirectResponse {
        $link = $this->access->findLink($code);
        $visitorId = $this->visitorId($request);

        // Сначала проверки доступа (403/410…), и только потом — содержимое ответов.
        $this->access->ensureCanAnswer($link, $visitorId);

        $questions = $link->poll->questions()->with('options')->get();
        $answers = $validator->validate($questions, $request->input('answers'));
        $formToken = $request->input('form_token');

        $submissions->submit(
            $link,
            is_string($formToken) ? $formToken : '',
            $visitorId,
            $answers,
            $questions->count(),
            (string) $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('public.poll', $code)->with('poll_completed', $code);
    }

    private function visitorId(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (is_string($visitorId) && Str::isUuid($visitorId)) {
            return $visitorId;
        }

        $visitorId = (string) Str::uuid();
        Cookie::queue(Cookie::make(self::VISITOR_COOKIE, $visitorId, self::VISITOR_COOKIE_MINUTES, httpOnly: true, sameSite: 'lax'));

        return $visitorId;
    }
}
