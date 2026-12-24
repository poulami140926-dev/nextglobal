<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Shield\Authentication\Authenticators\Session;

class DualSessionService
{
    public const ADMIN_KEY  = 'dual_auth_admin_user_id';
    public const MEMBER_KEY = 'dual_auth_member_user_id';

    public function rememberRole(string $role, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        session()->set($role === 'admin' ? self::ADMIN_KEY : self::MEMBER_KEY, $userId);
    }

    private function currentRoleId(string $role): int
    {
        return (int) session()->get($role === 'admin' ? self::ADMIN_KEY : self::MEMBER_KEY);
    }

    private function preserveActiveRole(): void
    {
        if (! auth()->loggedIn()) {
            return;
        }

        $user = auth()->user();
        if ($user === null) {
            return;
        }

        if ($user->inGroup('admin')
            || $user->inGroup('finance_viewer', 'finance_operator', 'finance_approver', 'finance_auditor')
        ) {
            $this->rememberRole('admin', (int) $user->id);
        } elseif ($user->inGroup('member')) {
            $this->rememberRole('member', (int) $user->id);
        }
    }

    public function prepareForNewLogin(): void
    {
        $this->preserveActiveRole();
        $adminId  = $this->currentRoleId('admin');
        $memberId = $this->currentRoleId('member');

        if (auth()->loggedIn()) {
            auth()->logout();
        }

        if ($adminId > 0) {
            $this->rememberRole('admin', $adminId);
        }
        if ($memberId > 0) {
            $this->rememberRole('member', $memberId);
        }
    }

    public function switchToRole(string $role): bool
    {
        $targetId = $this->currentRoleId($role);
        if ($targetId <= 0) {
            return false;
        }

        $activeId = (int) (auth()->id() ?? 0);
        if (auth()->loggedIn() && $activeId === $targetId) {
            return true;
        }

        $adminId  = $this->currentRoleId('admin');
        $memberId = $this->currentRoleId('member');

        if (auth()->loggedIn()) {
            auth()->logout();
        }

        if ($adminId > 0) {
            $this->rememberRole('admin', $adminId);
        }
        if ($memberId > 0) {
            $this->rememberRole('member', $memberId);
        }

        /** @var Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();
        $authenticator->loginById($targetId);

        return auth()->loggedIn() && (int) (auth()->id() ?? 0) === $targetId;
    }

    public function forgetRole(string $role): ?string
    {
        session()->remove($role === 'admin' ? self::ADMIN_KEY : self::MEMBER_KEY);
        $otherRole = $role === 'admin' ? 'member' : 'admin';

        if ($this->switchToRole($otherRole)) {
            return $otherRole;
        }

        auth()->logout();

        return null;
    }
}
