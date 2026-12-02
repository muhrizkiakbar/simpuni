<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_COLUMNS = [
        ['updated_at', 'id'],
        ['state', 'updated_at', 'id'],
        ['created_at'],
        ['kecamatan_id'],
        ['kelurahan_id'],
    ];

    private const FOREIGN_KEY_INDEX_COLUMNS = [
        ['user_pelapor_id', 'id'],
        ['type_denunciation_id'],
        ['function_building_id'],
        ['address_clasification_id'],
        ['building_clasification_id'],
        ['subfunction_building_id'],
    ];

    public function up(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            foreach ($this->indexColumns() as $columns) {
                $table->index($columns);
            }
        });
    }

    public function down(): void
    {
        Schema::table('denunciations', function (Blueprint $table) {
            foreach ($this->indexColumns() as $columns) {
                $table->dropIndex($columns);
            }
        });
    }

    private function indexColumns(): array
    {
        // InnoDB already indexes these foreign keys and includes the primary key in each secondary index.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return self::INDEX_COLUMNS;
        }

        return [...self::INDEX_COLUMNS, ...self::FOREIGN_KEY_INDEX_COLUMNS];
    }
};
