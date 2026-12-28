<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrows;
use App\Models\Penalty;
use App\Models\Purchase;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BrowseController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

        $books = Book::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['title', 'author', 'category'], 'like', "%{$search}%"))
            ->get();

        return view('browse.index', compact('books'));
    }

    public function show(Request $request, int $id)
    {
        $user = $request->user();

        if ($user->hasPenalty(Penalty::HIGH)) {
            return $this->blocked('You have a HIGH penalty, so you cannot open the books.');
        }

        $book = Book::findOrFail($id);
        $firstReservation = $book->firstReservation();

        return view('browse.show', [
            'book' => $book,
            'canRead' => $user->canRead($book),
            'canTake' => $book->canBeTakenBy($user),
            'isFirst' => $firstReservation?->user_id === $user->id,
            'hasReserved' => $book->isReservedBy($user),
            'isBorrowed' => $book->currentBorrow() !== null,
        ]);
    }

    /** The buttons of the book page. */
    public function store(Request $request)
    {
        $request->validate([
            'submit' => 'required|in:borrow,returnbook,purchies,reserve',
            'book_id' => 'required|string',
            'borrow_date' => 'required_if:submit,borrow|nullable|date|after_or_equal:today',
        ]);

        $user = $request->user();
        $button = $request->input('submit');

        if ($button === 'returnbook') {
            abort_unless($user->hasRole('admin'), 403);
        } elseif ($user->hasPenalty(Penalty::HIGH)) {
            return $this->blocked('You have a HIGH penalty, so you cannot open the books.');
        } elseif ($button !== 'purchies' && $user->hasPenalty(Penalty::LOW)) {
            return $this->blocked('You have a LOW penalty, so you cannot borrow or reserve books.');
        }

        try {
            $bookId = decrypt($request->input('book_id'));
        } catch (DecryptException) {
            abort(404);
        }

        // The book row stays locked, so two students cannot take the same book at the same moment.
        return DB::transaction(function () use ($request, $user, $button, $bookId) {
            $book = Book::lockForUpdate()->findOrFail($bookId);

            return match ($button) {
                'borrow' => $this->borrow($user, $book, $request->date('borrow_date')),
                'returnbook' => $this->returnBook($book),
                'purchies' => $this->purchase($user, $book),
                'reserve' => $this->reserve($user, $book),
            };
        });
    }

    private function borrow(User $user, Book $book, $date): RedirectResponse
    {
        if (! $book->canBeTakenBy($user)) {
            return $this->refused('This book is currently unavailable for borrowing.');
        }

        Borrows::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'borrow_date' => $date->toDateString(),
            'due_date' => $date->copy()->addDays(7)->toDateString(),
        ]);
        $this->take($user, $book);

        return redirect()->route('browse.index')->with('success', 'Book borrowed successfully!');
    }

    private function returnBook(Book $book): RedirectResponse
    {
        $borrow = $book->currentBorrow();

        if (! $borrow) {
            return $this->refused('No borrow record found for this book.');
        }

        $borrow->update(['returned_at' => now()]);
        $book->update(['availability' => true]);

        return redirect()->route('browse.index')->with('success', 'Book returned successfully!');
    }

    private function purchase(User $user, Book $book): RedirectResponse
    {
        if (! $book->isForSale() || ! $book->canBeTakenBy($user) || $user->hasPurchased($book)) {
            return $this->refused('This book is currently unavailable for purchase.');
        }

        $purchase = new Purchase(['user_id' => $user->id, 'book_id' => $book->id]);
        $purchase->purchase_date = now();
        $purchase->save();
        $this->take($user, $book);

        return redirect()->route('browse.show', $book->id)->with('success', 'Book purchased successfully!');
    }

    private function reserve(User $user, Book $book): RedirectResponse
    {
        if ($user->canRead($book) || $book->isReservedBy($user) || $book->canBeTakenBy($user)) {
            return $this->refused('You cannot reserve this book now.');
        }

        Reservation::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'still',
            'reservation_date' => now(),
        ]);

        return redirect()->route('browse.show', $book->id)->with('success', 'Book reserved successfully!');
    }

    /** The book leaves the shelf, and the reservation of its new reader ends. */
    private function take(User $user, Book $book): void
    {
        $book->update(['availability' => false]);
        $book->reservations()->where('user_id', $user->id)->where('status', 'still')->update(['status' => 'done']);
    }

    private function refused(string $message): RedirectResponse
    {
        return back()->withErrors(['book_id' => $message]);
    }

    private function blocked(string $message): RedirectResponse
    {
        return redirect()->route('home')->with('error', $message);
    }
}
