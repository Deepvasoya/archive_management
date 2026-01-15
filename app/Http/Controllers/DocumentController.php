<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\Version;

class DocumentController extends Controller
{
    /**
     * Display a listing of documents filtered by folder_id.
     */
    public function index(Request $request)
    {
        $folder_id = $request->query('folder_id');

        if ($folder_id) {
            $query = Document::where('folder_id', $folder_id);
        }

        $documents = $query->get();

        return response()->json([
            'documents' => $documents,
        ]);
    }

    public function viewLatestVersion(Document $document)
    {
        $latestVersion = $document->versions()->orderBy('version_number', 'desc')->first();
        if (!$latestVersion) {
            return response()->json(['message' => 'No version available for this document'], 404);
        }

        $files = $latestVersion->files;
        if (empty($files) || !is_array($files)) {
            return response()->json(['message' => 'No files available in the latest version'], 404);
        }

        // Retrieve the stored file path.
        $filePath    = $files[0];
        $storagePath = storage_path('app/public/' . ltrim($filePath, '/'));

        if (!file_exists($storagePath)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        // Determine the extension from the stored filename.
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            // If the file is a PDF, return it inline.
            return response()->file($storagePath, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . basename($storagePath) . '"'
            ]);
        } elseif ($extension === 'rar') {
            // Open the archive (using ZipArchive even though it's named .rar).
            $zip = new \ZipArchive();
            if ($zip->open($storagePath) === TRUE) {
                if ($zip->numFiles > 0) {
                    // Get the first file in the archive.
                    $innerFileName = $zip->getNameIndex(0);
                    $innerContent  = $zip->getFromIndex(0);
                    $zip->close();

                    // Determine the inner file's extension.
                    $innerExtension = strtolower(pathinfo($innerFileName, PATHINFO_EXTENSION));
                    // Define some common MIME types.
                    $mimeTypes = [
                        'pdf'  => 'application/pdf',
                        'doc'  => 'application/msword',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'jpg'  => 'image/jpeg',
                        'jpeg' => 'image/jpeg',
                        'png'  => 'image/png',
                    ];
                    $mimeType = $mimeTypes[$innerExtension] ?? 'application/octet-stream';

                    return response($innerContent, 200, [
                        'Content-Type'        => $mimeType,
                        'Content-Disposition' => 'inline; filename="' . $innerFileName . '"'
                    ]);
                } else {
                    $zip->close();
                    return response()->json(['message' => 'Archive is empty'], 404);
                }
            } else {
                return response()->json(['message' => 'Unable to open the archive'], 500);
            }
        } else {
            return response()->json(['message' => 'Unsupported file type'], 415);
        }
    }


    /**
     * Store a newly created document under a specific folder.
     */
    public function store(Request $request)
    {
        $rules = [
            'folder_id'       => 'required|exists:folders,folder_id',
            'case_number'     => 'required|string|max:255|unique:documents,case_number',
            'box_number'      => 'required|string|max:255',
            'subject'         => 'required|string|max:255',
            'location'        => 'required|string',
            'description'     => 'nullable|string',
            'version_number'  => 'required|string',
            'files.*'         => 'nullable|file|mimes:pdf,docx,jpg,png',
            'version_comment' => 'nullable|string',
            'keywords'        => 'nullable|string',
        ];

        $setting = Setting::first();
        if ($setting->language === 'fr') {
            $messages = [
                'case_number.unique' => 'Ce numéro de Case existe déjà.',
            ];
        } else {
            $messages = [
                'case_number.unique' => 'This case number already exists.',
            ];
        }

        $validatedData = $request->validate($rules, $messages);
        $keywords = json_decode($request->keywords, true);

        $document = Document::create([
            'folder_id'   => $validatedData['folder_id'],
            'case_number' => $validatedData['case_number'],
            'box_number'  => $validatedData['box_number'],
            'subject'     => $validatedData['subject'],
            'location'    => $validatedData['location'],
            'description' => $validatedData['description'],
            'keywords'    => $keywords,
            'lost'        => false,
            'active'      => true,
        ]);

        $caseNumber = $validatedData['case_number'];
        $documentFolder = 'documents/' . $caseNumber;
        \Storage::disk('public')->makeDirectory($documentFolder);

        $versionNumber  = $validatedData['version_number'];
        $versionComment = $validatedData['version_comment'] ?? 'Version initiale';
        $storedFiles    = [];

        if ($request->hasFile('files')) {
            $files = $request->file('files');
            // Ensure $files is an array
            if (!is_array($files)) {
                $files = [$files];
            }

            // Single file uploaded
            if (count($files) === 1) {
                $file = $files[0];
                $extension = strtolower($file->getClientOriginalExtension());

                if ($extension === 'pdf') {
                    // If it's a PDF, store it directly.
                    $path = $file->store($documentFolder, 'public');
                    $storedFiles[] = $path;
                } else {
                    // If it's not a PDF, create a RAR archive with this single file.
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
                // Multiple files: always package them into a RAR archive.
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
            'version_comment'=> $versionComment,
        ]);

        $document->versions()->save($version);

        activity()
            ->performedOn($document)
            ->causedBy(auth()->user())
            ->log("Document '{$document->case_number}' créé.");

        return response()->json([
            'message'  => 'Document created successfully!',
            'document' => $document->load(['versions']),
        ], 201);
    }

    /**
     * Update a document, ensuring it remains within its folder.
     */
    public function update(Request $request, Document $document)
    {
        $setting = Setting::first();
        if ($setting->language === 'fr') {
            $messages = [
                'case_number.unique' => 'Ce numéro de Case existe déjà.',
            ];
        } else {
            $messages = [
                'case_number.unique' => 'This case number already exists.',
            ];
        }

        $validatedData = $request->validate([
            'folder_id'    => 'required|exists:folders,folder_id',
            'case_number'  => 'required|string|max:255|unique:documents,case_number,' . $document->document_id . ',document_id',
            'box_number'   => 'required|string|max:255',
            'subject'      => 'required|string|max:255',
            'location'     => 'required|string',
            'description'  => 'nullable|string',
            'keywords'     => 'nullable|array',
            'lost'         => 'required|boolean',
            'active'       => 'required|boolean',
        ], $messages);

        $keywords = is_string($request->keywords) ? json_decode($request->keywords, true) : $request->keywords;
        if (!is_array($keywords)) {
            $keywords = [];
        }

        $document->update(array_merge($validatedData, ['keywords' => $keywords]));

        activity()
            ->performedOn($document)
            ->causedBy(auth()->user())
            ->log("Document '{$document->case_number}' mis à jour.");

        return response()->json([
            'message'  => 'Document updated successfully!',
            'document' => $document,
        ]);
    }

    /**
     * Remove the specified document.
     */
    public function destroy(Document $document)
    {
        $document->delete();

        activity()
            ->performedOn($document)
            ->causedBy(auth()->user())
            ->log("Document '{$document->case_number}' supprimé.");

        return response()->json([
            'message' => 'Document deleted successfully',
        ]);
    }
}
