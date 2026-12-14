@extends('layouts.admin')

@section('title', $category->exists ? 'Редактирование категории' : 'Новая категория')

@section('content')
    <h1>{{ $category->exists ? 'Редактирование категории' : 'Новая категория' }}</h1>

    <div class="card form-card">
        <form method="POST"
              action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="title">Заголовок</label>
                <input id="title" type="text" name="title" value="{{ old('title', $category->title) }}"
                       required minlength="3" maxlength="255" @class(['is-invalid' => $errors->has('title')])>
                @error('title')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="actions">
                <button type="submit" class="btn">Сохранить</button>
                <a class="btn btn-secondary" href="{{ route('admin.categories.index') }}">Отмена</a>
            </div>
        </form>
    </div>
@endsection
