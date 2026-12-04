<?php

namespace AppBundle\Entity;

/**
 * Highlight
 */
class Highlight
{
    /**
     * @var integer
     */
    private $id;

    /**
     * @var string|null
     */
    private $decklist;

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return string|null
     */
    public function getDecklist()
    {
        return $this->decklist;
    }

    /**
     * @param string|null $decklist
     * @return $this
     */
    public function setDecklist(?string $decklist)
    {
        $this->decklist = $decklist;

        return $this;
    }
}
