<?php

namespace App\Livewire\Concerns;

use App\Services\YoutubeKeyRejected;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait CallsExternalServices
{
    /**
     * Rate limit an outside call and turn a failure into a form error.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function external(string $field, callable $callback): mixed
    {
        $key = 'external:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            throw ValidationException::withMessages([$field => 'Terlalu banyak permintaan. Tunggu satu menit, lalu coba lagi.']);
        }

        RateLimiter::hit($key);

        try {
            return $callback();
        } catch (RequestException|ConnectionException $e) {
            report($e);

            throw ValidationException::withMessages([$field => 'Layanan sumber data tidak merespons. Coba lagi sebentar.']);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([$field => 'Anime ini sedang disinkronkan. Coba lagi sebentar.']);
        } catch (YoutubeKeyRejected $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }
    }
}
