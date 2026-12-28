<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Penalty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PdfController extends Controller
{
    public function show(Request $request, Book $book)
    {
        $this->checkReader($request->user(), $book);

        return view('book.pdf', compact('book'));
    }

    public function file(Request $request, Book $book)
    {
        $this->checkReader($request->user(), $book);

        return Storage::disk('local')->response($book->pdf_url, 'book.pdf', ['Content-Type' => 'application/pdf']);
    }

    private function checkReader(User $user, Book $book): void
    {
        abort_if($user->hasPenalty(Penalty::HIGH), 403);
        abort_unless($user->hasRole('admin') || $user->canRead($book), 403);
        abort_unless($book->pdf_url && Storage::disk('local')->exists($book->pdf_url), 404, 'This book has no PDF.');
    }
}
