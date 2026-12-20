<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Form\Domain\UploadPolicy;
use Devgeek\BeaconAdmin\Form\Domain\UploadTarget;
use Devgeek\BeaconAdmin\Form\UI\Upload\PrivateUploads;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class ReturnUploads
{
    public static function storage(
        string $privateDirectory,
        \Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface $tokens,
        CsrfTokenManagerInterface $csrf,
        \Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer $authorizer,
    ): PrivateUploads {
        (new \Symfony\Component\Filesystem\Filesystem())->mkdir($privateDirectory, 0700);

        return new PrivateUploads($privateDirectory, $tokens, $csrf, $authorizer);
    }

    public static function target(): UploadTarget
    {
        return new UploadTarget('return_upload', 'returns.create.photos', 3);
    }

    public function __construct(private PrivateUploads $storage, private CsrfTokenManagerInterface $csrf)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $token = $request->request->getString('_token');
        $scope = self::target()->scope;
        if ($request->request->has('remove')) {
            $this->storage->discard($request->request->getString('remove'), $scope, RecordAbility::Create, 'returns', $token);

            return new JsonResponse(['removed' => true]);
        }
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new BadRequestHttpException('Choose a photo.');
        }
        $policy = new UploadPolicy(['image/png', 'image/jpeg', 'image/webp'], 2 * 1024 * 1024);
        $reference = $this->storage->stage($file, $policy, $scope, RecordAbility::Create, 'returns', $token);
        $this->storage->purgeExpired();

        return new JsonResponse(['reference' => $reference]);
    }

    public function promote(?string $references): array
    {
        if (null === $references || '' === $references) {
            return [];
        }
        $scope = self::target()->scope;
        $token = $this->csrf->getToken(PrivateUploads::tokenId($scope))->getValue();

        return array_map(fn (string $ref): string => $this->storage->promote($ref, $scope, RecordAbility::Create, 'returns', $token), explode(',', $references));
    }
}
