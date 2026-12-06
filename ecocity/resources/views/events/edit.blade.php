@extends('layouts.app')

@section('title', 'Редактирование мероприятия: ' . $event->title . ' | EcoCity')
@section('meta_description', 'Редактирование экологического мероприятия «' . $event->title . '».')

@section('content')
    <div class="container">
        <div class="card">
            <h1>Редактировать мероприятие</h1>
            <p class="muted">
                Текущий статус: <strong>{{ $event->status->label() }}</strong>.
                @if ($event->status->locksScheduleAndCapacity())
                    Дата проведения и лимит участников зафиксированы в этом статусе.
                @endif
            </p>

            <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="form-stack" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="version" value="{{ $event->version }}">

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="title" class="form-label">Название <span class="required-mark">*</span></label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="{{ old('title', $event->title) }}"
                            required
                            minlength="5"
                            maxlength="150"
                            class="form-control @error('title') form-control--error @enderror"
                            @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
                        >
                        @error('title')
                            <div id="title-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="direction_id" class="form-label">Направление деятельности <span class="required-mark">*</span></label>
                        <select
                            id="direction_id"
                            name="direction_id"
                            required
                            class="form-control @error('direction_id') form-control--error @enderror"
                            @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror
                        >
                            @foreach ($directions as $dir)
                                <option value="{{ $dir->id }}" @selected((string) old('direction_id', $event->direction_id) === (string) $dir->id)>
                                    {{ $dir->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('direction_id')
                            <div id="direction_id-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Описание <span class="required-mark">*</span></label>
                    <textarea
                        id="description"
                        name="description"
                        required
                        minlength="50"
                        maxlength="10000"
                        class="form-control @error('description') form-control--error @enderror"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    >{{ old('description', $event->description) }}</textarea>
                    @error('description')
                        <div id="description-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="address" class="form-label">Адрес места проведения <span class="required-mark">*</span></label>
                        <input
                            type="text"
                            id="address"
                            name="address"
                            value="{{ old('address', $event->address) }}"
                            required
                            maxlength="255"
                            class="form-control @error('address') form-control--error @enderror"
                            @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                        >
                        @error('address')
                            <div id="address-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="max_participants" class="form-label">Максимальное количество участников <span class="required-mark">*</span></label>
                        <input
                            type="number"
                            id="max_participants"
                            name="max_participants"
                            value="{{ old('max_participants', $event->max_participants) }}"
                            required
                            min="{{ $minTeamSize }}"
                            max="1000"
                            @readonly($event->status->locksScheduleAndCapacity())
                            class="form-control @error('max_participants') form-control--error @enderror"
                            @error('max_participants') aria-invalid="true" aria-describedby="max_participants-error" @enderror
                        >
                        @error('max_participants')
                            <div id="max_participants-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="starts_at" class="form-label">Дата и время начала (Asia/Almaty) <span class="required-mark">*</span></label>
                        <input
                            type="datetime-local"
                            id="starts_at"
                            name="starts_at"
                            value="{{ old('starts_at', \App\Support\DateTimeHelper::formatInput($event->starts_at)) }}"
                            required
                            @readonly($event->status->locksScheduleAndCapacity())
                            class="form-control @error('starts_at') form-control--error @enderror"
                            @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror
                        >
                        @error('starts_at')
                            <div id="starts_at-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="ends_at" class="form-label">Дата и время окончания (Asia/Almaty) <span class="required-mark">*</span></label>
                        <input
                            type="datetime-local"
                            id="ends_at"
                            name="ends_at"
                            value="{{ old('ends_at', \App\Support\DateTimeHelper::formatInput($event->ends_at)) }}"
                            required
                            @readonly($event->status->locksScheduleAndCapacity())
                            class="form-control @error('ends_at') form-control--error @enderror"
                            @error('ends_at') aria-invalid="true" aria-describedby="ends_at-error" @enderror
                        >
                        @error('ends_at')
                            <div id="ends_at-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="registration_starts_at" class="form-label">Начало регистрации (Asia/Almaty) <span class="required-mark">*</span></label>
                        <input
                            type="datetime-local"
                            id="registration_starts_at"
                            name="registration_starts_at"
                            value="{{ old('registration_starts_at', \App\Support\DateTimeHelper::formatInput($event->registration_starts_at)) }}"
                            required
                            class="form-control @error('registration_starts_at') form-control--error @enderror"
                            @error('registration_starts_at') aria-invalid="true" aria-describedby="registration_starts_at-error" @enderror
                        >
                        @error('registration_starts_at')
                            <div id="registration_starts_at-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="registration_ends_at" class="form-label">Окончание регистрации (Asia/Almaty) <span class="required-mark">*</span></label>
                        <input
                            type="datetime-local"
                            id="registration_ends_at"
                            name="registration_ends_at"
                            value="{{ old('registration_ends_at', \App\Support\DateTimeHelper::formatInput($event->registration_ends_at)) }}"
                            required
                            class="form-control @error('registration_ends_at') form-control--error @enderror"
                            @error('registration_ends_at') aria-invalid="true" aria-describedby="registration_ends_at-error" @enderror
                        >
                        @error('registration_ends_at')
                            <div id="registration_ends_at-error" class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="image" class="form-label">Заменить изображение</label>
                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept="image/jpeg,image/png,image/webp"
                        class="form-control @error('image') form-control--error @enderror"
                        @error('image') aria-invalid="true" aria-describedby="image-error" @enderror
                    >
                    @error('image')
                        <div id="image-error" class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                @if ($event->image_thumb)
                    <label class="choice-item">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        <span>Удалить изображение</span>
                    </label>
                @endif

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Отмена</a>
                </div>
            </form>
        </div>
    </div>
@endsection
