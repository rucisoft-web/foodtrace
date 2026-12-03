<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\InboundDoc;
use App\Models\OutboundDoc;
use App\Models\SapMessage;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SapApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Contoh SAP asli berasal dari 01-IGU; dipakai apa adanya.
        config(['foodtrace.sap_tokens' => ['01-IGU' => 'tok-igu', '08-SARKUL' => 'tok-sarkul']]);
        $igu = Company::create(['code' => '01-IGU', 'name' => 'PT Indoguna Utama']);
        Warehouse::create(['company_id' => $igu->id, 'code' => 'IGU-WH', 'name' => 'Gudang IGU']);
        $sk = Company::create(['code' => '08-SARKUL', 'name' => 'PT Sarana Kulina Inti Sejahtera']);
        Warehouse::create(['company_id' => $sk->id, 'code' => 'JKT', 'name' => 'Gudang Jakarta']);
    }

    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/fixtures/$name")), true);
    }

    public function test_rejects_missing_token(): void
    {
        $this->postJson('/api/v1/sap/documents', [])->assertStatus(401);
    }

    public function test_imports_sales_order_sample(): void
    {
        $this->withToken('tok-igu')->postJson('/api/v1/sap/documents', $this->fixture('SOR-261206082.json'))
            ->assertOk()->assertJsonPath('results.0.result', 'created');

        $doc = OutboundDoc::with('lines.item', 'customer')->firstOrFail();
        $this->assertSame('SOR-261206082', $doc->doc_no);
        $this->assertSame(612106209, (int) $doc->sap_doc_entry);
        $this->assertSame('2026-12-03', $doc->delivery_date->toDateString());
        $this->assertSame('UTARA 2B', $doc->shipping_group);
        $this->assertSame('PS0352', $doc->customer->code);
        $this->assertSame('PT ANUGERAH ANTARI SEJAHTERA', $doc->customer->name);
        $this->assertSame('DNO5LER002', $doc->lines[0]->item->sku);
        $this->assertEquals(75.0, (float) $doc->lines[0]->qty_ordered);
        $this->assertSame('3057425', $doc->lines[0]->sap_line_id);
    }

    public function test_imports_purchase_order_sample(): void
    {
        $this->withToken('tok-igu')->postJson('/api/v1/sap/inbound-docs', $this->fixture('POR-261200015.json'))
            ->assertOk()->assertJsonPath('results.0.result', 'created');

        $doc = InboundDoc::with('lines.item', 'vendor')->firstOrFail();
        $this->assertSame('POR-261200015', $doc->po_number);
        $this->assertSame('2027-02-01', $doc->eta->toDateString());
        $this->assertSame('VI0155', $doc->vendor->code);
        $this->assertSame('IGU23-2026/AUSF', $doc->vendor_ref);
        $this->assertSame('HPL2POL001', $doc->lines[0]->item->sku);
        $this->assertEquals(7000.0, (float) $doc->lines[0]->qty_ordered);
        $this->assertFalse($doc->lines[0]->is_free);
    }

    public function test_same_payload_twice_is_idempotent(): void
    {
        $payload = $this->fixture('SOR-261206082.json');
        $this->withToken('tok-igu')->postJson('/api/v1/sap/documents', $payload)->assertOk();
        $this->withToken('tok-igu')->postJson('/api/v1/sap/documents', $payload)->assertOk()->assertJsonPath('results.0.result', 'duplicate');

        $this->assertSame(1, OutboundDoc::count());
        $this->assertSame(1, SapMessage::where('status', 'duplicate')->count());
    }

    public function test_changed_payload_updates_open_document(): void
    {
        $payload = $this->fixture('SOR-261206082.json');
        $this->withToken('tok-igu')->postJson('/api/v1/sap/documents', $payload)->assertOk();
        $payload[0]['items'][0]['qty'] = 90.0;
        $this->withToken('tok-igu')->postJson('/api/v1/sap/documents', $payload)->assertOk()->assertJsonPath('results.0.result', 'updated');

        $this->assertSame(1, OutboundDoc::count());
        $this->assertEquals(90.0, (float) OutboundDoc::first()->lines()->first()->qty_ordered);
    }

    public function test_document_for_another_company_is_rejected(): void
    {
        $this->withToken('tok-sarkul')->postJson('/api/v1/sap/documents', $this->fixture('SOR-261206082.json'))
            ->assertStatus(207)->assertJsonPath('results.0.result', 'error');
        $this->assertSame(0, OutboundDoc::count());
        $this->assertSame(1, SapMessage::where('status', 'error')->count());
    }
}
