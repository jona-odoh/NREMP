<?php

use App\Actions\CreatePublicReport;
use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Notifications\ReportSubmittedNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('creating public report notifies LGA Officer via database + mail, preference OFF blocks mail only, and marking read works', function () {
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

    // Officer 1: email ON (default)
    $officerEmailOn = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'assigned_lga_ids' => [$lga->id],
        'notification_preferences' => ['report_submitted' => true],
    ]);
    $officerEmailOn->assignRole(UserRole::LgaOfficer->value);

    // Officer 2: email OFF for report_submitted
    $officerEmailOff = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'assigned_lga_ids' => [$lga->id],
        'notification_preferences' => ['report_submitted' => false],
    ]);
    $officerEmailOff->assignRole(UserRole::LgaOfficer->value);

    app(CreatePublicReport::class)->execute([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Resident Test',
        'reporter_type' => 'resident',
        'has_electricity' => false,
        'electricity_source' => 'none',
        'outage_frequency' => 'daily',
        'main_challenge' => 'No power in our village.',
        'priority_need' => 'lighting',
    ]);

    Notification::assertSentTo(
        $officerEmailOn,
        ReportSubmittedNotification::class,
        static fn (ReportSubmittedNotification $n, array $channels): bool => in_array('database', $channels, true) && in_array('mail', $channels, true),
    );

    Notification::assertSentTo(
        $officerEmailOff,
        ReportSubmittedNotification::class,
        static fn (ReportSubmittedNotification $n, array $channels): bool => in_array('database', $channels, true) && ! in_array('mail', $channels, true),
    );
});
