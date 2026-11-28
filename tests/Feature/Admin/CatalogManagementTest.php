<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\PricingConfiguration;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created_with_generated_slug(): void
    {
        $this->actingAs($this->makeUser(Role::ADMIN))
            ->post(route('admin.categories.store'), [
                'name' => 'Kaos Custom',
                'description' => 'Kaos sablon dan bordir.',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->firstOrFail();
        $this->assertSame('kaos-custom', $category->slug);
        $this->assertTrue($category->is_active);
    }

    public function test_category_with_products_is_not_deleted(): void
    {
        $category = Category::query()->create(['name' => 'Kaos', 'slug' => 'kaos', 'is_active' => true]);
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Polos',
            'slug' => 'kaos-polos',
            'price_model' => 'quotation',
            'status' => Product::STATUS_DRAFT,
        ]);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_product_can_be_created_with_specifications_and_archived(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $category = Category::query()->create(['name' => 'Kaos', 'slug' => 'kaos', 'is_active' => true]);

        $this->actingAs($user)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Kaos Sablon DTF',
                'description' => 'Kaos sablon full colour.',
                'price_model' => 'calculator',
                'status' => Product::STATUS_DRAFT,
                'allows_direct_purchase' => '1',
                'specifications' => [
                    ['label' => 'Bahan', 'value' => 'Cotton Combed 30s'],
                    ['label' => 'Ukuran', 'value' => 'S-XXL'],
                    ['label' => '', 'value' => 'diabaikan'],
                ],
            ])
            ->assertRedirect();

        $product = Product::query()->firstOrFail();
        $this->assertSame('kaos-sablon-dtf', $product->slug);
        $this->assertTrue($product->allows_direct_purchase);
        $this->assertSame([
            'Bahan' => 'Cotton Combed 30s',
            'Ukuran' => 'S-XXL',
        ], $product->specifications);

        $this->actingAs($user)
            ->patch(route('admin.products.archive', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(Product::STATUS_ARCHIVED, $product->fresh()->status);
    }

    public function test_option_group_and_value_can_be_managed(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $this->actingAs($user)
            ->post(route('admin.products.options.store', $product), [
                'name' => 'Bahan',
                'is_required' => '1',
            ])
            ->assertRedirect(route('admin.products.options.index', $product));

        $group = OptionGroup::query()->firstOrFail();
        $this->assertTrue($group->is_required);

        $this->actingAs($user)
            ->post(route('admin.products.options.values.store', [$product, $group]), [
                'label' => 'Katun Combed 30s',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.options.index', $product));

        $value = $group->values()->firstOrFail();
        $this->assertTrue($value->is_active);

        $this->actingAs($user)
            ->patch(route('admin.products.options.values.toggle', [$product, $group, $value]))
            ->assertRedirect(route('admin.products.options.index', $product));

        $this->assertFalse($value->fresh()->is_active);

        $this->actingAs($user)
            ->delete(route('admin.products.options.destroy', [$product, $group]))
            ->assertRedirect(route('admin.products.options.index', $product));

        $this->assertDatabaseMissing('option_groups', ['id' => $group->id]);
    }

    public function test_pricing_version_is_stored_with_calculator_config(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $this->actingAs($user)
            ->post(route('admin.pricing.store', $product), [
                'price_model' => 'calculator',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => 75000,
                'minimum_quantity' => 12,
                'maximum_quantity' => 500,
                'extra_fee' => 5000,
                'minimum_total' => 100000,
                'tiers' => [
                    ['min' => 12, 'max' => 49, 'discount_per_unit' => 0],
                    ['min' => 50, 'max' => 99, 'discount_per_unit' => 2500],
                ],
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $pricing = PricingConfiguration::query()->firstOrFail();

        $this->assertSame(1, $pricing->version);
        $this->assertSame(75000, $pricing->base_price);
        $this->assertSame(12, $pricing->config['minimum_quantity']);
        $this->assertSame(5000, $pricing->config['extra_fee']);
        $this->assertCount(2, $pricing->config['quantity_tiers']);
        $this->assertSame(2500, $pricing->config['quantity_tiers'][1]['discount_per_unit']);

        $this->actingAs($user)
            ->post(route('admin.pricing.store', $product), [
                'price_model' => 'calculator',
                'status' => 'active',
                'effective_date' => '2026-12-01',
                'base_price' => 80000,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(2, PricingConfiguration::query()->max('version'));
    }

    public function test_pricing_status_can_be_toggled(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        $this->actingAs($user)
            ->patch(route('admin.pricing.toggle', $pricing), ['revision' => 0])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(PricingConfiguration::STATUS_INACTIVE, $pricing->fresh()->status);
        $this->assertSame(1, $pricing->fresh()->revision);
    }

    public function test_pricing_toggle_is_rejected_when_another_admin_saved_first(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        // Admin lain menyimpan perubahan lebih dulu; revisi naik ke 1.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), [
                'price_model' => 'fixed',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => 60000,
                'revision' => 0,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(1, $pricing->fresh()->revision);

        // Daftar yang masih memegang revisi 0 tidak boleh menimpa status baru.
        $this->actingAs($user)
            ->patch(route('admin.pricing.toggle', $pricing), ['revision' => 0])
            ->assertRedirect(route('admin.pricing.index'))
            ->assertSessionHas('error');

        $unchanged = $pricing->fresh();
        $this->assertSame(PricingConfiguration::STATUS_ACTIVE, $unchanged->status);
        $this->assertSame(1, $unchanged->revision);
        $this->assertSame(60000, $unchanged->base_price);
    }

    public function test_pricing_toggle_requires_the_revision_token(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        $this->actingAs($user)
            ->patch(route('admin.pricing.toggle', $pricing))
            ->assertSessionHasErrors('revision');

        $this->assertSame(PricingConfiguration::STATUS_ACTIVE, $pricing->fresh()->status);
        $this->assertSame(0, $pricing->fresh()->revision);
    }

    public function test_concurrent_pricing_edit_must_be_reloaded_before_saving(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        Carbon::setTestNow(now()->subMinutes(5));
        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);
        Carbon::setTestNow();

        $payload = [
            'price_model' => 'fixed',
            'status' => 'active',
            'effective_date' => '2026-11-01',
        ];

        // Admin lain menyimpan lebih dulu dengan penanda revisi yang masih berlaku.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), $payload + [
                'base_price' => 60000,
                'revision' => $pricing->fresh()->revision,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(60000, $pricing->fresh()->base_price);
        $this->assertSame(1, $pricing->fresh()->revision);

        // Form yang dibuka sebelum perubahan masih mengirim penanda basi.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), $payload + [
                'base_price' => 90000,
                'revision' => 0,
            ])
            ->assertRedirect(route('admin.pricing.edit', $pricing))
            ->assertSessionHas('error');

        $this->assertSame(60000, $pricing->fresh()->base_price);
        $this->assertSame(1, $pricing->fresh()->revision);

        // Setelah form dimuat ulang, perubahan admin pertama tidak tertimpa.
        $this->actingAs($user)
            ->get(route('admin.pricing.edit', $pricing))
            ->assertOk()
            ->assertSee('name="revision"', false);

        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), $payload + [
                'base_price' => 90000,
                'revision' => $pricing->fresh()->revision,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(90000, $pricing->fresh()->base_price);
        $this->assertSame(2, $pricing->fresh()->revision);
    }

    public function test_pricing_conflict_is_detected_when_both_admins_save_in_the_same_second(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        // Kedua admin membuka form pada detik yang sama.
        $openedAt = $pricing->fresh()->updated_at;
        $this->travelTo($openedAt);

        $payload = [
            'price_model' => 'fixed',
            'status' => 'active',
            'effective_date' => '2026-11-01',
        ];

        // Admin pertama menyimpan pada detik itu juga.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), $payload + [
                'base_price' => 60000,
                'revision' => 0,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $firstSave = $pricing->fresh();

        // updated_at kedua penyimpanan identik, jadi penanda waktu tidak bisa
        // membedakannya; revisi tetap mendeteksi konflik.
        $this->assertTrue($firstSave->updated_at->equalTo($openedAt));
        $this->assertSame(1, $firstSave->revision);

        // Admin kedua masih memegang revisi 0 dari form yang sama.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), $payload + [
                'base_price' => 90000,
                'revision' => 0,
            ])
            ->assertRedirect(route('admin.pricing.edit', $pricing))
            ->assertSessionHas('error');

        $unchanged = $pricing->fresh();
        $this->assertSame(60000, $unchanged->base_price);
        $this->assertSame(1, $unchanged->revision);
    }

    public function test_pricing_conflict_is_detected_when_status_is_toggled_by_another_admin(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        // Admin pertama sudah membuka form saat revisi masih 0.
        $openedRevision = $pricing->fresh()->revision;

        // Admin lain menonaktifkan konfigurasi; revisi ikut naik.
        $this->actingAs($user)
            ->patch(route('admin.pricing.toggle', $pricing), ['revision' => $openedRevision])
            ->assertRedirect(route('admin.pricing.index'));

        $toggled = $pricing->fresh();
        $this->assertSame(PricingConfiguration::STATUS_INACTIVE, $toggled->status);
        $this->assertSame($openedRevision + 1, $toggled->revision);

        // Simpan dari form lama harus ditolak, bukan menimpa status terbaru.
        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), [
                'price_model' => 'fixed',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => 90000,
                'revision' => $openedRevision,
            ])
            ->assertRedirect(route('admin.pricing.edit', $pricing))
            ->assertSessionHas('error');

        $unchanged = $pricing->fresh();
        $this->assertSame(50000, $unchanged->base_price);
        $this->assertSame(PricingConfiguration::STATUS_INACTIVE, $unchanged->status);
        $this->assertSame($openedRevision + 1, $unchanged->revision);

        // Setelah form dimuat ulang, simpan dengan revisi terbaru berhasil.
        $this->actingAs($user)
            ->get(route('admin.pricing.edit', $pricing))
            ->assertOk()
            ->assertSee('name="revision"', false);

        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), [
                'price_model' => 'fixed',
                'status' => 'inactive',
                'effective_date' => '2026-11-01',
                'base_price' => 90000,
                'revision' => $pricing->fresh()->revision,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertSame(90000, $pricing->fresh()->base_price);
        $this->assertSame($openedRevision + 2, $pricing->fresh()->revision);
    }

    public function test_pricing_update_requires_the_revision_token(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), [
                'price_model' => 'fixed',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => 90000,
            ])
            ->assertSessionHasErrors('revision');

        $this->assertSame(50000, $pricing->fresh()->base_price);
    }

    public function test_pricing_rejects_negative_amounts(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        // ADM-BR-004 / ADM-AT-004: harga dasar dan biaya tambahan tidak boleh negatif.
        $this->actingAs($user)
            ->post(route('admin.pricing.store', $product), [
                'price_model' => 'fixed',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => -1,
                'extra_fee' => -5000,
                'minimum_total' => -100000,
            ])
            ->assertSessionHasErrors(['base_price', 'extra_fee', 'minimum_total']);

        $this->assertSame(0, PricingConfiguration::query()->count());

        $pricing = $product->pricingConfigurations()->create([
            'price_model' => 'fixed',
            'status' => PricingConfiguration::STATUS_ACTIVE,
            'effective_date' => '2026-11-01',
            'version' => 1,
            'base_price' => 50000,
            'config' => [],
        ]);

        $this->actingAs($user)
            ->put(route('admin.pricing.update', $pricing), [
                'price_model' => 'fixed',
                'status' => 'active',
                'effective_date' => '2026-11-01',
                'base_price' => 50000,
                'extra_fee' => -1000,
                'revision' => 0,
            ])
            ->assertSessionHasErrors('extra_fee');

        $this->assertSame(50000, $pricing->fresh()->base_price);
        $this->assertSame(0, $pricing->fresh()->revision);
    }

    public function test_guest_catalog_reflects_admin_publication_photos_and_active_pricing(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $admin = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();
        $photo = file_get_contents(public_path('images/brand/yoloo-symbol.png'));

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'status' => Product::STATUS_ACTIVE,
            'price_model' => 'fixed',
            'allows_direct_purchase' => '1',
            'specifications' => [['label' => 'Bahan', 'value' => 'Katun']],
            'images' => [
                UploadedFile::fake()->createWithContent('depan.png', $photo),
                UploadedFile::fake()->createWithContent('belakang.png', $photo),
            ],
        ])->assertRedirect();
        $this->post(route('admin.pricing.store', $product), [
            'price_model' => 'fixed',
            'status' => 'active',
            'effective_date' => today()->toDateString(),
            'base_price' => 50000,
        ])->assertRedirectToRoute('admin.pricing.index');

        $this->app['auth']->forgetGuards();
        $detail = $this->get('/produk/kaos-custom')->assertOk()
            ->assertSee('Katun')->assertSee('Rp50.000');
        $this->assertGuest();
        $this->assertDatabaseCount('product_images', 2);
        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
            $detail->assertSee(Storage::disk('public')->url($image->path));
        }

        $this->actingAs($admin)->patch(route('admin.products.archive', $product))
            ->assertRedirectToRoute('admin.products.index');
        $this->app['auth']->forgetGuards();
        $this->get('/produk/kaos-custom')->assertNotFound();
        $this->get('/produk')->assertOk()->assertDontSee('Kaos Custom');
    }

    public function test_option_group_and_value_can_be_edited(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $group = $product->optionGroups()->create([
            'name' => 'Bahan',
            'is_required' => false,
            'sort_order' => 0,
        ]);
        $value = $group->values()->create([
            'label' => 'Katun Combed 30s',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $otherGroup = $product->optionGroups()->create([
            'name' => 'Finishing',
            'is_required' => false,
            'sort_order' => 1,
        ]);
        $otherValue = $otherGroup->values()->create([
            'label' => 'Bordir',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($user)
            ->put(route('admin.products.options.update', [$product, $group]), [
                'name' => 'Bahan Kain',
                'sort_order' => 2,
                'is_required' => '1',
            ])
            ->assertRedirect(route('admin.products.options.index', $product));

        $group->refresh();
        $this->assertSame('Bahan Kain', $group->name);
        $this->assertSame(2, $group->sort_order);
        $this->assertTrue($group->is_required);

        $this->actingAs($user)
            ->put(route('admin.products.options.values.update', [$product, $group, $value]), [
                'label' => 'Katun Combed 24s',
                'sort_order' => 3,
                'forbidden_combinations' => [$otherValue->id, $value->id],
            ])
            ->assertRedirect(route('admin.products.options.index', $product));

        $value->refresh();
        $this->assertSame('Katun Combed 24s', $value->label);
        $this->assertSame(3, $value->sort_order);
        $this->assertFalse($value->is_active);
        $this->assertSame([$otherValue->id], $value->forbidden_combinations);
    }

    public function test_option_value_rejects_forbidden_combination_from_other_product(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $product = $this->makeProduct();

        $group = $product->optionGroups()->create(['name' => 'Bahan', 'sort_order' => 0]);
        $value = $group->values()->create(['label' => 'Katun', 'is_active' => true, 'sort_order' => 0]);

        $foreignProduct = Product::query()->create([
            'category_id' => $product->category_id,
            'name' => 'Totebag',
            'slug' => 'totebag',
            'price_model' => 'quotation',
            'status' => Product::STATUS_DRAFT,
        ]);
        $foreignValue = $foreignProduct->optionGroups()->create(['name' => 'Bahan', 'sort_order' => 0])
            ->values()->create(['label' => 'Kanvas', 'sort_order' => 0]);

        $this->actingAs($user)
            ->put(route('admin.products.options.values.update', [$product, $group, $value]), [
                'label' => 'Katun',
                'forbidden_combinations' => [$foreignValue->id],
            ])
            ->assertSessionHasErrors('forbidden_combinations.0');

        $this->assertNull($value->fresh()->forbidden_combinations);
    }

    public function test_duplicate_product_category_name_is_rejected(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $category = Category::query()->create(['name' => 'Kaos', 'slug' => 'kaos', 'is_active' => true]);

        $this->actingAs($user)
            ->post(route('admin.categories.store'), [
                'name' => ' kaos ',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 1);

        $other = Category::query()->create(['name' => 'Jaket', 'slug' => 'jaket', 'is_active' => true]);

        $this->actingAs($user)
            ->put(route('admin.categories.update', $other), ['name' => 'KAOS'])
            ->assertSessionHasErrors('name');

        $this->assertSame('Jaket', $other->fresh()->name);

        $this->actingAs($user)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Kaos',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('kaos', $category->fresh()->slug);
    }

    private function makeProduct(): Product
    {
        $category = Category::query()->create(['name' => 'Kaos', 'slug' => 'kaos', 'is_active' => true]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Kaos Custom',
            'slug' => 'kaos-custom',
            'price_model' => 'calculator',
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    private function makeUser(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName], ['label' => ucfirst($roleName)]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }
}
