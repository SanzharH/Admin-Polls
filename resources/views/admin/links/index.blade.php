@extends('layouts.admin')

@section('title', 'Ссылки: '.$poll->title)

@section('content')
    <div class="page-header">
        <h1>Короткие ссылки</h1>
        <a class="btn btn-secondary" href="{{ route('admin.polls.show', $poll) }}">К опросу</a>
    </div>
    <p class="muted">Опрос: <strong>{{ $poll->title }}</strong> @include('admin.polls._status', ['status' => $poll->status])</p>

    @if (session('created_link_url'))
        <div class="alert alert-success created-link" role="status">
            Ссылка создана:
            <input type="text" readonly value="{{ session('created_link_url') }}" id="created-link" onclick="this.select()">
            <button type="button" class="btn btn-sm" data-copy-target="created-link">Скопировать</button>
            <div class="muted">Адрес показан один раз — после обновления страницы этот блок исчезнет. Ссылка также есть в списке ниже.</div>
        </div>
    @endif

    @can('create', [App\Models\ShortLink::class, $poll])
        <div class="card">
            <h2>Новая ссылка</h2>
            <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}">
                @csrf
                <div class="question-grid three">
                    <div class="form-group">
                        <label for="title">Название</label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}" maxlength="64" required
                               placeholder="Например: Рассылка группе ИС-21" class="@error('title') is-invalid @enderror">
                        @error('title')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="max_responses">Лимит прохождений <span class="muted">(необязательно)</span></label>
                        <input id="max_responses" type="number" min="1" name="max_responses" value="{{ old('max_responses') }}"
                               class="@error('max_responses') is-invalid @enderror">
                        @error('max_responses')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="expires_at">Действует до <span class="muted">({{ App\Support\DisplayTime::timezone() }}, необязательно)</span></label>
                        <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                               class="@error('expires_at') is-invalid @enderror">
                        @error('expires_at')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn">Создать ссылку</button>
            </form>
        </div>
    @endcan

    <div class="card">
        @if ($links->isEmpty())
            <p class="muted">Ссылок пока нет.</p>
        @else
            <table>
                <thead>
                <tr>
                    <th>Название</th>
                    <th>Адрес</th>
                    <th>Переходы</th>
                    <th>Прохождения</th>
                    <th>Конверсия</th>
                    <th>Осталось</th>
                    <th>Действует до</th>
                    <th>Статус</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($links as $link)
                    @php($state = $link->state())
                    <tr>
                        <td>{{ $link->title }}</td>
                        <td><code>{{ $link->url() }}</code></td>
                        <td>{{ $link->visits_count }}</td>
                        <td>{{ $link->responses_count }}</td>
                        <td>{{ $link->conversionPercent() === null ? '—' : $link->conversionPercent().' %' }}</td>
                        <td>{{ $link->remainingResponses() ?? 'без лимита' }}</td>
                        <td>{{ App\Support\DisplayTime::format($link->expires_at) }}</td>
                        <td><span class="badge link-{{ $state->value }}">{{ $state->label() }}</span></td>
                        <td>
                            <div class="actions">
                                @can('update', $link)
                                    <form method="POST" action="{{ route($link->is_active ? 'admin.polls.links.deactivate' : 'admin.polls.links.activate', [$poll, $link]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm">{{ $link->is_active ? 'Деактивировать' : 'Активировать' }}</button>
                                    </form>
                                @endcan
                                @can('delete', $link)
                                    <form method="POST" action="{{ route('admin.polls.links.destroy', [$poll, $link]) }}"
                                          onsubmit="return confirm('Удалить ссылку? Ответы, полученные по ней, сохранятся.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="muted">Конверсия — доля прохождений от уникальных переходов (повторные открытия тем же браузером в течение {{ config('polls.visit_dedupe_minutes') }} минут не считаются).</p>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-copy-target]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.copyTarget);
                input.select();
                (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject())
                    .catch(function () { document.execCommand('copy'); })
                    .finally(function () { button.textContent = 'Скопировано'; });
            });
        });
    </script>
@endpush
