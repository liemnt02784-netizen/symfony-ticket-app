<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TicketControllerTest extends WebTestCase
{
    public function testIndexRequiresLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ticket');

        self::assertResponseRedirects('/login');
    }

    public function testLanguageSwitchTranslatesThePageAndIsRemembered(): void
    {
        $client = static::createClient();

        $client->request('GET', '/login');
        self::assertSelectorTextContains('h1', 'Đăng nhập');

        $client->request('GET', '/login?lang=en');
        self::assertSelectorTextContains('h1', 'Sign in');
        self::assertSelectorExists('html[lang="en"]');

        // Ngôn ngữ được nhớ trong phiên, các trang sau vẫn là tiếng Anh dù không có ?lang
        $client->request('GET', '/');
        self::assertSelectorTextContains('.hero h1', 'Where are you flying today?');

        $client->request('GET', '/?lang=vi');
        self::assertSelectorTextContains('.hero h1', 'Bay đi đâu hôm nay?');
    }

    public function testBookingPageRequiresLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ticket/new?flight=1');

        self::assertResponseRedirects('/login');
    }

    public function testLoginPageShowsLoginLink(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="/login"]');
    }
}
