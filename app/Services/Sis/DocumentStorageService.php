<?php

namespace App\Services\Sis;

use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentStorageService
{
    public function storeStudentDocument(Student $student, UploadedFile $file, string $type): string
    {
        $slugType = Str::slug($type);
        $safeExtension = strtolower((string) $file->getClientOriginalExtension());
        $fileName = now()->format('YmdHis').'_'.$slugType.'_'.Str::uuid().'.'.$safeExtension;
        $directory = "private/sis/students/{$student->id}/documents/".now()->format('Y/m');

        return $file->storeAs($directory, $fileName, 'local');
    }

    public function deleteDocumentByPath(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
