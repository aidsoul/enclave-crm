@extends('tma.layout')

@section('content')
<div class="flex items-center justify-between gap-2 mb-4">
  <div class="flex items-center gap-2.5 min-w-0 flex-1">
    <a :href="leadsIndexUrl()" @click.prevent="goBack()" class="w-8 h-8 flex items-center justify-center rounded-xl bg-surface2 text-fg-muted hover:text-fg active:scale-95 transition-all shrink-0">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
      </svg>
    </a>
    <div class="min-w-0 flex-1">
      <p class="text-fg-subtle text-xs">Детали заявки</p>
      <h1 class="font-display font-bold text-lg truncate" x-text="'Заявка #' + (lead?.id || leadId)"></h1>
    </div>
  </div>
  <template x-if="lead">
    <button @click="deleteLead()" :disabled="deleting" type="button" class="px-3 py-1.5 text-xs font-semibold rounded-xl bg-error/10 text-error hover:bg-error/20 disabled:opacity-50 transition-colors shrink-0" x-text="deleting ? 'Удаление...' : 'Удалить'"></button>
  </template>
</div>

<template x-if="loading">
  <div class="space-y-3">
    <div class="bg-surface rounded-2xl p-4 h-28 animate-pulse"></div>
    <div class="bg-surface rounded-2xl p-4 h-24 animate-pulse"></div>
  </div>
</template>

<template x-if="!loading && !lead">
  <div class="bg-surface rounded-2xl p-6 text-center space-y-3">
    <p class="text-sm font-medium text-fg">Заявка не найдена или была удалена</p>
    <a :href="leadsIndexUrl()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-primary-fg rounded-xl text-xs font-semibold hover:opacity-90 transition-opacity">
      К списку заявок
    </a>
  </div>
</template>

<template x-if="!loading && lead">
  <div class="space-y-3 pb-24">
    <div class="bg-surface rounded-2xl p-4 space-y-3">
      <div class="flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-primary/10 text-primary border border-primary/20" x-text="lead.type_label"></span>
          <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold"
                :class="{
                  'bg-primary/10 text-primary border border-primary/20': lead.status === 'new',
                  'bg-warning/10 text-warning border border-warning/20': lead.status === 'in_progress',
                  'bg-success/10 text-success border border-success/20': lead.status === 'converted' || lead.status === 'completed',
                  'bg-error/10 text-error border border-error/20': lead.status === 'rejected'
                }"
                x-text="lead.status_label">
          </span>
          <template x-if="lead.extra_data?._antifraud?.is_suspicious">
            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-warning/15 text-warning border border-warning/30">Спам-риск</span>
          </template>
        </div>
        <span class="text-xs text-fg-subtle" x-text="formatDate(lead.created_at)"></span>
      </div>

      <div class="flex items-center justify-between gap-2 text-xs text-fg-subtle">
        <span x-text="lead.site ? lead.site.name : '—'"></span>
        <template x-if="lead.external_id">
          <span class="font-mono" x-text="'ID: ' + lead.external_id"></span>
        </template>
      </div>
    </div>

    <div class="bg-surface rounded-2xl p-4 space-y-2.5">
      <div class="flex items-center justify-between gap-2">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-fg-subtle">Клиент</p>
        <template x-if="lead.customer_id">
          <a :href="customerUrl(lead.customer_id)" class="text-xs text-primary hover:underline flex items-center gap-0.5 font-medium">
            <span>Профиль клиента</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
          </a>
        </template>
      </div>

      <div class="font-semibold text-base text-fg" x-text="lead.name || 'Без имени'"></div>

      <div class="space-y-1.5 text-sm">
        <template x-if="lead.phone">
          <div class="flex items-center justify-between gap-2">
            <a :href="getTelLink(lead.phone)" class="inline-flex items-center gap-1.5 font-medium text-success hover:underline">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
              <span x-text="lead.formatted_phone || formatPhone(lead.phone)"></span>
            </a>
            <button type="button" @click="copyText(lead.phone, 'Телефон скопирован')" class="text-xs text-fg-subtle hover:text-primary">Копировать</button>
          </div>
        </template>

        <template x-if="lead.email">
          <div class="flex items-center justify-between gap-2 text-xs">
            <span class="text-fg-muted break-all" x-text="lead.email"></span>
            <button type="button" @click="copyText(lead.email, 'Email скопирован')" class="text-xs text-fg-subtle hover:text-primary shrink-0">Копировать</button>
          </div>
        </template>
      </div>
    </div>

    <template x-if="lead.product_name || lead.product_sku || lead.variant_title || lead.page_url">
      <div class="bg-surface rounded-2xl p-4 space-y-2 text-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-fg-subtle">Товар и страница</p>
        <template x-if="lead.product_name">
          <div class="text-sm font-medium text-fg">
            <span x-text="lead.product_name"></span>
            <template x-if="lead.quantity && lead.quantity > 1">
              <span class="text-fg-subtle ml-1" x-text="'× ' + lead.quantity + ' шт.'"></span>
            </template>
          </div>
        </template>
        <template x-if="lead.variant_title">
          <div class="text-fg-muted">Вариант: <span class="text-fg font-medium" x-text="lead.variant_title"></span></div>
        </template>
        <template x-if="lead.product_sku">
          <div class="text-fg-muted">Артикул: <span class="font-mono text-fg" x-text="lead.product_sku"></span></div>
        </template>
        <template x-if="lead.page_url">
          <div class="pt-1">
            <template x-if="safePageUrl(lead.page_url)">
              <a :href="safePageUrl(lead.page_url)" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline break-all" x-text="lead.page_title || lead.page_url"></a>
            </template>
            <template x-if="!safePageUrl(lead.page_url)">
              <span class="text-fg-muted break-all" x-text="lead.page_title || lead.page_url"></span>
            </template>
          </div>
        </template>
      </div>
    </template>

    <template x-if="lead.message">
      <div class="bg-surface rounded-2xl p-4 space-y-1.5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-fg-subtle">Сообщение клиента</p>
        <p class="text-sm text-fg whitespace-pre-wrap break-words leading-relaxed" x-text="lead.message"></p>
      </div>
    </template>

    <template x-if="utmEntries.length > 0 || customFieldEntries.length > 0 || lead.extra_data?._antifraud?.client_ip">
      <div class="bg-surface rounded-2xl p-4 space-y-2.5 text-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-fg-subtle">Дополнительные данные</p>
        <template x-if="customFieldEntries.length > 0">
          <div class="space-y-1">
            <template x-for="item in customFieldEntries" :key="item.key">
              <div class="flex justify-between gap-2">
                <span class="text-fg-subtle" x-text="item.key"></span>
                <span class="text-fg font-medium text-right break-all" x-text="item.value"></span>
              </div>
            </template>
          </div>
        </template>
        <template x-if="utmEntries.length > 0">
          <div class="flex flex-wrap gap-1.5 pt-1">
            <template x-for="utm in utmEntries" :key="utm.key">
              <span class="px-2 py-0.5 rounded bg-surface2 text-fg-muted font-mono text-[11px]" x-text="utm.key + ': ' + utm.value"></span>
            </template>
          </div>
        </template>
        <template x-if="lead.extra_data?._antifraud?.client_ip">
          <div class="text-[11px] text-fg-subtle font-mono pt-1" x-text="'IP: ' + lead.extra_data._antifraud.client_ip"></div>
        </template>
      </div>
    </template>

    <div class="bg-surface rounded-2xl p-4 space-y-2.5">
      <div class="flex flex-wrap items-center gap-2">
        <template x-if="lead.status === 'new'">
          <button @click="updateStatus('in_progress')" :disabled="updatingStatus !== null" class="px-3.5 py-2 bg-surface2 hover:bg-surface2/80 rounded-xl text-xs font-semibold text-fg disabled:opacity-50 transition-colors" x-text="updatingStatus === 'in_progress' ? 'Сохранение...' : 'В работу'"></button>
        </template>
        <template x-if="(user?.role === 'owner' && lead.status !== 'completed') || lead.status === 'in_progress'">
          <button @click="updateStatus('completed')" :disabled="updatingStatus !== null" class="px-3.5 py-2 bg-success/15 hover:bg-success/25 rounded-xl text-xs font-semibold text-success disabled:opacity-50 transition-colors" x-text="updatingStatus === 'completed' ? 'Завершение...' : 'Завершить'"></button>
        </template>
        <template x-if="lead.status !== 'rejected' && lead.status !== 'converted' && lead.status !== 'completed'">
          <button @click="updateStatus('rejected')" :disabled="updatingStatus !== null" class="px-3.5 py-2 bg-error/10 hover:bg-error/20 rounded-xl text-xs font-semibold text-error disabled:opacity-50 transition-colors" x-text="updatingStatus === 'rejected' ? 'Отклонение...' : 'Отклонить'"></button>
        </template>
        <template x-if="lead.status === 'rejected'">
          <button @click="updateStatus('new')" :disabled="updatingStatus !== null" class="px-3.5 py-2 bg-surface2 hover:bg-surface2/80 rounded-xl text-xs font-semibold text-fg disabled:opacity-50 transition-colors" x-text="updatingStatus === 'new' ? 'Восстановление...' : 'Вернуть в новые'"></button>
        </template>
      </div>

      <template x-if="lead.converted_order_id">
        <a :href="orderEditUrl(lead.converted_order_id)" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 bg-success/15 text-success hover:bg-success/20 rounded-xl text-sm font-semibold transition-colors">
          <span>Открыть заказ #<span x-text="lead.converted_order_id"></span></span>
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </a>
      </template>
      <template x-if="!lead.converted_order_id">
        <button @click="convertToOrder()" :disabled="converting" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 bg-primary text-primary-fg hover:opacity-90 rounded-xl text-sm font-semibold disabled:opacity-50 transition-opacity">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
          <span x-text="converting ? 'Создание заказа...' : 'Создать заказ'"></span>
        </button>
      </template>
    </div>
  </div>
</template>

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
