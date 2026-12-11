<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('print_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->morphs('printable');
            $table->string('document_group', 32); // nota | surat_jalan | paket
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | used | expired
            $table->string('approval_token', 16)->nullable()->unique();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['printable_type', 'printable_id', 'document_group', 'status'], 'par_printable_group_status_idx');
            $table->index(['status', 'created_at'], 'par_status_created_idx');
        });

        Schema::create('document_print_logs', function (Blueprint $table) {
            $table->id();
            $table->morphs('printable');
            $table->string('document_group', 32); // nota | surat_jalan
            $table->string('document_format', 40); // faktur_a4 | struk_thermal | surat_jalan_a4 | surat_jalan_thermal | thermal_paket
            $table->unsignedInteger('print_number')->default(1);
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approval_request_id')->nullable()->constrained('print_approval_requests')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('authorization_type', 24)->default('original'); // original | approved_request | otp_token | direct_bypass
            $table->string('reason', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('printed_at')->useCurrent();
            $table->timestamps();

            $table->index(['printable_type', 'printable_id', 'document_group', 'print_number'], 'dpl_printable_group_num_idx');
            $table->index(['printed_at'], 'dpl_printed_at_idx');
        });

        // Daftarkan 2 permission baru secara aman tanpa mereset pengaturan role eksisting di produksi
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            $newPermissions = [
                'approve_reprint_requests',
                'bypass_print_limit',
            ];

            foreach ($newPermissions as $permName) {
                Permission::firstOrCreate([
                    'name' => $permName,
                    'guard_name' => 'web',
                ]);
            }

            $ownerRole = Role::where('name', 'Owner')->where('guard_name', 'web')->first();
            if ($ownerRole) {
                $ownerRole->givePermissionTo($newPermissions);
            }

            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_print_logs');
        Schema::dropIfExists('print_approval_requests');
    }
};
