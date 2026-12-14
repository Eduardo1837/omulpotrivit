import { apiFetch } from '../lib/api';

export function notificationsBell(authUserId = null) {
    return {
        openBell: false,
        loading: false,
        hasLoaded: false,
        notifications: [],
        unreadCount: 0,
        echoBound: false,

        init() {
            this.fetchNotifications();
            window.addEventListener('notifications-updated', () => this.fetchNotifications());

            if (authUserId && window.Echo && !this.echoBound) {
                this.echoBound = true;
                window.Echo.private(`App.Models.User.${authUserId}`)
                    .listen('.notification.created', (payload) => {
                        if (payload?.notification) {
                            const exists = this.notifications.some(n => n.id === payload.notification.id);
                            if (!exists) {
                                this.notifications.unshift(payload.notification);
                                if (!payload.notification.isRead) {
                                    this.unreadCount += 1;
                                }
                            }
                        } else {
                            this.fetchNotifications();
                        }
                    });
            }
        },

        async toggleBell() {
            this.openBell = !this.openBell;
            if (!this.openBell) return;

            await this.fetchNotifications();
            if (this.unreadCount > 0) {
                await this.markAllRead();
            }
        },

        async fetchNotifications() {
            if (!this.hasLoaded) {
                this.loading = true;
            }
            try {
                const { ok, data } = await apiFetch('/api/notifications', {
                    headers: { 'Cache-Control': 'no-cache' },
                    cache: 'no-store',
                });
                if (!ok) return;
                this.notifications = data.notifications || [];
                this.unreadCount = Number(data.unread_count || 0);
                this.hasLoaded = true;
            } catch (e) {
                // ignore transient network errors in header poll
            } finally {
                this.loading = false;
            }
        },

        async markAllRead() {
            const { ok } = await apiFetch('/api/notifications/read-all', { method: 'PATCH' });
            if (ok) {
                await this.fetchNotifications();
            }
        },

        async deleteAllNotifications() {
            const { ok } = await apiFetch('/api/notifications', { method: 'DELETE' });
            if (ok) {
                this.notifications = [];
                this.unreadCount = 0;
            }
        },

        formatDate(value) {
            if (!value) return '';
            return new Date(value).toLocaleString('ro-RO', { dateStyle: 'short', timeStyle: 'short' });
        },
    };
}
