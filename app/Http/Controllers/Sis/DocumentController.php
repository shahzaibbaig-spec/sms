<?php

namespace App\Http\Controllers\Sis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sis\DocumentUploadRequest;
use App\Http\Requests\Sis\DocumentVerifyRequest;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\Sis\AuditLogService;
use App\Services\Sis\DocumentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentStorageService $documentStorageService,
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json(
            $student->documents()->with(['uploadedBy:id,name', 'verifiedBy:id,name'])->latest()->paginate(25)
        );
    }

    public function store(DocumentUploadRequest $request, Student $student): JsonResponse
    {
        $this->authorize('upload', [StudentDocument::class, $student]);

        $path = $this->documentStorageService->storeStudentDocument(
            student: $student,
            file: $request->file('document'),
            type: (string) $request->validated('type')
        );

        $document = StudentDocument::create([
            'student_id' => $student->id,
            'type' => $request->validated('type'),
            'file_path' => $path,
            'uploaded_by' => $request->user()->id,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $this->auditLogService->logModel(
            model: $document,
            action: 'uploaded',
            oldValues: null,
            newValues: $document->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($document, 201);
    }

    public function verify(DocumentVerifyRequest $request, StudentDocument $document): JsonResponse
    {
        $this->authorize('verify', $document);

        $oldValues = $document->toArray();
        $document->update([
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $this->auditLogService->logModel(
            model: $document,
            action: 'verified',
            oldValues: $oldValues,
            newValues: $document->fresh()->toArray(),
            performedBy: $request->user(),
            request: $request
        );

        return response()->json($document->fresh());
    }

    public function download(Request $request, StudentDocument $document): BinaryFileResponse
    {
        $this->authorize('view', $document);

        abort_unless(\Storage::disk('local')->exists($document->file_path), 404);

        $downloadName = 'student_document_'.$document->id.'.'.pathinfo($document->file_path, PATHINFO_EXTENSION);

        return response()->download(
            \Storage::disk('local')->path($document->file_path),
            $downloadName
        );
    }
}
