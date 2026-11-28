<?php

use App\Jobs\SendMarketingCampaignJob;
use App\Models\MarketingCampaign;
use App\Models\User;
use App\Services\Firestore\FirestoreClientFactory;
use Google\Cloud\Firestore\FieldValue;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:password {email? : El email del usuario} {password? : La nueva contraseña}', function () {
    $email = (string) ($this->argument('email') ?? '');
    if ($email === '' && $this->input->isInteractive()) {
        $email = (string) $this->ask('Introduce el email del usuario');
    }

    $password = (string) ($this->argument('password') ?? '');
    if ($password === '' && $this->input->isInteractive()) {
        $password = (string) $this->secret('Introduce la nueva contraseña');
    }

    if (blank($email)) {
        $this->error('El email es obligatorio.');

        return 1;
    }

    if (blank($password)) {
        $this->error('La contraseña no puede estar vacía.');

        return 1;
    }

    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("Usuario con email [{$email}] no encontrado.");

        return 1;
    }

    $user->password = $password;
    $user->save();

    $this->info("¡Contraseña de [{$email}] actualizada correctamente!");

    return 0;
})->purpose('Actualiza la contraseña de un usuario');

Artisan::command('marketing:send-scheduled', function () {
    $now = now();
    $campaigns = MarketingCampaign::where('status', MarketingCampaign::STATUS_SCHEDULED)
        ->where('scheduled_at', '<=', $now)
        ->get();

    if ($campaigns->isEmpty()) {
        $this->info('No hay campañas programadas pendientes de envío.');

        return 0;
    }

    foreach ($campaigns as $campaign) {
        $this->info("Despachando campaña programada ID [{$campaign->id}] - Asunto: {$campaign->subject}");
        $campaign->update(['status' => MarketingCampaign::STATUS_QUEUED]);
        SendMarketingCampaignJob::dispatch($campaign->id);
    }

    $this->info("Se han despachado {$campaigns->count()} campañas programadas.");

    return 0;
})->purpose('Despacha las campañas de marketing programadas');

Artisan::command('partner:clean-redemption {identifier : Código promocional (ej: HARMONY) o email o UID del usuario}', function (FirestoreClientFactory $factory) {
    $identifier = trim((string) $this->argument('identifier'));
    if (blank($identifier)) {
        $this->error('Debes especificar un código promocional, email o UID.');

        return 1;
    }

    try {
        $client = $factory->make();
        $redemptionsCollection = $client->collection('promo_redemptions');
        $usersCollection = $client->collection('users');
        $promoCodesCollection = $client->collection('promo_codes');

        $docsToDelete = [];

        // 1. Buscar en promo_redemptions por ID exacto, por promoCode, por userEmail o por userUid
        $directDoc = $redemptionsCollection->document($identifier)->snapshot();
        if ($directDoc->exists()) {
            $docsToDelete[] = $directDoc;
        } else {
            // Buscar por promoCode (mayúsculas)
            $byCode = $redemptionsCollection->where('promoCode', '=', strtoupper($identifier))->documents();
            foreach ($byCode as $doc) {
                if ($doc->exists()) {
                    $docsToDelete[] = $doc;
                }
            }

            // Si no encontró por código, buscar por userEmail
            if (empty($docsToDelete)) {
                $byEmail = $redemptionsCollection->where('userEmail', '=', $identifier)->documents();
                foreach ($byEmail as $doc) {
                    if ($doc->exists()) {
                        $docsToDelete[] = $doc;
                    }
                }
            }

            // Si no encontró por email, buscar por userUid
            if (empty($docsToDelete)) {
                $byUid = $redemptionsCollection->where('userUid', '=', $identifier)->documents();
                foreach ($byUid as $doc) {
                    if ($doc->exists()) {
                        $docsToDelete[] = $doc;
                    }
                }
            }
        }

        if (empty($docsToDelete)) {
            $this->warn("No se encontraron canjes en 'promo_redemptions' para [{$identifier}].");

            // Comprobar si existe el usuario en users/ por UID directamente
            $userDoc = $usersCollection->document($identifier)->snapshot();
            if ($userDoc->exists()) {
                $this->info("Limpiando campos promocionales en users/{$identifier}...");
                $usersCollection->document($identifier)->set([
                    'referredByPartnerId' => FieldValue::deleteField(),
                    'promoCodeRedeemed' => FieldValue::deleteField(),
                    'promoProExpiresAt' => FieldValue::deleteField(),
                ], ['merge' => true]);
                $this->info("¡Usuario users/{$identifier} limpiado correctamente!");
            }

            return 0;
        }

        $cleanedCount = 0;
        foreach ($docsToDelete as $doc) {
            $data = $doc->data() ?? [];
            $docId = $doc->id();
            $userUid = $data['userUid'] ?? null;
            $userEmail = $data['userEmail'] ?? 'N/A';
            $promoCode = $data['promoCode'] ?? 'N/A';

            $this->info("Canje encontrado: Doc [{$docId}] - Usuario: {$userEmail} (UID: {$userUid}) - Código: {$promoCode}");

            // Eliminar documento de canje
            $redemptionsCollection->document($docId)->delete();
            $this->line("  ✓ Documento promo_redemptions/{$docId} eliminado.");

            // Limpiar datos del usuario en Firestore
            if (! empty($userUid)) {
                $usersCollection->document($userUid)->set([
                    'referredByPartnerId' => FieldValue::deleteField(),
                    'promoCodeRedeemed' => FieldValue::deleteField(),
                    'promoProExpiresAt' => FieldValue::deleteField(),
                ], ['merge' => true]);
                $this->line("  ✓ Campos promocionales eliminados de users/{$userUid}.");
            }

            // Decrementar o reiniciar currentUses en promo_codes si existe
            if (! empty($promoCode)) {
                $codeDoc = $promoCodesCollection->document(strtoupper($promoCode));
                $codeSnap = $codeDoc->snapshot();
                if ($codeSnap->exists()) {
                    $curr = (int) ($codeSnap->data()['currentUses'] ?? 0);
                    $newUses = max(0, $curr - 1);
                    $codeDoc->set(['currentUses' => $newUses], ['merge' => true]);
                    $this->line("  ✓ Código promo_codes/{$promoCode} actualizado (currentUses: {$newUses}).");
                }
            }

            $cleanedCount++;
        }

        $this->info("¡Limpieza en Firestore completada ({$cleanedCount} canjes eliminados)!");
        $this->comment("👉 RECUERDA: En el móvil Android debes ir a 'Ajustes > Aplicaciones > ScoreBox > Almacenamiento > Borrar datos' para que la app no tenga en caché el canje anterior.");

        return 0;
    } catch (\Throwable $e) {
        $this->error('Error ejecutando limpieza: '.$e->getMessage());

        return 1;
    }
})->purpose('Elimina canjes de códigos promocionales y limpia el usuario en Firestore para repetir pruebas');

Schedule::command('marketing:send-scheduled')->everyMinute();
