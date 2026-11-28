<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Promote a tourist to admin (role: admin) or return an admin to tourist (role: tourist).
 */
class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('changeRole', $this->route('user'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'in:admin,tourist'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $problem = $this->input('role') === 'admin'
                    ? $this->promotionProblem($this->route('user'))
                    : $this->removalProblem($this->route('user'));

                if ($problem !== null) {
                    $validator->errors()->add('role', $problem);
                }
            },
        ];
    }

    private function promotionProblem(User $user): ?string
    {
        return match (true) {
            $user->role === 'admin' => 'هذا الحساب مدير بالفعل.',
            $user->role !== 'tourist' => 'يمكن ترقية حسابات السياح فقط، لا حسابات المزوّدين.',
            $user->isBlocked() => 'لا يمكن ترقية حساب محظور.',
            ! $user->hasVerifiedEmail() => 'لا يمكن ترقية حساب لم يؤكد بريده الإلكتروني.',
            $user->hasActiveBooking() => 'لا يمكن ترقية سائح لديه حجز نشط، لأنه لن يستطيع إلغاءه بعد أن يصبح مديراً.',
            default => null,
        };
    }

    private function removalProblem(User $user): ?string
    {
        return match (true) {
            $user->isMainAdmin() => 'لا يمكن تغيير صلاحية المدير الرئيسي.',
            $user->role !== 'admin' => 'هذا الحساب ليس مديراً.',
            default => null,
        };
    }
}
