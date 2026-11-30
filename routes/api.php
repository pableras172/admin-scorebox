<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AppAnnouncementApiController;
use App\Http\Controllers\Api\MarketingCampaignApiController;
use App\Http\Controllers\Api\PartnerOnboardingApiController;
use App\Http\Controllers\Api\ScoreDocumentApiController;
use App\Http\Controllers\Api\SuggestionApiController;
use App\Http\Middleware\ValidateScoreBoxApiKey;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/suggestions', [SuggestionApiController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('api.suggestions.store');

    Route::post('/partners/onboarding', [PartnerOnboardingApiController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('api.partners.onboarding');

    Route::middleware([ValidateScoreBoxApiKey::class, 'throttle:60,1'])->group(function (): void {
        // 1. Marketing Campaigns API
        Route::get('/campaigns', [MarketingCampaignApiController::class, 'index'])->name('api.campaigns.index');
        Route::post('/campaigns', [MarketingCampaignApiController::class, 'store'])->name('api.campaigns.store');
        Route::get('/campaigns/{id}', [MarketingCampaignApiController::class, 'show'])->name('api.campaigns.show');

        // 2. Score Catalog API (Single & Batch)
        Route::get('/scores', [ScoreDocumentApiController::class, 'index'])->name('api.scores.index');
        Route::post('/scores', [ScoreDocumentApiController::class, 'store'])->name('api.scores.store');
        Route::post('/scores/batch', [ScoreDocumentApiController::class, 'storeBatch'])->name('api.scores.store-batch');
        Route::post('/catalog', [ScoreDocumentApiController::class, 'store'])->name('api.catalog.store');
        Route::get('/scores/{id}', [ScoreDocumentApiController::class, 'show'])->name('api.scores.show');
        Route::get('/scores/{id}/download', [ScoreDocumentApiController::class, 'download'])->name('api.scores.download');
        Route::get('/genres', [ScoreDocumentApiController::class, 'genres'])->name('api.scores.genres');
        Route::get('/band-types', [ScoreDocumentApiController::class, 'bandTypes'])->name('api.scores.band-types');
        Route::get('/authors', [ScoreDocumentApiController::class, 'authors'])->name('api.scores.authors');
        Route::get('/authors/{id}', [ScoreDocumentApiController::class, 'authorDetail'])->name('api.scores.author-detail');

        // 3. App Announcements API
        Route::get('/announcements', [AppAnnouncementApiController::class, 'index'])->name('api.announcements.index');
        Route::post('/announcements', [AppAnnouncementApiController::class, 'store'])->name('api.announcements.store');
        Route::get('/announcements/{id}', [AppAnnouncementApiController::class, 'show'])->name('api.announcements.show');
    });
});
