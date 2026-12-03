<?php

namespace App\Services;

use App\Models\InboundLine;
use App\Models\Item;
use App\Models\Location;
use App\Models\Lpn;
use App\Models\OutboundDoc;
use App\Models\Pick;
use App\Models\StockMovement;
use App\Models\TemperatureLog;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Semua perubahan stok lewat kelas ini, dan setiap perubahan mencatat
 * satu baris stock_movements (jejak audit dan dasar lacak lot).
 */
class StockService
{
    public function log(Lpn $lpn, string $type, array $extra = []): StockMovement
    {
        return StockMovement::create(array_merge([
            'company_id' => $lpn->company_id,
            'lpn_id' => $lpn->id,
            'type' => $type,
            'qty' => $lpn->qty,
            'weight_kg' => $lpn->weight_kg,
            'user_id' => auth()->id(),
        ], $extra));
    }

    public function nextLpnNo(int $companyId): string
    {
        $prefix = 'LPN'.now()->format('ymd');
        $last = Lpn::where('company_id', $companyId)->where('lpn_no', 'like', $prefix.'%')->max('lpn_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** Tally: satu palet = satu LPN (1 SKU + 1 lot). Suhu di luar batas → HOLD. */
    public function receive(InboundLine $line, array $data): Lpn
    {
        return DB::transaction(function () use ($line, $data) {
            $doc = $line->doc;
            $item = $line->item;
            $temp = isset($data['temp']) && $data['temp'] !== '' ? (float) $data['temp'] : $doc->arrival_temp;
            $tempOk = $item->isTempOk($temp !== null ? (float) $temp : null);

            $lpn = Lpn::create([
                'company_id' => $doc->company_id,
                'warehouse_id' => $doc->warehouse_id,
                'lpn_no' => $data['lpn_no'] ?? $this->nextLpnNo($doc->company_id),
                'item_id' => $item->id,
                'owner_id' => $doc->owner_id,
                'lot_no' => $data['lot_no'],
                'mfg_date' => $data['mfg_date'] ?? null,
                'exp_date' => $data['exp_date'] ?? null,
                'qty' => $data['qty'],
                'weight_kg' => $data['weight_kg'] ?? 0,
                'status' => $tempOk ? 'RECEIVING' : 'HOLD',
                'status_reason' => $tempOk ? null : 'Suhu terima '.$temp.' °C di luar batas '.$item->tempRange(),
                'location_id' => $doc->dock_location_id,
                'inbound_line_id' => $line->id,
                'received_temp' => $temp,
                'pallet_no' => $data['pallet_no'] ?? null,
            ]);

            $line->increment('qty_received', $item->catch_weight ? (float) ($data['weight_kg'] ?? 0) : (float) $data['qty']);
            if ($doc->status === 'open') {
                $doc->update(['status' => 'receiving']);
            }
            if ($temp !== null) {
                TemperatureLog::create(['warehouse_id' => $doc->warehouse_id, 'point' => 'RECEIVING', 'ref_no' => $lpn->lpn_no, 'temp' => $temp, 'out_of_range' => ! $tempOk, 'user_id' => auth()->id()]);
            }
            $this->log($lpn, 'RECEIVE', ['to_location_id' => $lpn->location_id, 'to_status' => $lpn->status, 'ref_no' => $doc->doc_no, 'note' => $tempOk ? null : $lpn->status_reason]);

            return $lpn;
        });
    }

    /** Putaway atau pindah lokasi. */
    public function move(Lpn $lpn, Location $to, string $type = 'MOVE', ?string $ref = null): Lpn
    {
        if ($lpn->location_id === $to->id) {
            throw new RuntimeException('LPN sudah berada di lokasi '.$to->code.'.');
        }
        if (in_array($lpn->status, ['SHIPPED'], true)) {
            throw new RuntimeException('LPN sudah terkirim.');
        }
        $item = $lpn->item;
        if (in_array($to->zone, ['CHILL', 'FROZEN'], true) && strtoupper($item->temp_class) !== $to->zone) {
            throw new RuntimeException("Zona lokasi {$to->zone} tidak sesuai kelas suhu barang ".strtoupper($item->temp_class).'.');
        }
        if ($to->halal_only && ! $item->halal) {
            throw new RuntimeException('Barang non-halal tidak boleh ditempatkan di lokasi halal '.$to->code.'.');
        }

        return DB::transaction(function () use ($lpn, $to, $type, $ref) {
            $from = $lpn->location_id;
            $fromStatus = $lpn->status;
            $lpn->location_id = $to->id;
            if ($type === 'PUTAWAY' && $lpn->status === 'RECEIVING') {
                $lpn->status = 'AVAILABLE';
            }
            $lpn->save();
            $this->log($lpn, $type, ['from_location_id' => $from, 'to_location_id' => $to->id, 'from_status' => $fromStatus, 'to_status' => $lpn->status, 'ref_no' => $ref]);

            if ($type === 'PUTAWAY' && $lpn->inboundLine) {
                $doc = $lpn->inboundLine->doc;
                $pending = Lpn::whereIn('inbound_line_id', $doc->lines()->pluck('id'))->where('status', 'RECEIVING')->count();
                if ($pending === 0 && $doc->status === 'receiving') {
                    $doc->update(['status' => 'putaway']);
                }
            }

            return $lpn;
        });
    }

    public function changeStatus(Lpn $lpn, string $status, ?string $reason): Lpn
    {
        $allowed = ['AVAILABLE', 'HOLD', 'DAMAGE'];
        if (! in_array($status, $allowed, true)) {
            throw new RuntimeException('Status tidak dikenal.');
        }
        if (in_array($lpn->status, ['ALLOCATED', 'PICKED', 'SHIPPED'], true)) {
            throw new RuntimeException('LPN sedang dipakai untuk pengiriman; batalkan alokasi dahulu.');
        }
        $from = $lpn->status;
        $lpn->update(['status' => $status, 'status_reason' => $status === 'AVAILABLE' ? null : $reason]);
        $this->log($lpn, 'STATUS', ['from_status' => $from, 'to_status' => $status, 'note' => $reason]);

        return $lpn;
    }

    /** Blokir seluruh LPN satu lot (recall). */
    public function holdLot(int $companyId, string $lotNo, string $reason): int
    {
        $count = 0;
        foreach (Lpn::where('company_id', $companyId)->where('lot_no', $lotNo)->whereIn('status', ['AVAILABLE', 'RECEIVING'])->get() as $lpn) {
            $from = $lpn->status;
            $lpn->update(['status' => 'HOLD', 'status_reason' => 'RECALL: '.$reason]);
            $this->log($lpn, 'STATUS', ['from_status' => $from, 'to_status' => 'HOLD', 'note' => 'RECALL: '.$reason]);
            $count++;
        }

        return $count;
    }

    /**
     * Alokasi FEFO: ambil LPN Available dengan kedaluwarsa terdekat yang
     * masih memenuhi sisa umur simpan minimum pelanggan.
     *
     * @return array{allocated: int, short: array<string, float>}
     */
    public function allocate(OutboundDoc $doc): array
    {
        return DB::transaction(function () use ($doc) {
            $minDays = (int) ($doc->customer->min_shelf_days ?? 0);
            $minExp = now()->startOfDay()->addDays($minDays)->toDateString();
            $allocated = 0;
            $short = [];

            foreach ($doc->lines as $line) {
                $item = $line->item;
                $need = (float) $line->qty_ordered - (float) $line->picks()->sum($item->catch_weight ? 'weight_kg' : 'qty');
                if ($need <= 0) {
                    continue;
                }
                $candidates = Lpn::where('company_id', $doc->company_id)
                    ->where('warehouse_id', $doc->warehouse_id)
                    ->where('item_id', $item->id)
                    ->where('status', 'AVAILABLE')
                    ->where(fn ($q) => $q->whereNull('exp_date')->orWhere('exp_date', '>=', $minExp))
                    ->orderBy('exp_date')->orderBy('id')
                    ->lockForUpdate()->get();

                foreach ($candidates as $lpn) {
                    if ($need <= 0) {
                        break;
                    }
                    $have = $item->catch_weight ? (float) $lpn->weight_kg : (float) $lpn->qty;
                    if ($have - $need > 0.0005 && $have > 0) {
                        // Sama seperti LARGO: ambil sebagian palet. Sisa tetap di LPN induk.
                        $lpn = $this->split($lpn, $need, $doc->doc_no);
                        $have = $need;
                    }
                    Pick::create([
                        'outbound_line_id' => $line->id,
                        'lpn_id' => $lpn->id,
                        'qty' => $lpn->qty,
                        'weight_kg' => $lpn->weight_kg,
                        'status' => 'ALLOCATED',
                    ]);
                    $lpn->update(['status' => 'ALLOCATED']);
                    $this->log($lpn, 'STATUS', ['from_status' => 'AVAILABLE', 'to_status' => 'ALLOCATED', 'ref_no' => $doc->doc_no, 'note' => 'Alokasi FEFO']);
                    $need -= $have;
                    $allocated++;
                }
                if ($need > 0) {
                    $short[$item->sku] = round($need, 3);
                }
            }

            if ($allocated > 0 && $doc->status === 'open') {
                $doc->update(['status' => 'allocated', 'wave_no' => $doc->wave_no ?: 'WV'.now()->format('ymd').'-'.str_pad((string) (($doc->id % 90) + 1), 2, '0', STR_PAD_LEFT)]);
            }

            return ['allocated' => $allocated, 'short' => $short];
        });
    }

    /**
     * Pecah LPN: buat LPN anak berisi $need (berat untuk barang catch weight,
     * jumlah untuk barang lain). Lot, tanggal, dan lokasi ikut induk.
     */
    public function split(Lpn $lpn, float $need, ?string $ref = null): Lpn
    {
        $item = $lpn->item;
        $have = $item->catch_weight ? (float) $lpn->weight_kg : (float) $lpn->qty;
        $ratio = $have > 0 ? $need / $have : 0;
        if ($item->catch_weight) {
            $weight = round($need, 3);
            $qty = (float) $lpn->qty > 0 ? min((float) $lpn->qty, max(1, round((float) $lpn->qty * $ratio))) : 0;
        } else {
            $qty = round($need, 3);
            $weight = round((float) $lpn->weight_kg * $ratio, 3);
        }
        $n = Lpn::where('parent_lpn_id', $lpn->id)->count() + 1;
        $child = $lpn->replicate(['created_at', 'updated_at']);
        $child->fill(['lpn_no' => $lpn->lpn_no.'-'.$n, 'qty' => $qty, 'weight_kg' => $weight, 'parent_lpn_id' => $lpn->id]);
        $child->save();
        $lpn->update(['qty' => max(0, (float) $lpn->qty - $qty), 'weight_kg' => max(0, round((float) $lpn->weight_kg - $weight, 3))]);
        $this->log($child, 'SPLIT', ['to_location_id' => $child->location_id, 'to_status' => $child->status, 'ref_no' => $ref, 'note' => 'Pecah dari '.$lpn->lpn_no]);
        $this->log($lpn, 'SPLIT', ['qty' => -$qty, 'weight_kg' => -$weight, 'ref_no' => $ref, 'note' => 'Sebagian dipindah ke '.$child->lpn_no]);

        return $child;
    }

    /** LPN yang dipindai cocok dengan LPN tugas, atau dengan palet induknya. */
    public function scanMatches(Lpn $lpn, string $scanned): bool
    {
        $scanned = trim($scanned);
        if ($lpn->lpn_no === $scanned) {
            return true;
        }

        return $lpn->parent_lpn_id && Lpn::whereKey($lpn->parent_lpn_id)->value('lpn_no') === $scanned;
    }

    /** Picking di handheld: scan LPN yang sesuai tugas, lalu ke staging. */
    public function pick(Pick $pick, string $scannedLpn, Location $staging, ?string $tote = null): Pick
    {
        $lpn = $pick->lpn;
        if (! $this->scanMatches($lpn, $scannedLpn)) {
            throw new RuntimeException("LPN yang dipindai ({$scannedLpn}) bukan LPN tugas ini ({$lpn->lpn_no}).");
        }
        if ($staging->type !== 'staging') {
            throw new RuntimeException('Lokasi '.$staging->code.' bukan lokasi Outbound Staging.');
        }

        return DB::transaction(function () use ($pick, $lpn, $staging, $tote) {
            $from = $lpn->location_id;
            $lpn->update(['status' => 'PICKED', 'location_id' => $staging->id]);
            $pick->update(['status' => 'PICKED', 'picked_by' => auth()->id(), 'picked_at' => now(), 'tote_no' => $tote]);
            $line = $pick->line;
            $line->increment('qty_picked', $line->item->catch_weight ? (float) $pick->weight_kg : (float) $pick->qty);
            $this->log($lpn, 'PICK', ['from_location_id' => $from, 'to_location_id' => $staging->id, 'from_status' => 'ALLOCATED', 'to_status' => 'PICKED', 'ref_no' => $line->doc->doc_no]);

            $doc = $line->doc;
            $remaining = $doc->picks()->where('picks.status', 'ALLOCATED')->count();
            $doc->update(['status' => $remaining === 0 ? 'picked' : 'picking']);

            return $pick;
        });
    }

    public function check(Pick $pick, string $scannedLpn): Pick
    {
        if (! $this->scanMatches($pick->lpn, $scannedLpn)) {
            throw new RuntimeException('LPN tidak cocok dengan hasil picking.');
        }
        if ($pick->status !== 'PICKED') {
            throw new RuntimeException('LPN ini belum dipicking atau sudah dicek.');
        }
        $pick->update(['status' => 'CHECKED', 'checked_by' => auth()->id(), 'checked_at' => now()]);
        $this->log($pick->lpn, 'CHECK', ['ref_no' => $pick->line->doc->doc_no]);
        $doc = $pick->line->doc;
        if ($doc->picks()->whereIn('picks.status', ['ALLOCATED', 'PICKED'])->count() === 0) {
            $doc->update(['status' => 'checked']);
        }

        return $pick;
    }

    /** Loading: semua LPN dokumen dimuat, suhu dicatat. GI dikirim ke SAP. */
    public function load(OutboundDoc $doc, array $data): void
    {
        DB::transaction(function () use ($doc, $data) {
            foreach ($doc->picks()->whereIn('picks.status', ['CHECKED', 'PICKED'])->get() as $pick) {
                $pick->update(['status' => 'LOADED']);
                $lpn = $pick->lpn;
                $lpn->update(['status' => 'SHIPPED', 'location_id' => null]);
                $this->log($lpn, 'LOAD', ['from_status' => 'PICKED', 'to_status' => 'SHIPPED', 'ref_no' => $doc->doc_no, 'note' => 'Kendaraan '.($data['vehicle_no'] ?? '-')]);
            }
            $doc->update([
                'status' => 'loaded',
                'vehicle_no' => $data['vehicle_no'] ?? $doc->vehicle_no,
                'driver_name' => $data['driver_name'] ?? $doc->driver_name,
                'loading_temp' => $data['loading_temp'] ?? null,
            ]);
            if (isset($data['loading_temp']) && $data['loading_temp'] !== '') {
                TemperatureLog::create(['warehouse_id' => $doc->warehouse_id, 'point' => 'LOADING', 'ref_no' => $doc->doc_no, 'temp' => $data['loading_temp'], 'out_of_range' => (float) $data['loading_temp'] > -15 && $doc->lines->contains(fn ($l) => $l->item->temp_class === 'frozen'), 'user_id' => auth()->id()]);
            }
            app(SapOutbox::class)->goodsIssue($doc);
        });
    }

    public function pod(OutboundDoc $doc, string $name, ?string $note): void
    {
        $doc->update(['status' => 'delivered', 'pod_name' => $name, 'pod_note' => $note, 'pod_at' => now()]);
    }
}
