<?php

namespace App\Repositories\Category;

use App\Models\Category;
use Illuminate\Support\Facades\Storage;

use function App\Helpers\uploadFile;

class CategoryRepository
{
    public function index()
    {
        return Category::latest()->get();
    }

    public function show(Category $category)
    {
        return $category;
    }

    public function create(array $data)
    {
        // Handle image upload if present
        if (isset($data['image'])) {
            $data['image'] = $this->handleImageUpload($data['image']);
        }

        return Category::create($data);
    }

    public function update(Category $category, array $data)
    {
        // Handle image upload/update if present
        if (isset($data['image'])) {
            // Delete old image if exists
            if ($category->image) {
                $this->deleteImage($category->image);
            }
            
            $data['image'] = $this->handleImageUpload($data['image']);
        }

        $category->update($data);

        return $category;
    }

    public function destroy(Category $category)
    {
        // Delete image if exists
        if ($category->image) {
            $this->deleteImage($category->image);
        }

        return $category->destroy($category->id);
    }

    private function handleImageUpload($image)
    {
        return uploadFile($image, 'category_images', 'public');
    }

    private function deleteImage($imageName)
    {
        if (Storage::disk('public')->exists('category_images/' . $imageName)) {
            Storage::disk('public')->delete('category_images/' . $imageName);
        }
    }
}
