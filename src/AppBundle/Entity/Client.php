<?php

namespace AppBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Client
{
    /**
     * @var int|null
     */
    protected $id;

    /**
     * @var string
     */
    protected $name = '';

    /**
     * @var string
     */
    protected $randomId;

    /**
     * @var string
     */
    protected $secret;

    /**
     * @var array<int, string>
     */
    protected $redirectUris = [];

    /**
     * @var array<int, string>
     */
    protected $allowedGrantTypes = [];

    /**
     * @var Collection<int, Claim>
     */
    private $claims;

    public function __construct()
    {
        $this->claims = new ArrayCollection();
        $this->allowedGrantTypes = ['authorization_code'];
        $this->randomId = bin2hex(random_bytes(24));
        $this->secret = bin2hex(random_bytes(24));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getRandomId(): string
    {
        return $this->randomId;
    }

    public function setRandomId(string $randomId): void
    {
        $this->randomId = $randomId;
    }

    public function getPublicId(): string
    {
        return sprintf('%s_%s', $this->getId(), $this->getRandomId());
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function setSecret(string $secret): void
    {
        $this->secret = $secret;
    }

    public function checkSecret(?string $secret): bool
    {
        return $secret !== null && hash_equals($this->secret, $secret);
    }

    /**
     * @return array<int, string>
     */
    public function getRedirectUris(): array
    {
        return $this->redirectUris;
    }

    /**
     * @param array<int, string> $redirectUris
     */
    public function setRedirectUris(array $redirectUris): void
    {
        $this->redirectUris = $redirectUris;
    }

    /**
     * @return array<int, string>
     */
    public function getAllowedGrantTypes(): array
    {
        return $this->allowedGrantTypes;
    }

    /**
     * @param array<int, string> $grantTypes
     */
    public function setAllowedGrantTypes(array $grantTypes): void
    {
        $this->allowedGrantTypes = $grantTypes;
    }

    public function addClaim(Claim $claim): self
    {
        $this->claims[] = $claim;

        return $this;
    }

    public function removeClaim(Claim $claim): void
    {
        $this->claims->removeElement($claim);
    }

    /**
     * @return Collection<int, Claim>
     */
    public function getClaims(): Collection
    {
        return $this->claims;
    }
}
