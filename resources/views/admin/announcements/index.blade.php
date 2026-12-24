@extends('admin.layouts.dashboard')

@section('title', $pageTitle.' | '.__('messages.admin_dashboard'))

@section('dashboard-content')
    <div class="mx-auto grid w-full max-w-6xl gap-6">
        <header class="grid gap-4">
            <nav aria-label="{{ __('messages.admin_nav.breadcrumb') }}">
                <ol class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @foreach ($breadcrumbs as $breadcrumb)
                        @if (! $loop->first)<li aria-hidden="true"><x-admin.icon name="chevron_right" class="h-3.5 w-3.5 admin-muted" /></li>@endif
                        <li @if ($loop->last) aria-current="page" class="admin-heading" @else class="admin-muted" @endif>{{ $breadcrumb }}</li>
                    @endforeach
                </ol>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="grid gap-2">
                    <p class="text-xs font-bold uppercase tracking-[.16em] admin-accent">Communication</p>
                    <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl admin-heading">{{ $pageTitle }}</h1>
                </div>
                <a href="{{ route('admin.announcements.create', ['lang' => app()->getLocale()]) }}" class="admin-primary-action inline-flex min-h-11 items-center gap-2 px-4 text-sm font-bold">
                    <x-admin.icon name="plus" class="h-4.5 w-4.5" />
                    Create announcement
                </a>
            </div>
        </header>

        @if (session('success'))
            <div class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">{{ session('success') }}</div>
        @endif

        @if ($announcements->isEmpty())
            <section class="admin-empty-state grid justify-items-center gap-4 border p-8 text-center sm:p-12">
                <span class="admin-empty-icon flex h-12 w-12 items-center justify-center"><x-admin.icon name="megaphone" class="h-6 w-6" /></span>
                <div class="grid max-w-lg gap-2">
                    <h2 class="text-lg font-bold admin-heading">No announcements yet</h2>
                    <p class="text-sm leading-6 admin-muted">Create your first announcement to start communicating with the platform.</p>
                </div>
            </section>
        @else
            <div class="grid gap-3">
                @foreach ($announcements as $announcement)
                    <article class="admin-announcement-row grid gap-4 border p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_14rem_10rem_auto] lg:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-base font-bold admin-heading">{{ $announcement->title }}</h2>
                                <span class="inline-flex px-2 py-1 text-[11px] font-bold {{ $announcement->status === 'sent' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ ucfirst($announcement->status) }}</span>
                            </div>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 admin-muted">{{ $announcement->message }}</p>
                        </div>
                        <div class="grid gap-1 text-xs">
                            <span class="font-bold admin-heading">{{ ucwords(str_replace('_', ' ', $announcement->audience)) }}</span>
                            @if ($announcement->audience === 'specific' && $announcement->recipients->isNotEmpty())
                                <span class="truncate admin-muted">{{ $announcement->recipients->pluck('name')->take(2)->join(', ') }}</span>
                                @if ($announcement->recipients->count() > 2)
                                    <span class="admin-muted">+{{ $announcement->recipients->count() - 2 }} more selected</span>
                                @endif
                            @elseif ($announcement->recipient)
                                <span class="truncate admin-muted">{{ $announcement->recipient->name }} · {{ $announcement->recipient->email }}</span>
                            @else
                                <span class="admin-muted">{{ $announcement->recipient_count }} recipient{{ $announcement->recipient_count === 1 ? '' : 's' }}</span>
                            @endif
                        </div>
                        <div class="grid gap-1 text-xs admin-muted">
                            <span>{{ $announcement->created_at->format('d M Y') }}</span>
                            <span>{{ $announcement->created_at->format('H:i') }}</span>
                            @if ($announcement->sent_at)<span class="text-[11px]">Sent {{ $announcement->sent_at->format('d M · H:i') }}</span>@endif
                        </div>
                        <div class="flex items-center justify-end gap-2">
                            @if ($announcement->status === 'draft')
                                <a href="{{ route('admin.announcements.continue', ['announcement' => $announcement, 'lang' => app()->getLocale()]) }}" class="admin-primary-action flex h-9 items-center gap-2 px-3 text-xs font-bold" title="Continue draft">
                                    <x-admin.icon name="file" class="h-4 w-4" />
                                    <span>Continue</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.announcements.copy', ['announcement' => $announcement, 'lang' => app()->getLocale()]) }}" class="admin-icon-button flex h-9 items-center gap-2 px-3 text-xs font-bold" title="Copy announcement">
                                <x-admin.icon name="copy" class="h-4 w-4" />
                                <span class="hidden sm:inline">Copy</span>
                            </a>
                            <form action="{{ route('admin.announcements.destroy', ['announcement' => $announcement, 'lang' => app()->getLocale()]) }}" method="POST" onsubmit="return confirm('Delete this announcement?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-trash-button flex h-9 w-9 items-center justify-center" aria-label="Delete announcement">
                                    <x-admin.icon name="trash" class="h-4 w-4" />
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            <div>{{ $announcements->links() }}</div>
        @endif
    </div>
@endsection
