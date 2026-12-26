<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Accounts\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Channels\MailChannel;
use Tests\TestCase;

final class ResetPasswordMailTest extends TestCase
{
    public function test_reset_mail_preserves_the_encoded_link_expiry_and_inline_images(): void
    {
        config([
            'mail.default' => 'array',
            'accounts.frontend_url' => 'https://client.test/',
            'auth.passwords.users.expire' => 17,
        ]);
        $user = new User;
        $user->email = 'preview+violet@example.test';
        $notice = new ResetPassword('example+/=');
        $url = 'https://client.test/reset-password#token=example%2B%2F%3D&email=preview%2Bviolet%40example.test';
        $this->assertSame($url, $notice->toMail($user)->actionUrl);

        $sent = app(MailChannel::class)->send($user, $notice);
        $email = $sent->getOriginalMessage();
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();
        $this->assertSame('إعادة تعيين كلمة المرور | iLink', $email->getSubject());
        $this->assertStringContainsString('href="'.e($url).'"', $html);
        $this->assertStringContainsString($url, $text);
        $this->assertSame(strip_tags($text), $text);
        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString('17 دقيقة', $body);
        }

        $this->assertCount(2, $email->getAttachments());
        foreach ($email->getAttachments() as $image) {
            $this->assertSame('inline', $image->getDisposition());
            $this->assertStringContainsString('src="cid:'.$image->getContentId().'"', $html);
        }
    }
}
