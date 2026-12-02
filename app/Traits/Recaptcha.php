<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

trait Recaptcha
{
    /**
     * Ask Google whether the ticked reCAPTCHA box is genuine. When Google says no, its reason is logged.
     */
    public function validateRecaptcha($request)
    {
        try {
            $response = Http::asForm()->timeout(10)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('captcha.secret'),
                'response' => $request->input('g-recaptcha-response'),
                'remoteip' => $request->ip(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('reCAPTCHA check could not reach Google: '.$exception->getMessage());

            return false;
        }

        if ($response->json('success') !== true) {
            Log::warning('reCAPTCHA check failed', [
                'error-codes' => $response->json('error-codes'),
                'hostname' => $response->json('hostname'),
            ]);
        }

        return $response->json('success');
    }
}
