<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Chọn ngôn ngữ cho mỗi request: ?lang=en hoặc ?lang=vi đổi và nhớ trong phiên, không có thì dùng ngôn ngữ đã nhớ.
// Symfony đọc ngôn ngữ này để dịch chữ (trans), định dạng form và thông báo lỗi của Validator.
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final class LocaleListener
{
    private const LOCALES = ['vi', 'en'];

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }
        $session = $request->getSession();

        $lang = $request->query->getString('lang');
        if (in_array($lang, self::LOCALES, true)) {
            $session->set('_locale', $lang);
        }

        $locale = $session->get('_locale');
        if (in_array($locale, self::LOCALES, true)) {
            $request->setLocale($locale);
        }
    }
}
