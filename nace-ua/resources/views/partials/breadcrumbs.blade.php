{{-- Хлібні крихти: валідний список (роздільники всередині <li>) + schema.org BreadcrumbList --}}
@php $accent = $accent ?? 'text-blue-600'; @endphp
<nav class="text-sm mb-8" aria-label="Хлібні крихти" style="color:#64748B">
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1" itemscope itemtype="https://schema.org/BreadcrumbList">
        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
            <a itemprop="item" href="{{ route('home') }}" class="hover:underline" style="color:#5A6A7F"><span itemprop="name">Головна</span></a>
            <meta itemprop="position" content="1" />
        </li>
        @foreach ($breadcrumbs as $bc)
            <li class="flex items-center gap-2" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <span aria-hidden="true">/</span>
                @if ($bc['active'])
                    <span itemprop="name" class="{{ ($bc['mono'] ?? true) ? 'font-mono ' : '' }}font-semibold {{ $accent }}" aria-current="page">{{ $bc['title'] }}</span>
                    <link itemprop="item" href="{{ $bc['route'] }}" />
                @else
                    <a itemprop="item" href="{{ $bc['route'] }}" class="hover:underline" style="color:#5A6A7F"><span itemprop="name">{{ $bc['title'] }}</span></a>
                @endif
                <meta itemprop="position" content="{{ $loop->iteration + 1 }}" />
            </li>
        @endforeach
    </ol>
</nav>
