<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\ProviderIntegration;
use App\Models\ServiceBookingConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to a provider's booking system using the integration settings the provider entered:
 * base URL, per-service create path and method, status and cancel paths ({reference} placeholder), and token.
 *
 * The request body follows the service's request schema (fields from ServiceBookingConfig::REQUEST_FIELDS; the
 * optional phone is left out when the tourist has none), plus the tourist's answers to the provider's own booking
 * fields as saved in the booking; answers must match its response schema
 * (at least a "status" the platform understands, and a "reference" when creating).
 *
 * Every call goes through call(): the host is checked by BookingHostGuard at request time and the connection is
 * pinned to the checked address (no DNS rebinding), and redirects are never followed (a redirect could point
 * anywhere, including the platform's own network).
 */
class ProviderBookingClient
{
    public function __construct(private BookingHostGuard $guard) {}

    /**
     * Sends the booking with its Idempotency-Key, so a retry after a lost answer returns the same booking.
     */
    public function create(Booking $booking): ProviderAnswer
    {
        $integration = $this->integration($booking);
        $config = $booking->service->bookingConfig
            ?? throw new ProviderCallFailed('The service has no booking settings.', retryable: false);

        $response = $this->send($this->call(
            $integration,
            $config->http_method,
            $this->url($integration, $config->create_path),
            ['json' => $this->body($booking, $config)],
            ['Idempotency-Key' => $booking->idempotency_key],
        ));

        $answer = $this->answer($response, $config->response_schema ?? []);

        if ($answer->reference === null) {
            throw new ProviderCallFailed('The provider answer has no booking reference.');
        }

        return $answer;
    }

    public function status(Booking $booking): ProviderAnswer
    {
        $integration = $this->integration($booking);

        return $this->answer($this->send(
            $this->call($integration, $integration->status_method, $this->url($integration, $integration->status_path, $booking)),
        ));
    }

    public function cancel(Booking $booking): ProviderAnswer
    {
        $integration = $this->integration($booking);

        if (! $integration->cancel_path) {
            throw new ProviderCallFailed('The provider does not accept cancellations through the platform.', retryable: false);
        }

        return $this->answer($this->send(
            $this->call($integration, $integration->cancel_method, $this->url($integration, $integration->cancel_path, $booking)),
        ));
    }

    /**
     * Sends a status request for a made-up reference with the saved settings. "Not found" means the system
     * was reached and accepted the token; 401/403 means the token was refused.
     */
    public function checkConnection(ProviderIntegration $integration): ConnectionCheck
    {
        $url = rtrim($integration->base_url, '/').'/'.ltrim(str_replace('{reference}', 'connection-test', $integration->status_path), '/');

        try {
            $response = $this->call($integration, $integration->status_method, $url);
        } catch (ProviderCallFailed $exception) {
            return new ConnectionCheck(false, $exception->retryable
                ? 'تعذّر الوصول إلى نظام الحجز. تحقّق من العنوان الأساسي وأن النظام يعمل.'
                : 'عنوان نظام الحجز يشير إلى شبكة داخلية، فلا تتصل به المنصة.');
        }

        return match (true) {
            $response->redirect() => new ConnectionCheck(false, "أعاد نظام الحجز توجيه الطلب (HTTP {$response->status()})، والمنصة لا تتبع التوجيه. أدخل العنوان النهائي.", $response->status()),
            $response->successful(), $response->status() === 404 => new ConnectionCheck(true, 'تم الوصول إلى نظام الحجز وقُبل رمز المصادقة.', $response->status()),
            in_array($response->status(), [401, 403], true) => new ConnectionCheck(false, 'وصلنا إلى نظام الحجز لكنه رفض رمز المصادقة.', $response->status()),
            $response->serverError() => new ConnectionCheck(false, "نظام الحجز يعاني من خطأ (HTTP {$response->status()}). حاول لاحقاً.", $response->status()),
            default => new ConnectionCheck(false, "ردّ نظام الحجز بحالة غير متوقعة (HTTP {$response->status()}). تحقّق من مسار الاستعلام وطريقته.", $response->status()),
        };
    }

    private function integration(Booking $booking): ProviderIntegration
    {
        $booking->loadMissing('service.provider.integration', 'service.bookingConfig');

        return $booking->service->provider->integration
            ?? throw new ProviderCallFailed('The provider has no booking integration.', retryable: false);
    }

    /**
     * One guarded HTTP call: the host is checked now and the connection pinned to that address; redirects are
     * returned as they are, never followed.
     *
     * @param  array<string, mixed>  $options
     * @param  array<string, string>  $headers
     *
     * @throws ProviderCallFailed when the host is refused or cannot be reached
     */
    private function call(ProviderIntegration $integration, string $method, string $url, array $options = [], array $headers = []): Response
    {
        $parts = parse_url($url);
        $host = (string) ($parts['host'] ?? '');
        $address = $this->guard->addressFor($host);

        if ($address !== null && ! $this->guard->canPinConnections()) {
            throw new ProviderCallFailed('Calls to booking systems need the PHP curl extension to pin the checked address; the call was refused.', retryable: false);
        }

        $request = Http::acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->withHeaders($headers)
            ->timeout((int) config('services.virtual_booking.timeout'));

        if (filled($integration->auth_token)) {
            $request->withToken($integration->auth_token);
        }

        if ($address !== null && ! filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            $request->withOptions(['curl' => [CURLOPT_RESOLVE => [$this->pin($host, $parts, $address)]]]);
        }

        try {
            return $request->send($method, $url, $options);
        } catch (ConnectionException $exception) {
            throw new ProviderCallFailed('Could not reach the provider: '.$exception->getMessage());
        }
    }

    /**
     * A curl resolve entry ("host:port:address") so the connection goes to the address that was checked.
     *
     * @param  array<string, mixed>  $parts
     */
    private function pin(string $host, array $parts, string $address): string
    {
        $port = $parts['port'] ?? (strtolower($parts['scheme'] ?? 'http') === 'https' ? 443 : 80);
        $address = str_contains($address, ':') ? "[{$address}]" : $address;

        return "{$host}:{$port}:{$address}";
    }

    private function url(ProviderIntegration $integration, string $path, ?Booking $booking = null): string
    {
        $path = $booking ? str_replace('{reference}', rawurlencode((string) $booking->external_reference), $path) : $path;

        return rtrim($integration->base_url, '/').'/'.ltrim($path, '/');
    }

    /**
     * The fields named in the request schema, filled from the booking.
     *
     * @return array<string, mixed>
     */
    private function body(Booking $booking, ServiceBookingConfig $config): array
    {
        $booking->loadMissing('user.contacts');
        $values = array_filter([
            'customer_name' => $booking->user->name,
            'customer_email' => $booking->user->email,
            'customer_phone' => $this->primaryPhone($booking),
            'start_date' => $booking->start_date->toDateString(),
            'end_date' => $booking->end_date->toDateString(),
            'persons' => $booking->persons,
        ], fn (mixed $value): bool => $value !== null);
        $schema = $config->request_schema ?: array_diff_key(ServiceBookingConfig::REQUEST_FIELDS, array_flip(ServiceBookingConfig::OPTIONAL_REQUEST_FIELDS));

        $answers = collect($booking->answers ?? [])->mapWithKeys(fn (array $answer): array => [$answer['key'] => $answer['value']])->all();

        return [...array_intersect_key($values, $schema), ...$answers];
    }

    /**
     * The tourist's primary phone contact, or their first phone when none is marked primary.
     */
    private function primaryPhone(Booking $booking): ?string
    {
        $phones = $booking->user->contacts->where('type', 'phone');

        return ($phones->firstWhere('is_primary', true) ?? $phones->first())?->value;
    }

    private function send(Response $response): Response
    {
        if ($response->successful()) {
            return $response;
        }

        if ($response->redirect()) {
            throw new ProviderCallFailed("The provider answered a redirect (HTTP {$response->status()}); redirects are not followed.", retryable: false);
        }

        $retryable = $response->serverError() || in_array($response->status(), [408, 429], true);

        throw new ProviderCallFailed("The provider answered HTTP {$response->status()}.", $retryable);
    }

    /**
     * @param  array<string, string>  $schema  expected fields and their types (string, integer, date)
     */
    private function answer(Response $response, array $schema = []): ProviderAnswer
    {
        $body = $response->json();

        if (! is_array($body)) {
            throw new ProviderCallFailed('The provider answer is not JSON.');
        }

        foreach (['status' => 'string', ...$schema] as $field => $type) {
            if (! array_key_exists($field, $body) || ! $this->hasType($body[$field], $type)) {
                throw new ProviderCallFailed("The provider answer has no valid \"{$field}\".");
            }
        }

        if (! in_array($body['status'], Booking::PROVIDER_STATUSES, true)) {
            throw new ProviderCallFailed("The provider answered an unknown status \"{$body['status']}\".");
        }

        $reference = isset($body['reference']) && is_scalar($body['reference']) && (string) $body['reference'] !== '' ? (string) $body['reference'] : null;

        return new ProviderAnswer($reference, $body['status'], $body);
    }

    private function hasType(mixed $value, string $type): bool
    {
        return match ($type) {
            'integer' => is_int($value),
            'date' => is_string($value) && strtotime($value) !== false,
            default => is_string($value) && $value !== '',
        };
    }
}
