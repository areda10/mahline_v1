<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Mail\StorefrontContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class StorefrontContactTest extends TestCase
{
    public function test_contact_page_is_available_in_all_supported_locales_without_exposing_recipient(): void
    {
        foreach ([
            '/fr/contact' => ['<html lang="fr" dir="ltr">', 'Contacter MAHLINE'],
            '/ar/contact' => ['<html lang="ar" dir="rtl">', 'تواصل مع MAHLINE'],
            '/en/contact' => ['<html lang="en" dir="ltr">', 'Contact MAHLINE'],
        ] as $url => [$html, $title]) {
            $this->get($url)
                ->assertOk()
                ->assertSee($html, false)
                ->assertSee($title)
                ->assertSee('name="name"', false)
                ->assertSee('name="phone"', false)
                ->assertSee('name="email"', false)
                ->assertSee('name="subject"', false)
                ->assertSee('name="message"', false)
                ->assertDontSee('aredasri@gmail.com');
        }
    }

    public function test_valid_contact_message_is_sent_to_the_private_configured_recipient(): void
    {
        Mail::fake();

        $this->from('/fr/contact')->post(route('storefront.contact.store', ['locale' => 'fr']), [
            'name' => 'Test Coopérative',
            'phone' => '+212 600 000 000',
            'email' => 'visitor@example.test',
            'subject' => 'Demande de démonstration',
            'message' => 'Je souhaite recevoir une démonstration de MAHLINE.',
            'website' => '',
            'form_started_at' => now()->subSeconds(5)->timestamp,
        ])->assertRedirect('/fr/contact')
            ->assertSessionHas('success');

        Mail::assertSent(StorefrontContactMessage::class, function (StorefrontContactMessage $mail): bool {
            return $mail->hasTo('aredasri@gmail.com')
                && $mail->email === 'visitor@example.test'
                && $mail->messageSubject === 'Demande de démonstration';
        });
    }

    public function test_contact_honeypot_discards_message_without_sending_email(): void
    {
        Mail::fake();

        $this->from('/fr/contact')->post(route('storefront.contact.store', ['locale' => 'fr']), [
            'name' => 'Bot',
            'phone' => '+212 600 000 000',
            'email' => 'bot@example.test',
            'subject' => 'Spam',
            'message' => 'Message automatique suffisamment long.',
            'website' => 'https://spam.example',
            'form_started_at' => now()->subSeconds(5)->timestamp,
        ])->assertRedirect('/fr/contact')
            ->assertSessionHas('success');

        Mail::assertNothingSent();
    }

    public function test_contact_form_validates_required_fields_and_phone_format(): void
    {
        Mail::fake();

        $this->from('/fr/contact')->post(route('storefront.contact.store', ['locale' => 'fr']), [
            'name' => '',
            'phone' => 'not-a-phone',
            'email' => 'invalid',
            'subject' => '',
            'message' => 'short',
            'form_started_at' => now()->subSeconds(5)->timestamp,
        ])->assertSessionHasErrors(['name', 'phone', 'email', 'subject', 'message']);

        Mail::assertNothingSent();
    }
}
