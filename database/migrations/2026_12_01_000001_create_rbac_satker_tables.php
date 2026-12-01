<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 50)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status', 20)->default('aktif')->after('password');
            }
        });

        // Backfill username for existing users so every account has a valid unique username.
        $existingUsers = DB::table('users')->whereNull('username')->get(['id', 'email']);
        $usedUsernames = DB::table('users')->whereNotNull('username')->pluck('username')->all();

        foreach ($existingUsers as $user) {
            $base = Str::slug(Str::before((string) $user->email, '@'), '_');
            if ($base === '') {
                $base = 'user_'.$user->id;
            }

            $candidate = Str::limit($base, 40, '');
            $suffix = 1;
            while (in_array($candidate, $usedUsernames, true)) {
                $candidate = Str::limit($base, 35, '').'_'.$suffix;
                $suffix++;
            }

            $usedUsernames[] = $candidate;
            DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
        }

        if (! Schema::hasTable('karyawans')) {
            Schema::create('karyawans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->string('nip', 30)->nullable()->unique();
                $table->string('nama', 120);
                $table->string('no_hp', 25)->nullable();
                $table->string('jabatan_fungsional', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('satkers')) {
            Schema::create('satkers', function (Blueprint $table) {
                $table->id();
                $table->string('kode_satker', 20)->unique();
                $table->string('nama_satker', 120);
                $table->string('jenis_satker', 30)->default('UPT');
                $table->text('deskripsi')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'kode_role')) {
                $table->string('kode_role', 30)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('roles', 'jenjang')) {
                $table->unsignedTinyInteger('jenjang')->default(3)->after('kode_role');
            }
            if (! Schema::hasColumn('roles', 'scope_data')) {
                $table->string('scope_data', 20)->default('satker_sendiri')->after('jenjang');
            }
            if (! Schema::hasColumn('roles', 'deskripsi')) {
                $table->text('deskripsi')->nullable()->after('scope_data');
            }
        });

        if (! Schema::hasTable('user_role_satkers')) {
            Schema::create('user_role_satkers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('satker_id')->constrained('satkers')->cascadeOnDelete();
                $table->json('custom_permissions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['user_id', 'role_id', 'satker_id'], 'user_role_satker_unique');
            });
        }

        Schema::table('assets', function (Blueprint $table) {
            if (! Schema::hasColumn('assets', 'satker_id')) {
                $table->foreignId('satker_id')->nullable()->after('lokasi_id')->constrained('satkers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('assets', 'satker_id')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('satker_id');
            });
        }

        Schema::dropIfExists('user_role_satkers');

        Schema::table('roles', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['kode_role', 'jenjang', 'scope_data', 'deskripsi'],
                fn (string $column): bool => Schema::hasColumn('roles', $column)
            ));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('satkers');
        Schema::dropIfExists('karyawans');

        Schema::table('users', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['username', 'status'],
                fn (string $column): bool => Schema::hasColumn('users', $column)
            ));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
