<?php

namespace Wsmallnews\Cms\Boot;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Wsmallnews\Cms\CmsPlugin;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteService;
use Wsmallnews\User\Facades\UserConfig as UserConfigFacade;

/**
 * Auth config of one cms site (guard, two-factor, frontend URLs).
 *
 * The stored value is a closure so URLs resolve per call: route generation
 * needs the request's tenant, which does not exist at registration time.
 */
final class RegisterUserConfig extends SiteService
{
    public function register(Site $site): void
    {
        $module = app(CmsPlugin::class)->getId();

        UserConfigFacade::config($module, function () use ($site, $module): array {
            return [
                'guard' => $site->frontend($module)?->authGuard,
                'two_factor' => $site->getFrontendOption($module, 'two_factor', []),
                'urls' => [
                    'index' => $site->route($module, 'index'),
                    'login' => $site->route($module, 'login'),
                    'register' => $site->route($module, 'register'),
                    'profile' => $site->route($module, 'profile'),
                    'forgot-password' => $site->route($module, 'forgot.password'),
                    'reset-password' => fn ($params) => $site->route($module, 'reset.password', $params),
                    'verify-email' => $site->route($module, 'verify.email'),
                    'verify-email-verification' => function ($parameters) use ($site, $module) {
                        // 租户参数只在存在当前租户时补，避免单租户下塞入 null
                        if (($tenant = current_tenant()) && ! isset($parameters['tenant'])) {
                            $parameters['tenant'] = $tenant;
                        }

                        $frontend = $site->frontend($module);

                        return $frontend === null ? '' : URL::temporarySignedRoute(
                            $frontend->routeName('verify.email.verification'),
                            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                            $parameters
                        );
                    },
                    'password-confirm' => $site->route($module, 'password.confirm'),
                ],
            ];
        }, $site);
    }
}
