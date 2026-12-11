<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'avatar',
        'role',
        'kodim',
        'pangkat',
        'nrp',
        'penanggung_jawab_kodim',
        'bisa_batal_validasi',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'bisa_batal_validasi' => 'boolean',
    ];

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isPenanggungJawab(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true)
            && $this->kodim !== null
            && $this->penanggung_jawab_kodim === $this->kodim;
    }

    public function canBatalValidasi(): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        if ($this->role !== 'admin') {
            return false;
        }

        return $this->bisa_batal_validasi === null ? true : (bool) $this->bisa_batal_validasi;
    }
}
