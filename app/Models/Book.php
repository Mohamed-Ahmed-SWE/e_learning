<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'category',
        'availability',
        'pdf_url',
        'purchase_price',
        'photo',
    ];

    public function borrows()
    {
        return $this->hasMany(Borrows::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function currentBorrow(): ?Borrows
    {
        return $this->borrows()->whereNull('returned_at')->latest('id')->first();
    }

    /** The first student in the waiting line. */
    public function firstReservation(): ?Reservation
    {
        return $this->reservations()->where('status', 'still')->orderBy('reservation_date')->orderBy('id')->first();
    }

    public function isReservedBy(User $user): bool
    {
        return $this->reservations()->where('status', 'still')->where('user_id', $user->id)->exists();
    }

    /** A free book goes to the first student in the line, or to anyone when the line is empty. */
    public function canBeTakenBy(User $user): bool
    {
        if (! $this->availability) {
            return false;
        }

        $first = $this->firstReservation();

        return ! $first || $first->user_id === $user->id;
    }

    public function isForSale(): bool
    {
        return $this->purchase_price > 0;
    }
}
