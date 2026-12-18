<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cabang kini diambil dari kolom "NAMA CABANG / WILAYAH" pada data Excel
 * dan disimpan langsung per kendaraan. Satu loket di data bisa melayani
 * beberapa cabang, sehingga cabang tidak lagi diturunkan dari loket.
 * Loket tetap disimpan sebagai atribut kendaraan, tanpa menu tersendiri.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('document_upload_rows', function (Blueprint $table) {
            $table->string('nama_cabang')->nullable()->after('nama_po');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id')->comment('FK ke branches (Nama Cabang / Wilayah)');
            $table->unsignedBigInteger('counter_id')->nullable()->change();

            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('branch_id');
        });

        Schema::table('counters', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->change();
        });

        // Lepaskan loket dari cabang contoh bawaan seeder lama, lalu hapus cabang contoh tersebut.
        $dummyBranchIds = DB::table('branches')->whereIn('code', ['B01', 'B02', 'B03'])->pluck('id');
        if ($dummyBranchIds->isNotEmpty()) {
            DB::table('counters')->whereIn('branch_id', $dummyBranchIds)->update(['branch_id' => null]);
            DB::table('counters')
                ->whereIn('code', ['C01-01', 'C01-02', 'C02-01', 'C03-01'])
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('vehicles')->whereColumn('vehicles.counter_id', 'counters.id'))
                ->delete();
            DB::table('branches')->whereIn('id', $dummyBranchIds)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropIndex(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('document_upload_rows', function (Blueprint $table) {
            $table->dropColumn('nama_cabang');
        });
    }
};
