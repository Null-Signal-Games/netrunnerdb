<?php

namespace AppBundle\Controller;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class RedirectAfterLogout implements EventSubscriberInterface
{
    private RouterInterface $router;

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }

    /**
     * Send the user to a specified URL if redirect_to is specified in the URL instead of the homepage.
     */
    public function onLogout(LogoutEvent $event): void
    {
        $request = $event->getRequest();
        $redirectTo = $request->query->get('redirect_to');
        $targetUrl = is_string($redirectTo) && $redirectTo !== ''
            ? $redirectTo
            : $this->router->generate('netrunnerdb_index');

        $event->setResponse(new RedirectResponse($targetUrl));
    }
}
