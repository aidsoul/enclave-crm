@extends('tma.layout')

@section('content')
<div class="flex items-center justify-between mb-4">
  <div>
    <p class="text-fg-subtle text-xs">Заявки с сайта</p>
    <h1 class="font-display font-bold text-xl" x-text="(leadsTotal || leads.length) + ' ' + pluralize(leadsTotal || leads.length, 'заявка', 'заявки', 'заявок')"></h1>
  </div>
  <template x-if="customerIdFilter">
    <button @click="clearCustomerFilter()" class="flex items-center gap-1 px-2.5 py-1 bg-surface text-xs rounded-lg text-fg-muted hover:text-fg">
      <span>Клиент #<span x-text="customerIdFilter"></span></span>
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
    </button>
  </template>
</div>

<!-- Search -->
<div class="mb-3">
  <div class="relative">
    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-fg-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
    </svg>
    <input
      type="text"
      x-model="search"
      @input="onSearch()"
      placeholder="Поиск по телефону, имени, email..."
      class="w-full pl-10 pr-4 py-2.5 bg-surface rounded-xl text-sm focus:border-primary focus:outline-none"
    >
  </div>
</div>

<!-- Status Filters -->
<div class="flex gap-2 mb-3 overflow-x-auto pb-1 text-xs">
  <button @click="setStatusFilter('')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === '' ? 'bg-primary/20 text-primary border border-primary' : 'bg-surface text-fg-muted'">
    Все
  </button>
  <button @click="setStatusFilter('new')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === 'new' ? 'bg-primary/20 text-primary border border-primary' : 'bg-surface text-fg-muted'">
    Новые
  </button>
  <button @click="setStatusFilter('in_progress')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === 'in_progress' ? 'bg-warning/20 text-warning border border-warning' : 'bg-surface text-fg-muted'">
    В работе
  </button>
  <button @click="setStatusFilter('converted')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === 'converted' ? 'bg-success/20 text-success border border-success' : 'bg-surface text-fg-muted'">
    В заказе
  </button>
  <button @click="setStatusFilter('completed')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === 'completed' ? 'bg-success/20 text-success border border-success' : 'bg-surface text-fg-muted'">
    Завершённые
  </button>
  <button @click="setStatusFilter('rejected')" class="px-3 py-1.5 font-medium rounded-lg whitespace-nowrap transition-colors"
          :class="statusFilter === 'rejected' ? 'bg-error/20 text-error border border-error' : 'bg-surface text-fg-muted'">
    Отклонённые
  </button>
</div>

<!-- Filters & Sorting -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4 text-xs" x-init="leadTypes = @js($leadTypes ?? [])">
  <div class="relative" :class="{ 'z-30': siteDropdownOpen }" @click.away="siteDropdownOpen = false">
    <button
      type="button"
      @click="toggleDropdown('site')"
      class="w-full px-3 py-2 bg-surface rounded-xl text-left flex items-center justify-between text-fg focus:outline-none transition-colors"
      :class="siteDropdownOpen ? 'ring-1 ring-primary' : ''"
    >
      <span class="truncate" x-text="activeSiteName"></span>
      <svg class="w-4 h-4 text-fg-muted transition-transform shrink-0 ml-1.5" :class="siteDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
      </svg>
    </button>

    <div
      x-show="siteDropdownOpen"
      x-transition
      class="absolute left-0 z-30 w-full min-w-[190px] mt-1 bg-surface rounded-xl shadow-xl border border-border overflow-hidden"
      style="display: none;"
    >
      <div class="p-2 border-b border-border bg-surface2">
        <input
          type="text"
          x-model="siteSearch"
          @input="onSiteSearch()"
          placeholder="Поиск сайта..."
          class="w-full px-2.5 py-1.5 bg-surface rounded-lg text-xs text-fg focus:outline-none"
          @click.stop
        >
      </div>
      <div class="max-h-48 overflow-y-auto py-1">
        <button
          type="button"
          @click="selectSite('')"
          class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
          :class="!siteFilter ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
        >
          <span>Все сайты</span>
          <svg x-show="!siteFilter" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </button>

        <template x-for="site in sites" :key="site.id">
          <button
            type="button"
            @click="selectSite(site.id, site.display_name || site.name || site.domain)"
            class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
            :class="String(siteFilter) === String(site.id) ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
          >
            <span class="truncate" x-text="site.display_name || site.name || site.domain"></span>
            <svg x-show="String(siteFilter) === String(site.id)" class="w-3.5 h-3.5 text-primary shrink-0 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
          </button>
        </template>

        <div x-show="sitesLoading" class="px-3 py-2 text-xs text-fg-muted">Загрузка...</div>
        <div x-show="!sitesLoading && sites.length === 0" class="px-3 py-2 text-xs text-fg-muted">Ничего не найдено</div>
      </div>
    </div>
  </div>

  <div class="relative" :class="{ 'z-30': typeDropdownOpen }" @click.away="typeDropdownOpen = false">
    <button
      type="button"
      @click="toggleDropdown('type')"
      class="w-full px-3 py-2 bg-surface rounded-xl text-left flex items-center justify-between text-fg focus:outline-none transition-colors"
      :class="typeDropdownOpen ? 'ring-1 ring-primary' : ''"
    >
      <span class="truncate" x-text="activeTypeName"></span>
      <svg class="w-4 h-4 text-fg-muted transition-transform shrink-0 ml-1.5" :class="typeDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
      </svg>
    </button>

    <div
      x-show="typeDropdownOpen"
      x-transition
      class="absolute right-0 md:left-0 z-30 w-full min-w-[190px] mt-1 bg-surface rounded-xl shadow-xl border border-border py-1 overflow-hidden"
      style="display: none;"
    >
      <button
        type="button"
        @click="selectType('')"
        class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
        :class="!typeFilter ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
      >
        <span>Все типы</span>
        <svg x-show="!typeFilter" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
      </button>

      <template x-for="lt in leadTypes" :key="lt.value">
        <button
          type="button"
          @click="selectType(lt.value)"
          class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
          :class="typeFilter === lt.value ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
        >
          <span class="truncate" x-text="lt.label"></span>
          <svg x-show="typeFilter === lt.value" class="w-3.5 h-3.5 text-primary shrink-0 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </button>
      </template>
    </div>
  </div>

  <div class="relative" :class="{ 'z-30': managerDropdownOpen }" @click.away="managerDropdownOpen = false">
    <button
      type="button"
      @click="toggleDropdown('manager')"
      class="w-full px-3 py-2 bg-surface rounded-xl text-left flex items-center justify-between text-fg focus:outline-none transition-colors"
      :class="managerDropdownOpen ? 'ring-1 ring-primary' : ''"
    >
      <span class="truncate" x-text="activeManagerName"></span>
      <svg class="w-4 h-4 text-fg-muted transition-transform shrink-0 ml-1.5" :class="managerDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
      </svg>
    </button>

    <div
      x-show="managerDropdownOpen"
      x-transition
      class="absolute left-0 z-30 w-full min-w-[200px] mt-1 bg-surface rounded-xl shadow-xl border border-border overflow-hidden"
      style="display: none;"
    >
      <div class="p-2 border-b border-border bg-surface2">
        <input
          type="text"
          x-model="managerSearch"
          @input="onManagerSearch()"
          placeholder="Поиск менеджера..."
          class="w-full px-2.5 py-1.5 bg-surface rounded-lg text-xs text-fg focus:outline-none"
          @click.stop
        >
      </div>
      <div class="max-h-48 overflow-y-auto py-1">
        <button
          type="button"
          @click="selectManager('')"
          class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
          :class="!managerFilter ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
        >
          <span>Все менеджеры</span>
          <svg x-show="!managerFilter" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </button>

        <button
          type="button"
          @click="selectManager('none')"
          class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
          :class="managerFilter === 'none' ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
        >
          <span>Без менеджера</span>
          <svg x-show="managerFilter === 'none'" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </button>

        <template x-for="m in managers" :key="m.id">
          <button
            type="button"
            @click="selectManager(m.id, m.system_name || m.name)"
            class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
            :class="String(managerFilter) === String(m.id) ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
          >
            <span class="truncate" x-text="m.system_name || m.name"></span>
            <svg x-show="String(managerFilter) === String(m.id)" class="w-3.5 h-3.5 text-primary shrink-0 ml-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
          </button>
        </template>

        <div x-show="managersLoading" class="px-3 py-2 text-xs text-fg-muted">Загрузка...</div>
        <div x-show="!managersLoading && managers.length === 0" class="px-3 py-2 text-xs text-fg-muted">Ничего не найдено</div>
      </div>
    </div>
  </div>

  <div class="relative" :class="{ 'z-30': sortDropdownOpen }" @click.away="sortDropdownOpen = false">
    <button
      type="button"
      @click="toggleDropdown('sort')"
      class="w-full px-3 py-2 bg-surface rounded-xl text-left flex items-center justify-between text-fg focus:outline-none transition-colors"
      :class="sortDropdownOpen ? 'ring-1 ring-primary' : ''"
    >
      <span class="truncate" x-text="activeSortLabel"></span>
      <svg class="w-4 h-4 text-fg-muted transition-transform shrink-0 ml-1.5" :class="sortDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
      </svg>
    </button>

    <div
      x-show="sortDropdownOpen"
      x-transition
      class="absolute right-0 z-30 w-full min-w-[180px] mt-1 bg-surface rounded-xl shadow-xl border border-border py-1 overflow-hidden"
      style="display: none;"
    >
      <div class="px-3 py-1 text-[10px] uppercase font-semibold text-fg-subtle tracking-wider">Сортировка</div>
      <template x-for="opt in [
        { val: 'created_at:desc', label: 'Сначала новые' },
        { val: 'created_at:asc', label: 'Сначала старые' },
        { val: 'status:asc', label: 'По статусу' },
        { val: 'type:asc', label: 'По типу' }
      ]" :key="opt.val">
        <button
          type="button"
          @click="selectSort(opt.val)"
          class="w-full px-3 py-2 text-xs text-left hover:bg-surface2 flex items-center justify-between transition-colors"
          :class="sortValue === opt.val ? 'bg-surface2 text-primary font-medium' : 'text-fg'"
        >
          <span x-text="opt.label"></span>
          <svg x-show="sortValue === opt.val" class="w-3.5 h-3.5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </button>
      </template>
    </div>
  </div>
</div>

<template x-if="hasActiveFilters">
  <div class="flex justify-end mb-3 -mt-2">
    <button type="button" @click="resetFilters()" class="text-xs text-primary hover:underline font-medium">
      Сбросить фильтры
    </button>
  </div>
</template>

<!-- Leads List -->
<div id="leads-list" :class="isDesktopMode ? 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 mb-6' : 'space-y-3 mb-6 pb-20'">
  <template x-if="loading && leads.length === 0">
    <div class="py-12 flex flex-col items-center justify-center gap-3">
      <div class="w-8 h-8 rounded-full border-2 border-primary border-t-transparent animate-spin"></div>
      <p class="text-xs text-fg-muted">Загрузка заявок...</p>
    </div>
  </template>

  <template x-if="!loading && leads.length === 0">
    <div class="bg-surface rounded-xl p-8 text-center">
      <p class="text-fg-subtle text-sm">Заявки не найдены</p>
    </div>
  </template>

  <template x-for="lead in leads" :key="lead.id">
    <div class="bg-surface rounded-2xl p-4 space-y-2.5 transition-shadow hover:shadow-sm">
      <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-primary/10 text-primary border border-primary/20 whitespace-nowrap" x-text="lead.type_label"></span>
          <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold whitespace-nowrap"
                :class="{
                  'bg-primary/10 text-primary border border-primary/20': lead.status === 'new',
                  'bg-warning/10 text-warning border border-warning/20': lead.status === 'in_progress',
                  'bg-success/10 text-success border border-success/20': lead.status === 'converted' || lead.status === 'completed',
                  'bg-error/10 text-error border border-error/20': lead.status === 'rejected'
                }"
                x-text="lead.status_label">
          </span>
          <template x-if="lead.extra_data && lead.extra_data._antifraud && lead.extra_data._antifraud.is_suspicious">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-warning/15 text-warning border border-warning/30 whitespace-nowrap">
              Спам-риск
            </span>
          </template>
        </div>
        <span class="text-xs text-fg-subtle whitespace-nowrap shrink-0" x-text="formatDate(lead.created_at)"></span>
      </div>

      <div class="flex items-center justify-between gap-2 pt-0.5">
        <a :href="leadUrl(lead.id)" class="font-semibold text-sm text-fg hover:text-primary truncate transition-colors" x-text="lead.name || 'Без имени'"></a>
        <template x-if="lead.site">
          <span class="text-[11px] text-fg-subtle shrink-0 truncate max-w-[120px]" x-text="lead.site.name"></span>
        </template>
      </div>

      <div class="flex items-center justify-between gap-2 text-xs">
        <div class="min-w-0 truncate">
          <template x-if="lead.phone">
            <a :href="getTelLink(lead.phone)" class="inline-flex items-center gap-1.5 font-medium text-success hover:underline whitespace-nowrap">
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
              <span x-text="lead.formatted_phone || formatPhone(lead.phone)"></span>
            </a>
          </template>
          <template x-if="!lead.phone && lead.email">
            <span class="text-fg-muted truncate" x-text="lead.email"></span>
          </template>
        </div>
        <a :href="leadUrl(lead.id)" class="text-xs text-primary hover:underline shrink-0 flex items-center gap-0.5 font-medium">
          <span>Подробнее</span>
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </a>
      </div>

      <template x-if="lead.product_name || lead.message">
        <div class="text-xs text-fg-muted truncate bg-surface2/50 rounded-lg px-2.5 py-1.5">
          <template x-if="lead.product_name">
            <span>
              <span class="text-fg font-medium" x-text="lead.product_name"></span>
              <template x-if="lead.variant_title">
                <span class="text-fg-subtle" x-text="' (' + lead.variant_title + ')'"></span>
              </template>
              <template x-if="lead.quantity && lead.quantity > 1">
                <span class="text-fg-subtle" x-text="' × ' + lead.quantity"></span>
              </template>
            </span>
          </template>
          <template x-if="!lead.product_name && lead.message">
            <span x-text="lead.message"></span>
          </template>
        </div>
      </template>

      <div class="pt-2 border-t border-border flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 text-xs">
          <template x-if="lead.status === 'new'">
            <button @click="updateStatus(lead, 'in_progress')" :disabled="updatingId === lead.id" class="px-2.5 py-1 bg-surface2 hover:bg-surface2/80 rounded-lg text-fg disabled:opacity-50 transition-colors" x-text="updatingId === lead.id ? 'Сохранение...' : 'В работу'"></button>
          </template>
        </div>

        <div>
          <template x-if="lead.converted_order_id">
            <a :href="orderEditUrl(lead.converted_order_id)" class="inline-flex items-center gap-1 px-3 py-1.5 bg-success/15 text-success hover:bg-success/20 rounded-xl text-xs font-semibold">
              <span>Заказ #<span x-text="lead.converted_order_id"></span></span>
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
          </template>
          <template x-if="!lead.converted_order_id">
            <button @click="convertToOrder(lead)" :disabled="convertingId === lead.id" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-primary text-primary-fg hover:opacity-90 rounded-xl text-xs font-semibold disabled:opacity-50 transition-opacity">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
              <span x-text="convertingId === lead.id ? 'Создание...' : 'Создать заказ'"></span>
            </button>
          </template>
        </div>
      </div>
    </div>
  </template>

  <!-- Pagination -->
  <template x-if="hasMore && leads.length > 0">
    <div class="text-center pt-2">
      <button @click="loadMore()" :disabled="loading" class="w-full py-2.5 bg-surface rounded-xl text-xs font-medium text-fg hover:border-primary disabled:opacity-50 flex items-center justify-center gap-2">
        <template x-if="!loading">
          <span>Загрузить ещё</span>
        </template>
        <template x-if="loading">
          <span class="flex items-center gap-1.5">
            <span class="w-3.5 h-3.5 rounded-full border-2 border-primary border-t-transparent animate-spin inline-block"></span>
            <span>Загрузка...</span>
          </span>
        </template>
      </button>
    </div>
  </template>
</div>

<!-- Order Created Modal -->
@component('tma.partials.modal', ['show' => 'createdOrderModal', 'padding' => 'p-5', 'maxWidth' => 'max-w-sm'])
  <div class="text-center space-y-3">
    <div class="mx-auto w-12 h-12 rounded-full bg-success/15 text-success flex items-center justify-center">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
      </svg>
    </div>
    <h3 class="font-display font-bold text-base text-fg">Заказ успешно создан</h3>
    <p class="text-xs text-fg-muted">Создан заказ #<span class="font-bold text-fg" x-text="createdOrderId"></span>. Открыть его для редактирования и оформления доставки?</p>

    <div class="pt-2 flex items-center gap-2">
      <button type="button" @click="createdOrderModal = false" class="flex-1 py-2 px-3 bg-surface2 hover:bg-surface2/80 text-fg text-xs font-semibold rounded-xl border border-border transition-colors">
        Остаться
      </button>
      <a :href="orderEditUrl(createdOrderId)" class="flex-1 py-2 px-3 bg-primary hover:bg-primary-hover text-white text-xs font-semibold rounded-xl text-center transition-colors">
        Открыть заказ
      </a>
    </div>
  </div>
@endcomponent

@include('tma.partials.nav')
@endsection
