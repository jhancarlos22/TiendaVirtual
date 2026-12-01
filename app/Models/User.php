<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function personal()
    {
        return $this->hasOne(Personal::class, 'usuario_id');
    }

    /** Un usuario sin ficha de personal se considera activo (p. ej. el administrador inicial). */
    public function estaActivo(): bool
    {
        return $this->personal?->estado ?? true;
    }

    /** Datos para el menú de usuario de AdminLTE. */
    public function adminlte_image(): string
    {
        return $this->personal?->foto_url ?? 'https://ui-avatars.com/api/?background=007bff&color=fff&name='.urlencode($this->name);
    }

    public function adminlte_desc(): string
    {
        return $this->getRoleNames()->implode(', ') ?: 'Sin rol';
    }

    public function adminlte_profile_url(): string
    {
        return 'admin/perfil';
    }
}
