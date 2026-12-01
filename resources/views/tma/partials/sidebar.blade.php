<aside x-show="isDesktopMode"
       x-cloak
       class="shrink-0 bg-surface border-r border-border sticky top-0 h-screen flex flex-col justify-between transition-all duration-200 ease-in-out z-30 overflow-y-auto no-scrollbar"
       :class="isSidebarCollapsed ? 'w-[72px] p-3' : 'w-64 p-4'">
  <div>
    <!-- Top Brand / User Info & Collapse Button -->
    <div class="pb-3 mb-3 border-b border-border">
      <div class="flex items-center" :class="isSidebarCollapsed ? 'justify-center' : 'justify-between'">
        <div class="min-w-0" x-show="!isSidebarCollapsed">
          <div>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wider inline-block"
                  :class="{
                    'bg-primary/15 text-primary': (user?.role || '{{ $navRole }}') === 'owner',
                    'bg-warning/15 text-warning': (user?.role || '{{ $navRole }}') === 'manager',
                    'bg-success/15 text-success': (user?.role || '{{ $navRole }}') === 'courier'
                  }"
                  x-text="(user?.role || '{{ $navRole }}') === 'owner' ? 'Владелец' : ((user?.role || '{{ $navRole }}') === 'manager' ? 'Менеджер' : 'Курьер')">
              {{ $navRole === 'owner' ? 'Владелец' : ($navRole === 'manager' ? 'Менеджер' : 'Курьер') }}
            </span>
          </div>
          <p class="text-xs font-semibold text-fg truncate mt-1" x-text="user?.system_name || '{{ $user?->system_name ?? '' }}'">{{ $user?->system_name ?? '' }}</p>
        </div>

        <button type="button"
                @click="toggleSidebarCollapse()"
                class="w-7 h-7 rounded-lg text-fg-muted hover:text-fg hover:bg-surface2 flex items-center justify-center transition-colors shrink-0"
                :title="isSidebarCollapsed ? 'Развернуть панель' : 'Свернуть панель'">
          <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="isSidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- Quick New Order Button -->
    @if($user && !$user->isCourier())
    <a href="{{ route('tma.orders.create') }}"
       class="mb-3 bg-primary text-primary-fg rounded-xl font-semibold flex items-center justify-center shadow-sm hover:opacity-90 active:scale-[0.98] transition-all"
       :class="isSidebarCollapsed ? 'w-10 h-10 mx-auto' : 'w-full px-3.5 py-2.5 text-xs gap-2'"
       title="Новый заказ">
      <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
      </svg>
      <span x-show="!isSidebarCollapsed" class="truncate">Новый заказ</span>
    </a>
    @endif

    <!-- Menu Navigation Links -->
    <nav class="space-y-1">
      @foreach($navItems as $item)
        <a href="{{ $item['href'] }}"
           title="{{ $item['label'] }}"
           class="flex items-center rounded-xl text-xs font-medium transition-colors {{ $item['active'] ? 'bg-primary/15 text-primary border border-primary/20 font-semibold' : 'text-fg-muted hover:text-fg hover:bg-surface2' }}"
           :class="isSidebarCollapsed ? 'w-10 h-10 mx-auto justify-center p-0' : 'gap-3 px-3 py-2'">
          <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-primary' : 'text-fg-subtle' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            {!! $item['icon'] !!}
          </svg>
          <span x-show="!isSidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
        </a>
      @endforeach
    </nav>
  </div>

  <!-- Bottom Section: Mode switch and Actions -->
  <div class="pt-3 mt-3 border-t border-border">
    <!-- Expanded view -->
    <div x-show="!isSidebarCollapsed" class="space-y-2">
      <div class="flex items-center gap-1.5">
        <button type="button"
                @click="openDesktopAuthModal()"
                class="flex-1 py-1.5 px-2 bg-primary/10 hover:bg-primary/20 text-primary rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-colors"
                title="Открыть CRM в обычном браузере с сохранением размера">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
          </svg>
          <span class="truncate">Вход на ПК</span>
        </button>

        <button type="button"
                @click="toggleFullscreen()"
                class="p-1.5 rounded-lg bg-surface2/80 hover:bg-surface2 text-fg-muted hover:text-fg transition-colors"
                :title="isFullscreen ? 'Свернуть' : 'Во весь экран'">
          <svg x-show="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>
          </svg>
          <svg x-show="isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display: none;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25"/>
          </svg>
        </button>
      </div>

      <div class="flex items-center justify-between px-2 py-1.5 rounded-lg bg-surface2/60 text-xs">
        <div class="flex items-center gap-2 text-fg-muted">
          <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3"/>
          </svg>
          <span class="text-[11px] font-medium text-fg">Режим ПК</span>
        </div>
        <button type="button"
                @click="toggleDesktopMode(false)"
                class="text-[10px] text-fg-subtle hover:text-primary transition-colors underline"
                title="Переключить в мобильный вид">
          Мобильный
        </button>
      </div>
      <div class="text-[10px] text-fg-subtle text-center">
        Enclave CRM v1.0
      </div>
    </div>

    <!-- Collapsed view: compact actions -->
    <div x-show="isSidebarCollapsed" class="flex flex-col items-center gap-2">
      <button type="button"
              @click="openDesktopAuthModal()"
              class="w-10 h-10 rounded-xl text-primary bg-primary/10 hover:bg-primary/20 flex items-center justify-center transition-colors"
              title="Открыть CRM на ПК">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
        </svg>
      </button>

      <button type="button"
              @click="toggleFullscreen()"
              class="w-10 h-10 rounded-xl text-fg-muted hover:text-fg hover:bg-surface2 flex items-center justify-center transition-colors"
              :title="isFullscreen ? 'Свернуть' : 'Во весь экран'">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>
        </svg>
      </button>

      <button type="button"
              @click="toggleDesktopMode(false)"
              class="w-10 h-10 rounded-xl text-fg-muted hover:text-primary hover:bg-surface2 flex items-center justify-center transition-colors"
              title="Переключить в мобильный вид">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>
        </svg>
      </button>
    </div>
  </div>
</aside>
