<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Auth\UI;

use Devgeek\BeaconAdmin\Auth\Application\Accounts;
use Devgeek\BeaconAdmin\Auth\Application\ProfileSettings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Twig\Environment;

// @mago-expect lint:cyclomatic-complexity
final readonly class AccountController
{
    public function __construct(
        private Environment $twig,
        private CsrfTokenManagerInterface $csrf,
        private TokenStorageInterface $tokens,
        private ?Accounts $accounts = null,
        private ?AuthenticationUtils $authentication = null
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Random\RandomException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     * @throws AccessDeniedHttpException
     * @throws NotFoundHttpException
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     */
    public function __invoke(Request $request, string $screen): Response
    {
        $accounts = $this->accounts;
        if (!in_array($screen, ['login', 'profile', 'password', 'register', 'recover', 'reset'], strict: true)) {
            throw new NotFoundHttpException();
        }
        $headers = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer'];
        if ('login' === $screen) {
            return new Response($this->twig->render('@BeaconAdmin/auth/login.html.twig', [
                'last_username' => $this->authentication?->getLastUsername(),
                'error' => $this->authentication?->getLastAuthenticationError(),
            ]), headers: $headers);
        }
        if (null === $accounts || ('password' === $screen && !$accounts instanceof ProfileSettings)) {
            throw new NotFoundHttpException();
        }
        $identity = in_array($screen, ['profile', 'password'], strict: true)
            ? $this->tokens->getToken()?->getUser()?->getUserIdentifier() ?? throw new AccessDeniedHttpException()
            : '';
        $message = $request->isMethod('POST') ? $this->submit($request, $accounts, $screen, $identity) : '';

        $profile = 'profile' === $screen && $accounts instanceof ProfileSettings ? $accounts->profile($identity) : [];

        return new Response($this->twig->render('@BeaconAdmin/auth/account.html.twig', [
            'screen' => $screen,
            'message' => $message,
            'profile' => $profile,
        ]), headers: $headers);
    }

    /**
     * @throws \Random\RandomException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     * @throws AccessDeniedHttpException
     */
    private function submit(Request $request, Accounts $accounts, string $screen, string $identity): string
    {
        $input = $request->request;
        if (!$this->csrf->isTokenValid(new CsrfToken($screen, $input->getString('_csrf_token')))) {
            throw new AccessDeniedHttpException();
        }
        $email = trim($input->getString('email'));
        $name = trim($input->getString('name'));
        $password = $input->getString('password');
        $message = 'account.invalid';
        $valid = strlen($password) >= 12 && strlen($password) <= 72;
        if (
            'password' === $screen
            && $valid
            && $accounts instanceof ProfileSettings
            && $accounts->updatePassword($identity, $input->getString('current'), $password)
        ) {
            $message = 'account.updated';
        }
        if ('profile' === $screen && '' !== $name && mb_strlen($name) <= 100) {
            $accounts->rename($identity, $name);
            $message = 'account.saved';
        }
        if (
            'reset' === $screen
            && $valid
            && $accounts->changePassword(hash('sha256', $input->getString('token')), time(), $password)
        ) {
            $message = 'account.updated';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ('register' === $screen && $valid) {
                $accounts->register($email, $password);
                $message = 'account.submitted';
            }
            if ('recover' === $screen) {
                $token = bin2hex(random_bytes(32));
                $accounts->sendReset($email, hash('sha256', $token), $token, time() + 1800);
                $message = 'account.sent';
            }
        }

        return $message;
    }
}
