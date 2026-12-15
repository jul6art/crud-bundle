<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

use Composer\InstalledVersions;

/**
 * Guesses the mode of a project from its packages, when its configuration does not name one.
 *
 * The skeleton generator writes `crud.mode` at a project's birth, so this only serves projects
 * generated before the bundle existed — and its answer is always announced, never silent.
 */
final readonly class ModeDetector
{
    /**
     * @param \Closure(string): bool|null $isInstalled for tests; Composer's runtime API by default
     */
    public function __construct(private ?\Closure $isInstalled = null)
    {
    }

    public function detect(): string
    {
        return match (true) {
            $this->installed('jul6art/datatable-bundle') && $this->installed('jul6art/admin-bundle') => 'backoffice',
            $this->installed('easycorp/easyadmin-bundle') => 'admin',
            // `symfony new --api` installs Twig for the documentation pages: API Platform decides.
            $this->installed('api-platform/core') || $this->installed('api-platform/symfony') => 'api-platform',
            // Twig alone proves nothing: the api mode has it too, pulled by a dependency.
            $this->installed('symfony/twig-bundle') && ($this->installed('symfonycasts/tailwind-bundle') || $this->installed('symfony/asset-mapper')) => 'web',
            default => 'api',
        };
    }

    private function installed(string $package): bool
    {
        return $this->isInstalled instanceof \Closure ? ($this->isInstalled)($package) : InstalledVersions::isInstalled($package);
    }
}
