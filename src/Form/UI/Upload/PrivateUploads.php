<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Upload;

use Devgeek\BeaconAdmin\Form\Domain\UploadPolicy;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** Hosts call this from the protected upload and submit endpoints after resolving the field and record. */
// @mago-expect lint:cyclomatic-complexity
final readonly class PrivateUploads
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        private string $privateDirectory,
        private TokenStorageInterface $tokens,
        private CsrfTokenManagerInterface $csrf,
        private Authorizer $authorizer
    ) {
        if (!is_dir($privateDirectory) || !is_writable($privateDirectory)) {
            throw new \InvalidArgumentException(
                'Configure a writable upload directory outside the public document root.'
            );
        }
    }

    public static function tokenId(string $fieldScope): string
    {
        return 'beacon.upload.'.$fieldScope;
    }

    /**
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws BadRequestHttpException
     * @throws \Throwable
     */
    // @mago-expect lint:excessive-parameter-list
    public function stage(
        UploadedFile $file,
        UploadPolicy $policy,
        string $fieldScope,
        Ability $ability,
        mixed $subject,
        #[\SensitiveParameter]
        string $token
    ): string {
        $scope = $this->guard($fieldScope, $ability, $subject, $token);
        $size = $file->getSize();
        if (!$file->isValid() || false === $size || $size > $policy->maxBytes) {
            throw new BadRequestHttpException('Invalid file or size limit exceeded.');
        }
        $type = new \finfo(FILEINFO_MIME_TYPE)->file($file->getPathname());
        if (!\in_array($type, $policy->mimeTypes, strict: true)) {
            throw new BadRequestHttpException('The file type is not allowed.');
        }

        $reference = bin2hex(random_bytes(24));
        $staging = $this->path($scope, $reference).'.pending';
        if (!mkdir($staging, permissions: 0o700)) {
            throw new \RuntimeException('Could not create private staging storage.');
        }
        try {
            $file->move($staging, 'content');
            if (!chmod($staging.'/content', permissions: 0o600)) {
                throw new \RuntimeException('Could not restrict upload permissions.');
            }
        } catch (\Throwable $error) {
            if (is_file($staging.'/content')) {
                unlink($staging.'/content');
            }
            rmdir($staging);
            throw $error;
        }

        return $reference;
    }

    /**
     * Call only after the parent form is valid. A retried promotion returns the same private path.
     *
     * @throws \RuntimeException
     * @throws BadRequestHttpException
     */
    public function promote(
        string $reference,
        string $fieldScope,
        Ability $ability,
        mixed $subject,
        #[\SensitiveParameter]
        string $token
    ): string {
        $scope = $this->guard($fieldScope, $ability, $subject, $token);
        $stored = $this->path($scope, $reference);
        if (is_file($stored.'/content')) {
            return $stored.'/content';
        }

        $staging = $stored.'.pending';
        $created = is_file($staging.'/content') ? filemtime($staging.'/content') : false;
        if (false === $created || $created < (time() - 3600)) {
            clearstatcache(true, $stored.'/content');
            if (is_file($stored.'/content')) {
                return $stored.'/content';
            }
            throw new BadRequestHttpException('Unknown or expired upload.');
        }
        // Another request may already have promoted the same reference.
        // @mago-expect lint:no-error-control-operator
        if (!@rename($staging, $stored)) {
            clearstatcache(true, $stored.'/content');
            if (!is_file($stored.'/content')) {
                throw new \RuntimeException('Could not promote the private file.');
            }
        }

        return $stored.'/content';
    }

    /** @throws AccessDeniedHttpException|BadRequestHttpException */
    public function discard(
        string $reference,
        string $fieldScope,
        Ability $ability,
        mixed $subject,
        #[\SensitiveParameter]
        string $token
    ): void {
        $scope = $this->guard($fieldScope, $ability, $subject, $token);
        $this->removePending($this->path($scope, $reference).'.pending');
    }

    public function purgeExpired(): int
    {
        $count = 0;
        $paths = glob($this->privateDirectory.'/*.pending', flags: \GLOB_NOSORT);
        foreach (false === $paths ? [] : $paths as $path) {
            if (
                1 !== preg_match('/^[a-f0-9]{64}-[a-f0-9]{48}\.pending\z/', basename($path))
                || is_link($path)
                || !is_dir($path)
            ) {
                continue;
            }
            $created = filemtime(is_file($path.'/content') ? $path.'/content' : $path);
            if (false !== $created && $created < (time() - 3600) && $this->removePending($path)) {
                ++$count;
            }
        }

        return $count;
    }

    private function removePending(string $path): bool
    {
        if (is_link($path) || !is_dir($path)) {
            return false;
        }
        if (is_file($path.'/content') && !unlink($path.'/content')) {
            return false;
        }

        // The directory may already be gone or contain an unexpected file.
        // @mago-expect lint:no-error-control-operator
        return @rmdir($path);
    }

    /** @throws AccessDeniedHttpException */
    private function guard(
        string $fieldScope,
        Ability $ability,
        mixed $subject,
        #[\SensitiveParameter]
        string $token
    ): string {
        $user = $this->tokens->getToken()?->getUser();
        if (
            null === $user
            || !$this->csrf->isTokenValid(new CsrfToken(self::tokenId($fieldScope), $token))
            || !$this->authorizer->can($ability, $subject)
        ) {
            throw new AccessDeniedHttpException();
        }

        return hash('sha256', \get_class($user)."\0".$user->getUserIdentifier()."\0".$fieldScope);
    }

    /** @throws BadRequestHttpException */
    private function path(string $scope, string $reference): string
    {
        if (1 !== preg_match('/^[a-f0-9]{48}\z/', $reference)) {
            throw new BadRequestHttpException('Invalid upload reference.');
        }

        return $this->privateDirectory.'/'.$scope.'-'.$reference;
    }
}
