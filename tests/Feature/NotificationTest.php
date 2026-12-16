<?php

use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Notifications\FieldVisitAssignedNotification;
use App\Services\NotificationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('submitting field visit notifies LGA Officer via database + mail, preference OFF blocks mail only', function () {
    Notification::fake();
    $this->seed(RoleSeeder::class);

    $state = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'name' => 'Okene']);
    $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id]);
    $community = Community::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id, 'name' => 'Obehira',
    ]);

    setPermissionsTeamId($tenant->id);

    $collector = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $collector->assignRole(UserRole::FieldCollector->value);

    // Officer 1: email ON (default)
    $officerEmailOn = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'assigned_lga_ids' => [$lga->id],
        'notification_preferences' => ['field_visit_assigned' => true],
    ]);
    $officerEmailOn->assignRole(UserRole::LgaOfficer->value);

    // Officer 2: email OFF for field_visit_assigned
    $officerEmailOff = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'assigned_lga_ids' => [$lga->id],
        'notification_preferences' => ['field_visit_assigned' => false],
    ]);
    $officerEmailOff->assignRole(UserRole::LgaOfficer->value);

    $visit = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'collector_id' => $collector->id,
        'visit_status' => VisitStatus::Submitted,
    ]);

    app(NotificationService::class)->notifyFieldVisitSubmitted($visit);

    Notification::assertSentTo(
        $officerEmailOn,
        FieldVisitAssignedNotification::class,
        static fn (FieldVisitAssignedNotification $n, array $channels): bool => in_array('database', $channels, true) && in_array('mail', $channels, true),
    );

    Notification::assertSentTo(
        $officerEmailOff,
        FieldVisitAssignedNotification::class,
        static fn (FieldVisitAssignedNotification $n, array $channels): bool => in_array('database', $channels, true) && ! in_array('mail', $channels, true),
    );
});
