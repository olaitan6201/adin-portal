<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentPreviewController extends Controller
{
    public function show(Request $request, ApplicationDocument $document): StreamedResponse
    {
        $user = $request->user();

        // Allow only the applicant who owns the application OR authorized staff
        $isOwner = $document->application?->user_id === $user->id;
        $isStaff = $user->hasRole(
            UserRole::SUPER_ADMIN,
            UserRole::REGISTRY,
            UserRole::ADMISSION_SUPPORT,
        );

        abort_unless($isOwner || $isStaff, 403, 'You are not authorized to view this document.');
        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'Document file not found.');

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_name,
            ['Content-Type' => $document->mime_type]
        );
    }
}
