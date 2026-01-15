<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Version;
use App\Models\Document;
use Illuminate\Support\Facades\Storage;

class VersionController extends Controller
{

    public function index(Request $request)
    {
        $documentId = $request->input('document_id');

        if (!$documentId) {
            return response()->json(['error' => 'document_id is required'], 400);
        }

        $versions = Version::where('document_id', $documentId)->get();

        return response()->json($versions);
    }
    /**
     * Add a new version to a document.
     */
    public function store(Request $request, $documentId)
    {
        $validatedData = $request->validate([
            'version_number'  => 'required|string',
            'files.*'         => 'nullable|file|mimes:pdf,docx,jpg,png',
            'version_comment' => 'nullable|string',
        ]);

        $document = Document::findOrFail($documentId);
        $caseNumber = $document->case_number;
        $documentFolder = 'documents/' . $caseNumber;
        Storage::disk('public')->makeDirectory($documentFolder);

        $versionNumber = $validatedData['version_number'];
        $storedFiles = [];

        // Ensure $files is always an array
        $files = $request->file('files');
        if (!is_array($files)) {
            $files = [$files];
        }

        if ($files) {
            // Single file upload
            if (count($files) === 1) {
                $file = $files[0];
                $extension = strtolower($file->getClientOriginalExtension());

                if ($extension === 'pdf') {
                    // If it's a PDF, store it directly
                    $path = $file->store($documentFolder, 'public');
                    $storedFiles[] = $path;
                } else {
                    // If it's not a PDF, store it in an archive with a .rar extension
                    $archiveName = 'version_' . $versionNumber . '.rar';
                    $finalArchivePath = $documentFolder . '/' . $archiveName;

                    $archive = new \ZipArchive();
                    $tmpFile = tempnam(sys_get_temp_dir(), 'rar');
                    if ($archive->open($tmpFile, \ZipArchive::CREATE) !== TRUE) {
                        return response()->json(['message' => 'Error creating archive'], 500);
                    }

                    $originalName = $file->getClientOriginalName();
                    $archive->addFile($file->getRealPath(), $originalName);
                    $archive->close();

                    \Storage::disk('public')->put($finalArchivePath, file_get_contents($tmpFile));
                    unlink($tmpFile);
                    $storedFiles[] = $finalArchivePath;
                }
            } else {
                // Multiple files: always store in an archive with a .rar extension
                $archiveName = 'version_' . $versionNumber . '.rar';
                $finalArchivePath = $documentFolder . '/' . $archiveName;

                $archive = new \ZipArchive();
                $tmpFile = tempnam(sys_get_temp_dir(), 'rar');
                if ($archive->open($tmpFile, \ZipArchive::CREATE) !== TRUE) {
                    return response()->json(['message' => 'Error creating archive'], 500);
                }

                foreach ($files as $file) {
                    $originalName = $file->getClientOriginalName();
                    $archive->addFile($file->getRealPath(), $originalName);
                }
                $archive->close();

                \Storage::disk('public')->put($finalArchivePath, file_get_contents($tmpFile));
                unlink($tmpFile);
                $storedFiles[] = $finalArchivePath;
            }
        }

        $version = new Version([
            'document_id'    => $document->document_id,
            'version_number' => $versionNumber,
            'files'          => $storedFiles,
            'version_comment'=> $validatedData['version_comment'] ?? 'Nouvelle version ajoutée',
        ]);

        $document->versions()->save($version);

        activity()
            ->performedOn($version)
            ->causedBy(auth()->user())
            ->log("Version '{$version->version_number}' ajoutée au document '{$document->case_number}'.");

        return response()->json([
            'message' => 'Version added successfully!',
            'version' => $version,
        ], 201);
    }

    /**
     * Download a specific file from a version.
     */
    public function downloadFile(Version $version)
    {
        $files = $version->files;

        if (empty($files)) {
            return response()->json(['message' => 'No file found'], 404);
        }

        $storedFilePath = $files[0];

        if (!\Storage::disk('public')->exists($storedFilePath)) {
            return response()->json(['message' => 'File not found on disk'], 404);
        }

        // Use the stored file's basename to retain its extension
        $downloadFileName = basename($storedFilePath);

        activity()
            ->performedOn($version)
            ->causedBy(auth()->user())
            ->log("Téléchargement du fichier de la version '{$version->version_number}'.");

        return \Storage::disk('public')->download($storedFilePath, $downloadFileName);
    }

}
