<?php

namespace App\Services\HRMS\DocumentGeneration;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Services\Core\Branding\BrandingSettingsS;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DocumentPlaceholderResolverS
{
    /**
     * Build centralized placeholder data map for both HTML and DOCX engines.
     */
    public function resolve(?EmployeeM $employee, array $manualFields = [], ?UserM $generatedBy = null): array
    {
        $now = Carbon::now();
        $company = null;
        try {
            if (Schema::hasTable('company_settings')) {
                $company = DB::table('company_settings')->first();
            }
        } catch (\Throwable $e) {
            $company = null;
        }
        $branding = BrandingSettingsS::get();

        // 1. Resolve Employee Info
        $defaultNames = ['Employee Name', 'Intern Name', 'Candidate Name', ''];
        $manualName = null;
        if (!empty($manualFields['candidate_name']) && !in_array(trim($manualFields['candidate_name']), $defaultNames, true)) {
            $manualName = trim($manualFields['candidate_name']);
        } elseif (!empty($manualFields['employee_name']) && !in_array(trim($manualFields['employee_name']), $defaultNames, true)) {
            $manualName = trim($manualFields['employee_name']);
        } elseif (!empty($manualFields['intern_name']) && !in_array(trim($manualFields['intern_name']), $defaultNames, true)) {
            $manualName = trim($manualFields['intern_name']);
        }

        $employeeName = $employee?->employee_name
            ?: $employee?->full_name
            ?: $employee?->display_name
            ?: $manualName
            ?: ($manualFields['employee_name'] ?? '')
            ?: ($manualFields['candidate_name'] ?? '')
            ?: ($manualFields['intern_name'] ?? '')
            ?: '';

        $firstName = null;
        if (!empty($manualFields['employee_first_name'])) {
            $firstName = $manualFields['employee_first_name'];
        } elseif (!empty($manualFields['candidate_first_name'])) {
            $firstName = $manualFields['candidate_first_name'];
        } elseif (!empty($manualFields['intern_first_name'])) {
            $firstName = $manualFields['intern_first_name'];
        } elseif ($employeeName) {
            $parts = explode(' ', trim($employeeName));
            $firstName = !empty($parts[0]) ? $parts[0] : null;
        }

        $employeeCode = $employee?->employee_code ?: 'CAND';
        $department = $employee?->department?->name ?: '';
        $designation = $employee?->designation?->name ?: '';

        $managerName = '';
        if ($employee) {
            $manager = $employee->reportingManager;
            if ($manager) {
                $managerName = $manager->employee_name ?: $manager->full_name ?: $manager->display_name ?: '';
            }
        }

        $joiningDate = $this->formatDate($employee?->joining_date);
        $confirmationDate = $this->formatDate($employee?->profile?->confirmation_date ?? null);
        $probationEndDate = $this->formatDate($employee?->probation_end_date ?? null);

        $workLocation = (string) ($employee?->profile?->work_location ?? 'Remote');
        $employeeAddress = (string) ($employee?->profile?->present_address ?: $employee?->profile?->address ?: '');
        $employeeCity = (string) ($employee?->profile?->city ?: $employee?->profile?->present_city ?: '');

        $gender = strtolower($employee?->gender ?: $employee?->profile?->gender ?: '');
        if ($gender === 'female' || $gender === 'f') {
            $genderTitle = 'Ms.';
            $pronounSubject = 'she';
            $pronounPossessive = 'her';
            $pronounObject = 'her';
            $pronounSubjectCapitalized = 'She';
        } elseif ($gender === 'male' || $gender === 'm') {
            $genderTitle = 'Mr.';
            $pronounSubject = 'he';
            $pronounPossessive = 'his';
            $pronounObject = 'him';
            $pronounSubjectCapitalized = 'He';
        } else {
            $genderTitle = 'Mr./Ms.';
            $pronounSubject = 'they';
            $pronounPossessive = 'their';
            $pronounObject = 'them';
            $pronounSubjectCapitalized = 'They';
        }

        $relievingDate = '';
        if ($employee) {
            try {
                if (Schema::hasTable('employee_exit_processes')) {
                    $exit = DB::table('employee_exit_processes')->where('employee_id', $employee->id)->first();
                    if ($exit && !empty($exit->relieving_date)) {
                        $relievingDate = $this->formatDate($exit->relieving_date);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore exits if tables are missing
            }
        }

        $probationPeriod = (string) ($employee?->probation_period ?? '3 Months');
        $noticePeriodProbation = '15 Days';
        $noticePeriodConfirmed = '2 Months';

        // 2. Resolve Company Details
        $companyName = (string) (($company->company_name ?? '') ?: (function_exists('branding_name') ? branding_name() : 'Orbosis Global Pvt. Ltd.'));
        if (empty($companyName) || $companyName === 'HRMS' || $companyName === 'Default') {
            $companyName = 'Orbosis Global Pvt. Ltd.';
        }
        $companyAddress = (string) (($company->address ?? '') ?: 'Indore, Madhya Pradesh, India');
        $companyCity = (string) (($company->city ?? '') ?: 'Indore');
        $companyPhone = (string) (($company->phone ?? '') ?: '+91-8770702092');
        $companyEmail = (string) (($company->email ?? '') ?: 'info@orbosis.com');
        $companyWebsite = (string) (($company->website ?? '') ?: 'www.orbosis.com');
        $companyGstin = (string) (($company->gstin ?? '') ?: '23AAECO8032D1ZU');

        // 3. Resolve Authority Settings
        $authorizedSignatory = (string) ($generatedBy?->name ?? 'Authorized Signatory');
        $activeHr = \App\Models\HRMS\Employee\EmployeeM::currentActiveHrManager();
        $hrManagerName = (string) ($activeHr?->display_name ?? $activeHr?->user?->name ?? 'Vanshika Dhunna');
        $ceoName = 'Prabhat Agarwal (CEO)';
        $projectManagerName = '';

        // 4. Resolve Salary details
        $monthlyGross = 0.0;
        if ($employee) {
            $monthlyGross = (float) ($employee->salaryStructure?->gross_salary ?? $employee->actual_salary ?? $employee->gross_salary ?? 0);
        }
        if (isset($manualFields['monthly_salary']) && is_numeric($manualFields['monthly_salary'])) {
            $monthlyGross = (float) $manualFields['monthly_salary'];
        } elseif (isset($manualFields['salary_monthly']) && is_numeric($manualFields['salary_monthly'])) {
            $monthlyGross = (float) $manualFields['salary_monthly'];
        } elseif (isset($manualFields['salary']) && is_numeric($manualFields['salary'])) {
            $monthlyGross = (float) $manualFields['salary'];
        } elseif (isset($manualFields['monthly_gross_salary']) && is_numeric($manualFields['monthly_gross_salary'])) {
            $monthlyGross = (float) $manualFields['monthly_gross_salary'];
        }

        $annualGross = $monthlyGross * 12;
        $defaultBreakdown = ['basic' => round($monthlyGross * 0.50, 2), 'hra' => round($monthlyGross * 0.20, 2), 'special_allowance' => round($monthlyGross * 0.30, 2)];
        if (class_exists(\App\Services\HRMS\EnterprisePayroll\EnterpriseSalaryComponentRulesS::class)) {
            try {
                $calcBreakdown = app(\App\Services\HRMS\EnterprisePayroll\EnterpriseSalaryComponentRulesS::class)->breakdown($monthlyGross);
                if (!empty($calcBreakdown)) {
                    $defaultBreakdown = $calcBreakdown;
                }
            } catch (\Throwable $e) {}
        }

        $basicMonthly = (float) ($defaultBreakdown['basic'] ?? ($monthlyGross * 0.50));
        if (isset($manualFields['basic_salary']) && is_numeric($manualFields['basic_salary'])) {
            $basicMonthly = (float) $manualFields['basic_salary'];
        } elseif (isset($manualFields['basic_monthly']) && is_numeric($manualFields['basic_monthly'])) {
            $basicMonthly = (float) $manualFields['basic_monthly'];
        }
        $basicAnnual = $basicMonthly * 12;

        $hraMonthly = (float) ($defaultBreakdown['hra'] ?? ($monthlyGross * 0.20));
        if (isset($manualFields['hra']) && is_numeric($manualFields['hra'])) {
            $hraMonthly = (float) $manualFields['hra'];
        } elseif (isset($manualFields['hra_monthly']) && is_numeric($manualFields['hra_monthly'])) {
            $hraMonthly = (float) $manualFields['hra_monthly'];
        }
        $hraAnnual = $hraMonthly * 12;

        $conveyanceMonthly = 0.0;
        if (isset($manualFields['conveyance_monthly']) && is_numeric($manualFields['conveyance_monthly'])) {
            $conveyanceMonthly = (float) $manualFields['conveyance_monthly'];
        } elseif (isset($manualFields['conveyance']) && is_numeric($manualFields['conveyance'])) {
            $conveyanceMonthly = (float) $manualFields['conveyance'];
        }
        $conveyanceAnnual = $conveyanceMonthly * 12;

        $ptaxMonthly = $this->resolveProfessionalTaxFromSlabs($monthlyGross);
        if (isset($manualFields['professional_tax_monthly']) && is_numeric($manualFields['professional_tax_monthly'])) {
            $ptaxMonthly = (float) $manualFields['professional_tax_monthly'];
        }

        // Allowances = Gross Salary - (Basic + HRA + Conveyance)
        $specialAllowanceMonthly = (float) ($defaultBreakdown['special_allowance'] ?? max(0.0, $monthlyGross - ($basicMonthly + $hraMonthly + $conveyanceMonthly)));
        if (isset($manualFields['allowances']) && is_numeric($manualFields['allowances'])) {
            $specialAllowanceMonthly = (float) $manualFields['allowances'];
        } elseif (isset($manualFields['allowance_monthly']) && is_numeric($manualFields['allowance_monthly'])) {
            $specialAllowanceMonthly = (float) $manualFields['allowance_monthly'];
        } elseif (isset($manualFields['special_allowance_monthly']) && is_numeric($manualFields['special_allowance_monthly'])) {
            $specialAllowanceMonthly = (float) $manualFields['special_allowance_monthly'];
        }
        $specialAllowanceAnnual = $specialAllowanceMonthly * 12;
        $netPayMonthly = $monthlyGross - $ptaxMonthly;
        $salaryInWords = $this->numberToWords((int)$monthlyGross) . ' Rupees Only';

        // Resolve signature image
        $signatureImage = null;
        if (!empty($manualFields['signature_image_base64'])) {
            $signatureImage = $manualFields['signature_image_base64'];
        } elseif (!empty($manualFields['signature_image'])) {
            $signatureImage = $manualFields['signature_image'];
            if (str_contains($signatureImage, 'storage/hrms/')) {
                $relPath = 'public/' . Str::after($signatureImage, 'storage/');
                $fullPath = storage_path('app/' . $relPath);
                if (is_file($fullPath)) {
                    $signatureImage = 'data:image/' . pathinfo($fullPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($fullPath));
                }
            }
        }

        // Resolve seal image
        $sealImage = null;
        if (!empty($manualFields['seal_image_base64'])) {
            $sealImage = $manualFields['seal_image_base64'];
        } elseif (!empty($manualFields['seal_image'])) {
            $sealImage = $manualFields['seal_image'];
            if (str_contains($sealImage, 'storage/hrms/')) {
                $relPath = 'public/' . Str::after($sealImage, 'storage/');
                $fullPath = storage_path('app/' . $relPath);
                if (is_file($fullPath)) {
                    $sealImage = 'data:image/' . pathinfo($fullPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($fullPath));
                }
            }
        }

        // 5. Build full resolved placeholder library
        $data = [
            'employee_name' => $employeeName,
            'candidate_name' => $employeeName,
            'intern_name' => $employeeName,
            'employee_first_name' => $firstName,
            'candidate_first_name' => $firstName,
            'intern_first_name' => $firstName,
            'employee_address' => $employeeAddress,
            'employee_city' => $employeeCity,
            'employee_prefix' => $genderTitle,
            'employee_gender_title' => $genderTitle,
            'gender_pronoun_subject' => $pronounSubject,
            'gender_pronoun_possessive' => $pronounPossessive,
            'gender_pronoun_object' => $pronounObject,
            'gender_pronoun_subject_capitalized' => $pronounSubjectCapitalized,
            'designation' => $designation,
            'department' => $department,
            'joining_date' => $joiningDate,
            'relieving_date' => $relievingDate,
            'internship_start_date' => $joiningDate,
            'internship_end_date' => $relievingDate ?: $this->formatDate($employee?->exit_date ?? null),
            'probation_period' => $probationPeriod,
            'notice_period_probation' => $noticePeriodProbation,
            'notice_period_confirmed' => $noticePeriodConfirmed,
            'office_location' => $workLocation,
            'work_location' => $workLocation,

            'company_name' => $companyName,
            'company_address' => $companyAddress,
            'company_city' => $companyCity,
            'company_phone' => $companyPhone,
            'company_email' => $companyEmail,
            'company_website' => $companyWebsite,
            'company_gstin' => $companyGstin,

            'issue_date' => $now->format('d M, Y'),
            'generated_date' => $now->format('d M, Y'),
            'current_date' => $now->format('d M, Y'),
            'offer_valid_till' => $now->addDays(7)->format('d M, Y'),
            'document_title' => '',

            'monthly_salary' => $monthlyGross > 0 ? number_format($monthlyGross, 2, '.', '') : '',
            'monthly_gross_salary' => $monthlyGross > 0 ? number_format($monthlyGross, 2, '.', '') : '',
            'annual_gross_salary' => $annualGross > 0 ? number_format($annualGross, 2, '.', '') : '',
            'basic_salary' => $basicMonthly > 0 ? number_format($basicMonthly, 2, '.', '') : '',
            'basic_monthly' => $basicMonthly > 0 ? number_format($basicMonthly, 2, '.', '') : '',
            'basic_annual' => $basicAnnual > 0 ? number_format($basicAnnual, 2, '.', '') : '',
            'hra' => $hraMonthly > 0 ? number_format($hraMonthly, 2, '.', '') : '',
            'hra_monthly' => $hraMonthly > 0 ? number_format($hraMonthly, 2, '.', '') : '',
            'hra_annual' => $hraAnnual > 0 ? number_format($hraAnnual, 2, '.', '') : '',
            'conveyance' => $conveyanceMonthly > 0 ? number_format($conveyanceMonthly, 2, '.', '') : '',
            'conveyance_monthly' => $conveyanceMonthly > 0 ? number_format($conveyanceMonthly, 2, '.', '') : '',
            'allowances' => $specialAllowanceMonthly > 0 ? number_format($specialAllowanceMonthly, 2, '.', '') : '',
            'allowance_monthly' => $specialAllowanceMonthly > 0 ? number_format($specialAllowanceMonthly, 2, '.', '') : '',
            'special_allowance_monthly' => $specialAllowanceMonthly > 0 ? number_format($specialAllowanceMonthly, 2, '.', '') : '',
            'special_allowance_annual' => $specialAllowanceAnnual > 0 ? number_format($specialAllowanceAnnual, 2, '.', '') : '',
            'professional_tax_monthly' => $ptaxMonthly > 0 ? number_format($ptaxMonthly, 2, '.', '') : '',
            'net_pay_monthly' => $netPayMonthly > 0 ? number_format($netPayMonthly, 2, '.', '') : '',
            'annual_ctc' => $annualGross > 0 ? number_format($annualGross, 2, '.', '') : '',
            'salary_in_words' => $monthlyGross > 0 ? $salaryInWords : '',
            'salary' => $monthlyGross > 0 ? number_format($monthlyGross, 2, '.', '') : '',
            'salary_monthly' => $monthlyGross > 0 ? number_format($monthlyGross, 2, '.', '') : '',
            'salary_annual' => $annualGross > 0 ? number_format($annualGross, 2, '.', '') : '',

            'hr_manager_name' => $hrManagerName,
            'ceo_name' => $ceoName,
            'reporting_manager_name' => $managerName,
            'project_manager_name' => $projectManagerName,
            'manager_name' => $managerName ?: $projectManagerName,
            'authorized_signatory' => $authorizedSignatory,
            'hr_name' => $authorizedSignatory,

            'job_responsibilities' => '',
            'experience_responsibilities' => '',
            'work_attitude_paragraph' => '',
            'role_commitment_paragraph' => '',
            'internship_work_summary' => '',
            'performance_summary' => '',
            'handover_status' => '',

            'signature_image' => $signatureImage,
            'seal_image' => $sealImage,

            'orb_primary' => (string) ($branding['primary_color'] ?? '#4B00E8'),
            'orb_secondary' => (string) ($branding['secondary_color'] ?? '#FF5252'),
        ];

        // 6. Manual overrides & Content Blocks
        foreach ($manualFields as $key => $value) {
            $normalizedKey = (string) Str::of((string) $key)->trim();
            if ($normalizedKey === '') {
                continue;
            }
            if ($value === null) {
                continue;
            }
            // Do not overwrite signature_image and seal_image if they were already resolved to base64
            if (in_array($normalizedKey, ['signature_image', 'seal_image']) && str_starts_with($data[$normalizedKey] ?? '', 'data:image')) {
                continue;
            }
            $stringValue = is_scalar($value) ? (string) $value : '';
            $data[$normalizedKey] = $stringValue;
        }

        return $data;
    }

    private function formatDate($value): string
    {
        if (!$value) {
            return '';
        }

        try {
            return Carbon::parse($value)->format('d M, Y');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function numberToWords(int $num): string
    {
        $ones = [
            0 => "Zero",
            1 => "One",
            2 => "Two",
            3 => "Three",
            4 => "Four",
            5 => "Five",
            6 => "Six",
            7 => "Seven",
            8 => "Eight",
            9 => "Nine",
            10 => "Ten",
            11 => "Eleven",
            12 => "Twelve",
            13 => "Thirteen",
            14 => "Fourteen",
            15 => "Fifteen",
            16 => "Sixteen",
            17 => "Seventeen",
            18 => "Eighteen",
            19 => "Nineteen"
        ];

        $tens = [
            0 => "Zero",
            1 => "Ten",
            2 => "Twenty",
            3 => "Thirty",
            4 => "Forty",
            5 => "Fifty",
            6 => "Sixty",
            7 => "Seventy",
            8 => "Eighty",
            9 => "Ninety"
        ];

        if ($num < 20) {
            return $ones[$num];
        }

        $res = "";

        // Crores
        if ($num >= 10000000) {
            $res .= $this->numberToWords((int)($num / 10000000)) . " Crore ";
            $num %= 10000000;
        }

        // Lakhs
        if ($num >= 100000) {
            $res .= $this->numberToWords((int)($num / 100000)) . " Lakh ";
            $num %= 100000;
        }

        // Thousands
        if ($num >= 1000) {
            $res .= $this->numberToWords((int)($num / 1000)) . " Thousand ";
            $num %= 1000;
        }

        // Hundreds
        if ($num >= 100) {
            $res .= $this->numberToWords((int)($num / 100)) . " Hundred ";
            $num %= 100;
        }

        if ($num > 0) {
            if ($res !== "") {
                $res .= "and ";
            }
            if ($num < 20) {
                $res .= $ones[$num];
            } else {
                $res .= $tens[(int)($num / 10)];
                if ($num % 10 > 0) {
                    $res .= " " . $ones[$num % 10];
                }
            }
        }

        return trim($res);
    }

    private function resolveProfessionalTaxFromSlabs(float $monthlyGross): float
    {
        if ($monthlyGross <= 0) {
            return 0.0;
        }

        if (Schema::hasTable('enterprise_professional_tax_slabs')) {
            $slab = DB::table('enterprise_professional_tax_slabs')
                ->where('is_active', true)
                ->where('monthly_gross_min', '<=', $monthlyGross)
                ->where(function ($q) use ($monthlyGross) {
                    $q->whereNull('monthly_gross_max')
                        ->orWhere('monthly_gross_max', '>=', $monthlyGross);
                })
                ->orderByDesc('effective_from')
                ->orderByDesc('monthly_gross_min')
                ->first();

            if ($slab) {
                return (float) $slab->monthly_tax_amount;
            }
        }

        return $monthlyGross > 15000 ? 200.0 : 0.0;
    }
}
