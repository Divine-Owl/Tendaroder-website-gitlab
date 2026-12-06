<?php

use App\Enums\CatalogItemType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The catalogue becomes vendor-owned (owner decision 2026-11-09).
 *
 * The business no longer sells only tents: a vendor files its own items — a
 * sound system, a catering package — and the catalogue shows them under a
 * category with the vendor's name on the card. The order then carries either a
 * package (the item's size) or a single item (one thing at one price).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_items', function (Blueprint $table) {
            // The supplier that owns the item. Null is a company-owned item —
            // the tents the business owns outright — so the column cannot be
            // required.
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            // The tab the item sits under. Null until the vendor or the
            // Manager files it; an unfiled item still reaches "Semua".
            $table->foreignId('category_id')->nullable()->constrained('catalog_categories')->nullOnDelete();
            // 'paket' prices through its packages; 'satuan' prices through
            // `harga` below. The default keeps every existing row — a tent
            // with sizes — exactly what it was.
            $table->enum('jenis', CatalogItemType::cases())
                ->default(CatalogItemType::Paket->value)
                ->index();
            // The single item's price, a whole rupiah amount. Null on a
            // package item: its money lives in its packages.
            $table->unsignedBigInteger('harga')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            // A line ordered a la carte names the item itself; a package line
            // keeps naming its package. Both are snapshots' subjects, never
            // their price: `harga_contoh` stays the figure the customer saw.
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catalog_item_id');
        });

        Schema::table('catalog_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['jenis', 'harga']);
        });
    }
};
