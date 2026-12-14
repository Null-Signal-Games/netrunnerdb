<?php

namespace AppBundle\Security;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\User;
use AppBundle\Service\OAuth2Manager;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

class OAuth2AccessTokenHandler implements AccessTokenHandlerInterface
{
    private OAuth2Manager $oauth2Manager;

    public function __construct(OAuth2Manager $oauth2Manager)
    {
        $this->oauth2Manager = $oauth2Manager;
    }

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        $token = $this->oauth2Manager->findValidAccessToken($accessToken);
        $user = $token instanceof AccessToken ? $token->getUser() : null;
        if (!$user instanceof User) {
            throw new BadCredentialsException('Invalid access token.');
        }

        return new UserBadge($user->getUserIdentifier());
    }
}
