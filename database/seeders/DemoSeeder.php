<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\InboundDoc;
use App\Models\Item;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use App\Models\Owner;
use App\Models\Partner;
use App\Models\SapMessage;
use App\Models\StockCount;
use App\Models\TemperatureLog;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SapImporter;
use App\Services\SapOutbox;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo lengkap untuk PT Sarana Kulina Inti Sejahtera (08-SARKUL).
 * Tanggal dibuat relatif terhadap hari ini supaya demo selalu "segar".
 * Semua dokumen SO/PO masuk lewat SapImporter dengan format JSON SAP asli,
 * dan semua mutasi stok lewat StockService (sama seperti pemakaian nyata).
 */
class DemoSeeder extends Seeder
{
    private Company $co;
    private Warehouse $wh;
    private StockService $stock;
    private SapImporter $sap;
    private array $users = [];
    private int $docEntry = 81000;
    private int $lotSeq = 100;
    private array $plans = [];
    private Carbon $today;

    public function run(): void
    {
        mt_srand(2026);
        $this->stock = app(StockService::class);
        $this->sap = app(SapImporter::class);
        $realNow = Carbon::now();
        $this->today = $realNow->copy()->startOfDay();

        $this->masters();
        $this->users();

        // ---- Riwayat: penerimaan 6 minggu terakhir (sumber stok) ----
        $past = [
            [-42, 'V-AUS-TEYS', ['AAU1AAC001' => 4, 'AAU1TDL002' => 3, 'AAU1BRS003' => 3, 'AAU1SRB004' => 2]],
            [-35, 'V-NZ-SILVER', ['ANZ2LMR001' => 3, 'ANZ2LMS002' => 2, 'AAU1AAC001' => 2]],
            [-30, 'V-BR-BRF', ['CBR3CHB001' => 5, 'CBR3CHW002' => 3, 'FUS6FRF001' => 4]],
            [-24, 'V-NO-LEROY', ['DNO5SLF002' => 3, 'DVN5VNP003' => 3, 'DNO5LER002' => 2]],
            [-18, 'VI0155', ['HPL2POL001' => 3, 'HFR2BTR002' => 2, 'HUS2CRC003' => 2]],
            [-12, 'V-ES-PORK', ['PES9PBL001' => 3, 'PES9BCN002' => 2, 'AAU1WGY005' => 2]],
            [-9, 'V-AUS-TEYS', ['AAU1AAC001' => 3, 'AAU1TDL002' => 2, 'AAU1STK101' => 3, 'DJP5SCL004' => 2]],
        ];
        foreach ($past as [$day, $vendor, $lines]) {
            $this->at($realNow->copy()->addDays($day)->setTime(8, 30));
            $doc = $this->importPo($vendor, $lines, $day);
            $this->receiveAll($doc, $day, true);
        }

        // Kejadian stok: Hold karena kemasan, Damage, dan pindah ke pick face
        $this->at($realNow->copy()->subDays(7)->setTime(10, 0));
        $this->as('qc');
        $l = Lpn::where('status', 'AVAILABLE')->whereHas('item', fn ($q) => $q->where('sku', 'HPL2POL001'))->first();
        $this->stock->changeStatus($l, 'HOLD', 'Kemasan vakum bocor, menunggu keputusan QC');
        $l = Lpn::where('status', 'AVAILABLE')->whereHas('item', fn ($q) => $q->where('sku', 'CBR3CHW002'))->first();
        $this->stock->changeStatus($l, 'DAMAGE', 'Karton hancur tertimpa forklift');
        $this->as('operator');
        foreach (Lpn::where('status', 'AVAILABLE')->whereHas('item', fn ($q) => $q->where('sku', 'FUS6FRF001'))->take(2)->get() as $i => $l) {
            $this->stock->move($l, $this->loc('FR-PF-0'.($i + 1)), 'MOVE', 'REPLENISH');
        }

        // ---- Riwayat pengiriman yang sudah selesai (POD) ----
        $delivered = [
            [-8, 'C-HTL-MULIA', ['AAU1AAC001' => 300, 'DNO5SLF002' => 120]],
            [-6, 'C-RST-BOGA', ['CBR3CHB001' => 500, 'FUS6FRF001' => 60]],
            [-4, 'C-RTL-RANCH', ['ANZ2LMR001' => 200, 'HPL2POL001' => 150]],
            [-3, 'C-HTL-SHANGRI', ['AAU1TDL002' => 180, 'DVN5VNP003' => 200]],
            [-2, 'C-TTI-KMG', ['AAU1BRS003' => 200, 'CBR3CHW002' => 300]],
        ];
        foreach ($delivered as [$day, $cust, $lines]) {
            $this->at($realNow->copy()->addDays($day)->setTime(5, 0));
            $doc = $this->importSo($cust, $lines, $day, $day);
            $this->runOutbound($doc, 'delivered', $day);
        }

        // ---- Kondisi hari ini ----
        $this->at($realNow->copy()->subDay()->setTime(14, 0));
        // Inbound: putaway selesai belum ditutup, sedang receiving, dan 2 open
        $docA = $this->importPo('V-NZ-SILVER', ['ANZ2LMR001' => 2, 'ANZ2LMS002' => 2], -1);
        $this->receiveAll($docA, -1, false);
        $this->at($realNow->copy()->setTime(7, 15));
        $docB = $this->importPo('V-AUS-TEYS', ['AAU1AAC001' => 3, 'AAU1SRB004' => 2, 'AAU1WGY005' => 2], 0, 'MSKU7781230');
        $this->receivePartial($docB);
        $this->importPo('V-NO-LEROY', ['DNO5SLF002' => 2, 'DJP5SCL004' => 2], 0, 'TGHU5521907');
        $this->importPo('V-BR-BRF', ['CBR3CHB001' => 4, 'CBR3CHW002' => 2], 1, 'CAIU3349018');

        // Outbound hari ini di berbagai tahap
        $this->at($realNow->copy()->setTime(5, 30));
        $stages = [
            ['C-HTL-MULIA', ['AAU1AAC001' => 250, 'DVN5VNP003' => 100], 'loaded'],
            ['C-RST-SATE', ['CBR3CHB001' => 400], 'checked'],
            ['C-RTL-FARMERS', ['HUS2CRC003' => 80, 'HFR2BTR002' => 60], 'picked'],
            ['C-RST-BOGA', ['AAU1BRS003' => 300, 'AAU1SRB004' => 150], 'picking'],
            ['C-HTL-RITZ', ['AAU1TDL002' => 150, 'ANZ2LMR001' => 120], 'allocated'],
            ['C-TTI-PIK', ['FUS6FRF001' => 40, 'CBR3CHW002' => 200], 'allocated'],
            ['C-HTL-SHANGRI', ['AAU1STK101' => 120, 'DJP5SCL004' => 40], 'open'],
            ['C-RST-WAGYU', ['AAU1WGY005' => 150, 'AAU1AAC001' => 200], 'open'],
            ['C-RTL-RANCH', ['PES9PBL001' => 150, 'PES9BCN002' => 60], 'open'],
            ['C-HTL-MULIA', ['HPL2POL001' => 900, 'DNO5LER002' => 75], 'open'], // stok kurang (demo pesan kekurangan)
        ];
        foreach ($stages as [$cust, $lines, $target]) {
            $doc = $this->importSo($cust, $lines, 0, $target === 'open' ? 1 : 0);
            $this->runOutbound($doc, $target, 0);
        }

        // ---- Stock opname ----
        $this->at($realNow->copy()->subDays(5)->setTime(16, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-01', 'CHILL', 'approved', 1);
        $this->at($realNow->copy()->subDay()->setTime(16, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-01', 'FROZEN', 'submitted', 2);
        $this->at($realNow->copy()->setTime(6, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-02', 'FROZEN', 'counting', 0, 8);

        // Satu palet sudah lewat kedaluwarsa tapi belum ditindaklanjuti (muncul merah di dasbor)
        Lpn::where('status', 'AVAILABLE')->whereHas('item', fn ($q) => $q->where('sku', 'HUS2CRC003'))->orderBy('id')->first()?->update(['exp_date' => $this->today->copy()->subDays(2)]);

        // ---- Pesan SAP: duplikat, error, dan ack ----
        $this->as('admin');
        $first = SapMessage::where('direction', 'IN')->where('status', 'ok')->orderBy('id')->first();
        $this->sap->import($this->co->code, [$first->payload]); // duplicate
        $this->sap->import($this->co->code, [['obj_type' => '13', 'number' => '08-SARKUL-INV-0001', 'warehouse' => '08-SARKUL', 'additional_information' => [['doc_entry' => '99901', 'web_trans_no' => 'INV-0001']], 'items' => []]]);
        SapMessage::where('direction', 'OUT')->where('created_at', '<', now()->subDays(2))->update(['status' => 'ok', 'message' => 'Diterima SAP']);

        Carbon::setTestNow();
        Auth::logout();
    }

    // ===================== Master data =====================
    private function masters(): void
    {
        $this->co = Company::create(['code' => '08-SARKUL', 'name' => 'PT Sarana Kulina Inti Sejahtera', 'business_type' => 'distributor', 'city' => 'Jakarta']);
        $this->wh = Warehouse::create(['company_id' => $this->co->id, 'code' => 'JKT-CS1', 'name' => 'Gudang Cold Storage Jakarta', 'address' => 'Jl. Contoh Industri No. 8, Jakarta Utara', 'timezone' => 'Asia/Jakarta']);
        Owner::create(['company_id' => $this->co->id, 'code' => '08-SARKUL', 'name' => 'PT Sarana Kulina Inti Sejahtera']);
        Owner::create(['company_id' => $this->co->id, 'code' => '01-IGU', 'name' => 'PT Indoguna Utama (titipan)']);

        $L = fn ($code, $zone, $type = 'rack', $cap = 1, $halal = true) => Location::create(['warehouse_id' => $this->wh->id, 'code' => $code, 'zone' => $zone, 'type' => $type, 'capacity' => $cap, 'halal_only' => $halal]);
        foreach (range(1, 4) as $i) { $L("DOCK-0$i", 'DOCK', 'dock', 20); $L("STG-0$i", 'STAGING', 'staging', 20); }
        $L('QC-01', 'QC', 'qc', 10);
        foreach (['A', 'B', 'C', 'D'] as $a) foreach (range(1, 6) as $c) foreach (range(1, 3) as $lv) $L(sprintf('FR-%s-%02d-%d', $a, $c, $lv), 'FROZEN', $lv === 3 ? 'bunker' : 'rack');
        foreach (range(1, 6) as $i) $L("FR-PF-0$i", 'FROZEN', 'pickface', 2);
        foreach (range(1, 4) as $i) $L("FR-N-0$i", 'FROZEN', 'rack', 2, false);
        foreach (['A', 'B'] as $a) foreach (range(1, 5) as $c) foreach (range(1, 2) as $lv) $L(sprintf('CH-%s-%02d-%d', $a, $c, $lv), 'CHILL');
        foreach (range(1, 5) as $c) foreach (range(1, 2) as $lv) $L(sprintf('DR-A-%02d-%d', $c, $lv), 'DRY');

        $items = [
            // sku, nama, grup, negara, kelas, uom, catch, halal, umur simpan
            ['AAU1AAC001', 'AUS CHL WAGYU STRIPLOIN MB 2-3', 'Beef', 'Australia', 'chill', 'KG', true, true, 90],
            ['AAU1TDL002', 'AUS FRZ BEEF TENDERLOIN 3-4 LBS', 'Beef', 'Australia', 'frozen', 'KG', true, true, 540],
            ['AAU1BRS003', 'AUS FRZ BEEF BRISKET POINT END', 'Beef', 'Australia', 'frozen', 'KG', true, true, 540],
            ['AAU1SRB004', 'AUS FRZ BEEF SHORT RIB 3 BONE', 'Beef', 'Australia', 'frozen', 'KG', true, true, 540],
            ['AAU1WGY005', 'AUS FRZ WAGYU RIBEYE MB 6-7', 'Beef', 'Australia', 'frozen', 'KG', true, true, 540],
            ['ANZ2LMR001', 'NZ FRZ LAMB RACK FRENCHED', 'Lamb', 'New Zealand', 'frozen', 'KG', true, true, 540],
            ['ANZ2LMS002', 'NZ FRZ LAMB SHOULDER BONELESS', 'Lamb', 'New Zealand', 'frozen', 'KG', true, true, 540],
            ['CBR3CHB001', 'BR FRZ CHICKEN BREAST BONELESS SKINLESS', 'Poultry', 'Brazil', 'frozen', 'KG', true, true, 365],
            ['CBR3CHW002', 'BR FRZ CHICKEN WING MID JOINT', 'Poultry', 'Brazil', 'frozen', 'KG', true, true, 365],
            ['DNO5SLF002', 'NW FRZ SALMON FILLET TRIM D 1.4-1.8 KG', 'Seafood', 'Norway', 'frozen', 'KG', true, true, 540],
            ['DNO5LER002', 'NW. FRESH SALMON TROUT size 4-5 kg', 'Salmon / Trout', 'Norway', 'chill', 'KG', true, true, 14],
            ['DVN5VNP003', 'VN FRZ VANNAMEI PRAWN PD 31/40', 'Seafood', 'Vietnam', 'frozen', 'KG', true, true, 540],
            ['DJP5SCL004', 'JP FRZ HOKKAIDO SCALLOP 2S', 'Seafood', 'Japan', 'frozen', 'KG', true, true, 540],
            ['HPL2POL001', 'POLMLEK ANALOG MOZZARELLA BLOCK 4 X 2,7KG', 'Dairy', 'Poland', 'chill', 'KG', true, true, 180],
            ['HFR2BTR002', 'FR UNSALTED BUTTER 82% 10 KG', 'Dairy', 'France', 'chill', 'KG', true, true, 270],
            ['HUS2CRC003', 'US CREAM CHEESE LOAF 1.36 KG', 'Dairy', 'United States', 'chill', 'KG', true, true, 180],
            ['FUS6FRF001', 'US FRZ FRENCH FRIES SHOESTRING 6X2.5KG', 'Potato', 'United States', 'frozen', 'CTN', false, true, 540],
            ['PES9PBL001', 'ES FRZ PORK BELLY SKIN ON', 'Pork', 'Spain', 'frozen', 'KG', true, false, 540],
            ['PES9BCN002', 'ES FRZ SMOKED BACON SLICED 1 KG', 'Pork', 'Spain', 'frozen', 'KG', true, false, 365],
            ['GID7SAU001', 'ID CHL BEEF SAUCE DEMI GLACE 1 KG', 'Sauce', 'Indonesia', 'dry', 'CTN', false, true, 365],
        ];
        foreach ($items as [$sku, $name, $grp, $cty, $tc, $uom, $cw, $halal, $life]) {
            [$min, $max] = match ($tc) { 'chill' => [-1, 4], 'frozen' => [-25, -15], default => [null, null] };
            Item::create(['company_id' => $this->co->id, 'sku' => $sku, 'name' => $name, 'item_group' => $grp, 'country' => $cty, 'temp_class' => $tc, 'temp_min' => $min, 'temp_max' => $max, 'uom' => $uom, 'catch_weight' => $cw, 'halal' => $halal, 'shelf_life_days' => $life]);
        }
        $strip = Item::where('sku', 'AAU1AAC001')->first();
        Item::create(['company_id' => $this->co->id, 'sku' => 'AAU1STK101', 'name' => 'WAGYU STRIPLOIN STEAK 250 G (POTONG)', 'item_group' => 'Beef', 'country' => 'Australia', 'temp_class' => 'frozen', 'temp_min' => -25, 'temp_max' => -15, 'uom' => 'KG', 'catch_weight' => true, 'halal' => true, 'shelf_life_days' => 365, 'parent_item_id' => $strip->id]);

        $P = fn ($code, $name, $type, $seg, $city, $min = 0) => Partner::create(['company_id' => $this->co->id, 'code' => $code, 'name' => $name, 'type' => $type, 'segment' => $seg, 'city' => $city, 'address' => 'Jl. '.$seg.' Raya', 'min_shelf_days' => $min]);
        $P('V-AUS-TEYS', 'Teys Australia Pty Ltd', 'vendor', 'Packer daging', 'Brisbane');
        $P('V-NZ-SILVER', 'Silver Fern Farms Ltd', 'vendor', 'Packer daging', 'Dunedin');
        $P('V-BR-BRF', 'BRF S.A.', 'vendor', 'Unggas', 'Sao Paulo');
        $P('V-NO-LEROY', 'Leroy Seafood AS', 'vendor', 'Seafood', 'Bergen');
        $P('VI0155', 'Polmlek Sp. z o.o.', 'vendor', 'Dairy', 'Warsawa');
        $P('V-ES-PORK', 'Embutidos Iberia SL', 'vendor', 'Daging babi', 'Madrid');
        $P('C-HTL-MULIA', 'Hotel Mulia Senayan', 'customer', 'Hotel', 'Jakarta', 60);
        $P('C-HTL-SHANGRI', 'Shangri-La Hotel Jakarta', 'customer', 'Hotel', 'Jakarta', 60);
        $P('C-HTL-RITZ', 'The Ritz-Carlton Pacific Place', 'customer', 'Hotel', 'Jakarta', 90);
        $P('C-RST-BOGA', 'PT Boga Rasa Nusantara (resto)', 'customer', 'Resto', 'Jakarta', 30);
        $P('C-RST-SATE', 'Sate Khas Senayan', 'customer', 'Resto', 'Jakarta', 30);
        $P('C-RST-WAGYU', 'Wagyu Bar Kemang', 'customer', 'Resto', 'Jakarta', 45);
        $P('C-RTL-RANCH', 'Ranch Market Pondok Indah', 'customer', 'Retail', 'Jakarta', 45);
        $P('C-RTL-FARMERS', 'Farmers Market Kelapa Gading', 'customer', 'Retail', 'Jakarta', 45);
        $P('C-TTI-KMG', 'Toko The Top Indoguna Kemang', 'customer', 'Retail grup', 'Jakarta', 14);
        $P('C-TTI-PIK', 'Toko The Top Indoguna PIK', 'customer', 'Retail grup', 'Jakarta', 14);
    }

    private function users(): void
    {
        $list = [
            ['admin', 'admin.sarkul', 'Andi Pratama'],
            ['manajer', 'manajer.sarkul', 'Budi Santoso'],
            ['supervisor', 'spv.sarkul', 'Citra Lestari'],
            ['inbound', 'inbound.sarkul', 'Dewi Anggraini'],
            ['outbound', 'outbound.sarkul', 'Eko Saputra'],
            ['qc', 'qc.sarkul', 'Fitri Handayani'],
            ['operator', 'operator1.sarkul', 'Gilang Ramadhan'],
            ['operator', 'operator2.sarkul', 'Hendra Wijaya'],
            ['checker', 'checker.sarkul', 'Indra Kusuma'],
            ['sopir', 'sopir.sarkul', 'Joko Susilo'],
            ['viewer', 'auditor.sarkul', 'Kartika Sari'],
        ];
        foreach ($list as [$role, $username, $name]) {
            $u = User::create(['name' => $name, 'username' => $username, 'email' => $username.'@demo.foodtrace.local', 'role' => $role, 'company_id' => $this->co->id, 'warehouse_id' => $this->wh->id, 'password' => Hash::make(config('foodtrace.demo_password')), 'active' => true]);
            $this->users[$role] ??= $u;
        }
    }

    // ===================== Helpers =====================
    private function at(Carbon $t): void { Carbon::setTestNow($t); }
    private function as(string $role): void { Auth::setUser($this->users[$role]); }
    private function loc(string $code): Location { return Location::where('warehouse_id', $this->wh->id)->where('code', $code)->firstOrFail(); }

    private function importPo(string $vendor, array $lines, int $day, ?string $container = null): InboundDoc
    {
        $this->as('admin');
        $entry = ++$this->docEntry;
        $no = 'POR-'.now()->format('ym').str_pad((string) ($entry - 81000), 5, '0', STR_PAD_LEFT);
        $items = [];
        $i = 0;
        foreach ($lines as $sku => $pallets) {
            $item = Item::where('sku', $sku)->first();
            $per = $item->catch_weight ? mt_rand(18, 32) * 10 : mt_rand(40, 80);
            $items[] = ['number' => null, 'po_det_id' => (string) (40000 + $entry * 10 + $i), 'po_line_no' => (string) $i, 'item_code' => $sku, 'item_name' => $item->name, 'uom_id' => $item->uom, 'qty' => (float) ($per * $pallets), 'remark' => '', 'pi_number' => null, 'is_free' => 'NO', 'slaughterhouse' => in_array($item->item_group, ['Beef', 'Lamb']) ? 'EST. '.mt_rand(100, 999) : null, 'brand_desc' => '', '_pallets' => $pallets];
            $i++;
        }
        $payload = [
            'additional_information' => [['number' => '', 'doc_entry' => (string) $entry, 'vendor_ref_no' => 'INV-'.$vendor.'-'.$entry, 'remarks' => '', 'vessel' => 'MV ARMADA '.mt_rand(10, 99), 'container' => $container ?? ('MSCU'.mt_rand(1000000, 9999999)), 'airways_bill_number' => '', 'pesawat' => '', 'vendor_do_no' => '', 'pib_date' => now()->format('m/d/Y'), 'pib_number' => (string) mt_rand(100000, 999999), 'tgl_invoice' => '', 'web_trans_id' => (string) $entry, 'web_trans_no' => $no]],
            'items' => array_map(fn ($x) => array_diff_key($x, ['_pallets' => 1]), $items),
            'number' => '08-SARKUL-'.$no, 'inbound_type' => 'Purchase Order', 'remark' => '', 'id' => '', 'source' => $vendor, 'warehouse' => '08-SARKUL', 'user' => 'sarkulsap', 'date' => now()->format('m/d/Y'), 'status' => 'Open', 'owner' => '08-SARKUL', 'obj_type' => '22',
        ];
        $this->sap->import($this->co->code, [$payload]);
        $doc = InboundDoc::where('company_id', $this->co->id)->where('sap_doc_entry', $entry)->first();
        $this->plans[$doc->id] = collect($items)->pluck('_pallets', 'item_code')->all();

        return $doc;
    }

    private function importSo(string $cust, array $lines, int $docDay, int $deliveryDay): OutboundDoc
    {
        $this->as('admin');
        $entry = ++$this->docEntry;
        $partner = Partner::where('code', $cust)->first();
        $no = 'SOR-'.now()->format('ymd').str_pad((string) ($entry % 1000), 3, '0', STR_PAD_LEFT);
        $routes = ['Hotel' => 'SELATAN 1A', 'Resto' => 'PUSAT 2B', 'Retail' => 'UTARA 2B', 'Retail grup' => 'BARAT 3A'];
        $items = [];
        $i = 0;
        foreach ($lines as $sku => $qty) {
            $item = Item::where('sku', $sku)->first();
            $items[] = ['so_line_no' => (string) $i, 'so_det_id' => (string) (3050000 + $entry * 10 + $i), 'del_no' => '', 'item_code' => $sku, 'item_name' => $item->name, 'cutting_detail' => $sku === 'AAU1AAC001' && $i === 0 ? 'Steak 250 g, vakum per 2 pcs' : null, 'uom_id' => $item->uom, 'qty' => (float) $qty, 'remark' => '', 'brand_desc' => '', 'grade' => $item->item_group];
            $i++;
        }
        $payload = [
            'additional_information' => [['doc_entry' => (string) $entry, 'vendor_ref_no' => $cust.'-PO-'.$entry, 'remarks' => 'WA', 'vessel' => '', 'container' => '', 'airways_bill_number' => '', 'pesawat' => '', 'vendor_do_no' => '', 'pib_date' => '', 'pib_number' => '', 'tgl_invoice' => '', 'web_trans_id' => (string) $entry, 'web_trans_no' => $no, 'piece' => '0', 'payment' => '']],
            'items' => $items,
            'number' => '08-SARKUL-'.$no, 'outbound_type' => 'Sales Order', 'user' => 'sarkulsap', 'id' => '', 'warehouse' => '08-SARKUL', 'owner' => '08-SARKUL', 'destination_line_num' => null,
            'destination_code' => $cust, 'destination_outlet' => $partner->name,
            'po_date' => now()->format('m/d/Y'), 'delivery_date' => now()->copy()->addDays($deliveryDay - $docDay)->format('m/d/Y'),
            'shipping_group' => $routes[$partner->segment] ?? 'PUSAT 1A', 'note' => 'WA', 'status' => 'Open', 'priority' => 'Normal', 'period' => now()->format('m'), 'week' => now()->format('W'), 'year' => now()->format('Y'), 'obj_type' => '17',
        ];
        $this->sap->import($this->co->code, [$payload]);

        return OutboundDoc::where('company_id', $this->co->id)->where('sap_doc_entry', $entry)->first();
    }

    /** Tally semua palet dan putaway. $close = tutup dokumen + GR. */
    private function receiveAll(InboundDoc $doc, int $day, bool $close): void
    {
        $plan = $this->plans[$doc->id] ?? [];
        $this->as('inbound');
        $doc->update(['dock_location_id' => $this->loc('DOCK-0'.mt_rand(1, 4))->id, 'arrival_temp' => -19.5]);
        $doc->refresh();
        $this->as('operator');
        $created = [];
        foreach ($doc->lines()->with('item')->get() as $line) {
            $n = $plan[$line->item->sku] ?? 2;
            $created = array_merge($created, $this->tallyLine($line, $n, $day));
        }
        foreach ($created as $lpn) {
            if ($lpn->status === 'RECEIVING') {
                $this->stock->move($lpn, $this->freeLocation($lpn), 'PUTAWAY');
            }
        }
        if ($close) {
            $this->as('inbound');
            $doc->refresh()->update(['status' => 'closed']);
            app(SapOutbox::class)->goodsReceipt($doc);
        }
    }

    /** Dokumen yang sedang diterima: sebagian palet sudah di-tally, satu Hold karena suhu. */
    private function receivePartial(InboundDoc $doc): void
    {
        $this->as('inbound');
        $doc->update(['dock_location_id' => $this->loc('DOCK-02')->id, 'arrival_temp' => 2.1]);
        $doc->refresh();
        $this->as('operator');
        $lines = $doc->lines()->with('item')->get();
        $this->tallyLine($lines[0], 2, 0);               // striploin chill, OK
        $this->tallyLine($lines[1], 1, 0, -11.0);       // short rib frozen, suhu terlalu tinggi → HOLD
        $lpns = Lpn::where('inbound_line_id', $lines[0]->id)->get();
        $this->stock->move($lpns->first(), $this->freeLocation($lpns->first()), 'PUTAWAY');
    }

    /** @return Lpn[] */
    private function tallyLine($line, int $pallets, int $day, ?float $temp = null): array
    {
        $item = $line->item;
        $out = [];
        $perPallet = (float) $line->qty_ordered / max(1, $pallets);
        for ($p = 1; $p <= $pallets; $p++) {
            $lot = strtoupper(substr($item->sku, 0, 3)).now()->format('ym').'-'.(++$this->lotSeq);
            // Variasi umur: sebagian diproduksi lama supaya ada yang mendekati kedaluwarsa
            $ageFactor = [0.15, 0.3, 0.45, 0.6, 1.03][($this->lotSeq + $p) % 5];
            // Umur dihitung terhadap hari ini supaya sebagian besar masih layak dan sebagian mendekati kedaluwarsa.
            $exp = $this->today->copy()->addDays((int) round($item->shelf_life_days * (1 - $ageFactor * 0.8)));
            if ($ageFactor > 1) { $exp = $this->today->copy()->addDays(mt_rand(4, 26)); }
            if ($item->shelf_life_days < 30) { $exp = $this->today->copy()->addDays(mt_rand(3, 9)); }
            $mfg = $exp->copy()->subDays($item->shelf_life_days);
            if ($mfg->gt(now())) { $mfg = now()->copy()->subDays(2); }
            $cartons = $item->catch_weight ? mt_rand(20, 40) : (int) round($perPallet);
            $weight = $item->catch_weight ? round($perPallet * (mt_rand(97, 103) / 100), 2) : round($cartons * 15, 2);
            $t = $temp ?? ($item->temp_class === 'chill' ? 2.0 + mt_rand(0, 15) / 10 : ($item->temp_class === 'frozen' ? -19.0 - mt_rand(0, 30) / 10 : null));
            $out[] = $this->stock->receive($line, ['lot_no' => $lot, 'mfg_date' => $mfg->toDateString(), 'exp_date' => $exp->toDateString(), 'qty' => $cartons, 'weight_kg' => $weight, 'temp' => $t, 'pallet_no' => (string) $p]);
        }

        return $out;
    }

    private function freeLocation(Lpn $lpn): Location
    {
        $item = $lpn->item;
        $zone = strtoupper($item->temp_class);
        $q = Location::where('warehouse_id', $this->wh->id)->where('zone', $zone)->whereIn('type', ['rack', 'bunker'])->where('halal_only', $item->halal)
            ->withCount(['lpns as used' => fn ($l) => $l->whereIn('status', Lpn::ON_HAND)->orWhere('status', 'RECEIVING')])
            ->orderBy('code')->get()->first(fn ($l) => $l->used < $l->capacity);

        return $q ?? Location::where('warehouse_id', $this->wh->id)->where('zone', $zone)->orderBy('code')->first();
    }

    private function runOutbound(OutboundDoc $doc, string $target, int $day): void
    {
        if ($target === 'open') return;
        $this->as('outbound');
        $this->stock->allocate($doc);
        if ($target === 'allocated') return;

        $this->as('operator');
        $staging = $this->loc('STG-0'.mt_rand(1, 4));
        $picks = $doc->picks()->with('lpn')->get();
        foreach ($picks as $i => $pick) {
            if ($target === 'picking' && $i >= max(1, intdiv($picks->count(), 2))) break;
            $this->stock->pick($pick, $pick->lpn->lpn_no, $staging, $doc->customer->segment === 'Resto' ? 'TOTE-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) : null);
        }
        if (in_array($target, ['picking', 'picked'])) return;

        $this->as('checker');
        foreach ($doc->picks()->with('lpn')->get() as $pick) {
            $this->stock->check($pick, $pick->lpn->lpn_no);
        }
        if ($target === 'checked') return;

        $this->stock->load($doc->refresh(), ['vehicle_no' => 'B '.mt_rand(9000, 9999).' '.['SKI', 'TXK', 'UVW'][mt_rand(0, 2)], 'driver_name' => $this->users['sopir']->name, 'loading_temp' => -18.5]);
        if ($target === 'loaded') return;

        $this->as('sopir');
        Carbon::setTestNow(now()->copy()->addHours(4));
        $this->stock->pod($doc->refresh(), ['Ibu Sari (receiving)', 'Pak Dimas (chef)', 'Bpk. Rudi (gudang)'][mt_rand(0, 2)], null);
    }

    private function makeCount(string $no, string $zone, string $status, int $diffs, int $skip = 0): void
    {
        $no = $no.'-'.$zone;
        $this->as('supervisor');
        $count = StockCount::create(['warehouse_id' => $this->wh->id, 'count_no' => $no, 'zone' => $zone, 'status' => 'counting']);
        $lpns = Lpn::where('warehouse_id', $this->wh->id)->where('status', 'AVAILABLE')->whereHas('location', fn ($q) => $q->where('zone', $zone))->orderBy('id')->skip($skip)->take(8)->get();
        foreach ($lpns as $l) {
            $count->lines()->create(['location_id' => $l->location_id, 'lpn_id' => $l->id, 'system_qty' => $l->qty]);
        }
        if ($status === 'counting') return;
        $this->as('operator');
        foreach ($count->lines as $i => $line) {
            $line->update(['counted_qty' => $i < $diffs ? $line->system_qty - 1 : $line->system_qty]);
        }
        $count->update(['status' => 'submitted', 'counted_by' => $this->users['operator']->id]);
        if ($status === 'submitted') return;
        $this->as('manajer');
        foreach ($count->lines()->with('lpn')->get() as $line) {
            if ((float) $line->counted_qty !== (float) $line->system_qty) {
                $lpn = $line->lpn;
                $ratio = (float) $lpn->weight_kg / max(1, (float) $lpn->qty);
                $diff = (float) $line->counted_qty - (float) $lpn->qty;
                $lpn->update(['qty' => $line->counted_qty, 'weight_kg' => round($line->counted_qty * $ratio, 3)]);
                $this->stock->log($lpn, 'ADJUST', ['qty' => $diff, 'weight_kg' => round($diff * $ratio, 3), 'ref_no' => $count->count_no, 'note' => 'Selisih opname disetujui']);
            }
        }
        $count->update(['status' => 'approved', 'approved_by' => $this->users['manajer']->id, 'approved_at' => now()]);
    }
}
