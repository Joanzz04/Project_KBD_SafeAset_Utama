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

    private function addForeignKeyColumn(
        Blueprint $table,
        string $name,
        string $refTable,
        string $refColumn,
        bool $nullable = true,
        bool $cascade = false
    ): void {
        [$kind, $size, $unsigned] = $this->detectType($refTable, $refColumn);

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

        $fk = $table->foreign($name)->references($refColumn)->on($refTable);
        if ($cascade) {
            $fk->cascadeOnDelete();
        }
    }

    public function up(): void
    {
        Schema::create('transaction_documents', function (Blueprint $table) {
            $table->id();

            $this->addForeignKeyColumn($table, 'transaction_id', 'transactions', 'id', false, true);

            $table->string('type');
            $table->string('file_path');

            $this->addForeignKeyColumn($table, 'uploaded_by', 'users', 'id', false, false);

            $table->string('status')->default('PENDING');

            $this->addForeignKeyColumn($table, 'verified_by', 'users', 'id', true, false);

            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['transaction_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_documents');
    }
};