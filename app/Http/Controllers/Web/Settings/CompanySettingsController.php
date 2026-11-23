<?php

namespace App\Http\Controllers\Web\Settings;

use App\Http\Controllers\Controller;
use App\Models\HRMS\Terms\CompanyTermsM;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanySettingsController extends Controller
{
    public function index()
    {
        $company = DB::table('company_settings')->first();
        $termsVersions = CompanyTermsM::query()->withCount('acceptances')->orderByDesc('id')->get();
        $currentTerms = CompanyTermsM::query()->where('status', 'published')->orderByDesc('id')->first()
            ?: CompanyTermsM::query()->orderByDesc('id')->first();
        $draft = CompanyTermsM::query()->where('status', 'draft')->orderByDesc('id')->first();

        // Compliance and Employee Statistics
        $totalEmployees = DB::table('employees_new')->where('is_active', 1)->count();
        $acceptedCount = $currentTerms ? DB::table('employee_terms_acceptances')->where('terms_id', $currentTerms->id)->count() : 0;
        $pendingCount = max(0, $totalEmployees - $acceptedCount);
        $complianceRate = $totalEmployees > 0 ? round(($acceptedCount / $totalEmployees) * 100, 1) : 0;

        // Employee Compliance Audit Roster
        $employeeComplianceList = DB::table('employees_new')
            ->join('users', 'employees_new.user_id', '=', 'users.id')
            ->leftJoin('departments', 'employees_new.department_id', '=', 'departments.id')
            ->leftJoin('employee_terms_acceptances', function ($join) use ($currentTerms) {
                $join->on('employees_new.id', '=', 'employee_terms_acceptances.employee_id')
                     ->where('employee_terms_acceptances.terms_id', '=', $currentTerms?->id ?? 0);
            })
            ->where('employees_new.is_active', 1)
            ->select(
                'employees_new.id as employee_id',
                'employees_new.employee_code',
                'users.name as employee_name',
                'users.email as employee_email',
                'departments.name as department_name',
                'employee_terms_acceptances.accepted_at',
                'employee_terms_acceptances.accepted_via',
                'employee_terms_acceptances.ip_address'
            )
            ->orderByRaw('employee_terms_acceptances.accepted_at IS NULL DESC')
            ->orderBy('users.name')
            ->take(50)
            ->get();

        return view('settings.company', compact(
            'company',
            'termsVersions',
            'currentTerms',
            'draft',
            'totalEmployees',
            'acceptedCount',
            'pendingCount',
            'complianceRate',
            'employeeComplianceList'
        ));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'url', 'max:180'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'seal' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['logo'], $data['seal']);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('company', 'public');
        }

        if ($request->hasFile('seal')) {
            $data['seal'] = $request->file('seal')->store('company', 'public');
        }

        $existing = DB::table('company_settings')->first();

        if ($existing) {
            $data['updated_at'] = now();
            DB::table('company_settings')->where('id', $existing->id)->update($data);
        } else {
            $data['created_at'] = now();
            $data['updated_at'] = now();
            DB::table('company_settings')->insert($data);
        }

        return redirect()
            ->route('settings.company.index')
            ->with('success', 'Company settings updated successfully.');
    }
}
