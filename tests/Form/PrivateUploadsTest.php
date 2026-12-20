<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Form;

use Devgeek\BeaconAdmin\Form\Domain\UploadPolicy;
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Form\UI\FormType\SchemaForm;
use Devgeek\BeaconAdmin\Form\UI\Upload\PrivateUploads;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;

final class PrivateUploadsTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return SchemaFormKernel::class;
    }

    /** @throws \Throwable */
    public function testRequiresCsrfAndPermissionAndPromotesOnlyOnce(): void
    {
        $directory = sys_get_temp_dir().'/beacon-upload-'.bin2hex(random_bytes(12));
        $fs = new Filesystem();
        $fs->mkdir($directory, 0o700);
        try {
            $tokens = new TokenStorage();
            $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('admin', null), 'admin'));
            $request = Request::create('/');
            $request->setSession(new Session(new MockArraySessionStorage()));
            $requests = self::getContainer()->get(RequestStack::class);
            static::assertInstanceOf(RequestStack::class, $requests);
            $requests->push($request);
            $csrf = new CsrfTokenManager(null, new SessionTokenStorage($requests));
            $voter = self::createStub(Authorizer::class);
            $voter->method('can')
                ->willReturnCallback(static fn (mixed $_, mixed $record): bool => 'allowed' === $record);
            $uploads = new PrivateUploads($directory, $tokens, $csrf, $voter);
            $scope = 'records.24.attachment';
            $token = $csrf->getToken(PrivateUploads::tokenId($scope))->getValue();
            $policy = new UploadPolicy(['text/plain'], 1024);
            $source = $directory.'/source';
            $fs->dumpFile($source, 'Beacon attachment');
            $file = new UploadedFile($source, 'client-name.txt', 'image/png', test: true);

            foreach ([
                ['wrong-token', 'allowed'],
                [$token,        'denied'],
            ] as [$attempt, $record]) {
                try {
                    $uploads->stage($file, $policy, $scope, RecordAbility::Update, $record, $attempt);
                    static::fail('Upload should have been refused.');
                } catch (AccessDeniedHttpException) {
                    static::assertFileExists($source);
                }
            }

            $reference = $uploads->stage($file, $policy, $scope, RecordAbility::Update, 'allowed', $token);
            $this->assertPendingCleanup($uploads, $directory, $token);
            $wrongScope = 'records.25.attachment';
            try {
                $uploads->promote(
                    $reference,
                    $wrongScope,
                    RecordAbility::Update,
                    'allowed',
                    $csrf->getToken(PrivateUploads::tokenId($wrongScope))->getValue()
                );
                static::fail('Upload reference must be scoped to its field and record.');
            } catch (BadRequestHttpException) {
                static::assertFileDoesNotExist($source);
            }
            $forms = self::getContainer()->get(SchemaForm::class);
            static::assertInstanceOf(SchemaForm::class, $forms);
            $definition = Schema::make()
                ->components([
                    TextInput::make('title')->required(),
                    TextInput::make('attachment')->required(),
                ])
                ->toDefinition();
            $input = ['title' => '', 'attachment' => $reference, '_token' => $csrf->getToken('data')->getValue()];
            $form = $forms->create($definition);
            $form->submit($input);
            static::assertFalse($form->isValid());
            static::assertSame($reference, $form->get('attachment')->getData());

            $input['title'] = 'Contract';
            $retry = $forms->create($definition);
            $retry->submit($input);
            static::assertTrue($retry->isValid());

            $path = $uploads->promote($reference, $scope, RecordAbility::Update, 'allowed', $token);
            $uploads->discard($reference, $scope, RecordAbility::Update, 'allowed', $token);
            static::assertSame(0, $uploads->purgeExpired());
            static::assertSame('Beacon attachment', file_get_contents($path));
            static::assertSame($path, $uploads->promote($reference, $scope, RecordAbility::Update, 'allowed', $token));
        } finally {
            $fs->remove($directory);
        }
    }

    /** @throws \Throwable */
    private function assertPendingCleanup(
        PrivateUploads $uploads,
        string $directory,
        #[\SensitiveParameter]
        string $token
    ): void {
        $scope = 'records.24.attachment';
        $source = $directory.'/source';
        $policy = new UploadPolicy(['text/plain'], 1024);
        $fs = new Filesystem();
        $fs->dumpFile($source, 'Discard this file');
        $discard = $uploads->stage(
            new UploadedFile($source, 'discard.txt', test: true),
            $policy,
            $scope,
            RecordAbility::Update,
            'allowed',
            $token
        );
        $uploads->discard($discard, $scope, RecordAbility::Update, 'allowed', $token);
        static::assertSame([], glob($directory.'/*-'.$discard.'.pending'));
        $fs->dumpFile($source, 'Expire this file');
        $expired = $uploads->stage(
            new UploadedFile($source, 'expired.txt', test: true),
            $policy,
            $scope,
            RecordAbility::Update,
            'allowed',
            $token
        );
        $matches = glob($directory.'/*-'.$expired.'.pending/content');
        static::assertIsArray($matches);
        touch($matches[0] ?? throw new \LogicException(), time() - 3601);
        $prefix = $directory.'/'.str_repeat('a', times: 64).'-';
        $abandoned = $prefix.str_repeat('b', times: 48).'.pending';
        $fresh = $prefix.str_repeat('c', times: 48).'.pending';
        $foreign = $directory.'/foreign.pending';
        $fs->mkdir([$abandoned, $fresh, $foreign]);
        touch($abandoned, time() - 3601);
        touch($foreign, time() - 3601);

        static::assertSame(2, $uploads->purgeExpired());
        static::assertDirectoryDoesNotExist($abandoned);
        static::assertDirectoryExists($fresh);
        static::assertDirectoryExists($foreign);
        $fs->remove([$fresh, $foreign]);
    }
}
