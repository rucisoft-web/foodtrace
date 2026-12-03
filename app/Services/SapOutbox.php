<?php

namespace App\Services;

use App\Models\InboundDoc;
use App\Models\OutboundDoc;
use App\Models\SapMessage;

/**
 * Pesan keluar ke SAP (GR/GI). Pada tahap ini pesan disimpan dengan status
 * "pending" dan diambil SAP lewat GET /api/v1/sap/goods-issues dan
 * /goods-receipts (pola tarik), sesuai rancangan sistem.
 */
class SapOutbox
{
    public function goodsIssue(OutboundDoc $doc): SapMessage
    {
        $doc->loadMissing('lines.item', 'lines.picks.lpn');
        $payload = [
            'company_code' => $doc->warehouse->company->code,
            'base_obj_type' => 17,
            'base_doc_entry' => $doc->sap_doc_entry,
            'so_number' => $doc->doc_no,
            'posting_date' => now()->format('m/d/Y'),
            'lines' => $doc->lines->map(fn ($l) => [
                'so_line_no' => $l->line_no,
                'item_code' => $l->item->sku,
                'quantity' => (float) $l->qty_picked,
                'batches' => $l->picks->map(fn ($p) => ['batch' => $p->lpn->lot_no, 'lpn' => $p->lpn->lpn_no, 'qty' => (float) $p->qty, 'weight_kg' => (float) $p->weight_kg])->values(),
            ])->values(),
        ];

        return $this->store($payload['company_code'], 'GI', '17:'.$doc->sap_doc_entry, $payload);
    }

    public function goodsReceipt(InboundDoc $doc): SapMessage
    {
        $doc->loadMissing('lines.item', 'lines.lpns');
        $payload = [
            'company_code' => $doc->warehouse->company->code,
            'base_obj_type' => 22,
            'base_doc_entry' => $doc->sap_doc_entry,
            'po_number' => $doc->po_number,
            'posting_date' => now()->format('m/d/Y'),
            'lines' => $doc->lines->map(fn ($l) => [
                'po_line_no' => $l->line_no,
                'item_code' => $l->item->sku,
                'quantity' => (float) $l->qty_received,
                'batches' => $l->lpns->map(fn ($p) => ['batch' => $p->lot_no, 'lpn' => $p->lpn_no, 'exp_date' => optional($p->exp_date)->format('m/d/Y'), 'qty' => (float) $p->qty, 'weight_kg' => (float) $p->weight_kg])->values(),
            ])->values(),
        ];

        return $this->store($payload['company_code'], 'GR', '22:'.$doc->sap_doc_entry, $payload);
    }

    private function store(string $company, string $type, string $key, array $payload): SapMessage
    {
        return SapMessage::create([
            'company_code' => $company,
            'direction' => 'OUT',
            'doc_type' => $type,
            'doc_key' => $key,
            'payload_hash' => hash('sha256', json_encode($payload)),
            'payload' => $payload,
            'status' => 'pending',
            'message' => 'Menunggu diambil SAP',
        ]);
    }
}
