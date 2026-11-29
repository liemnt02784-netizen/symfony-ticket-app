<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

// Trang HTML không được lưu trong bộ nhớ đệm của trình duyệt. Nhờ vậy bấm Back luôn hỏi lại server:
// đã đăng nhập thì /login chuyển về danh sách vé, đã đăng xuất thì trang riêng tư không còn hiện lại.
#[AsEventListener]
final class NoCacheListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $response = $event->getResponse();
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
    }
}
