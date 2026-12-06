@extends('layouts.app')

@section('title', 'Уведомления | EcoCity')
@section('meta_description', 'Список внутренних уведомлений пользователя на платформе EcoCity.')

@section('content')
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Уведомления</h1>
                <p class="muted">Непрочитанных уведомлений: <strong>{{ $unreadCount }}</strong></p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Отметить все как прочитанные</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="card">
                <p class="muted mb-1">У вас пока нет уведомлений.</p>
            </div>
        @else
            <div class="form-stack">
                @foreach ($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <article class="card">
                        <div class="page-header mb-1">
                            <div>
                                <div class="btn-group mb-1">
                                    @if ($isUnread)
                                        <span class="badge badge-green">Новое</span>
                                    @else
                                        <span class="badge badge-gray">Прочитано</span>
                                    @endif
                                    <span class="small-text muted">{{ \App\Support\DateTimeHelper::format($notification->created_at) }}</span>
                                </div>
                                <h2>{{ $data['title'] ?? 'Уведомление' }}</h2>
                            </div>
                            @if ($isUnread)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm">Отметить прочитанным</button>
                                </form>
                            @endif
                        </div>

                        <p class="pre-line mb-1">{{ $data['message'] ?? '' }}</p>

                        @if (! empty($data['url']))
                            <a href="{{ $data['url'] }}" class="small-text">Перейти к разделу</a>
                        @endif
                    </article>
                @endforeach
            </div>

            {{ $notifications->links() }}
        @endif
    </div>
@endsection
