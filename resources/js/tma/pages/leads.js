import { baseInit, withTmaBase } from '../shared.js';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import SiteController from '@/actions/App/Http/Controllers/SiteController';
import PersonnelController from '@/actions/App/Http/Controllers/PersonnelController';
import leadsRoutes from '@/routes/tma/leads';
import ordersRoutes from '@/routes/tma/orders';

export function createPage(user = null, retentionDays = 0, botUsername = '') {
  return withTmaBase({
    user,
    retentionDays,
    botUsername,
    leads: [],
    leadsPage: 1,
    leadsLastPage: 1,
    leadsTotal: 0,
    loading: true,
    search: '',
    searchTimeout: null,
    statusFilter: '',
    siteFilter: '',
    typeFilter: '',
    managerFilter: '',
    sortValue: 'created_at:desc',
    siteDropdownOpen: false,
    typeDropdownOpen: false,
    managerDropdownOpen: false,
    sortDropdownOpen: false,
    siteSearch: '',
    managerSearch: '',
    siteSearchTimeout: null,
    managerSearchTimeout: null,
    sitesLoading: false,
    managersLoading: false,
    selectedSiteLabel: '',
    selectedManagerLabel: '',
    _siteReqSeq: 0,
    _managerReqSeq: 0,
    _leadsReqSeq: 0,
    leadTypes: [],
    customerIdFilter: null,
    sites: [],
    managers: [],
    convertingId: null,
    updatingId: null,
    createdOrderModal: false,
    createdOrderId: null,

    get hasActiveFilters() {
      return Boolean(
        this.statusFilter ||
        this.siteFilter ||
        this.typeFilter ||
        this.managerFilter ||
        this.customerIdFilter ||
        (this.search && this.search.trim())
      );
    },

    get activeSiteName() {
      if (!this.siteFilter) return 'Все сайты';
      if (this.selectedSiteLabel) return this.selectedSiteLabel;
      const found = this.sites.find((s) => String(s.id) === String(this.siteFilter));
      return found ? (found.display_name || found.name || found.domain) : 'Сайт #' + this.siteFilter;
    },

    get activeTypeName() {
      if (!this.typeFilter) return 'Все типы';
      const found = this.leadTypes.find((t) => t.value === this.typeFilter);
      return found ? found.label : 'Все типы';
    },

    get activeManagerName() {
      if (!this.managerFilter) return 'Все менеджеры';
      if (this.managerFilter === 'none') return 'Без менеджера';
      if (this.selectedManagerLabel) return this.selectedManagerLabel;
      const found = this.managers.find((m) => String(m.id) === String(this.managerFilter));
      return found ? (found.system_name || found.name) : 'Менеджер #' + this.managerFilter;
    },

    get activeSortLabel() {
      const map = {
        'created_at:desc': 'Сначала новые',
        'created_at:asc': 'Сначала старые',
        'status:asc': 'По статусу',
        'type:asc': 'По типу',
      };
      return map[this.sortValue] || 'Сначала новые';
    },

    leadUrl(id) {
      return id ? leadsRoutes.show.url(id) : '#';
    },

    orderEditUrl(id) {
      return id ? ordersRoutes.edit.url(id) : '#';
    },

    get hasMore() {
      return this.leadsPage < this.leadsLastPage;
    },

    async init() {
      const ok = await baseInit.call(this);
      if (!ok) return;

      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.has('customer_id')) {
        this.customerIdFilter = urlParams.get('customer_id');
      }
      if (urlParams.has('status')) {
        this.statusFilter = urlParams.get('status');
      }
      if (urlParams.has('site_id')) {
        this.siteFilter = urlParams.get('site_id');
      }
      if (urlParams.has('type')) {
        this.typeFilter = urlParams.get('type');
      }
      if (urlParams.has('manager_id')) {
        this.managerFilter = urlParams.get('manager_id');
      }

      await Promise.all([
        this.loadFilterOptions(),
        this.loadLeads(1),
      ]);
    },

    async loadFilterOptions() {
      await Promise.all([
        this.fetchSites(''),
        this.fetchManagers(''),
      ]);
    },

    async fetchSites(search = '') {
      const seq = ++this._siteReqSeq;
      this.sitesLoading = true;
      try {
        const query = { per_page: search ? 20 : 15 };
        if (search) query.search = search;
        const data = await this.api(SiteController.index({ query }));
        if (seq !== this._siteReqSeq) return;
        this.sites = data.sites || data.data || [];
      } catch (err) {
        console.error('[TMA] Failed to load sites:', err);
      } finally {
        if (seq === this._siteReqSeq) {
          this.sitesLoading = false;
        }
      }
    },

    async fetchManagers(search = '') {
      const seq = ++this._managerReqSeq;
      this.managersLoading = true;
      try {
        const query = { limit: search ? 20 : 15 };
        if (search) query.search = search;
        const data = await this.api(PersonnelController.managers({ query }));
        if (seq !== this._managerReqSeq) return;
        this.managers = data.managers || data.personnel || data.data || [];
      } catch (err) {
        console.error('[TMA] Failed to load managers:', err);
      } finally {
        if (seq === this._managerReqSeq) {
          this.managersLoading = false;
        }
      }
    },

    onSiteSearch() {
      clearTimeout(this.siteSearchTimeout);
      this.siteSearchTimeout = setTimeout(() => {
        this.fetchSites((this.siteSearch || '').trim());
      }, 250);
    },

    onManagerSearch() {
      clearTimeout(this.managerSearchTimeout);
      this.managerSearchTimeout = setTimeout(() => {
        this.fetchManagers((this.managerSearch || '').trim());
      }, 250);
    },

    async loadLeads(page = 1) {
      const seq = ++this._leadsReqSeq;
      this.loading = true;
      try {
        const [sortBy, sortOrder] = (this.sortValue || 'created_at:desc').split(':');
        const query = {
          page,
          per_page: this.isDesktopMode ? 24 : 12,
          sort_by: sortBy || 'created_at',
          sort_order: sortOrder || 'desc',
        };

        if (this.search && this.search.trim()) {
          query.search = this.search.trim();
        }

        if (this.statusFilter) {
          query.status = this.statusFilter;
        }

        if (this.siteFilter) {
          query.site_id = this.siteFilter;
        }

        if (this.typeFilter) {
          query.type = this.typeFilter;
        }

        if (this.managerFilter) {
          query.manager_id = this.managerFilter;
        }

        if (this.customerIdFilter) {
          query.customer_id = this.customerIdFilter;
        }

        const data = await this.api(LeadController.index({ query }));
        if (seq !== this._leadsReqSeq) return;
        const items = data.data || [];

        if (page === 1) {
          this.leads = items;
        } else {
          this.leads = [...this.leads, ...items];
        }

        this.leadsPage = data.current_page || 1;
        this.leadsLastPage = data.last_page || 1;
        this.leadsTotal = data.total || 0;
      } catch (err) {
        if (seq !== this._leadsReqSeq) return;
        console.error('[TMA] Failed to load leads:', err);
        window.notify?.(err.message || 'Ошибка загрузки заявок', 'error');
      } finally {
        if (seq === this._leadsReqSeq) {
          this.loading = false;
        }
      }
    },

    async loadMore() {
      if (this.loading || !this.hasMore) return;
      await this.loadLeads(this.leadsPage + 1);
    },

    onSearch() {
      if (this.searchTimeout) {
        clearTimeout(this.searchTimeout);
      }
      this.searchTimeout = setTimeout(() => {
        this.loadLeads(1);
      }, 350);
    },

    setStatusFilter(status) {
      this.statusFilter = status;
      this.loadLeads(1);
    },

    closeAllDropdowns(except = null) {
      if (except !== 'site') this.siteDropdownOpen = false;
      if (except !== 'type') this.typeDropdownOpen = false;
      if (except !== 'manager') this.managerDropdownOpen = false;
      if (except !== 'sort') this.sortDropdownOpen = false;
    },

    toggleDropdown(name) {
      const prop = `${name}DropdownOpen`;
      const next = !this[prop];
      this.closeAllDropdowns(next ? name : null);
      this[prop] = next;
    },

    selectSite(id, label = '') {
      this.siteFilter = id ? String(id) : '';
      this.selectedSiteLabel = label;
      this.siteDropdownOpen = false;
      this.loadLeads(1);
    },

    selectType(val) {
      this.typeFilter = val || '';
      this.typeDropdownOpen = false;
      this.loadLeads(1);
    },

    selectManager(val, label = '') {
      this.managerFilter = val ? String(val) : '';
      this.selectedManagerLabel = label;
      this.managerDropdownOpen = false;
      this.loadLeads(1);
    },

    selectSort(val) {
      this.sortValue = val || 'created_at:desc';
      this.sortDropdownOpen = false;
      this.loadLeads(1);
    },

    resetFilters() {
      this.search = '';
      this.statusFilter = '';
      this.siteFilter = '';
      this.typeFilter = '';
      this.managerFilter = '';
      this.selectedSiteLabel = '';
      this.selectedManagerLabel = '';
      this.siteSearch = '';
      this.managerSearch = '';
      this.customerIdFilter = null;
      this.closeAllDropdowns();
      const url = new URL(window.location);
      url.searchParams.delete('customer_id');
      window.history.replaceState({}, '', url);
      this.loadFilterOptions();
      this.loadLeads(1);
    },

    clearCustomerFilter() {
      this.customerIdFilter = null;
      const url = new URL(window.location);
      url.searchParams.delete('customer_id');
      window.history.replaceState({}, '', url);
      this.loadLeads(1);
    },

    async updateStatus(lead, newStatus) {
      if (this.updatingId) return;
      this.updatingId = lead.id;

      try {
        const data = await this.api(LeadController.update(lead.id), {
          body: { status: newStatus },
        });

        lead.status = newStatus;
        if (data.lead) {
          lead.status_label = data.lead.status_label;
          lead.status_color = data.lead.status_color;
        }
      } catch (err) {
        console.error('[TMA] Status update failed:', err);
        window.notify?.(err.message || 'Ошибка обновления статуса', 'error');
      } finally {
        this.updatingId = null;
      }
    },

    async convertToOrder(lead) {
      if (this.convertingId) return;
      this.convertingId = lead.id;

      try {
        const data = await this.api(LeadController.convertToOrder(lead.id));
        lead.converted_order_id = data.order_id;
        lead.status = 'converted';
        lead.status_label = 'Конвертирован в заказ';

        this.createdOrderId = data.order_id;
        this.createdOrderModal = true;
      } catch (err) {
        console.error('[TMA] Convert to order failed:', err);
        window.notify?.(err.message || 'Не удалось создать заказ', 'error');
      } finally {
        this.convertingId = null;
      }
    },

    formatDate(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      return d.toLocaleDateString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
      });
    },

    pluralize(n, one, two, five) {
      const num = Math.abs(n) % 100;
      const num10 = num % 10;
      if (num > 10 && num < 20) return five;
      if (num10 > 1 && num10 < 5) return two;
      if (num10 === 1) return one;
      return five;
    },
  });
}
