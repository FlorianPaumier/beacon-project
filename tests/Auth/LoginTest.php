<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Auth;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Environment;

final class LoginTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testAccessibleAccountScreens(): void
    {
        self::bootKernel();
        $stack = self::getContainer()->get(RequestStack::class);
        static::assertInstanceOf(RequestStack::class, $stack);
        $request = Request::create('/profile');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack->push($request);
        $twig = self::getContainer()->get(Environment::class);
        static::assertInstanceOf(Environment::class, $twig);
        foreach (['profile', 'password', 'register', 'recover', 'reset'] as $screen) {
            $html = $twig->render('@BeaconAdmin/auth/account.html.twig', [
                'screen' => $screen,
                'message' => 'account.invalid',
                'profile' => ['name' => 'A & B', 'links' => ['Sessions' => '/sessions']],
            ]);
            $crawler = new \Symfony\Component\DomCrawler\Crawler($html);
            static::assertStringContainsString('Check your input and try again.', $html);
            static::assertCount(1, $crawler->filter('h1'));
            static::assertCount(1, $crawler->filter('input[name="_csrf_token"]'));
            static::assertCount(1, $crawler->filter('#account-feedback[role="alert"]'));
            static::assertCount(
                1,
                $crawler->filter('form[aria-labelledby="account-title"][aria-describedby="account-feedback"]')
            );
            static::assertCount(
                $crawler->filter('input[required]')->count(),
                $crawler->filter('label input[required][autocomplete]')
            );
        }
    }

    /** @throws \Throwable */
    public function testLoginDefaultsAndOverrides(): void
    {
        self::bootKernel();
        $stack = self::getContainer()->get(RequestStack::class);
        static::assertInstanceOf(RequestStack::class, $stack);
        $request = Request::create('/login');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack->push($request);
        $twig = self::getContainer()->get(Environment::class);
        static::assertInstanceOf(Environment::class, $twig);
        $template = '@BeaconAdmin/auth/login.html.twig';
        $html = $twig->render($template);
        static::assertStringContainsString('Sign in · Beacon', $html);
        static::assertStringContainsString('name="_csrf_token"', $html);
        static::assertStringNotContainsString('role="alert"', $html);

        $html = $twig->render($template, [
            'brand' => 'A & B',
            'last_username' => '"><script>',
            'error' => 'Private error details',
            'bk_theme_name' => 'dark',
        ]);
        static::assertStringContainsString('A &amp; B', $html);
        static::assertStringContainsString('data-bk-theme="dark"', $html);
        static::assertStringContainsString('&quot;&gt;&lt;script&gt;', $html);
        static::assertStringContainsString('role="alert"', $html);
        static::assertStringNotContainsString('Private error details', $html);
    }
}
