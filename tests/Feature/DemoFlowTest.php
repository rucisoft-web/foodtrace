<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    public function test_login_page_lists_demo_accounts_and_login_works(): void
    {
        $this->get('/login')->assertOk()->assertSee('admin.igu')->assertSee('Operator Handheld');
        $this->post('/login', ['username' => 'admin.igu', 'password' => config('foodtrace.demo_password')])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->post('/login', ['username' => 'operator1.igu', 'password' => config('foodtrace.demo_password')])->assertRedirect(route('hh.menu'));
    }

    public function test_every_web_screen_renders_for_admin(): void
    {
        $admin = $this->user('admin');
        $out = OutboundDoc::where('status', 'delivered')->first();
        $lpn = Lpn::first();
        $urls = ['/dasbor', '/master/barang', '/master/lokasi', '/master/mitra', '/master/pengguna', '/inbound', '/inbound/putaway-logs', '/inbound/1',
            '/outbound', '/outbound/picking', "/outbound/{$out->id}", "/outbound/{$out->id}/picking-list", "/outbound/{$out->id}/surat-jalan",
            '/stok/lpn', "/stok/lpn/{$lpn->id}", "/stok/lpn/{$lpn->id}/label", '/stok/ringkasan', '/stok/mutasi', '/stok/lokasi', '/stok/lokasi?mode=lokasi', '/stok/lokasi?mode=lokasi&kosong=1&zone=FROZEN',
            '/opname', '/opname/1', '/lacak?lot='.$lpn->lot_no, '/integrasi-sap', '/integrasi-sap/1', '/panduan', '/panduan/largo', '/panduan/layar'];
        foreach ($urls as $u) {
            $this->actingAs($admin)->get($u)->assertOk();
        }
        $this->actingAs($admin)->get('/dasbor')->assertSee('BARU')->assertSee('Bantuan');
    }

    public function test_every_handheld_screen_renders(): void
    {
        $this->get('/hh/login')->assertOk()->assertSee('Pengaturan');
        $this->get('/hh/pengaturan')->assertOk();
        $this->get('/hh/ping')->assertJson(['ok' => true]);
        $sup = $this->user('supervisor');
        foreach (['/hh', '/hh/receiving', '/hh/putaway', '/hh/picking', '/hh/checker', '/hh/loading', '/hh/pod', '/hh/cek', '/hh/pindah', '/hh/status', '/hh/opname'] as $u) {
            $this->actingAs($sup)->get($u)->assertOk();
        }
    }

    public function test_operator_cannot_open_web_menus(): void
    {
        $this->actingAs($this->user('operator'))->get('/master/barang')->assertForbidden();
    }

    public function test_fefo_allocation_respects_customer_shelf_life(): void
    {
        $doc = OutboundDoc::where('status', 'open')->whereHas('customer', fn ($q) => $q->where('min_shelf_days', '>', 0))->firstOrFail();
        $this->actingAs($this->user('outbound'))->post("/outbound/{$doc->id}/allocate")->assertRedirect();
        $minExp = now()->addDays($doc->customer->min_shelf_days)->startOfDay();
        foreach ($doc->picks()->with('lpn')->get() as $pick) {
            $this->assertTrue($pick->lpn->exp_date->gte($minExp), 'LPN dengan umur simpan kurang dialokasikan');
        }
    }

    public function test_handheld_full_outbound_flow(): void
    {
        $doc = OutboundDoc::where('status', 'allocated')->firstOrFail();
        $op = $this->user('operator');
        foreach ($doc->picks()->with('lpn')->get() as $pick) {
            $this->actingAs($op)->post("/hh/picking/{$doc->id}", ['lpn' => $pick->lpn->lpn_no, 'staging' => 'G2-LANTAI'])->assertRedirect();
        }
        $this->assertSame('picked', $doc->refresh()->status);

        $chk = $this->user('checker');
        foreach ($doc->picks()->with('lpn')->get() as $pick) {
            $this->actingAs($chk)->post("/hh/checker/{$doc->id}", ['lpn' => $pick->lpn->lpn_no]);
        }
        $this->assertSame('checked', $doc->refresh()->status);

        $this->actingAs($chk)->post("/hh/loading/{$doc->id}", ['vehicle_no' => 'B 1234 XX', 'driver_name' => 'Joko', 'loading_temp' => -19])->assertRedirect();
        $this->assertSame('loaded', $doc->refresh()->status);
        $this->assertDatabaseHas('sap_messages', ['doc_type' => 'GI', 'doc_key' => '17:'.$doc->sap_doc_entry, 'status' => 'pending']);
    }

    public function test_picking_wrong_lpn_is_rejected(): void
    {
        $doc = OutboundDoc::where('status', 'allocated')->firstOrFail();
        $other = Lpn::where('status', 'AVAILABLE')->first();
        $this->actingAs($this->user('operator'))->post("/hh/picking/{$doc->id}", ['lpn' => $other->lpn_no, 'staging' => 'G2-LANTAI'])->assertSessionHas('err');
        $this->assertSame('AVAILABLE', $other->refresh()->status);
    }

    public function test_putaway_rejects_wrong_temperature_zone(): void
    {
        $lpn = Lpn::where('status', 'AVAILABLE')->whereHas('item', fn ($q) => $q->where('temp_class', 'frozen'))->firstOrFail();
        $this->actingAs($this->user('operator'))->post('/hh/pindah', ['lpn' => $lpn->lpn_no, 'location' => 'AR2-02-D'])->assertSessionHas('err');
        $this->actingAs($this->user('operator'))->post('/hh/pindah', ['lpn' => $lpn->lpn_no, 'location' => '2-1-06-A1'])->assertSessionHas('ok');
        $this->assertSame('2-1-06-A1', $lpn->refresh()->location->code);
    }

    public function test_tally_out_of_range_temperature_goes_to_hold(): void
    {
        $doc = \App\Models\InboundDoc::where('status', 'open')->firstOrFail();
        $doc->update(['dock_location_id' => Location::where('code', 'DOCK-G1')->first()->id, 'arrival_temp' => -19]);
        $line = $doc->lines()->with('item')->get()->first(fn ($l) => $l->item->temp_class === 'frozen');
        $this->actingAs($this->user('operator'))->post("/hh/receiving/{$doc->id}/tally/{$line->id}", [
            'lot_no' => 'TEST-1', 'exp_date' => now()->addYear()->toDateString(), 'qty' => 10, 'weight_kg' => 250, 'temp' => -5,
        ])->assertSessionHas('err');
        $this->assertSame('HOLD', Lpn::where('lot_no', 'TEST-1')->first()->status);
    }

    public function test_recall_holds_whole_lot(): void
    {
        $lpn = Lpn::where('status', 'AVAILABLE')->firstOrFail();
        $this->actingAs($this->user('manajer'))->post('/lacak/recall', ['lot' => $lpn->lot_no, 'reason' => 'Uji recall'])->assertRedirect();
        $this->assertSame(0, Lpn::where('lot_no', $lpn->lot_no)->where('status', 'AVAILABLE')->count());
    }

    public function test_largo_snapshot_is_loaded(): void
    {
        $this->assertDatabaseHas('lpns', ['lpn_no' => 'LPN-111225598205', 'lot_no' => '111225598205']);
        $this->assertDatabaseHas('outbound_docs', ['doc_no' => '01-IGU-SOR-261202442', 'status' => 'delivered', 'shipping_group' => 'SELATAN 2C']);
        $this->assertSame(70, OutboundDoc::count());
        $this->assertDatabaseHas('sap_messages', ['status' => 'error', 'doc_key' => '13:99901']);
        $this->assertDatabaseMissing('sap_messages', ['status' => 'error', 'doc_type' => 'SO']);
    }

    public function test_stock_by_location_both_directions(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/stok/lokasi?mode=barang&item=AUS2SWF008')->assertOk()->assertSee('2-6-08-F2')->assertSee('LPN-111225598205');
        $this->actingAs($admin)->get('/stok/lokasi?mode=lokasi&loc=2-6-08-F2')->assertOk()->assertSee('AUS2SWF008')->assertSee('US FRZ CH 123A SHORT RIB B/IN');
        $this->actingAs($admin)->get('/stok/lokasi?mode=barang&q=SHORT')->assertOk()->assertSee('AUS2SWF038');
    }

    public function test_branch_implementation_checklist(): void
    {
        $this->actingAs($this->user('admin'))->get('/implementasi')->assertOk()->assertSee('Migrasi stok awal')->assertSee('0 dari');
        $this->actingAs($this->user('admin'))->get('/implementasi/template/saldo_lpn')->assertOk()->assertDownload('template-saldo_lpn.csv');
        $this->actingAs($this->user('operator'))->post('/implementasi/centang', ['key' => 'p0_sponsor'])->assertForbidden();
        $this->actingAs($this->user('manajer'))->post('/implementasi/centang', ['key' => 'p0_sponsor'])->assertRedirect();
        $this->assertDatabaseHas('implementation_checks', ['item_key' => 'p0_sponsor']);
        $this->actingAs($this->user('manajer'))->get('/implementasi')->assertSee('1 dari');
        $this->actingAs($this->user('manajer'))->post('/implementasi/centang', ['key' => 'p0_sponsor']);
        $this->assertDatabaseMissing('implementation_checks', ['item_key' => 'p0_sponsor']);
    }

    public function test_landing_page_for_guests_and_dashboard_for_users(): void
    {
        $this->get('/')->assertOk()->assertSee('Masalah yang sering terjadi')->assertSee('Apa penyebabnya?')->assertSee('Solusi yang ditawarkan FoodTrace')->assertSee('Cara mengimplementasikan')->assertSee('LPN per kelas suhu');
        $this->actingAs($this->user('manajer'))->get('/')->assertOk()->assertSee('Peringatan kedaluwarsa');
        $this->actingAs($this->user('manajer'))->get('/tentang')->assertOk()->assertSee('Tanya jawab');
        $this->actingAs($this->user('operator'))->get('/')->assertRedirect(route('hh.menu'));
    }

    public function test_partial_allocation_splits_lpn(): void
    {
        $child = Lpn::whereNotNull('parent_lpn_id')->where('status', 'ALLOCATED')->firstOrFail();
        $parent = Lpn::findOrFail($child->parent_lpn_id);
        $this->assertSame($child->lot_no, $parent->lot_no);
        $this->assertStringStartsWith($parent->lpn_no.'-', $child->lpn_no);
    }

    public function test_count_approval_adjusts_stock(): void
    {
        $count = \App\Models\StockCount::where('status', 'submitted')->firstOrFail();
        $line = $count->lines()->whereColumn('counted_qty', '!=', 'system_qty')->firstOrFail();
        $this->actingAs($this->user('manajer'))->post("/opname/{$count->id}/approve")->assertRedirect();
        $this->assertEquals((float) $line->counted_qty, (float) $line->lpn->refresh()->qty);
        $this->assertDatabaseHas('stock_movements', ['type' => 'ADJUST', 'ref_no' => $count->count_no]);
    }
}
