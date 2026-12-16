<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Administrador extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles;

    protected $table = 'administrador';
    public $timestamps = false;

    protected $guard_name = 'admin';

    protected $fillable = [
        'nombre',
        'usuario',
        'email',
        'password',
        'activo',
        'onesignal_player_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Envía el correo propio para recuperar la contraseña. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\RestablecerClave($token));
    }
}
