<?php
// app/Models/User.php - ADD PHONE VALIDATION
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username', 
        'password',
        'role',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'username_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    const ROLE_ADMIN = 'admin';
    const ROLE_MUDIR = 'mudir';
    const ROLE_ORANGTUA = 'orangtua';

    // PHONE VALIDATION RULES
    public static function getPhoneValidationRules()
    {
        return [
            'required',
            'string',
            'min:10',  // Minimal 10 digit
            'max:15',  // Maksimal 15 digit
            'regex:/^[0-9+\-\s()]+$/', // Hanya angka, +, -, spasi, ()
        ];
    }

    public static function getPhoneValidationMessages()
    {
        return [
            'phone.required' => 'Nomor telepon harus diisi.',
            'phone.min' => 'Nomor telepon minimal 10 digit.',
            'phone.max' => 'Nomor telepon maksimal 15 digit.',
            'phone.regex' => 'Format nomor telepon tidak valid. Gunakan angka, +, -, spasi, atau tanda kurung.',
        ];
    }

    // Format phone number untuk display
    public function getFormattedPhoneAttribute()
    {
        $phone = preg_replace('/[^0-9]/', '', $this->phone);
        
        // Format Indonesia
        if (substr($phone, 0, 2) === '62') {
            return '+62 ' . substr($phone, 2, 3) . ' ' . substr($phone, 5, 4) . ' ' . substr($phone, 9);
        } elseif (substr($phone, 0, 1) === '0') {
            return '0' . substr($phone, 1, 3) . '-' . substr($phone, 4, 4) . '-' . substr($phone, 8);
        }
        
        return $this->phone;
    }

    // Check if phone is Indonesian number
    public function isIndonesianPhone()
    {
        $phone = preg_replace('/[^0-9]/', '', $this->phone);
        return substr($phone, 0, 2) === '62' || substr($phone, 0, 1) === '0';
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isMudir()
    {
        return $this->role === self::ROLE_MUDIR;
    }

    public function isOrangtua()
    {
        return $this->role === self::ROLE_ORANGTUA;
    }

    public function getDashboardRoute()
    {
        switch ($this->role) {
            case self::ROLE_ADMIN:
                return 'admin.dashboard';
            case self::ROLE_MUDIR:
                return 'mudir.dashboard';
            case self::ROLE_ORANGTUA:
                return 'orangtua.dashboard';
            default:
                return 'login';
        }
    }

    public function hasRole($role)
    {
        return $this->role === $role;
    }
}