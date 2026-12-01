<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Facades\Log;

class BookController extends Controller
{
    public function get_books()
    {
        try {
            $books = Book::active()->with('category', 'guru', 'language')->get();
            return response()->json(['books' => $books], 200);
        } catch (\Exception $e) {
            Log::error('Exception occurred while fetching books', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to get books',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function get_books_by_category()
    {
        try {
            $categories = Category::where('category_type', 'book')->with(['books' => function ($query) {
                $query->active()->with('guru', 'language');
            }])->get();

            $result = $categories->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->category_name,
                    'book_count' => $category->books->count(),
                    'books' => $category->books,
                ];
            });

            return response()->json(['books_by_categories' => $result], 200);
        } catch (\Exception $e) {
            Log::error('Exception occurred while fetching categories and books', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to get categories and books',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}
