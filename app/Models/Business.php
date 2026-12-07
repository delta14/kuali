<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class Business extends Model
{
    //
    protected $fillable = [
        'name',
        'slug',
        'email_contact',
        'phone',
        'address',
        'logo_path',
        'flyer_bg_path',
        'plan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'business_user')
                    ->withPivot('role_id', 'is_active')
                    ->withTimestamps();
    }

    public function admins()
    {
        return $this->users()->wherePivot('role_id', Role::idFor('admin'));
    }

    public function meseros()
    {
        return $this->users()->wherePivot('role_id', Role::idFor('mesero'));
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function tables()
    {
        return $this->hasMany(Table::class);
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
        );
    }

    protected function flyerBgUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->flyer_bg_path ? Storage::disk('public')->url($this->flyer_bg_path) : null,
        );
    }

}
