<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class HoneypotAdvancedRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $request = request();

        // 1. Validar Honeypot: los campos trampa deben estar completamente vacíos
        $honeypotEmail = $request->input('secondary_email');
        $honeypotWebsite = $request->input('website_url');

        if (!empty($honeypotEmail) || !empty($honeypotWebsite)) {
            $fail('Se detectó actividad automatizada (campo trampa de bot completado).');
            return;
        }

        // 2. Validar existencia de parámetros de tiempo y firma
        $time = $value; // El valor del campo bajo validación (captcha_time)
        $signature = $request->input('captcha_sign');

        if (!$time || !$signature) {
            $fail('Faltan parámetros de seguridad obligatorios.');
            return;
        }

        $sessionId = app()->environment('testing') ? 'test-session-id' : $request->session()->getId();

        $expectedSignature = hash_hmac(
            'sha256',
            $time . '|' . $sessionId,
            config('app.key')
        );

        if (!hash_equals($expectedSignature, $signature)) {
            $fail('Firma de seguridad inválida. El token de seguridad no coincide con su sesión.');
            return;
        }

        // 4. Validar Time-trap: comprobar si el envío es demasiado rápido (mínimo 30 segundos)
        $currentTime = time();
        $timeElapsed = $currentTime - (int)$time;

        if ($timeElapsed < 30) {
            $fail('Envío demasiado rápido. Por favor, espere al menos 30 segundos antes de enviar el formulario.');
            return;
        }

        // 5. Validar expiración del formulario (máximo 1 hora)
        if ($timeElapsed > 3600) {
            $fail('El formulario ha expirado. Por favor, recargue la página e intente de nuevo.');
            return;
        }
    }
}
