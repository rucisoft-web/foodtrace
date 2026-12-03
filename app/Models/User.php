<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function company() { return $this->belongsTo(Company::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }

    public function roleLabel(): string
    {
        return config("foodtrace.roles.{$this->role}.label", $this->role);
    }

    /** Boleh membuka menu/aksi dengan kunci izin tertentu. */
    public function allows(string $permission): bool
    {
        $perms = config("foodtrace.roles.{$this->role}.permissions", []);
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
