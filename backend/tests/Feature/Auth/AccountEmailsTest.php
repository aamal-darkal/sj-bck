<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AccountEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.name' => 'Smart Journey']);
    }

    public function test_the_verification_email_is_arabic_and_right_to_left(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'sara@example.com']);

        $user->sendEmailVerificationNotification();

        $email = $this->sentEmail();
        $html = $email->getHtmlBody();

        $this->assertSame('ar', app()->getLocale());
        $this->assertSame('تأكيد بريدك الإلكتروني في Smart Journey', $email->getSubject());
        $this->assertStringContainsString('lang="ar" dir="rtl"', $html);
        $this->assertMatchesRegularExpression('/<body dir="rtl"[ >]/', $html);
        $this->assertStringNotContainsString('text-align: left', $html);
        $this->assertStringContainsString('مرحباً،', $html);
        $this->assertStringContainsString('اضغط الزر أدناه لتأكيد بريدك الإلكتروني وتفعيل حسابك.', $html);
        $this->assertStringContainsString('تأكيد البريد الإلكتروني', $html);
        $this->assertStringContainsString('تنتهي صلاحية رابط التأكيد بعد 60 دقيقة.', $html);
        $this->assertStringContainsString('إن لم تنشئ حساباً لدينا، فتجاهل هذه الرسالة.', $html);
        $this->assertStringContainsString('مع التحية،', $html);
        $this->assertStringContainsString('إن لم يعمل زر', $html);
        $this->assertStringContainsString('فانسخ الرابط التالي والصقه في متصفحك:', $html);
        $this->assertStringContainsString('جميع الحقوق محفوظة.', $html);
        $this->assertStringContainsString('/api/auth/email/verify/'.$user->id.'/', $html);
        $this->assertStringNotContainsString('Verify Email Address', $html);
        $this->assertStringContainsString('تنتهي صلاحية رابط التأكيد بعد 60 دقيقة.', $email->getTextBody());
    }

    public function test_the_password_reset_email_is_arabic_and_right_to_left(): void
    {
        config(['app.frontend_url' => 'https://app.example.test']);
        $user = User::factory()->create(['email' => 'sara@example.com']);

        Password::sendResetLink(['email' => 'sara@example.com']);

        $email = $this->sentEmail();
        $html = $email->getHtmlBody();

        $this->assertSame('إعادة تعيين كلمة المرور في Smart Journey', $email->getSubject());
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('وصلتك هذه الرسالة لأننا تلقينا طلباً لإعادة تعيين كلمة مرور حسابك.', $html);
        $this->assertStringContainsString('إعادة تعيين كلمة المرور', $html);
        $this->assertStringContainsString('تنتهي صلاحية رابط إعادة التعيين بعد 60 دقيقة.', $html);
        $this->assertStringContainsString('إن لم تطلب إعادة تعيين كلمة المرور، فتجاهل هذه الرسالة.', $html);
        $this->assertStringContainsString('جميع الحقوق محفوظة.', $html);
        $this->assertStringContainsString('https://app.example.test/reset-password?token=', $html);
        $this->assertStringNotContainsString('Reset Password', $html);
    }

    public function test_the_texts_come_from_the_translation_files(): void
    {
        app()->setLocale('en');
        $user = User::factory()->unverified()->create();

        $user->sendEmailVerificationNotification();

        $email = $this->sentEmail();
        $this->assertSame('Verify your email address', $email->getSubject());
        $this->assertStringContainsString('dir="ltr"', $email->getHtmlBody());
        $this->assertStringContainsString('This verification link will expire in 60 minutes.', $email->getHtmlBody());
    }

    private function sentEmail(): Email
    {
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        return $messages->first()->getOriginalMessage();
    }
}
