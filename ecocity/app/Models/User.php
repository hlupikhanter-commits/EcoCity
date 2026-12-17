<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'phone', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    public function admin(): bool
    {
        return $this->role === 'admin';
    }

    public function team()
    {
        return $this->remembered ??= dbt('teams')->whereIn('id', dbt('memberships')->select('team_id')->where('active_user', $this->id))->first();
    }

    private $remembered;

    public function leads($id): bool
    {
        return ! $this->admin() && $this->team()?->id == $id && $this->team()?->captain_id === $this->id;
    }
}
