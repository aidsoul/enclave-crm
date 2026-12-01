<nav x-show="!isDesktopMode" class="fixed bottom-0 left-0 right-0 bg-surface/85 backdrop-blur-xl border-t border-white/[0.06] px-4 py-2 z-40">
  <div class="max-w-[480px] mx-auto flex justify-between">
    @foreach($navItems as $item)
      <a href="{{ $item['href'] }}" class="flex-1 flex flex-col items-center gap-0.5 py-1 {{ $item['active'] ? 'text-primary' : 'text-fg-subtle' }}">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
          {!! $item['icon'] !!}
        </svg>
        <span class="text-[10px] font-medium leading-none">{{ $item['label'] }}</span>
        @if($item['active'])
          <span class="absolute -bottom-1 w-1 h-1 rounded-full bg-primary"></span>
        @endif
      </a>
    @endforeach
  </div>
</nav>
