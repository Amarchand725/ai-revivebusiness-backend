<?php

namespace Tests\Feature;

use App\Mail\CustomerCredentialEmail;
use App\Mail\CustomerWelcomeEmail;
use App\Models\Company;
use App\Models\Customer;
use Tests\TestCase;

class CustomerEmailContentTest extends TestCase
{
    public function test_welcome_email_uses_branding_customer_details_and_real_contact_details(): void
    {
        config()->set('app.company', 'Revive Business');

        $customer = (new Customer())->forceFill([
            'name' => 'Amar Example',
            'email' => 'amar@example.test',
            'phone' => '+1 555 0100',
            'is_subscribed' => 0,
        ]);
        $company = (new Company())->forceFill([
            'name' => 'Revive Business',
            'email' => 'support@example.test',
            'phone' => '+1 555 0199',
        ]);

        $mailable = new CustomerWelcomeEmail($customer, $company);
        $html = $mailable->render();

        $this->assertSame('Welcome to Revive Business!', $mailable->envelope()->subject);
        $this->assertStringContainsString('Hello Amar Example', strip_tags($html));
        $this->assertStringContainsString('amar@example.test', $html);
        $this->assertStringContainsString('support@example.test', $html);
        $this->assertStringContainsString('What happens next', $html);
        $this->assertStringContainsString('company-branding/logo-white.webp', $html);
        $this->assertStringNotContainsString('password', strtolower($html));
    }

    public function test_portal_access_email_does_not_contain_a_plaintext_password(): void
    {
        config()->set('system.client_login_portal_base_url', 'https://portal.example.test');

        $customer = (new Customer())->forceFill([
            'name' => 'Amar Example',
            'email' => 'amar@example.test',
            'is_subscribed' => 0,
        ]);

        $html = (new CustomerCredentialEmail($customer))->render();

        $this->assertStringContainsString('amar@example.test', $html);
        $this->assertStringContainsString('https://portal.example.test/login', $html);
        $this->assertStringContainsString('Forgot password', $html);
        $this->assertStringNotContainsString('Login Credentials', $html);
    }
}
