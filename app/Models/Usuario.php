<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable;
    use HasRoles;

    protected $table = 'usuario';
    public $timestamps = false;

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Envía el correo propio para recuperar la contraseña. */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\RestablecerClave($token));
    }
}
