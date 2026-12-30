<?php

namespace App\Services\LeadManagement;

use App\Models\LeadManagement\Lead;
use Illuminate\Support\Collection;

class LeadDuplicateService
{
    public function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $normalized = strtolower(trim($email));

        return $normalized !== '' ? $normalized : null;
    }

    public function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }

        return $digits;
    }

    public function normalizeCompanyName(?string $companyName): ?string
    {
        if ($companyName === null) {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', strtolower(trim($companyName))) ?? '';

        return $normalized !== '' ? $normalized : null;
    }

    public function normalizeWebsiteHost(?string $website): ?string
    {
        if ($website === null) {
            return null;
        }

        $trimmed = trim($website);
        if ($trimmed === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://' . $trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./i', '', $host) ?? $host);

        return $host !== '' ? $host : null;
    }

    public function findPotentialDuplicates(
        ?string $email,
        ?string $phone,
        ?string $companyName = null,
        ?string $website = null,
        ?int $ignoreLeadId = null
    ): Collection {
        $emailNorm = $this->normalizeEmail($email);
        $phoneNorm = $this->normalizePhone($phone);
        $companyNorm = $this->normalizeCompanyName($companyName);
        $websiteHost = $this->normalizeWebsiteHost($website);

        if ($emailNorm === null && $phoneNorm === null && $companyNorm === null && $websiteHost === null) {
            return collect();
        }

        $selectColumns = ['id', 'lead_code', 'full_name', 'company_name', 'email', 'phone', 'website', 'stage', 'owner_employee_id'];
        $withOwner = [
            'owner' => function ($q) {
                $q->without(['department', 'designation', 'position', 'systemRole', 'profile'])
                    ->select(['id', 'user_id', 'employee_code']);
            },
            'owner.user:id,name',
        ];

        $matches = collect();

        // 1. Exact normalized email / phone matches first (never truncated by broad LIKE matches)
        if ($emailNorm !== null || $phoneNorm !== null) {
            $exactQuery = Lead::query()
                ->select($selectColumns)
                ->with($withOwner)
                ->where(function ($q) use ($emailNorm, $phoneNorm) {
                    if ($emailNorm !== null) {
                        $q->orWhere('email_normalized', $emailNorm);
                    }
                    if ($phoneNorm !== null) {
                        $q->orWhere('phone_normalized', $phoneNorm);
                    }
                });

            if ($ignoreLeadId !== null) {
                $exactQuery->where('id', '!=', $ignoreLeadId);
            }

            $matches = $exactQuery->limit(25)->get();
        }

        // 2. Broad company / website candidates (filtered in-memory for normalized match)
        if (($companyNorm !== null || $websiteHost !== null) && $matches->count() < 25) {
            $broadQuery = Lead::query()
                ->select($selectColumns)
                ->with($withOwner)
                ->where(function ($q) use ($companyNorm, $websiteHost) {
                    if ($companyNorm !== null) {
                        $tokens = array_filter(explode(' ', $companyNorm), fn ($t) => $t !== '');
                        $escaped = array_map(fn ($t) => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $t), $tokens);
                        $likePattern = '%' . implode('%', $escaped) . '%';
                        $q->orWhereRaw('LOWER(company_name) LIKE ?', [$likePattern]);
                    }
                    if ($websiteHost !== null) {
                        $q->orWhere('website', 'like', '%' . $websiteHost . '%');
                    }
                });

            if ($ignoreLeadId !== null) {
                $broadQuery->where('id', '!=', $ignoreLeadId);
            }
            if ($matches->isNotEmpty()) {
                $broadQuery->whereNotIn('id', $matches->pluck('id')->all());
            }

            $broadMatches = $broadQuery->limit(100)->get()->filter(function (Lead $lead) use ($companyNorm, $websiteHost) {
                if ($companyNorm !== null && $this->normalizeCompanyName($lead->company_name) === $companyNorm) {
                    return true;
                }
                if ($websiteHost !== null && $this->normalizeWebsiteHost($lead->website) === $websiteHost) {
                    return true;
                }

                return false;
            });

            $matches = $matches->concat($broadMatches)->take(25);
        }

        return $matches->values();
    }
}
