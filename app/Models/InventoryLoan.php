<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLoan extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $casts = [
        'borrowed_at'        => 'datetime',
        'expected_return_at' => 'datetime',
        'returned_at'        => 'datetime',
        'quantity'           => 'integer',
    ];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    // Jika FK borrower_id mengarah ke tabel `users`:
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    // Jika FK borrower_id mengarah ke tabel `students`, gunakan relasi ini:
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'borrower_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}