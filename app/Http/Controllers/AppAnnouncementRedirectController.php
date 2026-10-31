<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AppAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppAnnouncementRedirectController extends Controller
{
    /**
     * Handle smart device-aware redirection for app announcement action links.
     */
    public function handle(Request $request, string $slug): RedirectResponse
    {
        /** @var AppAnnouncement|null $announcement */
        $announcement = AppAnnouncement::where('firestore_id', $slug)
            ->orWhere('id', $slug)
            ->first();

        if (! $announcement) {
            return redirect('/');
        }

        $userAgent = (string) $request->header('User-Agent', '');
        $isIos = (bool) preg_match('/(iPhone|iPad|iPod|Macintosh.*Mobile)/i', $userAgent);
        $isAndroid = (bool) preg_match('/Android/i', $userAgent);

        if ($isIos && filled($announcement->action_url_ios)) {
            return redirect()->away($announcement->action_url_ios);
        }

        if ($isAndroid && filled($announcement->action_url_android)) {
            return redirect()->away($announcement->action_url_android);
        }

        // Fallbacks
        if ($isIos && filled($announcement->action_url)) {
            return redirect()->away($announcement->action_url);
        }

        if ($isAndroid && filled($announcement->action_url)) {
            return redirect()->away($announcement->action_url);
        }

        $targetUrl = $announcement->action_url_android
            ?: ($announcement->action_url_ios ?: $announcement->action_url);

        if (filled($targetUrl)) {
            return redirect()->away($targetUrl);
        }

        return redirect('/');
    }
}
