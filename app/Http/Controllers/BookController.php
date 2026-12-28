<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::all();

        return view('book.index', compact('books'));
    }

    public function store(Request $request)
    {
        $this->save($request, new Book);

        return redirect()->route('book.index')->with('success', 'Book added successfully!');
    }

    public function update(Request $request, Book $book)
    {
        $this->save($request, $book);

        return redirect()->route('book.index')->with('success', 'Book updated successfully!');
    }

    public function destroy(Book $book)
    {
        $book->delete();
        $this->deletePdf($book->pdf_url);

        return redirect()->route('book.index')->with('success', 'Book deleted successfully!');
    }

    private function save(Request $request, Book $book): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'availability' => 'required|boolean',
            'pdf_url' => 'nullable|file|mimes:pdf|max:10240',
            'purchase_price' => 'nullable|numeric|min:0|max:99999999',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $oldPdf = $book->pdf_url;

        $book->title = $data['title'];
        $book->author = $data['author'];
        $book->category = $data['category'];
        $book->availability = $data['availability'];
        $book->purchase_price = $data['purchase_price'] ?? null;

        if ($request->hasFile('pdf_url')) {
            $book->pdf_url = $request->file('pdf_url')->store('books', 'local');
        }

        if ($request->hasFile('photo')) {
            $book->photo = $request->file('photo')->getContent();
        }

        $book->save();

        if ($oldPdf !== $book->pdf_url) {
            $this->deletePdf($oldPdf);
        }
    }

    private function deletePdf(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
