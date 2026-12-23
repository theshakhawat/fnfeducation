<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    /**
     * Store an uploaded image on the public disk, deleting the file it replaces.
     * Returns the existing path untouched when no new file was uploaded.
     */
    protected function storeImage(Request $request, string $field, string $directory, ?string $currentPath = null): ?string
    {
        if (! $request->hasFile($field)) {
            return $currentPath;
        }

        $this->deleteImage($currentPath);

        return $request->file($field)->store($directory, 'public');
    }

    protected function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
