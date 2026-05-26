<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptchaAlternativeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test a successful registration with correct CAPTCHA parameters.
     */
    public function test_successful_registration_with_valid_captcha(): void
    {
        $captchaTime = time() - 35; // Formulario cargado hace 35 segundos (satisface time-trap de 30s)
        $captchaSign = hash_hmac('sha256', $captchaTime . '|' . 'test-session-id', config('app.key'));

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'captcha_time' => $captchaTime,
            'captcha_sign' => $captchaSign,
            'secondary_email' => '', // Honeypot vacío
            'website_url' => '',     // Honeypot vacío
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);
    }

    /**
     * Test registration is rejected if the honeypot field is filled.
     */
    public function test_registration_fails_if_honeypot_field_is_filled(): void
    {
        $captchaTime = time() - 35;
        $captchaSign = hash_hmac('sha256', $captchaTime . '|' . 'test-session-id', config('app.key'));

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'captcha_time' => $captchaTime,
            'captcha_sign' => $captchaSign,
            'secondary_email' => 'spammer@bot.com', // Honeypot rellenado
            'website_url' => '',
        ]);

        $response->assertSessionHasErrors(['captcha_time']);
        $this->assertGuest();
    }

    /**
     * Test registration is rejected if it is submitted too fast (less than 30 seconds).
     */
    public function test_registration_fails_if_submitted_too_fast(): void
    {
        $captchaTime = time(); // Enviado de inmediato
        $captchaSign = hash_hmac('sha256', $captchaTime . '|' . 'test-session-id', config('app.key'));

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'captcha_time' => $captchaTime,
            'captcha_sign' => $captchaSign,
            'secondary_email' => '',
            'website_url' => '',
        ]);

        $response->assertSessionHasErrors(['captcha_time']);
        $this->assertGuest();
    }

    /**
     * Test registration is rejected if the captcha signature is invalid.
     */
    public function test_registration_fails_if_signature_is_invalid(): void
    {
        $captchaTime = time() - 35;
        $captchaSign = 'invalid-signature-12345'; // Firma inválida

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'captcha_time' => $captchaTime,
            'captcha_sign' => $captchaSign,
            'secondary_email' => '',
            'website_url' => '',
        ]);

        $response->assertSessionHasErrors(['captcha_time']);
        $this->assertGuest();
    }
}
