<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function __construct(private UserService $users, private AvatarService $avatars) {}

    /**
     * Save the employee and the account behind them together.
     *
     * @param  array{name: string, email: string, roles: array<int, string>, is_active: bool}  $account
     * @param  array<string, mixed>  $profile
     */
    public function save(Employee $employee, ?User $user, array $account, array $profile, ?UploadedFile $avatar): Employee
    {
        return DB::transaction(function () use ($employee, $user, $account, $profile, $avatar): Employee {
            if ($user) {
                $this->users->update($user, $account);
            } else {
                $user = $this->users->create($account);
            }

            $employee->fill([...$profile, 'user_id' => $user->id]);

            if ($avatar) {
                $employee->setAttribute('avatar_path', $this->avatars->replace($employee->avatar_path, $avatar));
            }

            $salaryChanged = $employee->exists && $employee->isDirty('salary');
            $employee->save();

            if ($employee->code === null) {
                $employee->update(['code' => sprintf('EMP-%05d', $employee->id)]);
            }

            // The fact is recorded; the amounts never are.
            if ($salaryChanged) {
                AuditLog::record($employee, 'salary_changed');
            }

            return $employee;
        });
    }
}
