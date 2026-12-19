<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Designation;
use App\Models\Office;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * First-time setup: create the first Super Admin from the server console.
 *   php artisan apar:create-super-admin
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'apar:create-super-admin';

    protected $description = 'Create a Super Admin account (run once after installation)';

    public function handle(): int
    {
        $designations = Designation::where('is_active', true)->orderByDesc('level')->pluck('name')->all();
        $offices = Office::where('is_active', true)->orderBy('name')->pluck('name')->all();
        if (! $designations || ! $offices) {
            $this->error('Run "php artisan db:seed" first to create offices and designations.');

            return self::FAILURE;
        }

        $data = [
            'employee_code' => $this->ask('Employee code (login ID)'),
            'name' => $this->ask('Full name'),
            'email' => mb_strtolower((string) $this->ask('Official email')),
            'designation' => $this->choice('Designation', $designations, 0),
            'office' => $this->choice('Office', $offices, 0),
            'password' => $this->secret('Password (min 12 chars, upper, lower, number, symbol)'),
            'password_confirmation' => $this->secret('Repeat password'),
        ];

        $v = Validator::make($data, [
            'employee_code' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9\-\/]+$/', Rule::unique('users', 'employee_code')],
            'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL\s.'\-]+$/u"],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = new User([
            'employee_code' => $data['employee_code'],
            'name' => $data['name'],
            'email' => $data['email'],
            'designation_id' => Designation::where('name', $data['designation'])->value('id'),
            'office_id' => Office::where('name', $data['office'])->value('id'),
            'is_active' => true,
        ]);
        $user->role = Role::SuperAdmin;
        $user->password = $data['password'];
        $user->password_changed_at = now();
        $user->save();

        Audit::log('user.created', "Super Admin {$user->name} created from the server console", $user, [], $user->id);
        $this->info("Super Admin created. Log in with employee code {$user->employee_code}.");

        return self::SUCCESS;
    }
}
