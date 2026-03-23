<?php

namespace App\Listeners;

use App\Events\CompanyMenuEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Auth;

class CompanyMenuListener
{
    public function __construct()
    {
        //
    }

    public function handle(CompanyMenuEvent $event): void
    {
        $module = 'Base';
        $menu = $event->menu;

        if (Auth::user()->isPlatformOwner()) {
            $menu->add([
                'title' => __('Platform Dashboard'),
                'icon' => 'layout-dashboard',
                'name' => 'platform-dashboard',
                'parent' => null,
                'order' => 100,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.dashboard',
                'module' => $module,
                'permission' => 'platform dashboard manage'
            ]);
            $menu->add([
                'title' => __('Tenants'),
                'icon' => 'building-skyscraper',
                'name' => 'platform-tenants',
                'parent' => null,
                'order' => 200,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.tenants.index',
                'module' => $module,
                'permission' => 'platform tenant manage'
            ]);
            $menu->add([
                'title' => __('Plans'),
                'icon' => 'receipt-2',
                'name' => 'platform-plans',
                'parent' => null,
                'order' => 300,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.plans.index',
                'module' => $module,
                'permission' => 'platform plan manage'
            ]);
            $menu->add([
                'title' => __('Top-Up Products'),
                'icon' => 'package',
                'name' => 'platform-top-up-products',
                'parent' => null,
                'order' => 350,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.top-up-products.index',
                'module' => $module,
                'permission' => 'platform top-up-product manage'
            ]);
            $menu->add([
                'title' => __('Billing'),
                'icon' => 'credit-card',
                'name' => 'platform-billing',
                'parent' => null,
                'order' => 400,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => '',
                'module' => $module,
                'permission' => 'platform billing manage'
            ]);
            $menu->add([
                'title' => __('Transactions'),
                'icon' => '',
                'name' => 'platform-billing-transactions',
                'parent' => 'platform-billing',
                'order' => 10,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.billing.transactions',
                'module' => $module,
                'permission' => 'platform billing manage'
            ]);
            $menu->add([
                'title' => __('Invoices'),
                'icon' => '',
                'name' => 'platform-billing-invoices',
                'parent' => 'platform-billing',
                'order' => 20,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.billing.invoices',
                'module' => $module,
                'permission' => 'platform billing manage'
            ]);
            $menu->add([
                'title' => __('Failed Payments'),
                'icon' => '',
                'name' => 'platform-billing-failed-payments',
                'parent' => 'platform-billing',
                'order' => 30,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.billing.failed-payments',
                'module' => $module,
                'permission' => 'platform billing manage'
            ]);
            $menu->add([
                'title' => __('Analytics'),
                'icon' => 'chart-bar',
                'name' => 'platform-analytics',
                'parent' => null,
                'order' => 500,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.analytics.index',
                'module' => $module,
                'permission' => 'platform analytics manage'
            ]);
            $menu->add([
                'title' => __('Platform Settings'),
                'icon' => 'settings',
                'name' => 'platform-settings',
                'parent' => null,
                'order' => 600,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'platform.settings.index',
                'module' => $module,
                'permission' => 'platform settings manage'
            ]);

            return;
        }

        $menu->add([
            'title' => __('Dashboard'),
            'icon' => 'home',
            'name' => 'dashboard',
            'parent' => null,
            'order' => 100,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.dashboard',
            'module' => $module,
            'permission' => 'dashboard manage'
        ]);
        $menu->add([
            'title' => __('User Management'),
            'icon' => 'users',
            'name' => 'user-management',
            'parent' => null,
            'order' => 200,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => '',
            'module' => $module,
            'permission' => 'user manage'
        ]);
        $menu->add([
            'title' => __('User'),
            'icon' => '',
            'name' => 'user',
            'parent' => 'user-management',
            'order' => 5,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.users',
            'module' => $module,
            'permission' => 'user manage'
        ]);
        $menu->add([
            'title' => __('Roles'),
            'icon' => '',
            'name' => 'role',
            'parent' => 'user-management',
            'order' => 10,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.roles',
            'module' => $module,
            'permission' => 'user manage'
        ]);
        if (Auth::user()->isSuperAdmin()) {
            $menu->add([
                'title' => __('Studios'),
                'icon' => 'building-community',
                'name' => 'studios',
                'parent' => null,
                'order' => 250,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'admin.studios.index',
                'module' => $module,
                'permission' => 'studio manage'
            ]);
            $menu->add([
                'title' => __('Add-on Manager'),
                'icon' => 'layout-2',
                'name' => 'add-on-manager',
                'parent' => null,
                'order' => 300,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'admin.addon.list',
                'module' => $module,
                'permission' => ''
            ]);
        }
         $menu->add([
            'title' => __('Conversation'),
            'icon' => 'brand-hipchat',
            'name' => 'conversation',
            'parent' => null,
            'order' => 400,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.new.chat',
            'module' => $module,
            'permission' => 'ticket manage'
        ]);
        $menu->add([
            'title' => __('Ticket History'),
            'icon' => 'history',
            'name' => 'ticket-history',
            'parent' => null,
            'order' => 425,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.ticket-history',
            'module' => $module,
            'permission' => 'ticket manage'
        ]);
        $menu->add([
            'title' => __('FAQ'),
            'icon' => 'question-mark',
            'name' => 'faq',
            'parent' => null,
            'order' => 500,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.faq',
            'module' => $module,
            'permission' => 'faq manage'
        ]);
        $menu->add([
            'title' => __('Knowledge Base'),
            'icon' => 'school',
            'name' => 'knowledge-base',
            'parent' => null,
            'order' => 1000,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.knowledge',
            'module' => $module,
            'permission' => 'knowledgebase manage'
        ]);
        $menu->add([
            'title' => __('Contact Diary'),
            'icon' => 'phone-call',
            'name' => 'contact-diary',
            'parent' => null,
            'order' => 1050,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.contact-diary.index',
            'module' => $module,
            'permission' => 'contact-diary manage'
        ]);
        $menu->add([
            'title' => __('Notice Board'),
            'icon' => 'speakerphone',
            'name' => 'notice-board',
            'parent' => null,
            'order' => 1075,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.notice-board.index',
            'module' => $module,
            'permission' => 'notice-board manage'
        ]);
        if (Auth::user()->isSuperAdmin()) {
            $menu->add([
                'title' => __('Billing'),
                'icon' => 'credit-card',
                'name' => 'billing',
                'parent' => null,
                'order' => 1080,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'admin.billing.index',
                'module' => $module,
                'permission' => 'billing manage'
            ]);
            $menu->add([
                'title' => __('Seat Requests'),
                'icon' => 'users-plus',
                'name' => 'seat-requests',
                'parent' => null,
                'order' => 1085,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'admin.seat-requests.index',
                'module' => $module,
                'permission' => 'seat-request manage'
            ]);
        }
        if (Auth::user()->isStudioAdmin()) {
            $menu->add([
                'title' => __('My Seat Requests'),
                'icon' => 'user-plus',
                'name' => 'my-seat-requests',
                'parent' => null,
                'order' => 1085,
                'ignore_if' => [],
                'depend_on' => [],
                'route' => 'admin.seat-requests.mine',
                'module' => $module,
                'permission' => 'seat-request create'
            ]);
        }
        $menu->add([
            'title' => __('Email Template'),
            'icon' => 'template',
            'name' => 'email-template',
            'parent' => null,
            'order' => 1100,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'email_template.index',
            'module' => $module,
            'permission' => 'email-template manage'
        ]);
        $menu->add([
            'title' => __('Notification Template'),
            'icon' => 'notification',
            'name' => 'notification-template',
            'parent' => null,
            'order' => 1200,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'notifications-templates.index',
            'module' => $module,
            'permission' => 'notification-template manage'
        ]);
        $menu->add([
            'title' => __('Custom Field'),
            'icon' => 'circle-plus',
            'name' => 'custom-field',
            'parent' => null,
            'order' => 1300,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.custom-field.index',
            'module' => $module,
            'permission' => 'custom field manage'
        ]);
        $menu->add([
            'title' => __('Setup'),
            'icon' => 'affiliate',
            'name' => 'setup',
            'parent' => null,
            'order' => 1400,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.category',
            'module' => $module,
            'permission' => ['category manage', 'priority manage']
        ]);
        $menu->add([
            'title' => __('System Settings'),
            'icon' => 'settings',
            'name' => 'system-settings',
            'parent' => null,
            'order' => 1500,
            'ignore_if' => [],
            'depend_on' => [],
            'route' => 'admin.settings.index',
            'module' => $module,
            'permission' => 'settings manage'
        ]);
        // $menu->add([
        //     'title' => __('System Settings'),
        //     'icon' => '',
        //     'name' => 'system-settings',
        //     'parent' => 'Settings',
        //     'order' => 5,
        //     'ignore_if' => [],
        //     'depend_on' => [],
        //     'route' => 'admin.settings.index',
        //     'module' => $module,
        //     'permission' => 'settings manage'
        // ]);
    }
}
