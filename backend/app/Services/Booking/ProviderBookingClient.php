<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\ProviderIntegration;
use App\Models\ServiceBookingConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to a provider's booking system using the integration settings the provider entered:
 * base URL, per-service create path and method, status and cancel paths ({reference} placeholder), and token.
 *
 * The request body follows the service's request schema (fields from ServiceBookingConfig::REQUEST_FIELDS; the
 * optional phone is left out when the tourist has none); answers must match its response schema
 * (at least a "status" the platform understands, and a "reference" when creating).
 */
class ProviderBookingClient
{
    /**
     * Sends the booking with its Idempotency-Key, so a retry after a lost answer returns the same booking.
     */
    public function create(Booking $booking): ProviderAnswer
    {
        $integration = $this->integration($booking);
        $config = $booking->service->bookingConfig
            ?? throw new ProviderCallFailed('The service has no booking settings.', retryable: false);

        $response = $this->send(
            fn () => $this->request($integration)
                ->withHeaders(['Idempotency-Key' => $booking->idempotency_key])
                ->send($config->http_method, $this->url($integration, $config->create_path), ['json' => $this->body($booking, $config)]),
        );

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
            fn () => $this->request($integration)->send($integration->status_method, $this->url($integration, $integration->status_path, $booking)),
        ));
    }

    public function cancel(Booking $booking): ProviderAnswer
    {
        $integration = $this->integration($booking);

        if (! $integration->cancel_path) {
            throw new ProviderCallFailed('The provider does not accept cancellations through the platform.', retryable: false);
        }

        return $this->answer($this->send(
            fn () => $this->request($integration)->send($integration->cancel_method, $this->url($integration, $integration->cancel_path, $booking)),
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
            $response = $this->request($integration)->send($integration->status_method, $url);
        } catch (ConnectionException) {
            return new ConnectionCheck(false, 'تعذّر الوصول إلى نظام الحجز. تحقّق من العنوان الأساسي وأن النظام يعمل.');
        }

        return match (true) {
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

    private function request(ProviderIntegration $integration): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->withToken($integration->auth_token)
            ->timeout((int) config('services.virtual_booking.timeout'));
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

        return array_intersect_key($values, $schema);
    }

    /**
     * The tourist's primary phone contact, or their first phone when none is marked primary.
     */
    private function primaryPhone(Booking $booking): ?string
    {
        $phones = $booking->user->contacts->where('type', 'phone');

        return ($phones->firstWhere('is_primary', true) ?? $phones->first())?->value;
    }

    /**
     * @param  callable(): Response  $call
     */
    private function send(callable $call): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $exception) {
            throw new ProviderCallFailed('Could not reach the provider: '.$exception->getMessage());
        }

        if ($response->successful()) {
            return $response;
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
