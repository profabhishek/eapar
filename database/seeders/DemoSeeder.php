<?php

namespace Database\Seeders;

use App\Enums\CycleStatus;
use App\Enums\OfficeType;
use App\Enums\Role;
use App\Models\AparCycle;
use App\Models\Designation;
use App\Models\Office;
use App\Models\User;
use App\Services\AparWorkflow;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Sample people and an active cycle, to try the portal on a local machine.
 * NEVER run on the production server. All demo accounts share the password below.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo@Apar2026!';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder must not run in production.');
        }
        $this->call(DatabaseSeeder::class);

        $hq = Office::where('name', 'ICCR Headquarters, New Delhi')->first();
        // All demo people are fictional. Load real employees with the Excel upload.
        $paris = Office::firstOrCreate(['name' => 'Indian Cultural Centre, Paris'], ['type' => OfficeType::Mission, 'city' => 'Paris', 'country' => 'France', 'is_active' => true]);
        $d = fn ($n) => Designation::where('name', $n)->firstOrFail()->id;

        $mk = function (string $code, string $name, string $email, string $designation, Office $office, Role $role = Role::Employee) use ($d) {
            $u = User::firstOrNew(['employee_code' => $code]);
            $u->fill(['name' => $name, 'email' => $email, 'designation_id' => $d($designation), 'office_id' => $office->id, 'is_active' => true]);
            $u->role = $role;
            $u->password = self::PASSWORD;
            $u->password_changed_at = now();
            $u->save();

            return $u;
        };

        $super = $mk('SA-001', 'Super Admin (Demo)', 'superadmin@example.gov.in', 'Programme Director', $hq, Role::SuperAdmin);
        $admin = $mk('AD-001', 'Admin Section (Demo)', 'admin@example.gov.in', 'Assistant Programme Officer', $hq, Role::Admin);
        $dg = $mk('DG-001', 'Anita Rao', 'anita.rao@example.gov.in', 'Director General', $hq);
        $ddg = $mk('DDG-001', 'Rakesh Verma', 'rakesh.verma@example.gov.in', 'Deputy Director General', $hq);
        $dir = $mk('SPD-001', 'Meera Kapoor', 'meera.kapoor@example.gov.in', 'Senior Programme Director', $hq);
        $paris_dir = $mk('DIR-001', 'Sunil Gupta', 'sunil.gupta@example.gov.in', 'Director', $paris);
        $po = $mk('EMP-001', 'Priya Sharma', 'priya.sharma@example.gov.in', 'Programme Officer', $hq);
        $asst = $mk('EMP-002', 'Amit Kumar', 'amit.kumar@example.gov.in', 'Assistant', $paris);

        $po->forceFill(['default_reporting_officer_id' => $ddg->id, 'default_reviewing_officer_id' => $dg->id])->save();
        $asst->forceFill(['default_reporting_officer_id' => $paris_dir->id, 'default_reviewing_officer_id' => $ddg->id])->save();

        $cycle = AparCycle::firstOrCreate(['name' => '2025-26'], [
            'period_from' => '2025-04-01', 'period_to' => '2026-03-31',
            'self_appraisal_due' => now()->addDays(10)->toDateString(), 'reporting_due' => now()->addDays(25)->toDateString(),
            'reviewing_due' => now()->addDays(40)->toDateString(), 'admin_due' => now()->addDays(50)->toDateString(),
            'reviewing_enabled' => true, 'representation_enabled' => true, 'representation_days' => 15, 'reminder_days' => '7,2',
            'status' => CycleStatus::Active,
        ]);

        app(AparWorkflow::class)->initiate($cycle, User::active()->orderBy('id')->get(), $admin);

        $this->command?->info('Demo ready. Log in with employee codes SA-001, AD-001, DG-001, DDG-001, SPD-001, DIR-001, EMP-001, EMP-002 and password '.self::PASSWORD);
        $this->command?->info('With MAIL_MAILER=log the login code is written to storage/logs/laravel.log');
    }
}
