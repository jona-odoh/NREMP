<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Livewire\Blog\BlogForm;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('blog CMS enforces Super Admin, State Admin, and LGA Officer permissions, slug collisions, publish visibility, and image alt validation', function () {
    Storage::fake('public');

    $blogService = app(BlogService::class);
    $blogService->seedDefaultCategories();
    $category = BlogCategory::query()->where('slug', 'news')->firstOrFail();

    $superAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'super@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    Role::query()->firstOrCreate([
        'name' => UserRole::SuperAdmin->value,
        'guard_name' => 'web',
        'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
    ]);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $kogiTenant = Tenant::query()->create([
        'name' => 'Kogi State REA',
        'slug' => 'kogi',
        'tenant_type' => TenantType::State,
        'status' => TenantStatus::Active,
        'plan' => 'state',
        'contact_email' => 'kogi@remp.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $stateAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'name' => 'Kogi Admin',
        'email' => 'kogiadmin@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $lgaOfficer = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'name' => 'Okene LGA Officer',
        'email' => 'lga@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);

    // LGA Officer gets 403 on /blog/create
    $this->actingAs($lgaOfficer)
        ->get('/blog/create')
        ->assertForbidden();

    $longBody = str_repeat('Verified solar electrification planning insights for Nigerian communities. ', 8);

    // Super Admin creates draft post via Livewire
    $this->actingAs($superAdmin);
    Livewire::test(BlogForm::class)
        ->set('title', 'National Solar Update')
        ->set('excerpt', 'Key update on national rural electrification progress.')
        ->set('category_id', $category->id)
        ->set('content', $longBody)
        ->set('is_global', true)
        ->call('saveDraft')
        ->assertHasNoErrors();

    $draft = BlogPost::withoutGlobalScope(TenantScope::class)->where('slug', 'national-solar-update')->firstOrFail();
    expect($draft->status)->toBe(BlogPost::STATUS_DRAFT);
    expect($draft->tenant_id)->toBeNull();

    // Draft is NOT visible publicly
    $this->get('/blog/national-solar-update')->assertNotFound();

    // Publish makes it visible
    $blogService->publishPost($draft, $superAdmin);
    $this->get('/blog/national-solar-update')->assertOk()->assertSee('National Solar Update');

    // State Admin creates own tenant post with colliding title -> gets -2 slug and forced tenant_id (cannot create global)
    $this->actingAs($stateAdmin);
    Livewire::test(BlogForm::class)
        ->set('title', 'National Solar Update')
        ->set('excerpt', 'Kogi State local solar update.')
        ->set('category_id', $category->id)
        ->set('content', $longBody)
        ->set('is_global', true) // attempted escalation must be ignored
        ->call('publish')
        ->assertHasNoErrors();

    $statePost = BlogPost::withoutGlobalScope(TenantScope::class)->where('slug', 'national-solar-update-2')->firstOrFail();
    expect($statePost->tenant_id)->toBe($kogiTenant->id);
    expect($statePost->status)->toBe(BlogPost::STATUS_PUBLISHED);

    // Image upload requires alt text
    Livewire::test(BlogForm::class)
        ->set('title', 'Image Alt Validation Check')
        ->set('excerpt', 'Testing required image alt text.')
        ->set('category_id', $category->id)
        ->set('content', $longBody)
        ->set('featured_image', UploadedFile::fake()->image('solar.jpg'))
        ->set('featured_image_alt', '')
        ->call('saveDraft')
        ->assertHasErrors(['featured_image_alt']);
});
