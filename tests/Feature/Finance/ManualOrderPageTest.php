<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PAGE-FIN-003 - Merender form transaksi manual.
 * Tes ini ikut merender layout admin. Jika gagal karena layout atau partial lain (bukan file FIN),
 * pesan kesalahannya menunjuk file yang bermasalah; kirim pesan itu ke tim.
 */
class ManualOrderPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withoutMiddleware(EnsureUserIsActive::class);
    }

    private function actor(): User
    {
        $user = new User();
        $user->setRelation('role', (new Role())->forceFill(['name' => 'admin']));

        return $user;
    }

    public function test_form_menampilkan_pelanggan_aktif_kanal_dan_editor_item(): void
    {
        Customer::create(['name' => 'Budi Santoso', 'whatsapp_number' => '6281234567890', 'is_active' => true]);
        Customer::create(['name' => 'Siti Nonaktif', 'whatsapp_number' => '6289876543210', 'is_active' => false]);

        $this->actingAs($this->actor())
            ->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Transaksi Manual')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Nonaktif')
            ->assertSee('Tambah Item')
            ->assertSee('Simpan Transaksi')
            ->assertSee('Kanal');
    }

    public function test_pelanggan_dari_alamat_terpilih_otomatis(): void
    {
        $customer = Customer::create(['name' => 'Budi Santoso', 'whatsapp_number' => '6281234567890', 'is_active' => true]);

        $this->actingAs($this->actor())
            ->get(route('admin.orders.create', ['customer_id' => $customer->id]))
            ->assertOk()
            ->assertSee('value="'.$customer->id.'" selected', false);
    }
}
