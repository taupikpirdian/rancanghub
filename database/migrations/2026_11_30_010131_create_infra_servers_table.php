<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('infra_servers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 150);
            $table->string('type', 30)->index();
            $table->foreignId('infra_source_id')->nullable()->constrained('infra_sources')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('infra_servers')->restrictOnDelete();
            $table->string('hostname')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('management_ip', 45)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('operating_system', 150)->nullable();
            $table->string('external_reference', 150)->nullable();
            $table->string('cpu_model', 150)->nullable();
            $table->decimal('cpu_cores', 10, 2)->nullable();
            $table->unsignedBigInteger('ram_mb')->nullable();
            $table->decimal('storage_gb', 14, 2)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('infra_servers');
    }
};
