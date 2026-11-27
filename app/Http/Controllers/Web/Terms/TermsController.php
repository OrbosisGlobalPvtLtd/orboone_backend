<?php

namespace App\Http\Controllers\Web\Terms;

use App\Http\Controllers\Controller;
use App\Models\Core\UserM;
use App\Models\HRMS\Terms\CompanyTermsM;
use App\Services\HRMS\Terms\EmployeeTermsS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TermsController extends Controller
{
    public function show(Request $request, EmployeeTermsS $termsService)
    {
        /** @var UserM|null $user */
        $user = Auth::user();
        $employee = $termsService->employeeForUser($user);

        $requestedType = $request->query('preview_as') ?: $request->query('type');
        $terms = $termsService->currentPublishedForUser($user, $requestedType)
            ?: CompanyTermsM::query()->orderByDesc('id')->first();

        if (! $terms) {
            return redirect()->route('dashboard')->with('info', 'No terms & conditions document is currently published.');
        }

        $policyType = $terms->policy_type ?? ($requestedType ?: 'full_time');

        $hasAccepted = false;
        $acceptance = null;
        if ($employee) {
            $acceptance = \App\Models\HRMS\Terms\EmployeeTermsAcceptanceM::query()
                ->where('employee_id', $employee->id)
                ->where('terms_id', $terms->id)
                ->first();
            $hasAccepted = (bool) $acceptance;
        }

        $isAcceptanceRequired = $termsService->acceptanceRequired($user);
        $isAdminPreview = ! $employee || $request->has('preview_as') || $request->has('type');

        return view('terms.employee', compact(
            'terms',
            'employee',
            'hasAccepted',
            'acceptance',
            'isAcceptanceRequired',
            'isAdminPreview',
            'policyType'
        ));
    }

    public function accept(Request $request, EmployeeTermsS $termsService)
    {
        $request->validate(['accepted' => ['accepted']]);
        $user = $request->user();
        $terms = $termsService->currentPublishedForUser($user) ?: CompanyTermsM::query()->orderByDesc('id')->first();

        if (! $terms) {
            return redirect()->route('dashboard');
        }

        $employee = $termsService->employeeForUser($user);
        if ($employee) {
            if (! $termsService->accept($user, $terms, 'web', $request->ip(), $request->userAgent())) {
                abort(403);
            }
        }

        return redirect()->route('dashboard')->with('success', 'Terms & Conditions accepted successfully.');
    }

    public function adminIndex(Request $request)
    {
        $this->authorizeTermsManagement($request);
        $termsVersions = CompanyTermsM::query()->withCount('acceptances')->orderByDesc('id')->get();
        $draft = CompanyTermsM::query()->where('status', 'draft')->orderByDesc('id')->first();

        return view('settings.company-terms', compact('termsVersions', 'draft'));
    }

    public function updateActive(Request $request, CompanyTermsM $terms)
    {
        $this->authorizeTermsManagement($request);

        $data = $request->validate([
            'version' => ['required', 'string', 'max:32', 'unique:company_terms,version,' . $terms->id],
            'title' => ['required', 'string', 'max:191'],
            'effective_at' => ['nullable', 'date'],
            'content' => ['required', 'string', 'max:500000'],
        ]);

        $data['content_hash'] = hash('sha256', $data['content']);
        $terms->update($data);

        $returnUrl = $request->input('return_url', route('settings.company.index') . '#tab-terms');
        return redirect($returnUrl)->with('success', 'Company Policy Document & Terms updated successfully.');
    }

    public function createDraft(Request $request)
    {
        $this->authorizeTermsManagement($request);
        $policyType = $request->input('policy_type', 'full_time');
        if (!in_array($policyType, ['full_time', 'intern'])) {
            $policyType = 'full_time';
        }

        $data = $request->validate([
            'version' => ['required', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:191'],
            'content' => ['required', 'string', 'max:500000'],
            'publish_immediately' => ['nullable'],
        ]);

        $data['policy_type'] = $policyType;
        $publishImmediately = $request->boolean('publish_immediately');
        $data['status'] = $publishImmediately ? 'published' : 'draft';
        $data['effective_at'] = $publishImmediately ? now() : null;
        $data['created_by'] = $request->user()->id;
        $data['content_hash'] = hash('sha256', $data['content']);

        if ($publishImmediately) {
            DB::transaction(function () use ($data) {
                CompanyTermsM::query()
                    ->where('policy_type', $data['policy_type'])
                    ->where('status', 'published')
                    ->update(['status' => 'archived']);
                CompanyTermsM::query()->create($data);
            });
            $msg = 'New ' . ($data['policy_type'] === 'intern' ? 'Intern' : 'Full-Time') . ' terms version ' . $data['version'] . ' published and enforced immediately.';
        } else {
            CompanyTermsM::query()->create($data);
            $msg = 'Draft version ' . $data['version'] . ' created successfully.';
        }

        $returnUrl = $request->input('return_url', route('settings.company.index') . '#tab-terms');
        return redirect($returnUrl)->with('success', $msg);
    }

    public function updateDraft(Request $request, CompanyTermsM $terms)
    {
        $this->authorizeTermsManagement($request);
        abort_unless($terms->status === 'draft', 404);

        $data = $request->validate([
            'version' => ['required', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:191'],
            'content' => ['required', 'string', 'max:500000'],
        ]);

        $data['content_hash'] = hash('sha256', $data['content']);
        $terms->update($data);

        $returnUrl = $request->input('return_url', route('settings.company.index') . '#tab-terms');
        return redirect($returnUrl)->with('success', 'Draft saved.');
    }

    public function publishDraft(Request $request, CompanyTermsM $terms)
    {
        $this->authorizeTermsManagement($request);
        abort_unless($terms->status === 'draft', 404);

        DB::transaction(function () use ($terms) {
            CompanyTermsM::query()
                ->where('policy_type', $terms->policy_type ?? 'full_time')
                ->where('status', 'published')
                ->update(['status' => 'archived']);
            $terms->update([
                'status' => 'published',
                'effective_at' => now(),
                'content_hash' => hash('sha256', $terms->content),
            ]);
        });

        $returnUrl = $request->input('return_url', route('settings.company.index') . '#tab-terms');
        return redirect($returnUrl)->with('success', 'Terms version ' . $terms->version . ' is now published.');
    }

    public function destroyVersion(Request $request, CompanyTermsM $terms)
    {
        $this->authorizeTermsManagement($request);
        if ($terms->status === 'published') {
            return back()->withErrors(['error' => 'Cannot delete the currently published active terms. Archive it or publish another version first.']);
        }
        $terms->delete();

        $returnUrl = $request->input('return_url', route('settings.company.index') . '#tab-terms');
        return redirect($returnUrl)->with('success', 'Terms version removed.');
    }

    private function authorizeTermsManagement(Request $request): void
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $allowed = true;
        if (method_exists($user, 'hasRole')) {
            $allowed = $user->hasRole(['super_admin', 'admin', 'hr_admin', 'operations_admin']) 
                || ($user->is_super_admin ?? false) 
                || in_array($user->role ?? '', ['super_admin', 'admin', 'hr_admin']);
        }

        abort_unless($allowed, 403, 'Only HR administrators can manage Company Terms & Conditions.');
    }
}
