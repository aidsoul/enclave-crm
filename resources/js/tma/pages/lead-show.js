import { baseInit, withTmaBase } from '../shared.js';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import leadsRoutes from '@/routes/tma/leads';
import customersRoutes from '@/routes/tma/customers';
import ordersRoutes from '@/routes/tma/orders';

export function createPage(user = null, retentionDays = 0, botUsername = '') {
  return withTmaBase({
    user,
    retentionDays,
    botUsername,
    leadId: null,
    lead: null,
    loading: true,
    updatingStatus: null,
    converting: false,
    deleting: false,
    createdOrderModal: false,
    createdOrderId: null,

    leadsIndexUrl() {
      return leadsRoutes.index.url();
    },

    customerUrl(id) {
      return id ? customersRoutes.show.url(id) : '#';
    },

    orderEditUrl(id) {
      return id ? ordersRoutes.edit.url(id) : '#';
    },

    safePageUrl(url) {
      if (!url || typeof url !== 'string') return null;
      const trimmed = url.trim();
      return /^https?:\/\//i.test(trimmed) ? trimmed : null;
    },

    goBack() {
      if (this.createdOrderModal) {
        this.createdOrderModal = false;
        return;
      }
      if (window.history.length > 1) {
        window.history.back();
        return;
      }
      window.location.href = this.leadsIndexUrl();
    },

    async init() {
      const ok = await baseInit.call(this);
      if (!ok) return;

      const match = window.location.pathname.match(/\/tma\/leads\/(\d+)/);
      if (match) {
        this.leadId = parseInt(match[1], 10);
      }

      if (this.leadId) {
        await this.loadLead();
      } else {
        this.loading = false;
      }
    },

    async loadLead() {
      this.loading = true;
      try {
        this.lead = await this.api(LeadController.show(this.leadId));
      } catch (err) {
        console.error('[TMA] Failed to load lead:', err);
        window.notify?.(err.message || 'Ошибка загрузки заявки', 'error');
      } finally {
        this.loading = false;
      }
    },

    async updateStatus(newStatus) {
      if (!this.lead || this.updatingStatus) return;
      this.updatingStatus = newStatus;

      try {
        const data = await this.api(LeadController.update(this.lead.id), {
          body: { status: newStatus },
        });

        if (data.lead) {
          this.lead = { ...this.lead, ...data.lead };
        } else {
          this.lead.status = newStatus;
        }
      } catch (err) {
        console.error('[TMA] Lead status update failed:', err);
        window.notify?.(err.message || 'Ошибка обновления статуса', 'error');
      } finally {
        this.updatingStatus = null;
      }
    },

    async convertToOrder() {
      if (!this.lead || this.converting) return;
      this.converting = true;

      try {
        const data = await this.api(LeadController.convertToOrder(this.lead.id));
        this.lead.converted_order_id = data.order_id;
        this.lead.status = 'converted';
        this.lead.status_label = 'Конвертирован в заказ';
        this.lead.status_color = 'success';

        this.createdOrderId = data.order_id;
        this.createdOrderModal = true;
      } catch (err) {
        console.error('[TMA] Convert lead to order failed:', err);
        window.notify?.(err.message || 'Не удалось создать заказ', 'error');
      } finally {
        this.converting = false;
      }
    },

    async deleteLead() {
      if (!this.lead || this.deleting) return;

      await window.confirmDialog({
        title: 'Удалить заявку?',
        message: `Заявка #${this.lead.id} будет удалена без возможности восстановления.`,
        confirmText: 'Удалить',
        cancelText: 'Отмена',
        loadingText: 'Удаление...',
        variant: 'danger',
        onConfirm: async () => {
          this.deleting = true;
          try {
            await this.api(LeadController.destroy(this.lead.id));

            window.location.href = this.leadsIndexUrl();
          } catch (err) {
            console.error('[TMA] Delete lead failed:', err);
            window.notify?.(err.message || 'Ошибка удаления заявки', 'error');
            throw err;
          } finally {
            this.deleting = false;
          }
        },
      });
    },

    get utmEntries() {
      const extra = this.lead?.extra_data;
      if (!extra || typeof extra !== 'object') return [];
      const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];
      return keys
        .filter((k) => extra[k])
        .map((k) => ({ key: k, value: extra[k] }));
    },

    get customFieldEntries() {
      const fields = this.lead?.extra_data?.custom_fields;
      if (!fields || typeof fields !== 'object') return [];
      return Object.entries(fields)
        .filter(([, val]) => val !== null && val !== undefined && val !== '')
        .map(([key, value]) => ({
          key,
          value: typeof value === 'object' ? JSON.stringify(value) : String(value),
        }));
    },

    formatDate(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      return d.toLocaleDateString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      });
    },
  });
}
