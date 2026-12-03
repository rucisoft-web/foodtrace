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
use App\Models\Pick;
use App\Models\SapMessage;
use App\Models\StockCount;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SapImporter;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo PT Indoguna Utama (01-IGU) dari cuplikan LARGO gudang Pondok Bambu
 * (database/seeders/data/largo_igu.json, diambil 03/12/2026, baca saja).
 *
 * - Barang, lokasi, LPN (nomor, lot/batch, exp, mfg, kontainer), pelanggan, rute,
 *   nomor SO/PO, dan status dokumen mengikuti LARGO supaya bisa dibandingkan
 *   apple to apple.
 * - Semua SO/PO tetap masuk lewat SapImporter (format JSON SAP), dan semua
 *   mutasi stok lewat StockService.
 * - Kalau seeder dijalankan setelah 03/12/2026, semua tanggal digeser sejumlah
 *   hari yang sama supaya demo tetap "hari ini".
 */
class DemoSeeder extends Seeder
{
    private const SNAPSHOT = '2026-12-03';

    private Company $co;
    private Warehouse $wh;
    private Owner $owner;
    private StockService $stock;
    private SapImporter $sap;
    private array $users = [];
    private array $data;
    private int $shift = 0;
    private array $custCode = [];
    private array $vendCode = [];
    private int $lotSeq = 0;
    private Carbon $today;

    public function run(): void
    {
        $this->data = json_decode(file_get_contents(database_path('seeders/data/largo_igu.json')), true);
        $this->stock = app(StockService::class);
        $this->sap = app(SapImporter::class);
        $realNow = Carbon::now();
        $this->today = $realNow->copy()->startOfDay();
        $this->shift = max(0, (int) Carbon::parse(self::SNAPSHOT)->diffInDays($this->today, false));

        $this->masters();
        $this->users();

        // 1) LPN yang sudah terkirim pada SO berstatus Close (dibuat lebih dulu supaya
        //    stok cuplikan LARGO tetap utuh sesudah pengiriman diproses).
        $shippedLpn = $this->shippedLpns();

        // 2) Saldo stok LPN dari LARGO.
        $this->snapshotStock();

        // 3) Dokumen inbound contoh (PO dari SAP).
        $this->inbound();

        // 4) Dokumen outbound 03/12 sesuai status LARGO.
        $this->outbound($shippedLpn, $realNow);

        // 5) Stock opname (BARU di sisi persetujuan web).
        $this->at($realNow->copy()->subDays(3)->setTime(16, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-01', 'CHILL', 'approved', 0);
        $this->at($realNow->copy()->subDay()->setTime(16, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-01', 'FROZEN', 'submitted', 2);
        $this->at($realNow->copy()->setTime(6, 0));
        $this->makeCount('OPN-'.now()->format('ymd').'-02', 'FROZEN', 'counting', 0, 8);

        // 6) Pesan SAP: duplikat, error, dan ack.
        $this->at($realNow->copy()->setTime(7, 0));
        $this->as('admin');
        $first = SapMessage::where('direction', 'IN')->where('status', 'ok')->orderBy('id')->first();
        $this->sap->import($this->co->code, [$first->payload]);
        $this->sap->import($this->co->code, [['obj_type' => '13', 'number' => '01-IGU-INV-0001', 'warehouse' => '01-IGU', 'additional_information' => [['doc_entry' => '99901', 'web_trans_no' => 'INV-0001']], 'items' => []]]);
        SapMessage::where('direction', 'OUT')->where('created_at', '<', $realNow->copy()->subHours(6))->update(['status' => 'ok', 'message' => 'Diterima SAP']);

        Carbon::setTestNow();
        Auth::logout();
    }

    // ===================== Master data =====================
    private function masters(): void
    {
        $this->co = Company::create(['code' => '01-IGU', 'name' => 'PT Indoguna Utama', 'business_type' => 'distributor', 'city' => 'Jakarta']);
        $this->wh = Warehouse::create(['company_id' => $this->co->id, 'code' => '1025', 'name' => 'Pondok Bambu', 'address' => 'Pondok Bambu, Jakarta Timur', 'timezone' => 'Asia/Jakarta']);
        $this->owner = Owner::create(['company_id' => $this->co->id, 'code' => '01-IGU', 'name' => 'PT Indoguna Utama']);
        Owner::create(['company_id' => $this->co->id, 'code' => '08-SARKUL', 'name' => 'PT Sarana Kulina Inti Sejahtera (titipan)']);

        // Lokasi: dock/gate, area inbound, lalu semua lokasi yang dipakai LPN di LARGO.
        foreach (range(1, 11) as $g) {
            $this->mkLoc('DOCK-G'.$g, 'DOCK', 'dock', 50);
        }
        $this->mkLoc('INBOUND-AREA', 'DOCK', 'dock', 999);
        foreach ($this->data['lp'] as $r) {
            $this->locFromLargo($r[7]);
        }
        // Lantai gate yang dipakai sebagai outbound staging.
        $this->mkLoc('G2-LANTAI', 'FROZEN', 'staging', 999);
        $this->mkLoc('G5-LANTAI', 'CHILL', 'staging', 999);
        $this->mkLoc('G11_LANTAI_LOADING', 'DRY', 'staging', 999);

        // Barang dari stok dan baris SO, lalu dari baris PO contoh.
        $lpByItem = collect($this->data['lp'])->groupBy(1);
        foreach ($this->data['it'] as [$sku, $name, $brand, $uom]) {
            $this->mkItem($sku, $name, $uom, $lpByItem[$sku] ?? collect());
        }
        foreach ($this->data['inb'] as $doc) {
            foreach ($doc[8] as [$sku, $name, $uom]) {
                $this->mkItem($sku, $name, $uom, collect());
            }
        }

        // Pelanggan dari SO, pemasok dari PO.
        $n = 0;
        foreach ($this->data['h'] as $h) {
            [$id, $route, , , , , $dest] = $h;
            if (isset($this->custCode[$dest])) continue;
            $code = 'C'.str_pad((string) (++$n), 4, '0', STR_PAD_LEFT);
            $this->custCode[$dest] = $code;
            [$seg, $min] = $this->segment($dest);
            Partner::create(['company_id' => $this->co->id, 'code' => $code, 'name' => $dest, 'type' => 'customer', 'segment' => $seg, 'city' => $this->city($route), 'address' => 'Rute '.$route, 'min_shelf_days' => $min]);
        }
        $n = 0;
        foreach ($this->data['inb'] as $doc) {
            $name = $doc[2];
            if (isset($this->vendCode[$name])) continue;
            $code = 'V'.str_pad((string) (++$n), 4, '0', STR_PAD_LEFT);
            $this->vendCode[$name] = $code;
            $import = preg_match('/PTY|PRIVATE LTD|COMGROUP/i', $name);
            Partner::create(['company_id' => $this->co->id, 'code' => $code, 'name' => $name, 'type' => 'vendor', 'segment' => $import ? 'Pemasok impor' : 'Pemasok lokal', 'city' => $import ? 'Luar negeri' : 'Indonesia']);
        }
    }

    private function mkLoc(string $code, string $zone, string $type, int $cap, bool $halal = false): Location
    {
        return Location::firstOrCreate(['warehouse_id' => $this->wh->id, 'code' => $code], ['zone' => $zone, 'type' => $type, 'capacity' => $cap, 'halal_only' => $halal]);
    }

    /** "2-6-08-F2|Frozen" → lokasi; "Inbound Area :" → area inbound (belum putaway). */
    private function locFromLargo(string $raw): Location
    {
        if (! str_contains($raw, '|')) {
            return $this->loc('INBOUND-AREA');
        }
        [$code, $area] = explode('|', $raw, 2);
        $zone = match ($area) { 'Chill', 'Butcher' => 'CHILL', 'Dry' => 'DRY', default => 'FROZEN' };
        if (str_contains($code, 'IDENTIFIKASI')) {
            return $this->mkLoc($code, 'QC', 'qc', 999);
        }
        if (str_contains($code, 'LANTAI')) {
            return $this->mkLoc($code, $zone, 'staging', 999);
        }

        return $this->mkLoc($code, $zone, 'rack', 4);
    }

    private function mkItem(string $sku, string $name, ?string $uom, $lpns): void
    {
        if (Item::where('company_id', $this->co->id)->where('sku', $sku)->exists()) return;
        $uom = $uom ?: 'KG';
        $d = $sku[3] ?? '2';
        $tc = str_starts_with($sku, 'GEL-') ? 'frozen' : match ($d) { '1', '4', '5' => 'chill', '3' => 'dry', default => 'frozen' };
        if (str_contains(strtoupper($name), 'FRZ') || str_contains(strtoupper($name), 'FROZEN') || str_contains(strtoupper($name), 'IQF')) $tc = 'frozen';
        $group = match ($sku[0]) {
            'A' => 'Daging merah', 'B' => 'Daging olahan', 'C' => 'Unggas', 'D' => 'Seafood', 'E' => 'Grocery', 'F' => 'Pastry & bahan makanan',
            'G' => str_starts_with($sku, 'GEL-') ? 'Gelato' : 'Sayur & kentang beku', 'H' => 'Dairy & es krim', 'I' => 'Minuman', default => 'Lain-lain',
        };
        $country = ['AU' => 'Australia', 'US' => 'Amerika Serikat', 'NZ' => 'Selandia Baru', 'BR' => 'Brasil', 'ID' => 'Indonesia', 'CN' => 'Tiongkok', 'CL' => 'Chili', 'IT' => 'Italia', 'ES' => 'Spanyol', 'KR' => 'Korea', 'NO' => 'Norwegia', 'IN' => 'India', 'PL' => 'Polandia'][substr($sku, 1, 2)] ?? null;
        // Umur simpan: median (exp − mfg) LPN di LARGO, atau bawaan per kelas suhu.
        $days = $lpns->map(fn ($r) => ($e = $this->d($r[4])) && ($m = $this->d($r[5])) ? $m->diffInDays($e) : null)->filter(fn ($v) => $v > 0)->sort()->values();
        $life = $days->count() ? (int) $days[intdiv($days->count(), 2)] : ($d === '4' || $d === '5' ? 14 : ($tc === 'chill' ? 60 : 540));
        [$min, $max] = match ($tc) { 'chill' => [-1, 4], 'frozen' => [-25, -15], default => [null, null] };
        Item::create(['company_id' => $this->co->id, 'sku' => $sku, 'name' => $name, 'item_group' => $group, 'country' => $country, 'temp_class' => $tc, 'temp_min' => $min, 'temp_max' => $max, 'uom' => $uom, 'catch_weight' => $uom === 'KG', 'halal' => true, 'shelf_life_days' => min(65000, max(1, $life))]);
    }

    private function segment(string $name): array
    {
        $n = strtoupper($name);
        return match (true) {
            (bool) preg_match('/HOTEL|MELIA|HILTON|MANSION/', $n) => ['Hotel', 60],
            (bool) preg_match('/KULINA UTAMA|SARANA IND/', $n) => ['Cabang grup', 0],
            (bool) preg_match('/INDOGUNA|FOC|ONLINE|TOKOTANI|DEPOK|PANGKALAN|KEMENTAN/', $n) => ['Internal / Tokotani', 0],
            (bool) preg_match('/HERO|SEGAR PANGAN|SEIA/', $n) => ['Retail', 30],
            default => ['Resto / kafe', 30],
        };
    }

    private function city(string $route): string
    {
        $w = strtoupper(strtok($route, ' '));
        return ['BOGOR' => 'Bogor', 'CIKARANG' => 'Bekasi', 'PALEMBANG' => 'Palembang', 'LAMPUNG' => 'Bandar Lampung', 'SOLO' => 'Solo', 'SURABAYA' => 'Surabaya', 'BANDUNG' => 'Bandung'][$w] ?? 'Jakarta';
    }

    private function users(): void
    {
        $list = [
            ['admin', 'admin.igu', 'Andi Pratama'],
            ['manajer', 'manajer.igu', 'Budi Santoso'],
            ['supervisor', 'spv.igu', 'Citra Lestari'],
            ['inbound', 'inbound.igu', 'Dewi Anggraini'],
            ['outbound', 'outbound.igu', 'Eko Saputra'],
            ['qc', 'qc.igu', 'Fitri Handayani'],
            ['operator', 'operator1.igu', 'Gilang Ramadhan'],
            ['operator', 'operator2.igu', 'Hendra Wijaya'],
            ['checker', 'checker.igu', 'Indra Kusuma'],
            ['sopir', 'sopir.igu', 'Joko Susilo'],
            ['viewer', 'auditor.igu', 'Kartika Sari'],
        ];
        foreach ($list as [$role, $username, $name]) {
            $u = User::create(['name' => $name, 'username' => $username, 'email' => $username.'@demo.foodtrace.local', 'role' => $role, 'company_id' => $this->co->id, 'warehouse_id' => $this->wh->id, 'password' => Hash::make(config('foodtrace.demo_password')), 'active' => true]);
            $this->users[$role] ??= $u;
        }
    }


    // ===================== Stok =====================
    /** @return array<string, array<string, Lpn>> [id SO LARGO => [sku => LPN terkirim]] */
    private function shippedLpns(): array
    {
        $this->as('admin');
        $out = [];
        $lpByItem = collect($this->data['lp'])->groupBy(1);
        foreach ($this->data['h'] as $h) {
            if ($h[8] !== 'Close') continue;
            foreach ($this->data['ln'][$h[0]] ?? [] as $i => [$sku, $qty, $picked]) {
                if ($picked <= 0) continue;
                $item = $this->item($sku);
                $src = ($lpByItem[$sku] ?? collect())->filter(fn ($r) => str_contains($r[7], '|') && $r[8] === 'GOOD')
                    ->sortBy(fn ($r) => optional($this->d($r[4]))->timestamp ?? PHP_INT_MAX)->first();
                $this->at(($src ? $this->d($src[6]) : $this->today->copy()->subDays(10))->copy()->setTime(9, 0));
                $cartons = 0;
                if ($item->catch_weight && $src && $src[2] > 0 && $src[3] > 0) {
                    $cartons = max(1, (int) round($src[3] * $picked / $src[2]));
                }
                $lpn = Lpn::create([
                    'company_id' => $this->co->id, 'warehouse_id' => $this->wh->id,
                    'lpn_no' => 'LPN-'.($src[0] ?? $sku).'-S'.($i + 1).substr($h[0], -3),
                    'item_id' => $item->id, 'owner_id' => $this->owner->id,
                    'lot_no' => $src[0] ?? 'LARGO-'.$sku,
                    'mfg_date' => $src ? $this->d($src[5]) : null, 'exp_date' => $src ? $this->d($src[4]) : null,
                    'qty' => $item->catch_weight ? $cartons : $picked, 'weight_kg' => $item->catch_weight ? $picked : 0,
                    'status' => 'AVAILABLE', 'location_id' => $src ? $this->locFromLargo($src[7])->id : $this->loc('INBOUND-AREA')->id,
                ]);
                $this->stock->log($lpn, 'RECEIVE', ['to_location_id' => $lpn->location_id, 'to_status' => 'AVAILABLE', 'ref_no' => 'SALDO LARGO', 'note' => 'Dipecah dari LPN-'.($src[0] ?? '?').' untuk SO '.$h[3]]);
                $out[$h[0]][$sku] = $lpn;
            }
        }

        return $out;
    }

    private function snapshotStock(): void
    {
        $this->as('admin');
        $seen = [];
        foreach ($this->data['lp'] as [$no, $sku, $qty, $ctn, $exp, $mfg, $rcv, $loc, $qc, $container]) {
            $item = $this->item($sku);
            $lpnNo = 'LPN-'.$no;
            if (isset($seen[$lpnNo])) $lpnNo .= '-B';
            $seen[$lpnNo] = true;
            $location = $this->locFromLargo($loc);
            $status = $qc === 'HOLD' ? 'HOLD' : ($location->code === 'INBOUND-AREA' ? 'RECEIVING' : 'AVAILABLE');
            $this->at(($this->d($rcv) ?? $this->today->copy()->subDays(30))->copy()->setTime(10, 0));
            $lpn = Lpn::create([
                'company_id' => $this->co->id, 'warehouse_id' => $this->wh->id, 'lpn_no' => $lpnNo,
                'item_id' => $item->id, 'owner_id' => $this->owner->id, 'lot_no' => $no,
                'mfg_date' => $this->d($mfg), 'exp_date' => $this->d($exp),
                'qty' => $item->catch_weight ? $ctn : $qty, 'weight_kg' => $item->catch_weight ? $qty : 0,
                'status' => $status, 'status_reason' => $status === 'HOLD' ? 'Identifikasi QC (status HOLD di LARGO)' : null,
                'location_id' => $location->id, 'pallet_no' => $container ? mb_substr($container, 0, 20) : null,
            ]);
            $this->stock->log($lpn, 'RECEIVE', ['to_location_id' => $location->id, 'to_status' => $status, 'ref_no' => 'SALDO LARGO', 'note' => 'Saldo dari LARGO, diterima '.$rcv.($container ? ', kontainer '.$container : '')]);
        }
    }

    // ===================== Inbound =====================
    private function inbound(): void
    {
        foreach ($this->data['inb'] as [$id, $po, $vendor, $vref, $container, $unit, $date, $status, $lines, $rcvs]) {
            $this->at($this->d($date)->copy()->setTime(8, 0));
            $this->as('admin');
            $items = [];
            foreach ($lines as $i => [$sku, $name, $uom, $qty]) {
                $items[] = ['number' => null, 'po_det_id' => $id.$i, 'po_line_no' => (string) $i, 'item_code' => $sku, 'item_name' => $name, 'uom_id' => $uom, 'qty' => (float) $qty, 'remark' => '', 'pi_number' => null, 'is_free' => 'NO', 'slaughterhouse' => null, 'brand_desc' => ''];
            }
            $payload = [
                'additional_information' => [['number' => '', 'doc_entry' => $id, 'vendor_ref_no' => $vref, 'remarks' => '', 'vessel' => '', 'container' => $container, 'airways_bill_number' => '', 'pesawat' => '', 'vendor_do_no' => '', 'pib_date' => '', 'pib_number' => '', 'tgl_invoice' => '', 'web_trans_id' => $id, 'web_trans_no' => $po]],
                'items' => $items, 'number' => $po, 'inbound_type' => 'Purchase Order', 'remark' => '', 'id' => '', 'source' => $this->vendCode[$vendor],
                'warehouse' => '01-IGU', 'user' => 'indogunasap', 'date' => now()->format('m/d/Y'), 'status' => 'Open', 'owner' => '01-IGU', 'obj_type' => '22',
            ];
            $this->sap->import($this->co->code, [$payload]);
            $doc = InboundDoc::where('company_id', $this->co->id)->where('sap_doc_entry', (int) $id)->first();
            if (! $rcvs) continue;

            $last = end($rcvs);
            $this->at($this->d($last[1])->copy()->setTime(10, 0));
            $this->as('inbound');
            $gate = ['Frozen' => 'DOCK-G2', 'Chill' => 'DOCK-G5', 'Dry' => 'DOCK-G11'][$unit] ?? 'DOCK-G1';
            $doc->update([
                'dock_location_id' => $this->loc($gate)->id,
                'arrival_temp' => ['Frozen' => -19.5, 'Chill' => 2.5][$unit] ?? null,
                'extra' => array_merge($doc->extra ?? [], ['receiving_largo' => array_map(fn ($r) => ['no' => $r[0], 'tanggal' => $r[1], 'surat_jalan' => $r[2], 'kendaraan' => $r[3]], $rcvs)]),
            ]);
            $doc->refresh();

            if ($status === 'Close') {
                // Riwayat: dokumen sudah selesai di LARGO dan palet sudah keluar sebelum cuplikan.
                foreach ($doc->lines()->orderBy('line_no')->get() as $k => $line) {
                    $line->update(['qty_received' => $lines[$k][4]]);
                }
                $doc->update(['status' => 'closed']);
                continue;
            }

            // Sudah diterima penuh/sebagian, menunggu ditutup (In Progress di LARGO).
            $this->as('operator');
            $created = [];
            foreach ($doc->lines()->with('item')->orderBy('line_no')->get() as $k => $line) {
                $rec = (float) $lines[$k][4];
                if ($rec <= 0) continue;
                $item = $line->item;
                $pallets = (int) min(4, max(1, ceil($rec / ($item->catch_weight ? 600 : 300))));
                for ($p = 1; $p <= $pallets; $p++) {
                    $part = round($rec / $pallets, 3);
                    $mfg = now()->copy()->subDays(20);
                    $created[] = $this->stock->receive($line, [
                        'lot_no' => 'L'.now()->format('ymd').'-'.str_pad((string) (++$this->lotSeq), 3, '0', STR_PAD_LEFT),
                        'mfg_date' => $mfg->toDateString(), 'exp_date' => $mfg->copy()->addDays($item->shelf_life_days)->toDateString(),
                        'qty' => $item->catch_weight ? max(1, (int) round($part / 20)) : $part, 'weight_kg' => $item->catch_weight ? $part : 0,
                        'temp' => $item->temp_class === 'chill' ? 2.4 : ($item->temp_class === 'frozen' ? -19.6 : null), 'pallet_no' => (string) $p,
                    ]);
                }
            }
            Carbon::setTestNow(now()->copy()->addHour());
            foreach ($created as $lpn) {
                if ($lpn->status === 'RECEIVING') {
                    $this->stock->move($lpn, $this->freeLocation($lpn), 'PUTAWAY');
                }
            }
        }
    }

    // ===================== Outbound =====================
    private function outbound(array $shipped, Carbon $realNow): void
    {
        $closeIdx = 0;
        foreach ($this->data['h'] as $n => [$id, $route, $prio, $docNo, $remark, $sapNo, $dest, $pct, $status]) {
            $this->at($realNow->copy()->setTime(3, 0)->addMinutes($n * 2));
            $this->as('admin');
            // SO SAP yang dipecah di LARGO (nomor ...-1, ...-2) memakai doc_entry yang sama; beri kunci sendiri.
            $entry = ctype_digit($sapNo) && ! preg_match('/-SOR-\d+-\d+$/', $docNo) ? $sapNo : (string) (900000000 + (int) $id);
            $items = [];
            foreach ($this->data['ln'][$id] ?? [] as $i => [$sku, $qty]) {
                $item = $this->item($sku);
                $items[] = ['so_line_no' => (string) $i, 'so_det_id' => $id.$i, 'del_no' => '', 'item_code' => $sku, 'item_name' => $item->name, 'cutting_detail' => null, 'uom_id' => $item->uom, 'qty' => (float) $qty, 'remark' => '', 'brand_desc' => '', 'grade' => $item->item_group];
            }
            $date = $this->today->format('m/d/Y');
            $payload = [
                'additional_information' => [['doc_entry' => $entry, 'vendor_ref_no' => '', 'remarks' => $remark, 'vessel' => '', 'container' => '', 'airways_bill_number' => '', 'pesawat' => '', 'vendor_do_no' => '', 'pib_date' => '', 'pib_number' => '', 'tgl_invoice' => '', 'web_trans_id' => $id, 'web_trans_no' => $docNo, 'piece' => '0', 'payment' => '']],
                'items' => $items, 'number' => $docNo, 'outbound_type' => 'Sales Order', 'user' => 'indogunasap', 'id' => '', 'warehouse' => '01-IGU', 'owner' => '01-IGU', 'destination_line_num' => null,
                'destination_code' => $this->custCode[$dest], 'destination_outlet' => $dest, 'po_date' => $date, 'delivery_date' => $date,
                'shipping_group' => $route, 'note' => $remark, 'status' => 'Open', 'priority' => ucfirst(strtolower($prio)), 'period' => now()->format('m'), 'week' => now()->format('W'), 'year' => now()->format('Y'), 'obj_type' => '17',
            ];
            $this->sap->import($this->co->code, [$payload]);
            $doc = OutboundDoc::where('company_id', $this->co->id)->where('sap_doc_entry', (int) $entry)->first();
            $picked = collect($this->data['ln'][$id] ?? [])->mapWithKeys(fn ($l) => [$l[0] => (float) $l[2]]);

            if ($status === 'Close') {
                $this->allocateExact($doc, $shipped[$id] ?? []);
                $this->runOutbound($doc, $closeIdx++ < 18 ? 'delivered' : 'loaded', fn () => true);
            } elseif ($status === 'InProgress') {
                $this->as('outbound');
                $this->stock->allocate($doc);
                $doc->refresh();
                if ($doc->status === 'open' || $picked->sum() <= 0) continue;
                // 100% di LARGO: picking dan cek selesai, menunggu loading.
                $target = $picked->every(fn ($v, $sku) => $v > 0) ? ((int) $pct === 100 ? 'checked' : 'picked') : 'picking';
                $this->runOutbound($doc, $target, fn ($pick) => ($picked[$pick->line->item->sku] ?? 0) > 0);
            }
        }
    }

    /** Alokasi ke LPN yang memang terkirim di LARGO (SO Close). */
    private function allocateExact(OutboundDoc $doc, array $lpns): void
    {
        $this->as('outbound');
        foreach ($doc->lines()->with('item')->get() as $line) {
            $lpn = $lpns[$line->item->sku] ?? null;
            if (! $lpn) continue;
            Pick::create(['outbound_line_id' => $line->id, 'lpn_id' => $lpn->id, 'qty' => $lpn->qty, 'weight_kg' => $lpn->weight_kg, 'status' => 'ALLOCATED']);
            $lpn->update(['status' => 'ALLOCATED']);
            $this->stock->log($lpn, 'STATUS', ['from_status' => 'AVAILABLE', 'to_status' => 'ALLOCATED', 'ref_no' => $doc->doc_no, 'note' => 'Alokasi FEFO']);
        }
        $doc->update(['status' => 'allocated', 'wave_no' => 'WV'.now()->format('ymd').'-'.str_pad((string) (($doc->id % 90) + 1), 2, '0', STR_PAD_LEFT)]);
    }

    private function runOutbound(OutboundDoc $doc, string $target, callable $shouldPick): void
    {
        $this->as('operator');
        Carbon::setTestNow(now()->copy()->addMinutes(40));
        $class = optional($doc->lines()->with('item')->first())->item->temp_class ?? 'frozen';
        $staging = $this->loc(['chill' => 'G5-LANTAI', 'dry' => 'G11_LANTAI_LOADING'][$class] ?? 'G2-LANTAI');
        foreach ($doc->picks()->with('lpn', 'line.item')->get() as $i => $pick) {
            if (! $shouldPick($pick)) continue;
            $this->stock->pick($pick, $pick->lpn->lpn_no, $staging, null);
        }
        if (in_array($target, ['picking', 'picked'])) return;

        $this->as('checker');
        Carbon::setTestNow(now()->copy()->addMinutes(30));
        foreach ($doc->picks()->with('lpn')->get() as $pick) {
            $this->stock->check($pick, $pick->lpn->lpn_no);
        }
        if ($target === 'checked') return;
        Carbon::setTestNow(now()->copy()->addMinutes(20));
        $this->stock->load($doc->refresh(), ['vehicle_no' => 'B '.(9000 + ($doc->id * 37) % 999).' '.['SKI', 'TXK', 'UVW', 'PFX'][$doc->id % 4], 'driver_name' => $this->users['sopir']->name, 'loading_temp' => $class === 'chill' ? 2.8 : ($class === 'dry' ? null : -18.6)]);
        if ($target === 'loaded') return;

        $this->as('sopir');
        Carbon::setTestNow(now()->copy()->addHours(3));
        $this->stock->pod($doc->refresh(), 'Penerima outlet', null);
    }

    // ===================== Helpers =====================
    private function at(Carbon $t): void { Carbon::setTestNow($t); }
    private function as(string $role): void { Auth::setUser($this->users[$role]); }
    private function loc(string $code): Location { return Location::where('warehouse_id', $this->wh->id)->where('code', $code)->firstOrFail(); }
    private function item(string $sku): Item { return Item::where('company_id', $this->co->id)->where('sku', $sku)->firstOrFail(); }

    /** Tanggal LARGO dd/mm/yyyy → Carbon (digeser ke hari ini bila perlu). "-" → null. */
    private function d(?string $s): ?Carbon
    {
        if (! $s || ! preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s, $m)) return null;
        $y = (int) $m[3];
        if ($y < 100) $y += 2000;
        if ($y < 2000 || ! checkdate((int) $m[2], (int) $m[1], $y)) return null;

        return Carbon::create($y, (int) $m[2], (int) $m[1])->startOfDay()->addDays($this->shift);
    }

    private function freeLocation(Lpn $lpn): Location
    {
        $item = $lpn->item;
        $zone = strtoupper($item->temp_class);
        $q = Location::where('warehouse_id', $this->wh->id)->where('zone', $zone)->whereIn('type', ['rack', 'bunker'])
            ->when(! $item->halal, fn ($x) => $x->where('halal_only', false))
            ->withCount(['lpns as used' => fn ($l) => $l->whereIn('status', array_merge(Lpn::ON_HAND, ['RECEIVING']))])
            ->orderBy('code')->get()->first(fn ($l) => $l->used < $l->capacity);

        return $q ?? Location::where('warehouse_id', $this->wh->id)->where('zone', $zone)->where('type', '!=', 'staging')->orderBy('code')->firstOrFail();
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
