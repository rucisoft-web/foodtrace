<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur inti FoodTrace. Setiap catatan operasional membawa company_id
 * (dan warehouse_id bila relevan) supaya satu instalasi bisa melayani
 * banyak perusahaan grup secara bertahap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();          // kode SAP, mis. 08-SARKUL
            $t->string('name');
            $t->string('business_type', 20)->default('distributor'); // distributor|retail|resto
            $t->string('city')->nullable();
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('code', 20);
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('timezone', 40)->default('Asia/Jakarta');
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('owners', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('code', 20);
            $t->string('name');
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('code', 30);
            $t->string('name');
            $t->string('type', 10);                   // customer|vendor
            $t->string('segment', 30)->nullable();     // hotel, resto, retail, importir, ...
            $t->string('city')->nullable();
            $t->string('address')->nullable();
            $t->unsignedSmallInteger('min_shelf_days')->default(0); // sisa umur simpan minimum
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('sku', 40);
            $t->string('name');
            $t->string('item_group', 40)->nullable();
            $t->string('country', 40)->nullable();
            $t->string('temp_class', 10)->default('frozen'); // chill|frozen|dry
            $t->decimal('temp_min', 5, 1)->nullable();
            $t->decimal('temp_max', 5, 1)->nullable();
            $t->string('uom', 10)->default('KG');      // KG|LBS|CTN|PCS
            $t->boolean('catch_weight')->default(true);
            $t->boolean('halal')->default(true);
            $t->unsignedSmallInteger('shelf_life_days')->default(365);
            $t->foreignId('parent_item_id')->nullable(); // asal produk potong
            $t->timestamps();
            $t->unique(['company_id', 'sku']);
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('code', 30);
            $t->string('zone', 10);                    // CHILL|FROZEN|DRY|DOCK|STAGING|QC
            $t->string('type', 12)->default('rack');   // rack|pickface|bunker|dock|staging|qc
            $t->unsignedSmallInteger('capacity')->default(1); // palet
            $t->boolean('halal_only')->default(true);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['warehouse_id', 'code']);
        });

        Schema::create('inbound_docs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('doc_no', 40);                  // RCV-...
            $t->string('source', 10)->default('sap');
            $t->unsignedBigInteger('sap_doc_entry')->nullable();
            $t->string('po_number', 40)->nullable();
            $t->foreignId('vendor_id')->nullable()->constrained('partners');
            $t->foreignId('owner_id')->nullable()->constrained('owners');
            $t->date('doc_date')->nullable();
            $t->date('eta')->nullable();
            $t->string('container_no', 40)->nullable();
            $t->string('pib_no', 40)->nullable();
            $t->string('vendor_ref', 60)->nullable();
            $t->foreignId('dock_location_id')->nullable()->constrained('locations');
            $t->decimal('arrival_temp', 5, 1)->nullable();
            $t->string('status', 15)->default('open'); // open|receiving|putaway|closed
            $t->json('extra')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'doc_no']);
            $t->unique(['company_id', 'sap_doc_entry', 'source']);
        });

        Schema::create('inbound_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inbound_doc_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('line_no');
            $t->string('sap_line_id', 40)->nullable();
            $t->foreignId('item_id')->constrained();
            $t->decimal('qty_ordered', 12, 3);
            $t->decimal('qty_received', 12, 3)->default(0);
            $t->string('uom', 10)->default('KG');
            $t->string('slaughterhouse', 60)->nullable();
            $t->boolean('is_free')->default(false);
            $t->timestamps();
        });

        Schema::create('outbound_docs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('doc_no', 40);                  // SO SAP
            $t->string('source', 10)->default('sap');
            $t->unsignedBigInteger('sap_doc_entry')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained('partners');
            $t->date('doc_date')->nullable();
            $t->date('delivery_date')->nullable();
            $t->string('shipping_group', 40)->nullable(); // rute
            $t->string('destination_code', 40)->nullable();
            $t->string('wave_no', 30)->nullable();
            $t->string('status', 15)->default('open'); // open|allocated|picking|picked|checked|loaded|delivered
            $t->string('vehicle_no', 20)->nullable();
            $t->string('driver_name', 60)->nullable();
            $t->decimal('loading_temp', 5, 1)->nullable();
            $t->string('pod_name', 60)->nullable();
            $t->timestamp('pod_at')->nullable();
            $t->string('pod_note')->nullable();
            $t->json('extra')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'doc_no']);
            $t->unique(['company_id', 'sap_doc_entry', 'source']);
        });

        Schema::create('outbound_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('outbound_doc_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('line_no');
            $t->string('sap_line_id', 40)->nullable();
            $t->foreignId('item_id')->constrained();
            $t->decimal('qty_ordered', 12, 3);
            $t->decimal('qty_picked', 12, 3)->default(0);
            $t->string('uom', 10)->default('KG');
            $t->string('cutting_detail')->nullable();
            $t->timestamps();
        });

        Schema::create('lpns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('lpn_no', 30);
            $t->foreignId('item_id')->constrained();
            $t->foreignId('owner_id')->nullable()->constrained('owners');
            $t->string('lot_no', 40);
            $t->date('mfg_date')->nullable();
            $t->date('exp_date')->nullable();
            $t->decimal('qty', 12, 3);                 // karton / pcs
            $t->decimal('weight_kg', 12, 3)->default(0); // berat aktual
            // RECEIVING|AVAILABLE|ALLOCATED|PICKED|HOLD|DAMAGE|SHIPPED
            $t->string('status', 12)->default('RECEIVING');
            $t->string('status_reason')->nullable();
            $t->foreignId('location_id')->nullable()->constrained('locations');
            $t->foreignId('inbound_line_id')->nullable()->constrained('inbound_lines');
            $t->decimal('received_temp', 5, 1)->nullable();
            $t->string('pallet_no', 20)->nullable();
            $t->foreignId('parent_lpn_id')->nullable(); // hasil pecah / potong
            $t->timestamps();
            $t->unique(['company_id', 'lpn_no']);
            $t->index(['item_id', 'status', 'exp_date']);
        });

        Schema::create('picks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('outbound_line_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lpn_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->decimal('weight_kg', 12, 3)->default(0);
            $t->string('tote_no', 20)->nullable();
            $t->string('status', 12)->default('ALLOCATED'); // ALLOCATED|PICKED|CHECKED|LOADED
            $t->foreignId('picked_by')->nullable()->constrained('users');
            $t->timestamp('picked_at')->nullable();
            $t->foreignId('checked_by')->nullable()->constrained('users');
            $t->timestamp('checked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('lpn_id')->constrained();
            $t->string('type', 12); // RECEIVE|PUTAWAY|MOVE|PICK|CHECK|LOAD|ADJUST|STATUS|SPLIT|COUNT
            $t->foreignId('from_location_id')->nullable()->constrained('locations');
            $t->foreignId('to_location_id')->nullable()->constrained('locations');
            $t->decimal('qty', 12, 3)->default(0);
            $t->decimal('weight_kg', 12, 3)->default(0);
            $t->string('from_status', 12)->nullable();
            $t->string('to_status', 12)->nullable();
            $t->string('ref_no', 40)->nullable();
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['lpn_id', 'created_at']);
        });

        Schema::create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('count_no', 30)->unique();
            $t->string('zone', 10)->nullable();
            $t->string('status', 12)->default('counting'); // counting|submitted|approved|rejected
            $t->foreignId('counted_by')->nullable()->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_count_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $t->foreignId('location_id')->constrained();
            $t->foreignId('lpn_id')->nullable()->constrained();
            $t->decimal('system_qty', 12, 3)->default(0);
            $t->decimal('counted_qty', 12, 3)->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('temperature_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('point', 20);                   // RECEIVING|LOADING|ROOM
            $t->string('ref_no', 40)->nullable();
            $t->decimal('temp', 5, 1);
            $t->boolean('out_of_range')->default(false);
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('device_code', 40)->unique();
            $t->string('name')->nullable();
            $t->string('printer_ip', 45)->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sap_messages', function (Blueprint $t) {
            $t->id();
            $t->string('company_code', 20)->index();
            $t->string('direction', 3);                // IN|OUT
            $t->string('doc_type', 20);                // SO|PO|GR|GI|ADJ
            $t->string('doc_key', 60);                 // obj_type:doc_entry
            $t->string('payload_hash', 64);
            $t->json('payload');
            $t->string('status', 12)->default('ok');   // ok|duplicate|error|pending
            $t->text('message')->nullable();
            $t->unsignedSmallInteger('attempts')->default(1);
            $t->timestamps();
            $t->index(['company_code', 'doc_key']);
        });
    }

    public function down(): void
    {
        foreach (['sap_messages', 'devices', 'temperature_logs', 'stock_count_lines', 'stock_counts', 'stock_movements', 'picks', 'lpns', 'outbound_lines', 'outbound_docs', 'inbound_lines', 'inbound_docs', 'locations', 'items', 'partners', 'owners', 'warehouses', 'companies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
