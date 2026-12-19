<?php

namespace App\Http\Repository\Contracts;

use App\Models\User;

interface UsersRepositoryInterface
{
    public function index($request = null);

    public function filteredQuery($request = null);

    public function find(User $user);

    public function update(User $user, array $data);

    public function suspend(User $user);

    public function unsuspend(User $user);

    public function deactivate(User $user);

    public function reactivate(User $user);

    public function delete(User $user);

    public function audits(User $user);

    public function donations(User $user);

    /**
     * @param  array{exclude_status?: string|null, per_page?: int|null}  $filters
     */
    public function transactions(User $user, array $filters = []);

    public function referrals(User $user);

    public function updateNotificationToken(User $user, string $token);
}
