<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * Implementation of the URL: A URI that ALWAYS contains a scheme.
 */
final class Url extends Uri implements UrlInterface
{
    public SchemeInterface $scheme {
        get => $this->schemeValue
            ?? throw new \LogicException('The scheme of the URL is not defined');
    }

    /**
     * @throws InvalidUriComponentException in case of the path cannot be
     *         combined with the authority
     */
    public function __construct(
        SchemeInterface $scheme,
        ?AuthorityInterface $authority = null,
        PathInterface $path = new Path(),
        ?QueryInterface $query = null,
        ?string $fragment = null,
    ) {
        parent::__construct($scheme, $authority, $path, $query, $fragment);
    }
}
