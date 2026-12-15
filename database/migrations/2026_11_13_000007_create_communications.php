<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('audience', 20);
            $table->string('status', 20)->default('draft');
            $table->json('channels');
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'published_at'], 'announcements_status_index');
        });
        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['school_id', 'announcement_id', 'user_id'], 'announcement_reads_scope_unique');
        });
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'announcement_id', 'user_id', 'channel'], 'notification_deliveries_scope_unique');
        });

        $now = now();
        foreach ([
            'communications.view' => ['Ver comunicaciones', 'Comunicaciones'],
            'communications.manage' => ['Gestionar comunicaciones', 'Comunicaciones'],
        ] as $key => [$name, $group]) {
            DB::table('permissions')->updateOrInsert(['key' => $key], ['name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            $roles = $key === 'communications.view' ? ['admin', 'secretaria', 'docente', 'apoderado'] : ['admin', 'secretaria'];
            foreach (DB::table('roles')->whereIn('slug', $roles)->pluck('id') as $roleId) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('key', ['communications.view', 'communications.manage'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
    }
};
