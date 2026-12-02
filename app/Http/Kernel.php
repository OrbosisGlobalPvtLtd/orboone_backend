<?php

namespace App\Http;

use App\Http\Middleware\CheckAccess;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use App\Http\Middleware\TrustHosts;
use App\Http\Middleware\TrustProxies;       
use Illuminate\Http\Middleware\HandleCors;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use App\Http\Middleware\TrimStrings;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EncryptCookies;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\CheckEmployeeProfileCompletion;
use App\Http\Middleware\RequireEmployeeTermsAcceptance;
use App\Http\Middleware\RequireEmployeeTermsAcceptanceApi;
use App\Http\Middleware\Authenticate;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Auth\Middleware\Authorize;
use App\Http\Middleware\RedirectIfAuthenticated;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureWebAdminAccess;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckModuleAccess;
use App\Http\Middleware\CheckProfileComplete;
use App\Http\Middleware\EnsureUserIsEmployee;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        // TrustHosts::class,
        TrustProxies::class,
        HandleCors::class,
        PreventRequestsDuringMaintenance::class,
        ValidatePostSize::class,
        TrimStrings::class,
        ConvertEmptyStringsToNull::class,
        SecurityHeaders::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            // AuthenticateSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
            RequireEmployeeTermsAcceptance::class,
            ForcePasswordChange::class,
            CheckEmployeeProfileCompletion::class,
        ],

        'api' => [
            'throttle:api',
            SubstituteBindings::class,
            RequireEmployeeTermsAcceptanceApi::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => Authenticate::class,
        'auth.basic' => AuthenticateWithBasicAuth::class,
        'cache.headers' => SetCacheHeaders::class,
        'can' => Authorize::class,
        'guest' => RedirectIfAuthenticated::class,
        'password.confirm' => RequirePassword::class,
        'signed' => ValidateSignature::class,
        'throttle' => ThrottleRequests::class,
        'verified' => EnsureEmailIsVerified::class,
        'check.access' => CheckAccess::class,

        // Custom Middleware
        'web.admin.access' => EnsureWebAdminAccess::class,
        'permission' => CheckPermission::class,
        'module' => CheckModuleAccess::class,
        'check.profile.complete' => CheckProfileComplete::class,
        'employee.user' => EnsureUserIsEmployee::class,
        'employee.terms' => RequireEmployeeTermsAcceptance::class,
        'employee.terms.api' => RequireEmployeeTermsAcceptanceApi::class,
        'force.password.change' => ForcePasswordChange::class,
    ];
}
