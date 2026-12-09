<?php

namespace App\Http\Requests\Provider;

use App\Rules\PhoneNumber;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Replaces the provider's contact list.
 */
class UpdateContactsRequest extends FormRequest
{
    /**
     * @var array<string, array{0: string, 1: string}>
     */
    private const FORMATS = [
        'phone' => [PhoneNumber::PATTERN, 'أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.'],
        'whatsapp' => [PhoneNumber::PATTERN, 'أدخل رقم واتساب صحيحاً، مثل +963 944 123 456.'],
        'telegram' => ['/^(@[A-Za-z0-9_]{5,32}|https:\/\/t\.me\/[A-Za-z0-9_]{5,32})$/', 'أدخل اسم مستخدم تلغرام يبدأ بـ @ أو رابط t.me.'],
        'website' => ['/^https?:\/\/[^\s]+\.[^\s]+$/', 'أدخل رابط موقع يبدأ بـ http:// أو https://.'],
    ];

    public function authorize(): Response
    {
        return Gate::inspect('edit', $this->user()->providerProfile);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contacts' => ['present', 'array', 'max:10'],
            'contacts.*.type' => ['required', 'in:'.implode(',', array_keys(self::FORMATS))],
            'contacts.*.value' => ['required', 'string', 'max:255'],
            'contacts.*.is_primary' => ['required', 'boolean'],
            'contacts.*.is_public' => ['required', 'boolean'],
        ];
    }

    /**
     * Each value must fit its type, and each type has at most one primary contact.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $primaryTypes = [];

                foreach ((array) $this->input('contacts', []) as $index => $contact) {
                    $type = $contact['type'] ?? null;

                    if (! isset(self::FORMATS[$type]) || $validator->errors()->has("contacts.{$index}.*")) {
                        continue;
                    }

                    [$pattern, $message] = self::FORMATS[$type];

                    if (! preg_match($pattern, trim((string) ($contact['value'] ?? '')))) {
                        $validator->errors()->add("contacts.{$index}.value", $message);
                    }

                    if (filter_var($contact['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        if (isset($primaryTypes[$type])) {
                            $validator->errors()->add("contacts.{$index}.is_primary", 'يمكن تحديد وسيلة أساسية واحدة فقط لكل نوع.');
                        }

                        $primaryTypes[$type] = true;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contacts' => 'وسائل التواصل',
            'contacts.*.type' => 'نوع الوسيلة',
            'contacts.*.value' => 'القيمة',
        ];
    }
}
