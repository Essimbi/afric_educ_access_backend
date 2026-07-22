<?php

namespace Database\Seeders;

use App\Enums\AccessResult;
use App\Enums\BadgeStatus;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin Account
        $admin = User::create([
            'name' => 'Administrateur Afric\'Éduc',
            'email' => 'admin@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        // 2. User 1 - Active Badge
        $user1 = User::create([
            'name' => 'Koffi Mensah (Étudiant Actif)',
            'email' => 'student1@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge1 = Badge::create([
            'user_id' => $user1->id,
            'badge_uid' => '11111111-1111-4111-8111-111111111111',
            'status' => BadgeStatus::Active,
            'expires_at' => Carbon::now()->addYear(),
        ]);

        // 3. User 2 - Disabled Badge (Compte actif, badge désactivé)
        $user2 = User::create([
            'name' => 'Amina Diallo (Badge Désactivé)',
            'email' => 'student2@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge2 = Badge::create([
            'user_id' => $user2->id,
            'badge_uid' => '22222222-2222-4222-8222-222222222222',
            'status' => BadgeStatus::Disabled,
            'expires_at' => null,
        ]);

        // 4. User 3 - Expired Badge (Compte actif, badge expiré)
        $user3 = User::create([
            'name' => 'Jean Nkoua (Badge Expiré)',
            'email' => 'student3@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $badge3 = Badge::create([
            'user_id' => $user3->id,
            'badge_uid' => '33333333-3333-4333-8333-333333333333',
            'status' => BadgeStatus::Expired,
            'expires_at' => Carbon::now()->subMonth(),
        ]);

        // 5. User 4 - Disabled Account (Compte inactif, badge actif)
        $user4 = User::create([
            'name' => 'Marc Mve (Compte Inactif, Badge Actif)',
            'email' => 'student4@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::User,
            'is_active' => false,
        ]);

        $badge4 = Badge::create([
            'user_id' => $user4->id,
            'badge_uid' => '44444444-4444-4444-8444-444444444444',
            'status' => BadgeStatus::Active,
            'expires_at' => Carbon::now()->addYear(),
        ]);

        // 6. Initial Access Audit Logs
        AccessLog::create([
            'badge_id' => $badge1->id,
            'user_id' => $user1->id,
            'controller_id' => $admin->id,
            'result' => AccessResult::Valid,
            'scanned_at' => Carbon::now()->subHours(5),
        ]);

        AccessLog::create([
            'badge_id' => $badge2->id,
            'user_id' => $user2->id,
            'controller_id' => $admin->id,
            'result' => AccessResult::BadgeDisabled,
            'scanned_at' => Carbon::now()->subHours(4),
        ]);

        AccessLog::create([
            'badge_id' => $badge4->id,
            'user_id' => $user4->id,
            'controller_id' => $admin->id,
            'result' => AccessResult::UserDisabled,
            'scanned_at' => Carbon::now()->subHours(3),
        ]);

        AccessLog::create([
            'badge_id' => $badge3->id,
            'user_id' => $user3->id,
            'controller_id' => $admin->id,
            'result' => AccessResult::Expired,
            'scanned_at' => Carbon::now()->subHour(),
        ]);

        AccessLog::create([
            'badge_id' => null,
            'user_id' => null,
            'controller_id' => $admin->id,
            'result' => AccessResult::Invalid,
            'scanned_at' => Carbon::now()->subMinutes(15),
        ]);
    }
}
