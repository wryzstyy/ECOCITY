@extends('layouts.app')

@section('title', 'Редактирование команды: ' . $team->name . ' | EcoCity')
@section('meta_description', 'Редактирование названия и описания команды ' . $team->name . '.')

@section('content')
    <div class="container">
        <div class="card auth-box">
            <h1>Редактирование команды</h1>

            <form method="POST" action="{{ route('teams.update', $team) }}" class="form-stack" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name" class="form-label">Название команды <span class="required-mark">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $team->name) }}"
                        required
                        minlength="3"
                        maxlength="50"
                        class="form-control @error('name') form-control--error @enderror"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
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
                        class="form-control @error('description') form-control--error @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description', $team->description) }}</textarea>
                    @error('description')
                        <div id="description-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                    <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary">Отмена</a>
                </div>
            </form>
        </div>
    </div>
@endsection
