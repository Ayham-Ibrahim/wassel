<?php

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('forbids app users with 403', function () {
    $token = User::factory()->customer()->create()->createToken('customer-app', ['customer'])->plainTextToken;

    $this->withToken($token)->getJson('/api/admin/categories')->assertForbidden();
});

it('creates a main category with an icon and records it in the audit log', function () {
    Storage::fake('public');
    $admin = actingAsAdmin();

    $response = $this->postJson('/api/admin/categories', [
        'name' => 'صيانة منزلية',
        'icon' => UploadedFile::fake()->image('icon.png'),
        'sort_order' => 3,
    ])->assertCreated()->assertJsonPath('data.is_active', true);

    $category = Category::findOrFail($response->json('data.id'));

    Storage::disk('public')->assertExists($category->icon_path);
    expect(AdminAuditLog::sole())
        ->admin_id->toBe($admin->id)
        ->action->toBe('category.created')
        ->auditable_id->toBe($category->id);
});

it('rejects a third level of nesting with 422', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->postJson('/api/admin/categories', ['name' => 'مستوى ثالث', 'parent_id' => $sub->id])
        ->assertJsonValidationErrors('parent_id');
});

it('requires a unique name within the same parent only', function () {
    actingAsAdmin();
    $first = Category::factory()->create();
    $second = Category::factory()->create();
    Category::factory()->sub($first)->create(['name' => 'كهرباء']);

    $this->postJson('/api/admin/categories', ['name' => 'كهرباء', 'parent_id' => $first->id])->assertJsonValidationErrors('name');
    $this->postJson('/api/admin/categories', ['name' => 'كهرباء', 'parent_id' => $second->id])->assertCreated();
});

it('logs only the changed attributes on update', function () {
    actingAsAdmin();
    $category = Category::factory()->create(['name' => 'قديم', 'sort_order' => 1]);

    $this->patchJson("/api/admin/categories/{$category->id}", ['name' => 'جديد', 'sort_order' => 1])->assertOk();

    expect(AdminAuditLog::sole())
        ->action->toBe('category.updated')
        ->old_values->toBe(['name' => 'قديم'])
        ->new_values->toBe(['name' => 'جديد']);
});

it('refuses to turn a main category that has subcategories into a subcategory', function () {
    actingAsAdmin();
    $main = Category::factory()->create();
    Category::factory()->sub($main)->create();
    $otherMain = Category::factory()->create();

    $this->patchJson("/api/admin/categories/{$main->id}", ['parent_id' => $otherMain->id])->assertJsonValidationErrors('parent_id');
});

it('refuses to move a subcategory that already has requests', function () {
    actingAsAdmin();
    $serviceType = ServiceType::factory()->create();
    ServiceRequest::factory()->for($serviceType)->create();
    $otherMain = Category::factory()->create();

    $this->patchJson("/api/admin/categories/{$serviceType->category_id}", ['parent_id' => $otherMain->id])
        ->assertJsonValidationErrors('parent_id');
});

it('returns 409 when deleting a category that other records depend on', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->deleteJson("/api/admin/categories/{$sub->parent_id}")
        ->assertConflict()
        ->assertJsonPath('errors.code', 'category_in_use');

    expect(Category::count())->toBe(2);
});

it('soft deletes an unused category and records it in the audit log', function () {
    actingAsAdmin();
    $category = Category::factory()->create();

    $this->deleteJson("/api/admin/categories/{$category->id}")->assertOk();

    $this->assertSoftDeleted($category);
    expect(AdminAuditLog::sole()->action)->toBe('category.deleted');
});

it('filters the listing to subcategories', function () {
    actingAsAdmin();
    $sub = Category::factory()->sub()->create();

    $this->getJson('/api/admin/categories?level=sub')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$sub->id])
        ->assertJsonPath('meta.total', 1);
});
