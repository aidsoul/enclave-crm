# Отчёт о проблемах проекта CRM

Дата проверки: 2026-12-01

## 1. Безопасность, валидация и инфраструктура

1. **Неограниченные массивы в FormRequest (риск DoS / избыточной нагрузки на память и БД)**
   В ряде запросов правило `array` не ограничено по максимальному количеству элементов (`max:...`):
   - `app/Http/Requests/UpdateCustomerRequest.php:53` — `'tags' => 'nullable|array'`
   - `app/Http/Requests/OrderBaseRequest.php:27, 50, 55` — `order_items`, `discounts`, `extra_data`
   - `app/Http/Requests/StoreIncomingOrderRequest.php:130, 131, 169, 174` — `order_items`, `order_content`, `discounts`, `extra_data`
   - `app/Http/Requests/StoreCatalogProductRequest.php:51, 55` — `variants`, `variants.*.attributes`
   - `app/Http/Requests/StoreIncomingLeadRequest.php:109` — `extra_data`

2. **Необработанный формат даты в `DashboardController::courierShiftSummary` (500 вместо 422)**
   - `app/Http/Controllers/DashboardController.php:106-117` передаёт query-параметр `date` напрямую в `AnalyticsService::getCourierMetrics()`, который вызывает `Carbon::parse($date)` в `app/Services/AnalyticsService.php:28-31` без `try/catch`.
   - При передаче невалидной строки в `?date=...` сервер вернёт ошибку 500 вместо 422 (в отличие от `DashboardController::financialHistory`, где формат даты валидируется).

3. **Несогласованная проверка токена в `CatalogSyncController::destroyProduct`**
   - `app/Http/Controllers/CatalogSyncController.php:67-77` читает токен только из заголовка `X-API-Token`, тогда как другие методы синхронизации и вебхуков принимают также `Authorization: Bearer`.

4. **Конфигурация production-окружения (`docker-compose.prod.yml`)**
   - `docker-compose.prod.yml:38-63`: для `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` отсутствует обязательная проверка `:?` (в отличие от `DB_PASSWORD` и `REDIS_PASSWORD`).
   - `SESSION_SECURE_COOKIE` не зафиксирован в `environment` сервиса `app` и полностью зависит от `.env`.

---

## 2. Нарушения правил Wayfinder и маршрутизации (`.agents/rules/wayfinder-routing.md`)

1. **Захардкоженный API endpoint в JS**
   - `resources/js/tma/shared/courier-sync.js:204` — fallback `{ url: `/api/orders/${item.orderId}/${endpoint}`, method: 'patch' }` вместо Wayfinder action.

2. **Захардкоженный TMA URL в JS**
   - `resources/js/tma/shared/formatters.js:338` — `${window.location.origin}/tma/orders/${orderId}` вместо Wayfinder route helper.

3. **Захардкоженные `/tma/...` ссылки в Blade-шаблонах (вместо `route(...)` / Wayfinder)**
   - `resources/views/tma/partials/nav.blade.php:6-22, 29-33`
   - `resources/views/tma/partials/sidebar.blade.php:6-35`
   - `resources/views/tma/customers/index.blade.php:71` (`:href="'/tma/customers/' + c.id"`)
   - `resources/views/tma/customers/show.blade.php:6` (`href="/tma/customers"`)
   - `resources/views/tma/owner/audit.blade.php:68` (`:href="'/tma/audit/' + log.id"`)
   - `resources/views/tma/owner/audit-show.blade.php:58, 69, 102` (`/tma/orders/...`, `/tma/leads`, `/tma/customers/...`)
   - `resources/views/tma/manager/order-show.blade.php:16, 164, 208, 1359, 1377, 1393`
   - `resources/views/tma/orders/chat.blade.php:22` (`:href="'/tma/orders/' + orderId"`)
   - `resources/views/errors/300.blade.php:30, 33` (`href="/tma/orders"`, `href="/tma/customers"`)

---

## 3. Нарушения правил состояний загрузки и модальных окон (`.agents/rules/form-action-loading.md`)

1. **Базовый компонент модалки позволяет закрытие во время запроса**
   - `resources/views/tma/partials/modal.blade.php:19, 44`: `closeModal` и `@click.self` безусловно выставляют `{{ $show }} = false`. Любое модальное окно на базе этого компонента можно закрыть кликом по фону или клавишей Escape во время выполнения асинхронного запроса.

2. **Кнопки «Отмена» / «Закрыть» не блокируются (`:disabled`) во время выполнения запроса**
   - `resources/views/tma/order-list.blade.php:480, 538` (`showBulkManagerModal`, `showBulkCourierModal` — нет `:disabled="bulkLoading"`)
   - `resources/views/tma/manager/orders.blade.php:299, 357` (`showBulkManagerModal`, `showBulkCourierModal` — нет `:disabled="bulkLoading"`)
   - `resources/views/tma/owner/settings.blade.php:622, 663` (`showPinModal` — нет `:disabled="pinSaving"`; `showWipeModal` — нет `:disabled="wipeLoading"`)
   - `resources/views/tma/owner/personnel.blade.php:322, 435, 444, 556, 563` (`showEditModal`, `showCreateModal`, `showInvitationsModal` — не блокируются кнопки отмены и закрытия)
   - `resources/views/tma/customers/show.blade.php:315` (кнопка закрытия `showEditModal` — нет `:disabled="saving"`)
   - `resources/views/tma/courier/index.blade.php:655, 716, 825, 897` (кнопки отмены/закрытия в модалках передачи смены — нет `:disabled="handoverSubmitting"`)

---

## 4. Мелкие дефекты UI/UX и кода

1. **Рассинхронизация пагинации при создании сайта (`resources/js/tma/pages/sites.js:157-165`)**
   - После создания сайта вызывается `loadSites(1)` (список отсортирован по `name`). Если созданный сайт по алфавиту не попал на 1-ю страницу, `this.sites.unshift(...)` добавляет его на 1-ю страницу поверх лимита (11 карточек вместо 10) и приводит к дублированию при переходе на страницу, где он находится.

2. **Избыточная обёртка Alpine в модалке приёма смены (`resources/views/tma/courier/index.blade.php:819, 873, 880, 884, 902`)**
   - Внутри блока используется локальный `x-data="{ discrepancy() { return handoverDiscrepancy; } }"`, при этом кнопка на строке 902 обращается напрямую к `handoverDiscrepancy`. Стоит использовать единый способ обращения.

3. **Fallback-ветки без экранирования в `audit-show.js`**
   - `resources/js/tma/pages/audit-show.js:46, 158`: в конечных fallback-ветках `renderJsonTree` и `formatJsonTree` используется `String(value)` без HTML-экранирования (в отличие от строковой ветки).

---

## 5. Статический анализ (PHPStan)

- В `phpstan.neon:7` настроен минимальный уровень проверки (`level: 1`).
- При запуске `phpstan analyse --level=5` выявляется **526 ошибок** типизации и PHPDoc (обращение к свойствам/методам Eloquent-моделей без типизированных аннотаций, избыточные `?->` перед `??` и др.).

---

## 6. Проверенные области без замечаний

- `phpstan analyse` (level 1): **0 ошибок**.
- `pint --test`: **314 файлов** — стиль соответствует.
- `docker exec crm_node npm run build`: сборка Vite успешна.
- `composer audit` и `npm audit --omit=dev`: известных уязвимостей не найдено.
- Unit-тесты (`tests/Unit`): **27 passed** (60 assertions).
- Безопасные Feature-тесты (без `RestoreBackupCommandTest`, `EmergencyWipeTwoStepTest`, `DataRetentionOptimizationTest`, `DataRetentionSettingTest`): **388 passed** (2085 assertions).
- Анти-индексирование (`public/robots.txt`, `X-Robots-Tag`, `<meta name="robots">`, `fastcgi_hide_header X-Robots-Tag`): настроено корректно.
