<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Auth\Infrastructure;

use Devgeek\BeaconAdmin\Auth\Application\ProfileSettings;

/** Optional local adapter. The mail callback receives the address and a one-time code. */
final readonly class SqliteAccounts implements ProfileSettings
{
    /**
     * @param \Closure(string,string):void $mail
     *
     * @throws \PDOException
     */
    public function __construct(
        private \PDO $db,
        private \Closure $mail
    ) {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS beacon_accounts (email TEXT PRIMARY KEY, password TEXT NOT NULL, name TEXT, digest TEXT UNIQUE, expires INTEGER)'
        );
    }

    /**
     * @throws \PDOException
     */
    #[\Override]
    public function register(string $email, #[\SensitiveParameter] string $password): void
    {
        $this->db
            ->prepare('INSERT INTO beacon_accounts(email,password) VALUES(?,?) ON CONFLICT(email) DO NOTHING')
            ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    }

    /**
     * @throws \PDOException
     */
    #[\Override]
    public function sendReset(string $email, string $digest, #[\SensitiveParameter] string $token, int $expires): void
    {
        $query = $this->db->prepare('UPDATE beacon_accounts SET digest=?,expires=? WHERE email=?');
        $query->execute([$digest, $expires, $email]);
        if (1 === $query->rowCount()) {
            ($this->mail)($email, $token);
        }
    }

    /**
     * @throws \PDOException
     */
    #[\Override]
    public function changePassword(string $digest, int $now, #[\SensitiveParameter] string $password): bool
    {
        $query = $this->db->prepare(
            'UPDATE beacon_accounts SET password=?,digest=NULL,expires=NULL WHERE digest=? AND expires>?'
        );
        $query->execute([password_hash($password, PASSWORD_DEFAULT), $digest, $now]);

        return 1 === $query->rowCount();
    }

    /**
     * @throws \PDOException
     */
    #[\Override]
    public function rename(string $identifier, string $name): void
    {
        $this->db->prepare('UPDATE beacon_accounts SET name=? WHERE email=?')->execute([$name, $identifier]);
    }

    /** @throws \PDOException */
    #[\Override]
    public function profile(string $identifier): array
    {
        $query = $this->db->prepare('SELECT name FROM beacon_accounts WHERE email=?');
        $query->execute([$identifier]);

        return ['name' => (string) $query->fetchColumn()];
    }

    /** @throws \PDOException */
    #[\Override]
    public function updatePassword(
        string $identifier,
        #[\SensitiveParameter]
        string $current,
        #[\SensitiveParameter]
        string $replacement
    ): bool {
        $query = $this->db->prepare('SELECT password FROM beacon_accounts WHERE email=?');
        $query->execute([$identifier]);
        $hash = (string) $query->fetchColumn();
        if (!password_verify($current, $hash) || strlen($replacement) < 12 || strlen($replacement) > 72) {
            return false;
        }
        $update = $this->db->prepare(
            'UPDATE beacon_accounts SET password=?,digest=NULL,expires=NULL WHERE email=? AND password=?'
        );
        $update->execute([password_hash($replacement, PASSWORD_DEFAULT), $identifier, $hash]);

        return 1 === $update->rowCount();
    }
}
