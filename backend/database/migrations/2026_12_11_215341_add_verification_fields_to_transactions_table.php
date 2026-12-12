<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function detectType(string $table, string $column): array
    {
        $col  = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$column]);
        $type = strtolower($col->Type ?? 'bigint unsigned');

        if (preg_match('/^(bigint|int|mediumint|smallint|tinyint)/', $type, $m)) {
            return ['numeric', $m[1], str_contains($type, 'unsigned')];
        }
        if (preg_match('/^(char|varchar)\((\d+)\)/', $type, $m)) {
            return ['string', (int) $m[2], false];
        }
        return ['numeric', 'bigint', true];
    }

    private function fkColumn(
        Blueprint $table,
        string $name,
        string $refTable,
        bool $nullable = true
    ): void {
        [$kind, $size, $unsigned] = $this->detectType($refTable, 'id');

        if ($kind === 'numeric') {
            $col = match ($size) {
                'bigint'    => $unsigned ? $table->unsignedBigInteger($name) : $table->bigInteger($name),
                'int'       => $unsigned ? $table->unsignedInteger($name)    : $table->integer($name),
                'mediumint' => $unsigned ? $table->unsignedMediumInteger($name) : $table->mediumInteger($name),
                'smallint'  => $unsigned ? $table->unsignedSmallInteger($name)  : $table->smallInteger($name),
                'tinyint'   => $unsigned ? $table->unsignedTinyInteger($name)   : $table->tinyInteger($name),
                default     => $table->unsignedBigInteger($name),
            };
        } else {
            $col = $table->string($name, $size);
        }

        if ($nullable) {
            $col->nullable();
        }

        $table->foreign($name)->references('id')->on($refTable);
    }

    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'verified_by')) {
                $this->fkColumn($table, 'verified_by', 'users', true);
            }
            if (!Schema::hasColumn('transactions', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
            if (!Schema::hasColumn('transactions', 'released_by')) {
                $this->fkColumn($table, 'released_by', 'users', true);
            }
            if (!Schema::hasColumn('transactions', 'released_at')) {
                $table->timestamp('released_at')->nullable();
            }
            if (!Schema::hasColumn('transactions', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'balance')) {
                $table->decimal('balance', 15, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['verified_by', 'verified_at', 'released_by', 'released_at', 'completed_at']);
        });
    }
};