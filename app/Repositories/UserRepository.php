<?php
namespace App\Repositories;

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends BaseRepository
{
    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    public function getVendors(): Collection
    {
        return $this->model
            ->where('role', UserRole::VENDOR)
            ->get();
    }

    public function createWithRole(array $data, UserRole $role): User
    {
        $data['role'] = $role;
        return $this->create($data);
    }
}