<?php

namespace App\Services;

use App\Models\Company;
use App\Models\InboundDoc;
use App\Models\Item;
use App\Models\OutboundDoc;
use App\Models\Owner;
use App\Models\Partner;
use App\Models\SapMessage;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menerima dokumen SO (obj_type 17) dan PO (obj_type 22) dari SAP Business One
 * dalam format JSON yang sama dengan yang dikirim ke LARGO: array di level atas,
 * tanggal MM/DD/YYYY, info tambahan di additional_information[].
 *
 * Idempoten: kunci = company + obj_type + doc_entry. Payload yang sama persis
 * dicatat "duplicate"; payload berbeda memperbarui dokumen selama belum diproses.
 */
class SapImporter
{
    /** @return array<int, array{doc_no: string, result: string, message?: string}> */
    public function import(string $companyCode, array $documents): array
    {
        $company = Company::where('code', $companyCode)->firstOrFail();
        $results = [];

        foreach ($documents as $doc) {
            $docNo = $this->docNo($doc);
            $key = ($doc['obj_type'] ?? '?').':'.$this->docEntry($doc);
            $hash = hash('sha256', json_encode($doc));

            try {
                $this->assertCompany($company, $doc);
                $last = SapMessage::where('company_code', $company->code)->where('doc_key', $key)->where('direction', 'IN')->latest('id')->first();
                if ($last && $last->payload_hash === $hash && $last->status === 'ok') {
                    SapMessage::create($this->msg($company, $doc, $key, $hash, 'duplicate', 'Payload sama dengan kiriman sebelumnya, diabaikan.'));
                    $results[] = ['doc_no' => $docNo, 'result' => 'duplicate'];
                    continue;
                }

                $result = DB::transaction(fn () => match ((string) ($doc['obj_type'] ?? '')) {
                    '17' => $this->upsertSalesOrder($company, $doc),
                    '22' => $this->upsertPurchaseOrder($company, $doc),
                    default => throw new InvalidArgumentException('obj_type tidak didukung: '.($doc['obj_type'] ?? 'kosong')),
                });

                SapMessage::create($this->msg($company, $doc, $key, $hash, 'ok', $result));
                $results[] = ['doc_no' => $docNo, 'result' => $result];
            } catch (\Throwable $e) {
                SapMessage::create($this->msg($company, $doc, $key, $hash, 'error', $e->getMessage()));
                $results[] = ['doc_no' => $docNo, 'result' => 'error', 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

    public static function date(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        return Carbon::createFromFormat('!m/d/Y', trim($value))->toDateString();
    }

    private function upsertSalesOrder(Company $company, array $d): string
    {
        $warehouse = $company->warehouses()->firstOrFail();
        $existing = OutboundDoc::where('company_id', $company->id)->where('source', 'sap')->where('sap_doc_entry', $this->docEntry($d))->first();
        if ($existing && $existing->status !== 'open') {
            throw new InvalidArgumentException("SO {$existing->doc_no} sudah diproses gudang (status {$existing->status}); perubahan ditolak.");
        }
        $customer = Partner::firstOrCreate(
            ['company_id' => $company->id, 'code' => $d['destination_code'] ?? 'TANPA-KODE'],
            ['name' => $d['destination_outlet'] ?? ($d['destination_code'] ?? '-'), 'type' => 'customer']
        );
        $info = $d['additional_information'][0] ?? [];
        $doc = OutboundDoc::updateOrCreate(
            ['company_id' => $company->id, 'source' => 'sap', 'sap_doc_entry' => $this->docEntry($d)],
            [
                'warehouse_id' => $warehouse->id,
                'doc_no' => $this->docNo($d),
                'customer_id' => $customer->id,
                'doc_date' => self::date($d['po_date'] ?? null),
                'delivery_date' => self::date($d['delivery_date'] ?? null),
                'shipping_group' => $d['shipping_group'] ?? null,
                'destination_code' => $d['destination_code'] ?? null,
                'extra' => array_filter([
                    'vendor_ref_no' => $info['vendor_ref_no'] ?? null,
                    'remarks' => $info['remarks'] ?? ($d['note'] ?? null),
                    'priority' => $d['priority'] ?? null,
                    'week' => $d['week'] ?? null,
                ]),
            ]
        );
        $doc->lines()->delete();
        foreach ($d['items'] ?? [] as $i => $row) {
            $doc->lines()->create([
                'line_no' => (int) ($row['so_line_no'] ?? $i) + 1,
                'sap_line_id' => $row['so_det_id'] ?? null,
                'item_id' => $this->item($company, $row)->id,
                'qty_ordered' => (float) ($row['qty'] ?? 0),
                'uom' => $row['uom_id'] ?? 'KG',
                'cutting_detail' => $row['cutting_detail'] ?? null,
            ]);
        }

        return $existing ? 'updated' : 'created';
    }

    private function upsertPurchaseOrder(Company $company, array $d): string
    {
        $warehouse = $company->warehouses()->firstOrFail();
        $existing = InboundDoc::where('company_id', $company->id)->where('source', 'sap')->where('sap_doc_entry', $this->docEntry($d))->first();
        if ($existing && $existing->status !== 'open') {
            throw new InvalidArgumentException("PO {$existing->po_number} sudah mulai diterima (status {$existing->status}); perubahan ditolak.");
        }
        $vendor = Partner::firstOrCreate(
            ['company_id' => $company->id, 'code' => $d['source'] ?? 'TANPA-KODE'],
            ['name' => $d['source'] ?? '-', 'type' => 'vendor']
        );
        $owner = Owner::firstOrCreate(['company_id' => $company->id, 'code' => $d['owner'] ?? $company->code], ['name' => $d['owner'] ?? $company->name]);
        $info = $d['additional_information'][0] ?? [];
        $poNumber = $info['web_trans_no'] ?? $this->docNo($d);
        $doc = InboundDoc::updateOrCreate(
            ['company_id' => $company->id, 'source' => 'sap', 'sap_doc_entry' => $this->docEntry($d)],
            [
                'warehouse_id' => $warehouse->id,
                'doc_no' => $existing->doc_no ?? 'RCV-'.$poNumber,
                'po_number' => $poNumber,
                'vendor_id' => $vendor->id,
                'owner_id' => $owner->id,
                'doc_date' => self::date($d['date'] ?? null),
                'eta' => self::date($d['date'] ?? null),
                'container_no' => ($info['container'] ?? '') ?: null,
                'pib_no' => ($info['pib_number'] ?? '') ?: null,
                'vendor_ref' => ($info['vendor_ref_no'] ?? '') ?: null,
                'extra' => array_filter([
                    'remark' => $d['remark'] ?? null,
                    'vessel' => $info['vessel'] ?? null,
                    'vendor_do_no' => $info['vendor_do_no'] ?? null,
                    'pib_date' => self::date($info['pib_date'] ?? null),
                ]),
            ]
        );
        $doc->lines()->delete();
        foreach ($d['items'] ?? [] as $i => $row) {
            $doc->lines()->create([
                'line_no' => (int) ($row['po_line_no'] ?? $i) + 1,
                'sap_line_id' => $row['po_det_id'] ?? null,
                'item_id' => $this->item($company, $row)->id,
                'qty_ordered' => (float) ($row['qty'] ?? 0),
                'uom' => $row['uom_id'] ?? 'KG',
                'slaughterhouse' => $row['slaughterhouse'] ?? null,
                'is_free' => strtoupper((string) ($row['is_free'] ?? 'NO')) === 'YES',
            ]);
        }

        return $existing ? 'updated' : 'created';
    }

    private function item(Company $company, array $row): Item
    {
        if (empty($row['item_code'])) {
            throw new InvalidArgumentException('item_code kosong pada baris dokumen.');
        }
        return Item::firstOrCreate(
            ['company_id' => $company->id, 'sku' => $row['item_code']],
            ['name' => $row['item_name'] ?? $row['item_code'], 'item_group' => $row['grade'] ?? null, 'uom' => $row['uom_id'] ?? 'KG']
        );
    }

    private function assertCompany(Company $company, array $d): void
    {
        $wh = $d['warehouse'] ?? $d['owner'] ?? null;
        if ($wh && strcasecmp($wh, $company->code) !== 0) {
            throw new InvalidArgumentException("Dokumen untuk {$wh}, bukan {$company->code}.");
        }
    }

    private function docEntry(array $d): ?int
    {
        $v = Arr::get($d, 'additional_information.0.doc_entry');
        return $v !== null && $v !== '' ? (int) $v : null;
    }

    private function docNo(array $d): string
    {
        return Arr::get($d, 'additional_information.0.web_trans_no') ?: ($d['number'] ?? 'TANPA-NOMOR');
    }

    private function msg(Company $company, array $d, string $key, string $hash, string $status, string $message): array
    {
        return [
            'company_code' => $company->code,
            'direction' => 'IN',
            'doc_type' => ($d['obj_type'] ?? '') === '17' ? 'SO' : (($d['obj_type'] ?? '') === '22' ? 'PO' : '?'),
            'doc_key' => $key,
            'payload_hash' => $hash,
            'payload' => $d,
            'status' => $status,
            'message' => $message,
        ];
    }
}
