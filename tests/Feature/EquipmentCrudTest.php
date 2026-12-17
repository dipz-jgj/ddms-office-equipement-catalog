<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Services\RefreshTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EquipmentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_list_update_and_delete_equipment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category();
        $token = $this->accessToken($admin);

        $created = $this->withToken($token)->postJson('/api/equipments', [
            'code' => ' EQ-101 ',
            'name' => '  Desk Chair  ',
            'category_id' => $category->id,
            'status' => true,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.code', 'EQ-101')
            ->assertJsonPath('data.name', 'Desk Chair')
            ->assertJsonPath('data.category.id', $category->id);

        $equipmentId = $created->json('data.id');

        $this->withToken($token)->getJson('/api/equipments')
            ->assertOk()
            ->assertJsonPath('data.0.category.name', $category->name);

        $this->withToken($token)->putJson('/api/equipments/'.$equipmentId, [
            'code' => 'EQ-101',
            'name' => 'Desk Chair Updated',
            'category_id' => $category->id,
            'status' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Desk Chair Updated')
            ->assertJsonPath('data.status', false);

        $this->withToken($token)->deleteJson('/api/equipments/'.$equipmentId)->assertNoContent();
        $this->assertDatabaseMissing('equipments', ['id' => $equipmentId]);
    }

    public function test_viewer_receives_forbidden_for_create_update_and_delete_and_data_is_unchanged(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = $this->category();
        $equipment = Equipment::query()->create([
            'code' => 'EQ-VIEW',
            'name' => 'Read Only Item',
            'category_id' => $category->id,
            'status' => true,
        ]);
        $token = $this->accessToken($viewer);
        $payload = [
            'code' => 'EQ-NEW',
            'name' => 'New Item',
            'category_id' => $category->id,
            'status' => true,
        ];

        $this->withToken($token)->postJson('/api/equipments', $payload)->assertForbidden();
        $this->withToken($token)->putJson('/api/equipments/'.$equipment->id, $payload)->assertForbidden();
        $this->withToken($token)->deleteJson('/api/equipments/'.$equipment->id)->assertForbidden();
        $this->withToken($token)->getJson('/api/equipments')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'EQ-VIEW');

        $this->assertDatabaseCount('equipments', 1);
        $this->assertDatabaseHas('equipments', [
            'id' => $equipment->id,
            'code' => 'EQ-VIEW',
            'name' => 'Read Only Item',
            'status' => true,
        ]);
    }

    public function test_duplicate_code_is_rejected_on_create_and_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category();
        $first = $this->equipment($category, 'EQ-DUP-1');
        $second = $this->equipment($category, 'EQ-DUP-2');
        $token = $this->accessToken($admin);
        $duplicatePayload = [
            'code' => $first->code,
            'name' => 'Duplicate',
            'category_id' => $category->id,
            'status' => true,
        ];

        $this->withToken($token)->postJson('/api/equipments', $duplicatePayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->withToken($token)->putJson('/api/equipments/'.$second->id, $duplicatePayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertDatabaseCount('equipments', 2);
    }

    public function test_update_succeeds_when_the_code_is_unchanged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category();
        $equipment = $this->equipment($category, 'EQ-SAME');

        $this->withToken($this->accessToken($admin))
            ->putJson('/api/equipments/'.$equipment->id, [
                'code' => ' EQ-SAME ',
                'name' => 'Renamed Item',
                'category_id' => $category->id,
                'status' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.code', 'EQ-SAME')
            ->assertJsonPath('data.name', 'Renamed Item');

        $this->assertDatabaseHas('equipments', ['id' => $equipment->id, 'code' => 'EQ-SAME']);
    }

    public function test_status_is_optional_and_uses_nullable_boolean_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category();
        $token = $this->accessToken($admin);
        $payload = [
            'code' => 'EQ-NO-STATUS',
            'name' => 'Equipment Without Status',
            'category_id' => $category->id,
        ];

        $created = $this->withToken($token)->postJson('/api/equipments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', null);

        $equipmentId = $created->json('data.id');

        $this->withToken($token)->putJson('/api/equipments/'.$equipmentId, $payload)
            ->assertOk()
            ->assertJsonPath('data.status', null);

        $this->withToken($token)->putJson('/api/equipments/'.$equipmentId, [
            ...$payload,
            'status' => false,
        ])->assertOk()->assertJsonPath('data.status', false);

        $this->withToken($token)->get('/equipments/create')
            ->assertOk()
            ->assertSee('Status (optional)')
            ->assertSee('value="1"', false)
            ->assertSee('value="0"', false)
            ->assertSee('Not specified');
    }

    public function test_status_migration_converts_existing_values_and_rolls_them_back(): void
    {
        $category = $this->category();
        DB::table('equipments')->insert([
            [
                'code' => 'EQ-OLD-ACTIVE',
                'name' => 'Legacy Active Equipment',
                'category_id' => $category->id,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'EQ-OLD-INACTIVE',
                'name' => 'Legacy Inactive Equipment',
                'category_id' => $category->id,
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $migration = require database_path('migrations/2026_12_17_000004_change_equipment_status_to_nullable_boolean.php');

        $migration->up();

        $this->assertSame(1, (int) DB::table('equipments')->where('code', 'EQ-OLD-ACTIVE')->value('status'));
        $this->assertSame(0, (int) DB::table('equipments')->where('code', 'EQ-OLD-INACTIVE')->value('status'));

        $migration->down();

        $this->assertSame('active', DB::table('equipments')->where('code', 'EQ-OLD-ACTIVE')->value('status'));
        $this->assertSame('inactive', DB::table('equipments')->where('code', 'EQ-OLD-INACTIVE')->value('status'));
    }

    public function test_code_comparison_is_case_sensitive_and_validation_rejects_invalid_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category();
        $token = $this->accessToken($admin);

        foreach (['eq-case', 'EQ-CASE'] as $code) {
            $this->withToken($token)->postJson('/api/equipments', [
                'code' => $code,
                'name' => 'Case Sensitive Item',
                'category_id' => $category->id,
                'status' => true,
            ])->assertCreated();
        }

        $this->withToken($token)->postJson('/api/equipments', [
            'code' => 'EQ-BAD',
            'name' => 'Invalid Item',
            'category_id' => $category->id,
            'status' => 'borrowed',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_unauthenticated_equipment_api_request_returns_json_401(): void
    {
        $this->get('/api/equipments')
            ->assertUnauthorized()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_blade_list_page_is_authenticated_and_starts_in_loading_state_without_server_rendered_rows(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $category = $this->category();
        $this->equipment($category, 'EQ-ONLY-IN-API');
        $token = $this->accessToken($viewer);

        $this->get('/equipments')->assertRedirect('/login');

        $this->withCookie(config('jwt.cookies.access_name'), $token)
            ->get('/equipments')
            ->assertOk()
            ->assertSee('Loading equipment')
            ->assertDontSee('EQ-ONLY-IN-API')
            ->assertSee('id="toast-region"', false)
            ->assertSee('id="delete-dialog"', false)
            ->assertSee('id="delete-confirm"', false)
            ->assertSee('data-page="equipment-list"', false);
    }

    public function test_root_redirects_to_the_authenticated_catalog_page(): void
    {
        $this->get('/')->assertRedirect('/equipments');
    }

    private function category(): Category
    {
        return Category::query()->create(['name' => 'Test Furniture', 'slug' => 'test-furniture']);
    }

    private function equipment(Category $category, string $code): Equipment
    {
        return Equipment::query()->create([
            'code' => $code,
            'name' => 'Test Equipment',
            'category_id' => $category->id,
            'status' => true,
        ]);
    }

    private function accessToken(User $user): string
    {
        return app(RefreshTokenService::class)->startSession($user)['access_token'];
    }
}
