<?php

use App\Http\Controllers\API\Admin\AdminAnnouncementController;
use App\Http\Controllers\API\Admin\AdminFaqController;
use App\Http\Controllers\API\Admin\AdminLegalDocumentController;
use App\Http\Controllers\API\Admin\AdminUserController;
use App\Http\Controllers\API\Admin\RolePermissionController;
use App\Http\Controllers\API\AdminDisbursementController;
use App\Http\Controllers\API\AdminWithdrawalController;
use App\Http\Controllers\API\AmbassadorController;
use App\Http\Controllers\API\AnalyticsController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CampaignController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\ContactController;
use App\Http\Controllers\API\CountryController;
use App\Http\Controllers\API\CurrencyController;
use App\Http\Controllers\API\DisbursementController;
use App\Http\Controllers\API\DonationController;
use App\Http\Controllers\API\EventController;
use App\Http\Controllers\API\FamilyMemberController;
use App\Http\Controllers\API\FaqController;
use App\Http\Controllers\API\FundraiserController;
use App\Http\Controllers\API\InitiativeController;
use App\Http\Controllers\API\InsuranceController;
use App\Http\Controllers\API\LegalDocumentController;
use App\Http\Controllers\API\MediaController;
use App\Http\Controllers\API\NeedController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\OtpController;
use App\Http\Controllers\API\PartnerController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\PlanController;
use App\Http\Controllers\API\PollController;
use App\Http\Controllers\API\PostController;
use App\Http\Controllers\API\PreferenceController;
use App\Http\Controllers\API\PublicMemberController;
use App\Http\Controllers\API\TestimonyController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\UsersController;
use App\Http\Controllers\API\WebhookController;
use App\Http\Controllers\API\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::post('/contact', [ContactController::class, 'submit']);
Route::get('/faqs/types', [FaqController::class, 'types']);
Route::get('/faqs', [FaqController::class, 'index']);
Route::get('/legal', [LegalDocumentController::class, 'index']);
Route::get('/legal/{slug}', [LegalDocumentController::class, 'show']);
Route::get('/legal/{document}/pdf', [LegalDocumentController::class, 'pdf']);
Route::get('/member/{member_id}', [PublicMemberController::class, 'show']);
Route::controller(AuthController::class)->group(function () {
    Route::group(['prefix' => 'auth'], function () {
        Route::post('/login', 'login')->middleware('throttle:login');
        Route::post('/register', 'register');
        Route::post('/change-password', 'changePassword');
        Route::post('/generate-token', 'generateToken');
        Route::post('/logout', 'logout')->middleware(['auth:sanctum']);
        Route::post('/magic-link', 'generateMagicLink')->middleware(['auth:sanctum']);
        Route::get('/magic-link/verify', 'loginViaMagicLink')->name('magic-link.verify')->middleware('signed');
    });
    Route::group(['prefix' => 'google'], function () {
        Route::post('/login', 'loginWithGoogle');
        Route::post('/generate-url', 'generateGoogleUrl');
        Route::post('/callback', 'handleGoogleCallback');
    });
});

Route::controller(OtpController::class)->group(function () {
    Route::group(['prefix' => 'otp'], function () {
        Route::post('/send', 'index');
        Route::post('/verify', 'verify');
    });
});

Route::controller(CountryController::class)->group(function () {
    Route::group(['prefix' => 'countries'], function () {
        Route::get('/', 'index');
    });
});

Route::controller(UserController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'user'], function () {
        Route::get('/', 'index');
        Route::post('/change-password', 'changePassword');
        Route::post('/avatar', 'updateAvatar');
        Route::get('/transactions', 'transactions');
        Route::get('/preferences', [PreferenceController::class, 'index']);
        Route::put('/preferences', [PreferenceController::class, 'update']);
        Route::post('/pin', 'updatePin');
        Route::put('/profile', 'updateProfile');
        Route::post('transfer', 'transfer');
        Route::get('withdraw-account', 'withdrawAccount');
        Route::get('referrals', 'referrals');
        Route::get('subscriptions', 'subscriptions');
        Route::delete('/delete', 'deactivate');
        Route::post('/notification-token', 'updateNotificationToken');
    });
    Route::post('/users/notification-token', 'updateNotificationToken');
});

Route::controller(CampaignController::class)->group(function () {
    Route::group(['prefix' => 'campaigns'], function () {
        Route::get('/', 'index');
        Route::get('/export', 'export')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::get('/urgent', 'urgentCampaigns');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::get('/types', 'types');
        Route::get('/analytics', 'analytics')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::get('/user-donated', 'userDonatedCampaigns');
        Route::get('/{campaign}', 'show');
        Route::put('/{campaign}', 'update')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::post('/{campaign}/complete', 'complete')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::delete('/{campaign}', 'destroy')->middleware(['auth:sanctum', 'permission:campaign_management']);
    });
});

Route::controller(NeedController::class)->group(function () {
    Route::group(['prefix' => 'needs'], function () {
        Route::get('/', 'index');
        Route::post('/', 'create')->middleware(['auth:sanctum']);
        Route::get('/{need}', 'find');
        Route::put('/{need}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/{need}', 'delete')->middleware(['auth:sanctum']);
    });
});

Route::controller(InitiativeController::class)->group(function () {
    Route::group(['prefix' => 'initiatives'], function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::get('/{initiative}', 'show');
        Route::put('/{initiative}', 'update')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::delete('/{initiative}', 'destroy')->middleware(['auth:sanctum', 'permission:campaign_management']);
    });
});

Route::controller(UsersController::class)->group(function () {
    Route::get('/users/account-types', 'account_types');
    Route::post('/users/notification-token', 'updateNotificationToken')->middleware(['auth:sanctum']);
    Route::group(['prefix' => 'users', 'middleware' => ['auth:sanctum', 'permission:user_management']], function () {
        Route::get('/', 'index');
        Route::get('/export', 'export');
        Route::get('/{user}', 'show');
        Route::get('/{user}/audits', 'audits');
        Route::get('/{user}/transactions', 'transactions');
        Route::get('/{user}/donations', 'donations');
        Route::get('/{user}/referrals', 'referrals');
        Route::put('/{user}', 'update');
        Route::put('/{user}/suspend', 'suspend');
        Route::put('/{user}/unsuspend', 'unsuspend');
        Route::put('/{user}/deactivate', 'deactivate');
        Route::put('/{user}/reactivate', 'reactivate');
        Route::delete('/{user}', 'destroy');
    });
});

Route::controller(InsuranceController::class)->group(function () {
    Route::group(['prefix' => 'insurances'], function () {
        Route::get('/', 'index')->middleware(['auth:sanctum']);
        Route::get('/all', 'all');
        Route::post('/', 'create')->middleware(['auth:sanctum']);
        Route::get('/{insurance}', 'show');
        Route::put('/{insurance}', 'update')->middleware(['auth:sanctum']);
        Route::delete('/{insurance}', 'destroy')->middleware(['auth:sanctum']);
    });
});

Route::controller(DonationController::class)->group(function () {
    Route::group(['prefix' => 'donations'], function () {
        Route::get('/', 'index')->middleware(['auth:sanctum', 'permission:donation_management']);
        Route::get('/export', 'export')->middleware(['auth:sanctum', 'permission:donation_management']);
        Route::get('/mediums', 'mediums');
        Route::get('/leaderboard', 'leaderboard');
        Route::post('/{type}/{id}/wallet', 'donateViaWallet')->middleware(['auth:sanctum']);
        Route::post('/{type}/{id}/initialize', 'initializePayment');
        Route::post('/{type}/{id}/paystack/initialize', 'initializePayment');
        Route::get('/verify', 'verifyPaystack');
        Route::get('/{donation}', 'show')->whereUuid('donation')->middleware(['auth:sanctum', 'permission:donation_management']);
        Route::post('/{donation}/flag', 'flag')->whereUuid('donation')->middleware(['auth:sanctum', 'permission:donation_management']);
        Route::delete('/{donation}/flag', 'unflag')->whereUuid('donation')->middleware(['auth:sanctum', 'permission:donation_management']);
    });
});

Route::controller(PlanController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'plans'], function () {
        Route::get('/', 'index')->withoutMiddleware(['auth:sanctum']);
        Route::get('/{id}', 'show')->withoutMiddleware(['auth:sanctum']);
        Route::post('/', 'store')->middleware(['permission:membership_management']);
        Route::post('/subscribe', 'subscribe');
        Route::post('/initialize-subscription', 'initializeSubscription');
        Route::put('/{id}', 'update')->middleware(['permission:membership_management']);
        Route::delete('/{id}', 'destroy')->middleware(['permission:membership_management']);
    });
});

Route::controller(PaymentController::class)->group(function () {
    Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);
    Route::post('/webhooks/paystack', [WebhookController::class, 'handlePaystack']);
    Route::post('/webhooks/paypal', [WebhookController::class, 'handlePayPal']);
    Route::post('/webhooks/flutterwave', [WebhookController::class, 'handleFlutterwave']);
    Route::post('/webhooks/nomba', [WebhookController::class, 'handleNomba']);

    Route::group(['middleware' => ['auth:sanctum'], 'prefix' => 'payments'], function () {
        Route::post('/initialize', 'initialize');
        Route::get('/verify', 'verify');
    });
});

Route::controller(NotificationController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'notifications'], function () {
        Route::get('/', 'index');
        Route::post('/{id}/read', 'markAsRead');
        Route::delete('/{id}', 'destroy');
    });
});

Route::controller(WithdrawalController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'withdrawals'], function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/banks', 'banks');
        Route::get('/resolve-bank-account', 'resolveBankAccount');
        Route::post('/withdraw', 'withdraw');
        Route::get('/requests', 'requests');
        Route::post('/requests/{id}/cancel', 'cancel');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
    });
});

Route::controller(AdminWithdrawalController::class)->middleware(['auth:sanctum', 'permission:financial_records'])->group(function () {
    Route::group(['prefix' => 'admin/withdrawals'], function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/{id}/approve', 'approve');
        Route::post('/{id}/reject', 'reject');
        Route::post('/{id}/mark-paid', 'markPaid');
    });
});

Route::controller(MediaController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'media'], function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::delete('/{id}', 'destroy');
    });
});

Route::controller(AnalyticsController::class)->middleware(['auth:sanctum', 'permission:reports_analytics'])->group(function () {
    Route::group(['prefix' => 'analytics'], function () {
        Route::get('/', 'index');
        Route::get('/donation-chartly-annualy', 'donationChartlyAnnualy');
        Route::get('/top-performing-campaigns', 'topPerformingCampaigns');
        Route::get('/leaderboard', 'leaderboard')->withoutMiddleware(['auth:sanctum', 'admin', 'permission:reports_analytics']);
        Route::get('/disbursements', 'disbursementStats')->middleware(['permission:financial_records']);
    });

    Route::controller(FundraiserController::class)->group(function () {
        Route::group(['prefix' => 'fundraisers'], function () {
            Route::get('/', 'index');
            Route::get('/export', 'export');
            Route::post('/', 'store');
            Route::post('/{user}/reset-password', 'resetPassword');
        });
    });
});

Route::controller(CategoryController::class)->group(function () {
    Route::group(['prefix' => 'categories'], function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:system_settings']);
    });
});

Route::controller(PostController::class)->group(function () {
    Route::group(['prefix' => 'posts'], function () {
        Route::get('/', 'index');
        Route::get('/{slug}', 'show');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:system_settings']);
    });
});

Route::controller(EventController::class)->group(function () {
    Route::group(['prefix' => 'events'], function () {
        Route::get('/', 'index');
        Route::get('/{slug}', 'show');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:campaign_management']);
        Route::post('/{id}/attend', 'attend')->middleware(['auth:sanctum']);
        Route::post('/{id}/attend-external', 'attendExternal');
        Route::post('/{id}/paystack/initialize', 'initializePaystack');
        Route::get('/paystack/verify', 'verifyPaystack');
    });
});

Route::controller(TestimonyController::class)->group(function () {
    Route::group(['prefix' => 'testimonies'], function () {
        Route::get('/', 'index');
        Route::get('/{slug}', 'show');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:system_settings']);
    });
});

Route::controller(AmbassadorController::class)->group(function () {
    Route::group(['prefix' => 'ambassadors'], function () {
        Route::get('/', 'index');
        Route::get('/{slug}', 'show');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:system_settings']);
    });
});

Route::controller(PartnerController::class)->group(function () {
    Route::group(['prefix' => 'partners'], function () {
        Route::get('/', 'index');
        Route::get('/{slug}', 'show');
        Route::post('/', 'store')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::put('/{id}', 'update')->middleware(['auth:sanctum', 'permission:system_settings']);
        Route::delete('/{id}', 'destroy')->middleware(['auth:sanctum', 'permission:system_settings']);
    });
});

Route::controller(DisbursementController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'campaigns/{campaignId}/disbursements'], function () {
        Route::get('/financials', 'getCampaignFinancials');
        Route::post('/validate', 'validateDisbursement');
        Route::post('/send-otp', 'sendOtp');
        Route::get('/', 'getCampaignDisbursements');
        Route::post('/', 'store');
    });

    Route::group(['prefix' => 'needs/{needId}/disbursements'], function () {
        Route::get('/financials', 'getNeedFinancials');
        Route::post('/validate', 'validateNeedDisbursement');
        Route::post('/send-otp', 'sendNeedOtp');
        Route::get('/', 'getNeedDisbursements');
        Route::post('/', 'store');
    });

    Route::group(['prefix' => 'disbursements'], function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/', 'store');
        Route::post('/{id}/disburse', 'disburse')->middleware(['permission:financial_records']);
        Route::post('/{id}/reject', 'reject')->middleware(['permission:financial_records']);
    });
});

Route::controller(AdminDisbursementController::class)->middleware(['auth:sanctum', 'permission:financial_records'])->group(function () {
    Route::group(['prefix' => 'admin/disbursements'], function () {
        Route::get('/', 'index');
        Route::post('/{id}/approve', 'approve');
        Route::post('/{id}/hold', 'hold');
        Route::post('/{id}/reject', 'reject');
    });
});

Route::controller(FamilyMemberController::class)->middleware(['auth:sanctum'])->group(function () {
    Route::group(['prefix' => 'family-tree'], function () {
        Route::get('/admin', 'adminIndex')->middleware(['permission:user_management']);
        Route::get('/admin/{id}', 'adminShow')->middleware(['permission:user_management']);
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{id}', 'show');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
    });
});

Route::controller(CurrencyController::class)->group(function () {
    Route::group(['prefix' => 'currencies'], function () {
        Route::get('/', 'index');
        Route::get('/rates', 'rates');
        Route::get('/convert', 'convert');
    });
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth:sanctum']], function () {
    Route::get('/announcements', [AdminAnnouncementController::class, 'index']);
    Route::post('/announcements', [AdminAnnouncementController::class, 'store']);

    Route::group(['middleware' => ['permission:system_settings']], function () {
        Route::get('/faqs', [AdminFaqController::class, 'index']);
        Route::post('/faqs', [AdminFaqController::class, 'store']);
        Route::get('/faqs/types', [AdminFaqController::class, 'types']);
        Route::post('/faqs/types', [AdminFaqController::class, 'storeType']);
        Route::put('/faqs/types/{faqType}', [AdminFaqController::class, 'updateType']);
        Route::delete('/faqs/types/{faqType}', [AdminFaqController::class, 'destroyType']);
        Route::put('/faqs/{faq}', [AdminFaqController::class, 'update']);
        Route::delete('/faqs/{faq}', [AdminFaqController::class, 'destroy']);

        Route::get('/legal', [AdminLegalDocumentController::class, 'index']);
        Route::get('/legal/catalogue', [AdminLegalDocumentController::class, 'catalogue']);
        Route::post('/legal', [AdminLegalDocumentController::class, 'store']);
        Route::get('/legal/{legalDocument}', [AdminLegalDocumentController::class, 'show']);
        Route::get('/legal/{legalDocument}/pdf', [AdminLegalDocumentController::class, 'pdf']);
        Route::put('/legal/{legalDocument}', [AdminLegalDocumentController::class, 'update']);
        Route::delete('/legal/{legalDocument}', [AdminLegalDocumentController::class, 'destroy']);

        Route::get('/roles', [RolePermissionController::class, 'indexRoles']);
        Route::post('/roles', [RolePermissionController::class, 'storeRole']);
        Route::get('/roles/{role}', [RolePermissionController::class, 'showRole']);
        Route::put('/roles/{role}', [RolePermissionController::class, 'updateRole']);
        Route::delete('/roles/{role}', [RolePermissionController::class, 'deleteRole']);
        Route::get('/permissions', [RolePermissionController::class, 'indexPermissions']);
    });

    Route::group(['middleware' => ['permission:user_management']], function () {
        Route::get('/users', [AdminUserController::class, 'indexAdminUsers']);
        Route::post('/users', [AdminUserController::class, 'storeAdminUser']);
        Route::put('/users/{user}', [AdminUserController::class, 'updateAdminUser']);
        Route::delete('/users/{user}', [AdminUserController::class, 'deleteAdminUser']);
    });

    Route::group(['middleware' => ['permission:poll_management']], function () {
        Route::get('/polls', [PollController::class, 'index']);
        Route::post('/polls', [PollController::class, 'store']);
        Route::get('/polls/{poll}', [PollController::class, 'show']);
        Route::put('/polls/{poll}', [PollController::class, 'update']);
        Route::delete('/polls/{poll}', [PollController::class, 'destroy']);
        Route::get('/polls/{poll}/summary', [PollController::class, 'summary']);
        Route::get('/polls/{poll}/responses', [PollController::class, 'responses']);
    });
});

// Authenticated user poll routes
Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::get('/polls', [PollController::class, 'index']);
    Route::get('/poll', [PollController::class, 'index']);
    Route::get('/polls/{poll}', [PollController::class, 'show']);
    Route::get('/poll/{poll}', [PollController::class, 'show']);
    Route::post('/polls/{poll}/vote', [PollController::class, 'vote']);
    Route::post('/poll/{poll}/vote', [PollController::class, 'vote']);
});
