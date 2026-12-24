<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', 'Home::index');
$routes->get('about', 'ClientWebsiteController::about');
$routes->get('business-plan', 'ClientWebsiteController::businessPlan');
$routes->get('contact', 'ClientWebsiteController::contact');
$routes->get('index.html', 'ClientWebsiteController::legacyPage/index');
$routes->get('about.html', 'ClientWebsiteController::legacyPage/about');
$routes->get('businessplan.html', 'ClientWebsiteController::legacyPage/businessplan');
$routes->get('contact.html', 'ClientWebsiteController::legacyPage/contact');
$routes->get('login.html', 'ClientWebsiteController::legacyPage/login');
$routes->get('register.html', 'ClientWebsiteController::legacyPage/register');
$routes->get('site-assets/img/(:segment)', 'ClientWebsiteController::file/img/$1');
$routes->get('site-assets/pdf/(:segment)', 'ClientWebsiteController::file/pdf/$1');
$routes->get('site-assets/(:segment)', 'ClientWebsiteController::file/$1');
$routes->get('NextBitGlobal/img/(:segment)', 'ClientWebsiteController::file/img/$1');
$routes->get('NextBitGlobal/pdf/(:segment)', 'ClientWebsiteController::file/pdf/$1');
$routes->get('NextBitGlobal/(:segment)', 'ClientWebsiteController::file/$1');

$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('register', 'Auth\RegisterController::index');
    $routes->post('register', 'Auth\RegisterController::store');
    $routes->get('login', 'Auth\LoginController::index');
    $routes->post('login', 'Auth\LoginController::attempt');
    $routes->get('forgot-password', 'Auth\ForgotPasswordController::index');
    $routes->post('forgot-password', 'Auth\ForgotPasswordController::send');
    $routes->get('reset-password/(:segment)', 'Auth\ForgotPasswordController::resetForm/$1');
    $routes->post('reset-password/(:segment)', 'Auth\ForgotPasswordController::reset/$1');
    $routes->get('admin/login', 'Admin\AuthController::login');
    $routes->post('admin/login', 'Admin\AuthController::attempt');
});

$routes->get('verify-email/(:segment)', 'Auth\RegistrationEmailVerificationController::verify/$1');
$routes->get('resend-verification', 'Auth\RegistrationEmailVerificationController::resendForm');
$routes->post('resend-verification', 'Auth\RegistrationEmailVerificationController::resend');
$routes->post('api/sponsor-lookup', 'Auth\SponsorLookupController::lookup');
$routes->get('logout', 'Auth\LoginController::logout');
$routes->post('logout', 'Auth\LoginController::logout');
$routes->get('confirm-email-change/(:segment)', 'ConfirmEmailChangeController::confirm/$1');

$routes->group('support-view', ['filter' => 'supportView'], static function (RouteCollection $routes): void {
    $routes->post('start', 'SupportView\SessionController::start');
    $routes->post('end', 'SupportView\SessionController::end');
    $routes->get('ended', 'SupportView\SessionController::ended');
    $routes->get('dashboard', 'SupportView\PortalController::dashboard');
    $routes->get('profile', 'SupportView\PortalController::profile');
    $routes->get('investments', 'SupportView\PortalController::investments');
    $routes->get('referrals', 'SupportView\PortalController::referrals');
    $routes->get('genealogy', 'SupportView\PortalController::genealogy');
    $routes->get('support', 'SupportView\PortalController::support');
    $routes->get('(:any)', static function () {
        return redirect()->to(site_url('support-view/dashboard'));
    });
});

$routes->get('media/platform-logo', 'Media\PlatformLogoController::show');
$routes->get('media/investment-payment-qr', 'Media\InvestmentPaymentQrController::show');

$routes->group('admin', ['filter' => 'admin'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Admin\DashboardController::index');
    $routes->get('logout', 'Admin\AuthController::logout');
    $routes->post('logout', 'Admin\AuthController::logout');

    $routes->get('members', 'Admin\MemberController::index');
    $routes->get('members/active', 'Admin\MemberController::index/active');
    $routes->get('members/inactive', 'Admin\MemberController::index/inactive');
    $routes->get('members/create', 'Admin\MemberController::create');
    $routes->post('members', 'Admin\MemberController::store');
    $routes->post('members/(:segment)/impersonate', 'Admin\ImpersonationController::grant/$1');
    $routes->get('members/(:segment)', 'Admin\MemberController::show/$1');

    $routes->get('support', 'Admin\SupportController::index');
    $routes->get('support/(:segment)', 'Admin\SupportController::show/$1');
    $routes->post('support/(:segment)/reply', 'Admin\SupportController::reply/$1');
    $routes->post('support/(:segment)/status', 'Admin\SupportController::status/$1');

    $routes->get('investments', 'Admin\InvestmentController::index');
    $routes->post('investments/(:segment)/approve', 'Admin\InvestmentController::approve/$1');
    $routes->post('investments/(:segment)/reject', 'Admin\InvestmentController::reject/$1');
    $routes->get('investment-payment-settings', 'Admin\InvestmentPaymentSettingsController::index');
    $routes->post('investment-payment-settings', 'Admin\InvestmentPaymentSettingsController::save');

    $routes->get('referrals', 'Admin\ReferralController::index');
    $routes->get('genealogy', 'Admin\ReferralController::genealogy');
    $routes->get('referrals/(:segment)', 'Admin\ReferralController::show/$1');

    $routes->get('settings', 'Admin\SettingsController::index');
    $routes->post('settings', 'Admin\SettingsController::update');
    $routes->post('settings/logo', 'Admin\SettingsController::uploadLogo');

    $routes->get('(:any)', static function () {
        return redirect()->to(site_url('admin/investments'))
            ->with('warning', 'Coin-based features are no longer available. Review direct USD investments instead.');
    });
});

$routes->group('member', ['filter' => 'member'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Member\DashboardController::index');
    $routes->get('profile', 'Member\ProfileController::index');
    $routes->post('profile', 'Member\ProfileController::update');
    $routes->post('profile/cancel-email-change', 'Member\ProfileController::cancelPendingEmail');
    $routes->get('security', 'Member\SecurityController::index');
    $routes->post('security/password', 'Member\SecurityController::updatePassword');

    $routes->get('investments', 'Member\InvestmentController::index');
    $routes->get('investments/withdraw', 'Member\InvestmentController::withdrawalPage');
    $routes->post('investments', 'Member\InvestmentController::submit');
    $routes->post('investments/withdraw', 'Member\InvestmentController::withdraw');

    $routes->get('referrals', 'Member\ReferralController::index');
    $routes->get('genealogy', 'Member\ReferralController::genealogy');
    $routes->get('genealogy/children', 'Member\ReferralController::children');

    $routes->get('support', 'Member\SupportController::index');
    $routes->get('support/create', 'Member\SupportController::create');
    $routes->post('support', 'Member\SupportController::store');
    $routes->get('support/(:segment)', 'Member\SupportController::show/$1');
    $routes->post('support/(:segment)/reply', 'Member\SupportController::reply/$1');

    $routes->get('(:any)', static function () {
        return redirect()->to(site_url('member/investments'))
            ->with('warning', 'Coin-based features are no longer available. Use direct USD investments instead.');
    });
});


$routes->get('run-migrations/(:segment)', static function ($key) {
    // Change this secret key to your own strong random key.
    $secretKey = 'CHANGE_THIS_TO_A_LONG_RANDOM_SECRET_KEY';

    if (! hash_equals($secretKey, $key)) {
        return service('response')
            ->setStatusCode(403)
            ->setBody('Access denied.');
    }

    try {
        $migrate = \Config\Services::migrations();

        $migrate->latest();

        return 'SUCCESS: Database migrations completed successfully.';
    } catch (\Throwable $e) {
        log_message('error', 'Migration error: ' . $e->getMessage());

        return service('response')
            ->setStatusCode(500)
            ->setBody('Migration failed. Check application logs.');
    }
});