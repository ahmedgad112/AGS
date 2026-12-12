<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Department::create($request->validate([
            'name_en' => ['required', 'string', 'max:255', Rule::unique(Department::class)],
            'name_ar' => ['required', 'string', 'max:255'],
        ]));

        return $this->done('department_saved');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($request->validate([
            'name_en' => ['required', 'string', 'max:255', Rule::unique(Department::class)->ignore($department)],
            'name_ar' => ['required', 'string', 'max:255'],
        ]));

        return $this->done('department_saved');
    }

    public function destroy(Department $department): RedirectResponse
    {
        // Employees stay; their department is cleared by the database.
        $department->delete();

        return $this->done('department_deleted');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.employees.{$message}")]);

        return back();
    }
}
