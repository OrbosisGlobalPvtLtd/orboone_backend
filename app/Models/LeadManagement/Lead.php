<?php

namespace App\Models\LeadManagement;

use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\ProjectManagement\ProjectM;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leads';

    public const STAGES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'meeting_scheduled' => 'Meeting Scheduled',
        'proposal_sent' => 'Proposal Sent',
        'negotiation' => 'Negotiation',
        'on_hold' => 'On Hold',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    public const SOURCES = [
        'linkedin' => 'LinkedIn',
        'website' => 'Website',
        'referral' => 'Referral',
        'cold_email' => 'Cold Email',
        'networking_event' => 'Networking Event',
        'existing_client' => 'Existing Client',
        'inbound_call' => 'Inbound Call',
        'other' => 'Other',
    ];

    public const SERVICE_INTERESTS = [
        'hrms' => 'HRMS / OrboOne',
        'web_app' => 'Web Application Development',
        'mobile_app' => 'Mobile App Development',
        'custom_software' => 'Custom Software / ERP',
        'ui_ux' => 'UI/UX Design',
        'staff_augmentation' => 'Dedicated Team / Staff Augmentation',
        'cloud_devops' => 'Cloud & DevOps',
        'ai_automation' => 'AI & Automation',
        'other' => 'Other',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    public const LOST_REASONS = [
        'budget_pricing' => 'Budget / Pricing',
        'competitor_selected' => 'Competitor Selected',
        'no_response' => 'No Response / Unresponsive',
        'timing_project_deferred' => 'Timing / Project Deferred',
        'requirements_not_a_fit' => 'Requirements Not a Fit',
        'project_cancelled' => 'Project Cancelled',
        'duplicate' => 'Duplicate',
        'other' => 'Other',
    ];

    public const INDUSTRIES = [
        'it_software' => 'IT & Software / SaaS',
        'fintech' => 'FinTech & Banking',
        'healthcare' => 'Healthcare & Pharma',
        'ecommerce_retail' => 'E-Commerce & Retail',
        'manufacturing' => 'Manufacturing & Industrial',
        'education' => 'Education & EdTech',
        'real_estate' => 'Real Estate & Construction',
        'logistics' => 'Logistics & Supply Chain',
        'consulting' => 'Consulting & Professional Services',
        'other' => 'Other',
    ];

    public const CURRENCIES = [
        'INR' => 'INR (₹)',
        'USD' => 'USD ($)',
        'EUR' => 'EUR (€)',
        'GBP' => 'GBP (£)',
        'AED' => 'AED',
        'SGD' => 'SGD',
    ];

    public static function configuredIndustries(): array
    {
        $configured = config('lead_management.industries', []);

        return is_array($configured) && $configured !== [] ? $configured : self::INDUSTRIES;
    }

    public static function configuredCurrencies(): array
    {
        $configured = config('lead_management.currencies', []);

        return is_array($configured) && $configured !== [] ? $configured : self::CURRENCIES;
    }

    public static function defaultCurrency(): string
    {
        $default = (string) config('lead_management.default_currency', 'INR');

        return array_key_exists($default, self::configuredCurrencies()) ? $default : 'INR';
    }

    protected $fillable = [
        'lead_code',
        'full_name',
        'company_name',
        'designation',
        'email',
        'email_normalized',
        'phone',
        'phone_normalized',
        'alternate_phone',
        'website',
        'industry',
        'city',
        'state',
        'country',
        'source',
        'source_detail',
        'creation_method',
        'service_interests',
        'stage',
        'priority',
        'estimated_value',
        'currency',
        'expected_close_date',
        'owner_employee_id',
        'assigned_at',
        'next_follow_up_at',
        'last_activity_at',
        'requirement_summary',
        'lost_reason',
        'lost_remarks',
        'on_hold_reason',
        'on_hold_until',
        'won_at',
        'won_remarks',
        'contract_reference',
        'conversion_status',
        'converted_project_id',
        'converted_at',
        'version',
        'archived_at',
        'archived_by',
        'created_by',
        'idempotency_key',
        'updated_by',
    ];

    protected $casts = [
        'service_interests' => 'array',
        'estimated_value' => 'decimal:2',
        'expected_close_date' => 'date',
        'on_hold_until' => 'date',
        'assigned_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'won_at' => 'datetime',
        'converted_at' => 'datetime',
        'archived_at' => 'datetime',
        'version' => 'integer',
    ];

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function owner()
    {
        return $this->belongsTo(EmployeeM::class, 'owner_employee_id');
    }

    public function convertedProject()
    {
        return $this->belongsTo(ProjectM::class, 'converted_project_id');
    }

    public function projectConversion()
    {
        return $this->hasOne(LeadProjectConversion::class, 'lead_id');
    }

    public function activities()
    {
        return $this->hasMany(LeadActivity::class, 'lead_id')->orderByDesc('activity_at');
    }

    public function followUps()
    {
        return $this->hasMany(LeadFollowUp::class, 'lead_id')->orderBy('due_at');
    }

    public function auditLogs()
    {
        return $this->hasMany(LeadAuditLog::class, 'lead_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function attachments()
    {
        return $this->hasMany(LeadAttachment::class, 'lead_id')->orderByDesc('created_at');
    }

    public function creator()
    {
        return $this->belongsTo(UserM::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(UserM::class, 'updated_by');
    }

    public function archiver()
    {
        return $this->belongsTo(UserM::class, 'archived_by');
    }
}

