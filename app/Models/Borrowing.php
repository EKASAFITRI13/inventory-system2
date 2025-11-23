<?php
// app/Models/Borrowing.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Borrowing extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrower_name',
        'function',
        'item_id',
        'quantity',
        'status',
        'borrowed_at',
        'returned_at',
        'requested_at',    // BARU
        'confirmed_at',    // BARU
        'cancelled_at',    // BARU
    ];

    protected $casts = [
        'borrowed_at' => 'datetime',
        'returned_at' => 'datetime',
        'requested_at' => 'datetime',   // BARU
        'confirmed_at' => 'datetime',   // BARU
        'cancelled_at' => 'datetime',   // BARU
    ];

    // Relationship
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    // Scopes untuk filter
    public function scopeRequested($query)
    {
        return $query->where('status', 'requested');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    // Helper Methods
    public function isRequested()
    {
        return $this->status === 'requested';
    }

    public function isConfirmed()
    {
        return $this->status === 'confirmed';
    }

    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    public function canBeConfirmed()
    {
        return $this->status === 'requested';
    }

    public function canBeCancelled()
    {
        return $this->status === 'requested';
    }
}