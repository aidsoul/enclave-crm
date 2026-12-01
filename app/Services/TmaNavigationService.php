<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class TmaNavigationService
{
    private const ICONS = [
        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/>',
        'orders' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/>',
        'customers' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>',
        'leads' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/>',
        'financial' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>',
        'analytics' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/>',
        'personnel' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>',
        'sites' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/>',
        'audit' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/>',
        'settings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
        'profile' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>',
    ];

    public function resolveRole(?User $user): ?string
    {
        return $user?->role?->value;
    }

    /**
     * @return array<int, array{key: string, href: string, label: string, icon: string, active: bool}>
     */
    public function getBottomNavItems(?User $user, string $normalizedPath): array
    {
        $role = $this->resolveRole($user);
        if ($role === null) {
            return [];
        }

        return $this->buildItems($this->bottomSchema($role), $role, $normalizedPath, isSidebar: false);
    }

    /**
     * @return array<int, array{key: string, href: string, label: string, icon: string, active: bool}>
     */
    public function getSidebarItems(?User $user, string $normalizedPath): array
    {
        $role = $this->resolveRole($user);
        if ($role === null) {
            return [];
        }

        return $this->buildItems($this->sidebarSchema($role), $role, $normalizedPath, isSidebar: true);
    }

    /**
     * @return array<int, array{key: string, route: string, params?: array<string, mixed>, label: string, icon: string}>
     */
    private function bottomSchema(string $role): array
    {
        return match ($role) {
            UserRole::MANAGER->value => [
                ['key' => 'manager', 'route' => 'tma.manager', 'label' => 'Профиль', 'icon' => 'profile'],
                ['key' => 'orders', 'route' => 'tma.orders.index', 'label' => 'Заказы', 'icon' => 'orders'],
                ['key' => 'leads', 'route' => 'tma.leads.index', 'label' => 'Заявки', 'icon' => 'leads'],
                ['key' => 'customers', 'route' => 'tma.customers.index', 'label' => 'Клиенты', 'icon' => 'customers'],
                ['key' => 'settings', 'route' => 'tma.settings', 'label' => 'Настройки', 'icon' => 'settings'],
            ],
            UserRole::COURIER->value => [
                ['key' => 'orders', 'route' => 'tma.orders.index', 'label' => 'Заказы', 'icon' => 'orders'],
                ['key' => 'courier', 'route' => 'tma.role', 'params' => ['role' => 'courier'], 'label' => 'Текущий', 'icon' => 'customers'],
                ['key' => 'settings', 'route' => 'tma.settings', 'label' => 'Настройки', 'icon' => 'settings'],
            ],
            default => [
                ['key' => 'dashboard', 'route' => 'tma.role', 'label' => 'Дашборд', 'icon' => 'dashboard'],
                ['key' => 'orders', 'route' => 'tma.orders.index', 'label' => 'Заказы', 'icon' => 'orders'],
                ['key' => 'customers', 'route' => 'tma.customers.index', 'label' => 'Клиенты', 'icon' => 'customers'],
                ['key' => 'personnel', 'route' => 'tma.personnel', 'label' => 'Персонал', 'icon' => 'personnel'],
                ['key' => 'settings', 'route' => 'tma.settings', 'label' => 'Настройки', 'icon' => 'settings'],
            ],
        };
    }

    /**
     * @return array<int, array{key: string, route: string, params?: array<string, mixed>, label: string, icon: string}>
     */
    private function sidebarSchema(string $role): array
    {
        if ($role !== UserRole::OWNER->value) {
            return $this->bottomSchema($role);
        }

        return [
            ['key' => 'dashboard', 'route' => 'tma.role', 'label' => 'Дашборд', 'icon' => 'dashboard'],
            ['key' => 'orders', 'route' => 'tma.orders.index', 'label' => 'Заказы', 'icon' => 'orders'],
            ['key' => 'customers', 'route' => 'tma.customers.index', 'label' => 'Клиенты', 'icon' => 'customers'],
            ['key' => 'leads', 'route' => 'tma.leads.index', 'label' => 'Заявки', 'icon' => 'leads'],
            ['key' => 'financial', 'route' => 'tma.financial', 'label' => 'Финансы', 'icon' => 'financial'],
            ['key' => 'analytics', 'route' => 'tma.analytics', 'label' => 'Аналитика', 'icon' => 'analytics'],
            ['key' => 'personnel', 'route' => 'tma.personnel', 'label' => 'Персонал', 'icon' => 'personnel'],
            ['key' => 'sites', 'route' => 'tma.sites', 'label' => 'Сайты и API', 'icon' => 'sites'],
            ['key' => 'audit', 'route' => 'tma.audit', 'label' => 'Журнал аудита', 'icon' => 'audit'],
            ['key' => 'settings', 'route' => 'tma.settings', 'label' => 'Настройки', 'icon' => 'settings'],
        ];
    }

    /**
     * @param  array<int, array{key: string, route: string, params?: array<string, mixed>, label: string, icon: string}>  $schema
     * @return array<int, array{key: string, href: string, label: string, icon: string, active: bool}>
     */
    private function buildItems(array $schema, string $role, string $normalizedPath, bool $isSidebar): array
    {
        $tmaRoot = route('tma.role', [], false);
        $isDefaultEntry = in_array($normalizedPath, ['/', $tmaRoot, "{$tmaRoot}/{$role}"], true);
        $defaultKey = match ($role) {
            UserRole::MANAGER->value => 'manager',
            UserRole::COURIER->value => 'courier',
            default => 'dashboard',
        };

        $items = [];
        foreach ($schema as $entry) {
            $href = route($entry['route'], $entry['params'] ?? [], false);
            $key = $entry['key'];

            if ($isDefaultEntry) {
                $active = $key === $defaultKey;
            } elseif ($key === 'dashboard') {
                $dashboardPaths = $isSidebar
                    ? ['/', $tmaRoot, route('tma.role', ['role' => 'owner'], false)]
                    : [
                        '/',
                        $tmaRoot,
                        route('tma.role', ['role' => 'owner'], false),
                        route('tma.financial', [], false),
                        route('tma.analytics', [], false),
                    ];
                $active = in_array($normalizedPath, $dashboardPaths, true);
            } elseif (! $isSidebar && $key === 'customers' && $role === UserRole::OWNER->value) {
                $leadsHref = route('tma.leads.index', [], false);
                $active = $normalizedPath === $href
                    || str_starts_with($normalizedPath, $href.'/')
                    || $normalizedPath === $leadsHref
                    || str_starts_with($normalizedPath, $leadsHref.'/');
            } else {
                $active = $normalizedPath === $href || str_starts_with($normalizedPath, $href.'/');
            }

            $items[] = [
                'key' => $key,
                'href' => $href,
                'label' => $entry['label'],
                'icon' => self::ICONS[$entry['icon']] ?? '',
                'active' => $active,
            ];
        }

        return $items;
    }
}
