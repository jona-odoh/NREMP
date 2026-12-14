<?php

use App\Livewire\Blog\BlogForm;
use App\Livewire\Blog\BlogManager;
use App\Livewire\SuperAdmin\DeletionRequestList;
use App\Livewire\SuperAdmin\ErrorLogList;
use App\Livewire\SuperAdmin\PaymentList;
use App\Livewire\SuperAdmin\PlanForm;
use App\Livewire\SuperAdmin\PlanList;
use App\Livewire\SuperAdmin\RoleBuilder;
use App\Livewire\SuperAdmin\SuperAdminDashboard;
use App\Livewire\SuperAdmin\SuperAdminTenantList;
use App\Livewire\SuperAdmin\TenantForm;
use App\Livewire\SuperAdmin\UserRoles;
use Illuminate\Support\Facades\Route;

Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'superadmin'])
    ->group(function (): void {
        Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
        Route::get('/tenants', SuperAdminTenantList::class)->name('tenants.index');
        Route::get('/tenants/create', TenantForm::class)->name('tenants.create');
        Route::get('/tenants/{tenant}/edit', TenantForm::class)->name('tenants.edit');
        Route::get('/roles', RoleBuilder::class)->name('roles.index');
        Route::get('/user-roles', UserRoles::class)->name('user-roles.index');
        Route::get('/plans', PlanList::class)->name('plans.index');
        Route::get('/plans/create', PlanForm::class)->name('plans.create');
        Route::get('/plans/{plan}/edit', PlanForm::class)->name('plans.edit');
        Route::get('/payments', PaymentList::class)->name('payments.index');
        Route::get('/deletion-requests', DeletionRequestList::class)->name('deletion-requests.index');
        Route::get('/blog', BlogManager::class)->name('blog.index');
        Route::get('/blog/create', BlogForm::class)->name('blog.create');
        Route::get('/blog/{post}/edit', BlogForm::class)->name('blog.edit');
        Route::get('/error-logs', ErrorLogList::class)->name('error-logs.index');
    });
