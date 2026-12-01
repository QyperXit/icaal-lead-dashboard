<?php

namespace App\Support;

use App\Models\User;

/**
 * The sections a user may open, built on the server from their portal and role.
 * Hiding a link is only for usability: every route is still guarded on the server.
 */
class Navigation
{
    /**
     * @return list<array{title: string, href: string, icon: string}>
     */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return $user->isManager()
            ? self::management($user->isAdmin())
            : self::installer($user->isAdmin());
    }

    /**
     * @return list<array{title: string, href: string, icon: string}>
     */
    private static function management(bool $admin): array
    {
        return [
            ['title' => 'Home', 'href' => route('manage.home', absolute: false), 'icon' => 'home'],
            ['title' => 'Leads', 'href' => route('manage.leads.index', absolute: false), 'icon' => 'leads'],
            ['title' => 'Installers', 'href' => route('manage.installers.index', absolute: false), 'icon' => 'installers'],
            ...$admin ? [['title' => 'Managers', 'href' => route('manage.users.index', absolute: false), 'icon' => 'users']] : [],
        ];
    }

    /**
     * @return list<array{title: string, href: string, icon: string}>
     */
    private static function installer(bool $admin): array
    {
        return [
            ['title' => 'Home', 'href' => route('installer.home', absolute: false), 'icon' => 'home'],
            ['title' => 'Leads', 'href' => route('installer.leads.index', absolute: false), 'icon' => 'leads'],
            ...$admin ? [['title' => 'Team', 'href' => route('installer.users.index', absolute: false), 'icon' => 'users']] : [],
        ];
    }
}
