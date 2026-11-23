<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCompanyTermsAndEmployeeAcceptancesTables extends Migration
{
    public function up()
    {
        Schema::create('company_terms', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('version', 32)->unique();
            $table->string('title', 191);
            $table->longText('content');
            $table->char('content_hash', 64)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('effective_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('employee_terms_acceptances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('terms_id');
            $table->timestamp('accepted_at');
            $table->string('accepted_via', 20)->default('web');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees_new')->onDelete('restrict');
            $table->foreign('terms_id')->references('id')->on('company_terms')->onDelete('restrict');
            $table->unique(['employee_id', 'terms_id'], 'employee_terms_acceptance_unique');
            $table->index(['terms_id', 'accepted_at'], 'employee_terms_acceptance_audit_idx');
        });

       
        DB::table('company_terms')->insert([
            'version' => '1.0',
            'title' => 'Terms & Conditions and Policy',
            'content' => $this->initialPolicyText(),
            'content_hash' => hash('sha256', $this->initialPolicyText()),
            'status' => 'draft',
            'effective_at' => null,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function initialPolicyText(): string
    {
        return <<<'POLICY'
# ORBOSIS GLOBAL PVT. LTD.
# Terms & Conditions and Company Policy

**Policy Version:** 1.0  
**Policy Status:** Subject to HR Approval  
**Effective Date:** As per the officially approved and published policy in HRMS  
**Applicable To:** Employees, interns, probationary employees, and confirmed employees, subject to their applicable employment terms.

## 1. Introduction and Purpose

Welcome to Orbosis Global Pvt. Ltd.

This policy establishes the working rules, employee responsibilities, attendance requirements, leave conditions, approval procedures, and general employment expectations applicable within the company and its HRMS platform.

All employees are expected to understand and follow the policies applicable to their employment category. Employees must provide accurate information, maintain attendance records, submit required documents, follow approval workflows, and communicate professionally.

The HRMS serves as the system for managing employee profiles, attendance, leave applications, regularization requests, and other supported HR processes.

## 2. Working Days and Office Structure

The standard working schedule is as follows:

- Monday to Friday: Regular working days.
- First and third Saturdays: Working days.
- Second and fourth Saturdays: Weekly offs.
- Sunday: Weekly off.

Employees may be required to work on weekends or holidays when business or project requirements demand it. Such requirements will be communicated in advance wherever practicable.

The company may organize team activities, learning sessions, and engagement activities according to business requirements.

## 3. Working Hours, Gross Duration, and Attendance Rules

### 3.1 Login Window and Work Duration (Gross vs. Net Hours)

- **Standard Login Window:** 10:00 AM to 11:00 AM.
- **Late Arrival Grace Cutoff:** Arrival up to 11:15 AM is within grace; arrival **after 11:15 AM** is recorded as a **Late Arrival violation**.
- **Expected Daily Work Duration (Gross Hours):** **9 hours (540 minutes)** per working day.
  - **Net Working Time:** 8 hours (480 minutes) of active productive work.
  - **Lunch / Recess Break:** 1 hour (60 minutes).
  - **Gross Work Duration Formula:** Net Work Hours (8 hrs) + Break (1 hr) = **9 hours total**.
  - Target expected punch-out time is dynamically calculated as **Punch-In Time + 9 Hours**.
    - *Example 1:* Punch-in at 10:00 AM -> Expected punch-out target is 7:00 PM.
    - *Example 2:* Punch-in at 10:30 AM -> Expected punch-out target is 7:30 PM.
    - *Example 3:* Punch-in at 11:00 AM -> Expected punch-out target is 8:00 PM.

### 3.2 Early Logout Thresholds and Consequences

Early Out occurs when an employee punches out prior to completing their 9-hour target out time. The system calculates the early departure minutes ($E = \text{Target Out} - \text{Actual Punch-Out}$) and classifies the record under the authoritative rules:

1. **Within Early Out Grace Window ($E \le 60\text{ minutes}$):**
   - Punching out up to **60 minutes before the target time** is permitted under the shift grace period.
   - **System Classification:** **Full Day Present**. No violation is logged (`is_early_out = false`, `early_out_minutes = 0`).
   - *Example (for 7:00 PM target):* Punch-out at or after 6:00 PM is treated as Full Day with no violation.

2. **Early Out Warning Violation ($60 < E \le 90\text{ minutes}$):**
   - Punching out **between 61 minutes and 90 minutes before the target time**.
   - **System Classification:** **Full Day Present with an Early Logout Violation**.
   - The attendance status remains Full Day, but an official Early Logout violation is recorded against the employee (`is_early_out = true`, `early_out_minutes = E`).
   - *Example (for 7:00 PM target):* Punch-out between 5:30 PM and 5:59 PM triggers an Early Out violation.

3. **Early Out Half Day Deduction ($90 < E \le 300\text{ minutes}$):**
   - Punching out **more than 90 minutes before the target time** (up to 5 hours early).
   - **System Classification:** **Half Day Marked (`status = half_day`, `is_half_day = true`)**.
   - **Mutually Exclusive Rule:** A Half Day and an Early Logout violation **never apply on the same day**. When a Half Day is marked because early departure exceeds 90 minutes, the Early Logout violation is suppressed (`is_early_out = false`, `early_out_minutes = 0`).
   - *Example (for 7:00 PM target):* Punch-out between 2:00 PM and 5:29 PM marks the day as Half Day.

4. **Absent / LWP Cutoff ($E > 300\text{ minutes}$ or Net Worked Minutes < Minimum Threshold):**
   - Punching out **more than 5 hours (300 minutes) before the target time** (e.g., leaving before 2:00 PM for a 7:00 PM shift), or failing to complete the minimum net worked minutes required by policy (`absent_below_minutes`).
   - **System Classification:** **Absent / Leave Without Pay (LWP)**.

### 3.3 Warning-Based Violation Progression (Late Arrival & Early Logout)

Qualifying Late Arrival and Early Logout violations follow an automated warning progression:

- **1st Violation:** Warning violation recorded.
- **2nd Violation:** Warning violation recorded.
- **3rd Violation:** Half-day violation deduction marked in accordance with the configured attendance policy rules.

Employees should monitor their daily attendance records in HRMS and take timely corrective action or submit regularization where eligible.

### 3.4 Missed Punch Policy

Employees must complete both punch-in and punch-out for their working day.

- **1st Missed Punch:** Warning violation recorded.
- **2nd Missed Punch:** Warning violation recorded.
- **3rd Missed Punch:** Treated as Leave Without Pay (LWP), in accordance with company attendance policy.

Employees must submit an attendance regularization request for valid missed punches permitted under the HRMS workflow.

### 3.5 Attendance Blocked Status

When an attendance record is marked as **Attendance Blocked**, the employee cannot mark regular attendance until the anomaly is resolved. The employee must submit a regularization request explaining the discrepancy along with necessary details. Submitting a regularization request does not automatically unblock attendance; approval from the authorized manager or HR is required.

## 4. Employee Profile Completion and Pending Documents

### 4.1 Mandatory Profile Completion

Employees must complete and submit their required HRMS profile before becoming eligible to mark attendance.

The employee must:

- Fill in all mandatory profile fields.
- Provide the required personal and employment information.
- Upload mandatory documents where requested.
- Review the entered information for accuracy.
- Submit the completed profile through HRMS.

### 4.2 Profile Pending Status

**Employees whose profiles are pending completion or submission are not permitted to mark attendance until they complete and submit their required profiles.**

Employees must complete the required profile information and submit it through the designated HRMS workflow.

Where additional verification or approval is required, employees must follow the applicable process.

Employees should contact HR or the authorized administrator if they experience a profile submission issue that prevents them from becoming eligible to mark attendance.

Profile completion does not automatically guarantee document verification or approval where a separate verification process applies.

### 4.3 Employee Documents

Employees must provide the required documents, which may include:

- PAN card.
- Aadhaar card.
- Educational certificates.
- Experience letter, where applicable.
- Relieving letter, where applicable.
- Salary slips for the preceding three months, where applicable.
- Offer letter or other employment documentation, where required.

Employees must ensure that submitted documents are genuine, accurate, and up to date. Documents must be handled according to company privacy and record-management practices.

## 5. Attendance Regularization Policy

Attendance regularization is the formal process for requesting corrections to attendance records.

Regularization may be required for eligible cases such as:

- Missed punch-in or punch-out.
- Incorrectly recorded attendance.
- Attendance discrepancies.
- Other attendance correction scenarios supported by HRMS.

Employees must submit requests with accurate information and any required explanation or supporting evidence.

Regularization requests are subject to the applicable workflow, approval authority, and configured restrictions.

A request may be pending, approved, rejected, or otherwise processed according to the available HRMS statuses.

Employees must not assume that a submitted request has been approved until the final status is available.

Approved regularization may update the corresponding attendance record according to system rules. Rejected requests remain subject to the original attendance record and applicable policy consequences.

## 6. Leave Management Policy

### 6.1 Annual Leave Entitlement (Permanent / Confirmed Employees)

Eligible confirmed employees are entitled to an annual entitlement of **25 leaves per calendar year** (January through December), comprising two distinct leave categories:

- **Paid Leave (PL):** 18 days per year (accruing at 1.50 days per eligible month).
- **Sick Leave (SL):** 7 days per year (accruing at approximately 0.5833 days [7/12] per eligible month).

PL and SL balances are maintained and displayed in separate balance buckets in HRMS (`Available PL` and `Available SL`).

### 6.2 Stage-Based Allocation and Eligibility

Leave entitlement is strictly stage-based and determined by the employee's active lifecycle stage in HRMS:

1. **Internship:**
   - Paid interns receive an allocation of **1 leave** for the entire internship tenure, as configured in the policy. Unpaid interns have no paid leave entitlement.
   - Any leave taken beyond the allocated limit is treated as Leave Without Pay (LWP).
2. **Probation:**
   - Employees on probation receive an allocation of **1 leave** for their probation duration (standard 3 months).
   - Any leave taken beyond the allocated limit is treated as Leave Without Pay (LWP).
3. **Permanent (Confirmed Employees):**
   - Annual leave entitlement commences upon successful completion of probation and confirmation.
   - For employees confirmed mid-year, entitlement is calculated from the effective confirmation month through December using the authoritative monthly proration engine.

### 6.3 Authoritative Mid-Year Confirmation Proration Schedule

When an employee is confirmed, the HRMS automatically calculates the prorated allocation for the remaining months of the calendar year (from confirmation month through December) based on the exact formula:
- **Paid Leave (PL):** `(18 / 12) * remaining_months = 1.50 * remaining_months`
- **Sick Leave (SL):** `round((7 / 12) * remaining_months, 2)`
- **Total Allocation:** `round(PL + SL, 2)`

| Confirmation Month | Remaining Eligible Months | Paid Leaves (PL) | Sick Leaves (SL) | Total Allocation |
|---|---|---:|---:|---:|
| January | 12 (Jan–Dec) | 18.00 | 7.00 | 25.00 |
| February | 11 (Feb–Dec) | 16.50 | 6.42 | 22.92 |
| March | 10 (Mar–Dec) | 15.00 | 5.83 | 20.83 |
| April | 9 (Apr–Dec) | 13.50 | 5.25 | 18.75 |
| May | 8 (May–Dec) | 12.00 | 4.67 | 16.67 |
| June | 7 (Jun–Dec) | 10.50 | 4.08 | 14.58 |
| July | 6 (Jul–Dec) | 9.00 | 3.50 | 12.50 |
| August | 5 (Aug–Dec) | 7.50 | 2.92 | 10.42 |
| September | 4 (Sep–Dec) | 6.00 | 2.33 | 8.33 |
| October | 3 (Oct–Dec) | 4.50 | 1.75 | 6.25 |
| November | 2 (Nov–Dec) | 3.00 | 1.17 | 4.17 |
| December | 1 (Dec only) | 1.50 | 0.58 | 2.08 |

### 6.4 Leave Application, Increments, and Deduction Waterfall Flow

1. **Application Increments:**
   - Employees may apply for leave in **0.5-day increments** (half-day morning/afternoon, or full days: 0.5, 1.0, 1.5, 2.0, 2.5, etc.). Fractional requests such as 0.25 days are not supported.
2. **Leave Bucket Selection:**
   - When submitting a leave application, the employee must select either **Paid Leave (PL)** or **Sick Leave (SL)**.
3. **Automated Waterfall Deduction Flow:**
   - **If Paid Leave (PL) is selected:**
     - The requested days are first deducted from the `Available PL` balance.
     - If the PL balance is exhausted or insufficient, the remaining days automatically fall back and deduct from the `Available SL` balance.
     - Any shortfall remaining after exhausting both paid balances is treated as Leave Without Pay (LWP / LOP).
   - **If Sick Leave (SL) is selected:**
     - The requested days are first deducted from the `Available SL` balance.
     - If the SL balance is exhausted or insufficient, the remaining days automatically fall back and deduct from the `Available PL` balance.
     - Any shortfall remaining after exhausting both paid balances is treated as Leave Without Pay (LWP / LOP).

### 6.5 Monthly Quota and Accumulation

- The baseline orientation policy specifies a general guideline of up to two leaves per month.
- Accrued unused leave balances accumulate across months within the active calendar year and remain available for eligible leave applications, subject to manager approval.
- An employee may apply for leave up to their accumulated available balance, provided business requirements permit and approval is obtained.

### 6.6 Leave Application and Approval Process

- Employees should submit planned leave requests 2–5 days in advance through HRMS.
- Leave requests require approval from the reporting manager or authorized approver.
- A submitted request is not deemed approved until the approved status is recorded in HRMS.
- In emergencies or unexpected illness, intimation must be provided to the manager or HR as soon as practicable.

### 6.7 Sick Leave and Medical Certification

- Sick leave is intended for illness and medical recovery.
- A medical practitioner's certificate is mandatory when an employee avails more than two consecutive days of sick leave.
- The medical certificate must be uploaded or submitted to HR for regularization and approval.

### 6.8 Sandwich Leave Policy

- A sandwich rule applies when leave is taken contiguous with weekly offs or company holidays:
  - Example: Leave taken on both Friday and the following Monday results in Saturday and Sunday being counted as leave days (total 4-day leave deduction).
  - Example: Leave spanning Friday and Saturday (where Saturday is a working day or off) is evaluated under sandwich rules.
- Sandwich leave deductions are automatically computed based on the employee's assigned weekly off group and approved policy configuration.

### 6.9 Leave Carry-Forward and Year-End Expiry

- Unused leave balances are not carried forward to subsequent calendar years and lapse on 31 December.
- For November and December leave utilization:
  - Employees with seven or fewer pending leaves may utilize remaining leaves subject to business approval.
  - Employees with more than ten pending leaves may utilize up to 50% of the remaining balance, with the remainder lapsing under stated orientation guidelines.
  - The exact operational rule for balances between eight and ten leaves must be confirmed by HR prior to final policy publication.

## 7. Work From Home Policy

The company orientation policy specifies two Work From Home (WFH) days per month, subject to manager approval.

Employees working remotely must:

- Obtain the required approval.
- Maintain stable broadband or Wi-Fi connectivity.
- Provide internet proof or a speed test when requested under the company process.
- Remain available during working hours.
- Attend required meetings and daily stand-ups.
- Share work updates and communicate blockers proactively.
- Maintain accurate attendance records through HRMS.

Internet or electricity issues must be reported promptly to the appropriate manager or HR contact.

Any attendance adjustment or LWP consequence must follow the approved policy and applicable rules. Employees should not assume that every connectivity issue automatically results in LWP without the required assessment.

## 8. Communication and Work Expectations

All employees, whether working from the office or remotely, must:

- Remain reasonably available through designated official communication channels.
- Attend required meetings and daily stand-ups.
- Provide timely progress updates.
- Report blockers and delays proactively.
- Complete assigned work within agreed timelines.
- Maintain professional and respectful communication.

Employees are responsible for ownership, accountability, initiative, and timely delivery of assigned work.

## 9. Internship, Probation, and Confirmation

### 9.1 Internship

Internship duration is determined by the applicable offer letter and may typically range from one to six months.

The company orientation policy specifies one leave during the internship period. Additional leave is subject to the applicable LWP rule.

Interns are expected to demonstrate discipline, a learning attitude, and timely task completion.

At the end of the internship, the company may consider the individual for probation or discontinue the engagement in accordance with applicable terms and law.

### 9.2 Probation

The stated probation duration is three months, subject to the applicable employment documents.

During probation:

- Performance is evaluated.
- The company orientation policy specifies one leave during the probation period.
- Additional leave is subject to the applicable LWP rule.
- Employees must follow attendance, conduct, and reporting requirements.

### 9.3 Confirmation

After successful probation, the employee may receive confirmation and become eligible for the applicable annual leave allocation.

Confirmation and allocation must be recorded through the relevant company and HRMS processes.

## 10. Payroll and Salary Policy

The company orientation document states that salary is credited between the 7th and 10th of each month.

Any revised salary-credit timeline must be communicated through an approved company policy or official HR notification.

Employees should review their payroll information and raise discrepancies through the designated HR or payroll process.

Salary deductions, LWP calculations, and other payroll adjustments must be based on applicable approved rules, employment terms, and law.

## 11. Incentive Policy

The company orientation document describes the following incentive structure:

- General employees: 5%–7% of project value for eligible lead conversion.
- Sales and Business Development: 10% of project value.
- Quarterly team incentive: A 3% group incentive when the team achieves ₹25 lakh in a quarter.

Eligibility, the calculation basis, qualifying revenue, approval authority, and payout conditions are governed by the applicable approved incentive plan.

The percentages and thresholds stated here do not independently establish eligibility for a payout without satisfying the applicable incentive conditions.

## 12. Performance and Code of Conduct

Employees are expected to:

- Maintain professional behaviour and respectful communication.
- Follow company policies and reasonable workplace instructions.
- Protect company information and resources.
- Meet assigned responsibilities and performance expectations.
- Cooperate with performance reviews and improvement processes.
- Avoid unauthorized absence and misuse of company systems.

Performance concerns or policy violations may be reviewed through the applicable company process. Any corrective or disciplinary action must follow the employee's applicable employment terms and law.

## 13. Violations and Policy Compliance

Attendance warnings and violations are recorded according to the applicable HRMS rules.

The attendance rules specified in this policy include:

| Event | System Classification & Applicable Treatment |
|---|---|
| Arrival up to 11:15 AM | Within grace period; Full Day Present (No violation) |
| Arrival after 11:15 AM (1st & 2nd occurrence) | Late Arrival warning violation |
| Early punch-out within 60 minutes before target | Within grace period ($E \le 60$ min); Full Day Present (No violation) |
| Early punch-out between 61 and 90 minutes before target (1st & 2nd occurrence) | Full Day Present with Early Logout warning violation ($60 < E \le 90$ min) |
| 3rd qualifying Late Arrival or Early Logout violation | Half-day violation deduction |
| Early punch-out exceeding 90 minutes before target ($90 < E \le 300$ min) | **Half Day Marked** (Early Logout violation is suppressed) |
| Early punch-out exceeding 300 minutes (5 hours) or net work < minimum threshold | **Absent / Leave Without Pay (LWP)** |
| 1st & 2nd missed punch | Warning violation |
| 3rd missed punch | Leave Without Pay (LWP) |
| Attendance Blocked | Submit regularization request and follow manager/HR approval workflow |
| Profile pending or not submitted | Attendance marking remains unavailable until profile is completed and submitted |

These conditions must be evaluated using the applicable counting period, attendance rules, and system configuration.

An employee must not assume that submitting a regularization request automatically cancels an existing violation or LWP consequence.

Other conduct or policy violations are reviewed under the applicable company policy and employment terms. No additional automatic penalty should be applied unless supported by an approved rule.

## 14. Notice Period and Separation

The company orientation document specifies a standard notice period of two months.

Any performance improvement plan, notice waiver, termination, or other separation arrangement must follow the employee's signed employment documents, applicable company process, and law.

Employees must follow the prescribed resignation and handover procedures and obtain the required clearance before separation.

## 15. Company Assets and Exit Clearance

Employees must return company property and complete applicable clearance requirements before exit.

Company property may include:

- Laptop and other issued equipment.
- ID cards.
- Access credentials or access devices.
- Company documents and records.
- Other assigned assets.

Employees must cooperate with the applicable handover and clearance process.

## 16. Full and Final Settlement

The company orientation document states a full and final settlement timeline of 15–20 days after relieving, subject to asset clearance.

The applicable settlement timeline must be consistent with the employee's employment documents and governing law.

Employees should complete the required exit formalities and contact HR or payroll regarding outstanding settlement questions.

## 17. HRMS Usage, Records, and Notifications

Employees are responsible for using HRMS accurately and reviewing their relevant information, including:

- Employee profile and document status.
- Attendance and working-hour records.
- Leave applications and balances.
- Regularization requests and approval status.
- Applicable warnings and violations.
- Payroll and other available employee records.

Employees should report suspected errors through the designated HR or administrative workflow.

HRMS records, approvals, and notifications are governed by the system's access controls, audit requirements, and applicable company policies.

## 18. Policy Updates and Interpretation

Orbosis may review and update its policies when business requirements or applicable rules change.

Policy updates must be approved and published through the designated company process. Employees must review updated policies and acknowledge revised versions when required.

The applicable published policy version, together with the employee's signed employment documents and governing law, determines the rules applicable to the employee.

If a policy section is ambiguous, employees should seek clarification from HR rather than assume an undocumented rule.

Nothing in this policy overrides applicable law or grants the company authority to impose a consequence that is not legally or contractually permissible.

## 19. Employee Acknowledgement

By selecting **“I have read and agree”** and submitting the acknowledgement in HRMS, the employee confirms that:

1. The employee has been provided access to the displayed policy version.
2. The employee has had an opportunity to review the applicable terms and conditions.
3. The employee understands the responsibilities and procedures described in the policy.
4. The employee agrees to follow the applicable company policies, subject to employment terms and governing law.
5. The employee understands that HRMS records the policy version and acceptance timestamp.

Acknowledgement does not waive statutory rights or replace the employee's signed employment agreement.

**Policy Version:** Display the currently approved version from HRMS.  
**Effective Date:** Display the officially configured effective date.  
**Published By:** Authorized HR or company administrator.

---

**HR Review Required Before Final Publication**

The following matters must be confirmed before this policy is marked final:

- The counting period and reset rules for attendance violations.
- Whether the half violation on the third late/early occurrence has any further consequence.
- The missed-punch counting period and treatment of corrections.
- The exact conditions for Attendance Blocked and regularization.
- The November–December leave rule for balances of 8–10 days.
- Stage-based proration schedule and year-end carry-forward / lapse confirmation.
- The exact sandwich-leave triggers and applicable holiday treatment.
- Salary, incentive, notice-period, and settlement wording.

The policy must remain in Draft or Pending Approval status until the required decisions are approved.
POLICY;
    }

    public function down()
    {
        Schema::dropIfExists('employee_terms_acceptances');
        Schema::dropIfExists('company_terms');
    }
}
