<?php


namespace AppBundle\Service;

use Michelf\Markdown;

class TextProcessor
{
    /** @var \HTMLPurifier $purifier */
    private $purifier;

    /** @var Markdown $transformer */
    private $transformer;

    public function __construct($tempDir)
    {
        $config = \HTMLPurifier_Config::create(['Cache.SerializerPath' => $tempDir]);
        $this->purifier = new \HTMLPurifier($config);

        $this->transformer = new Markdown();
    }

    /**
     * Returns the processed version of a markdown text
     */
    public function markdown(string $string)
    {
        return $this->img_responsive($this->purify($this->transform($string)));
    }

    /**
     * removes any dangerous code from a HTML string
     *
     * @param string $string
     * @return string
     */
    public function purify(string $string)
    {
        return $this->purifier->purify($string);
    }

    /**
     * turns a Markdown string into a HTML string
     *
     * @param string $string
     * @return string
     */
    public function transform(string $string)
    {
        return $this->transformer->transform($string);
    }

    /**
     * Switches src to data-src so the user preference to autoload images can take over in the browser and behave as the user intended
     *
     * @param string $string
     * @return null|string|string[]
     */
    public function img_responsive(string $string)
    {
        return preg_replace('/<img src=/', '<img data-src=', $string);
    }

    /**
     * Strips HTML tags from scalar input and returns an empty string for non-scalar values.
     * This encapsulates and formalizes some error handling that was a bit all over the place before.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeString($value): string
    {
        return is_scalar($value) ? strip_tags((string) $value) : '';
    }
}
