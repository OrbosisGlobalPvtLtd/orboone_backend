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
        $currentTerms = CompanyTermsM::query()->where('status', 'published')->where('policy_type', 'full_time')->orderByDesc('id')->first()
            ?: CompanyTermsM::query()->where('status', 'published')->orderByDesc('id')->first()
            ?: CompanyTermsM::query()->orderByDesc('id')->first();
        $draft = CompanyTermsM::query()->where('status', 'draft')->where('policy_type', 'full_time')->orderByDesc('id')->first();

        // Dual Policy Entities: Full-Time
        $today = now()->toDateString();
        $activeWorkingFilter = function ($q) use ($today) {
            $q->where('employees_new.is_active', 1)
              ->where(function ($sub) use ($today) {
                  $sub->whereNull('employees_new.relieving_date')
                      ->orWhere('employees_new.relieving_date', '>', $today);
              })
              ->whereNotIn('employees_new.employment_status', ['exited', 'terminated']);
        };

        $ftDraft = CompanyTermsM::fullTime()->where('status', 'draft')->orderByDesc('id')->first();
        $ftTerms = CompanyTermsM::fullTime()->where('status', 'published')->orderByDesc('id')->first() ?: $ftDraft ?: $currentTerms;
        $ftVersions = CompanyTermsM::fullTime()->withCount('acceptances')->orderByDesc('id')->get();
        $totalFt = DB::table('employees_new')
            ->where($activeWorkingFilter)
            ->where(function ($q) {
                $q->whereNull('employee_stage')->orWhere('employee_stage', '!=', 'internship');
            })
            ->where(function ($q) {
                $q->whereNull('employment_type')->orWhere('employment_type', '!=', 'intern');
            })->count();
        $acceptedFt = $ftTerms ? DB::table('employee_terms_acceptances')
            ->join('employees_new', 'employee_terms_acceptances.employee_id', '=', 'employees_new.id')
            ->where($activeWorkingFilter)
            ->where('employee_terms_acceptances.terms_id', $ftTerms->id)
            ->where(function ($q) {
                $q->whereNull('employees_new.employee_stage')->orWhere('employees_new.employee_stage', '!=', 'internship');
            })
            ->where(function ($q) {
                $q->whereNull('employees_new.employment_type')->orWhere('employees_new.employment_type', '!=', 'intern');
            })
            ->distinct('employee_terms_acceptances.employee_id')
            ->count('employee_terms_acceptances.employee_id') : 0;
        $pendingFt = max(0, $totalFt - $acceptedFt);
        $ftComplianceRate = $totalFt > 0 ? round(($acceptedFt / $totalFt) * 100, 1) : 0;

        // Dual Policy Entities: Intern
        $internDraft = CompanyTermsM::intern()->where('status', 'draft')->orderByDesc('id')->first();
        $internTerms = CompanyTermsM::intern()->where('status', 'published')->orderByDesc('id')->first() ?: $internDraft;
        $internVersions = CompanyTermsM::intern()->withCount('acceptances')->orderByDesc('id')->get();
        $totalInterns = DB::table('employees_new')
            ->where($activeWorkingFilter)
            ->where(function ($q) {
                $q->where('employee_stage', 'internship')->orWhere('employment_type', 'intern');
            })->count();
        $acceptedInterns = $internTerms ? DB::table('employee_terms_acceptances')
            ->join('employees_new', 'employee_terms_acceptances.employee_id', '=', 'employees_new.id')
            ->where($activeWorkingFilter)
            ->where('employee_terms_acceptances.terms_id', $internTerms->id)
            ->where(function ($q) {
                $q->where('employees_new.employee_stage', 'internship')->orWhere('employees_new.employment_type', 'intern');
            })
            ->distinct('employee_terms_acceptances.employee_id')
            ->count('employee_terms_acceptances.employee_id') : 0;
        $pendingInterns = max(0, $totalInterns - $acceptedInterns);
        $internComplianceRate = $totalInterns > 0 ? round(($acceptedInterns / $totalInterns) * 100, 1) : 0;

        // Overall Workforce Compliance
        $totalEmployees = DB::table('employees_new')->where($activeWorkingFilter)->count();
        $acceptedCount = $acceptedFt + $acceptedInterns;
        $pendingCount = max(0, $totalEmployees - $acceptedCount);
        $complianceRate = $totalEmployees > 0 ? round(($acceptedCount / $totalEmployees) * 100, 1) : 0;

        // Employee Compliance Audit Roster
        $acceptedMapFt = $ftTerms ? DB::table('employee_terms_acceptances')->where('terms_id', $ftTerms->id)->pluck('accepted_at', 'employee_id') : collect();
        $acceptedMapIntern = $internTerms ? DB::table('employee_terms_acceptances')->where('terms_id', $internTerms->id)->pluck('accepted_at', 'employee_id') : collect();

        $employeeComplianceList = DB::table('employees_new')
            ->join('users', 'employees_new.user_id', '=', 'users.id')
            ->leftJoin('departments', 'employees_new.department_id', '=', 'departments.id')
            ->where($activeWorkingFilter)
            ->select(
                'employees_new.id as employee_id',
                'employees_new.employee_code',
                'employees_new.employee_stage',
                'employees_new.employment_type',
                'users.name as employee_name',
                'users.email as employee_email',
                'departments.name as department_name'
            )
            ->orderBy('users.name')
            ->get()
            ->map(function ($emp) use ($acceptedMapFt, $acceptedMapIntern) {
                $isIntern = ($emp->employee_stage === 'internship' || $emp->employment_type === 'intern');
                $emp->stream_type = $isIntern ? 'intern' : 'full_time';
                $emp->stream_label = $isIntern ? 'Intern Trainee' : 'Full-Time Staff';
                $acceptedAt = $isIntern ? ($acceptedMapIntern[$emp->employee_id] ?? null) : ($acceptedMapFt[$emp->employee_id] ?? null);
                $emp->accepted_at = $acceptedAt ? \Illuminate\Support\Carbon::parse($acceptedAt) : null;
                return $emp;
            })
            ->sortBy(function ($emp) {
                return $emp->accepted_at ? 1 : 0;
            })
            ->values();

        return view('settings.company', compact(
            'company',
            'termsVersions',
            'currentTerms',
            'draft',
            'totalEmployees',
            'acceptedCount',
            'pendingCount',
            'complianceRate',
            'employeeComplianceList',
            'ftTerms',
            'ftDraft',
            'ftVersions',
            'totalFt',
            'acceptedFt',
            'pendingFt',
            'ftComplianceRate',
            'internTerms',
            'internDraft',
            'internVersions',
            'totalInterns',
            'acceptedInterns',
            'pendingInterns',
            'internComplianceRate'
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
