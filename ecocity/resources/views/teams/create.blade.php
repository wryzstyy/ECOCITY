@extends('layouts.app')

@section('title', 'Создание команды | EcoCity')
@section('meta_description', 'Создайте новую волонтёрскую команду на платформе EcoCity.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Создать команду</h1>
            <p class="muted">Вы автоматически станете капитаном и первым участником новой команды.</p>

            <form method="POST" action="{{ route('teams.store') }}" class="form-stack" novalidate>
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">Название команды <span class="required-mark">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        minlength="3"
                        maxlength="50"
                        placeholder="Например: Чистый квартал"
                        class="form-control @error('name') form-control--error @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    <div class="form-hint">От 3 до 50 символов, уникальное среди действующих команд.</div>
                    @error('name')
                        <div id="name-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Описание команды</label>
                    <textarea
                        id="description"
                        name="description"
                        maxlength="2000"
                        placeholder="Расскажите о вашей команде и её целях (до 2000 символов)"
                        class="form-control @error('description') form-control--error @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <div id="description-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Создать команду</button>
                    <a href="{{ route('teams.index') }}" class="btn btn-secondary">Отмена</a>
                </div>
            </form>
        </div>
    </div>
@endsection
