<?php

namespace App\Http\Controllers\Super;

use App\Enums\AparStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Apar;
use App\Models\Designation;
use App\Models\Office;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Super Admin: create and manage employee logins. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'office' => ['nullable', 'integer'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $users = User::with(['designation', 'office'])
            ->when($f['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($s, '%_\\').'%')
                ->orWhere('employee_code', 'like', '%'.addcslashes($s, '%_\\').'%')->orWhere('email', 'like', '%'.addcslashes($s, '%_\\').'%')))
            ->when($f['office'] ?? null, fn ($q, $o) => $q->where('office_id', $o))
            ->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when(($f['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($f['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->paginate(50)->withQueryString();

        return view('super.users.index', ['users' => $users, 'filters' => $f, 'offices' => Office::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('super.users.form', $this->formData(new User(['is_active' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $user = new User(Arr::except($data, ['role']));
        $user->role = Role::from($data['role']);
        // Save and check officer seniority in one transaction: a failed check leaves nothing behind.
        DB::transaction(function () use ($user) {
            $user->save();
            $this->checkOfficerRules($user);
        });

        Audit::log('user.created', "Created login for {$user->name} ({$user->employee_code}) as {$user->role->label()}", $user);
        $sent = $this->sendLink($user);

        return redirect()->route('super.users.index')->with('status', $sent
            ? "Login created. A set-password link has been emailed to {$user->email}."
            : 'Login created, but the email could not be sent. Use "Send password link" later.');
    }

    public function edit(User $user): View
    {
        return view('super.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && ($data['role'] !== Role::SuperAdmin->value || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own Super Admin rights or deactivate yourself.']);
        }
        if ($user->isSuperAdmin() && $data['role'] !== Role::SuperAdmin->value
            && User::where('role', Role::SuperAdmin->value)->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'There must always be at least one active Super Admin.']);
        }
        if ($user->is_active && ! $data['is_active']) {
            $pending = Apar::where(fn ($q) => $q->where(fn ($r) => $r->where('reporting_officer_id', $user->id)->where('stage', AparStage::Reporting->value))
                ->orWhere(fn ($r) => $r->where('reviewing_officer_id', $user->id)->where('stage', AparStage::Reviewing->value)))->count();
            if ($pending > 0) {
                throw ValidationException::withMessages(['is_active' => "This officer has {$pending} APAR(s) pending with them. Reassign those first (Super Admin → Reassign)."]);
            }
        }

        $oldRole = $user->role;
        $user->fill(Arr::except($data, ['role']));
        $user->role = Role::from($data['role']);
        DB::transaction(function () use ($user) {
            $user->save();
            $this->checkOfficerRules($user);
        });

        Audit::log('user.updated', "Updated {$user->name} ({$user->employee_code})", $user, [
            'changed' => array_keys($user->getChanges()), 'old_role' => $oldRole->value, 'new_role' => $user->role->value,
        ]);

        return redirect()->route('super.users.index')->with('status', 'Employee saved.');
    }

    public function invite(User $user): RedirectResponse
    {
        abort_unless($user->is_active, 422, 'Inactive account.');
        if (! $this->sendLink($user)) {
            return back()->withErrors(['email' => 'The email could not be sent. Check the mail settings and try again.']);
        }
        Audit::log('user.invite_sent', "Sent set-password link to {$user->name}", $user);

        return back()->with('status', "Set-password link sent to {$user->email}.");
    }

    private function sendLink(User $user): bool
    {
        try {
            return in_array(Password::broker()->sendResetLink(['email' => $user->email]), [Password::RESET_LINK_SENT, Password::RESET_THROTTLED], true);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'employee_code' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9\-\/]+$/', Rule::unique('users', 'employee_code')->ignore($user?->id)],
            'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL\s.'\-]+$/u"],
            'email' => ['required', 'string', 'max:191', 'email:rfc', Rule::unique('users', 'email')->ignore($user?->id)],
            'mobile' => ['nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'designation_id' => ['required', 'integer', Rule::exists('designations', 'id')->where('is_active', true)],
            'office_id' => ['required', 'integer', Rule::exists('offices', 'id')->where('is_active', true)],
            'role' => ['required', Rule::enum(Role::class)],
            'default_reporting_officer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true), Rule::notIn(array_filter([$user?->id]))],
            'default_reviewing_officer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true), Rule::notIn(array_filter([$user?->id])), 'different:default_reporting_officer_id'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.regex' => 'The name may contain only letters, spaces, dot, apostrophe and hyphen.',
            'employee_code.regex' => 'The employee code may contain only letters, digits, - and /.',
        ], [
            'designation_id' => 'designation', 'office_id' => 'office',
            'default_reporting_officer_id' => 'default Reporting Officer', 'default_reviewing_officer_id' => 'default Reviewing Officer',
        ]);
        $data['is_active'] = (bool) $data['is_active'];

        return $data;
    }

    /** Default officers must be senior; checked after save so the new designation is used. */
    private function checkOfficerRules(User $user): void
    {
        $user->load(['designation', 'defaultReportingOfficer.designation', 'defaultReviewingOfficer.designation']);
        $ro = $user->defaultReportingOfficer;
        $rvo = $user->defaultReviewingOfficer;
        $errors = [];
        if ($ro && $ro->designation->level <= $user->designation->level) {
            $errors['default_reporting_officer_id'] = 'The Reporting Officer must hold a more senior designation.';
        }
        if ($rvo && $ro && $rvo->designation->level < $ro->designation->level) {
            $errors['default_reviewing_officer_id'] = 'The Reviewing Officer must not be junior to the Reporting Officer.';
        }
        if ($rvo && $rvo->designation->level <= $user->designation->level) {
            $errors['default_reviewing_officer_id'] = 'The Reviewing Officer must hold a more senior designation.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'designations' => Designation::where('is_active', true)->orderByDesc('level')->orderBy('name')->get(),
            'offices' => Office::where('is_active', true)->orderBy('name')->get(),
            'officers' => User::active()->with(['designation', 'office'])->when($user->exists, fn ($q) => $q->whereKeyNot($user->id))->orderBy('name')->get(),
            'roles' => Role::cases(),
        ];
    }
}
