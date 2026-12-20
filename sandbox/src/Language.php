<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

final class Language
{
    public function __construct(private readonly array $languages = ['en', 'fr'])
    {
    }

    #[AsEventListener(priority: 17)]
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $language = $request->query->getString('lang');
        if (in_array($language, $this->languages, true)) {
            $request->getSession()->set('language', $language);
        }
        if ($request->hasPreviousSession() || '' !== $language) {
            $request->attributes->set('_locale', $request->getSession()->get('language', 'en'));
        }
    }
}
