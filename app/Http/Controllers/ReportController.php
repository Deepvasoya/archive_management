<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DocumentsExport;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $year         = $request->filled('year')   ? $request->input('year')   : null;
        $folderFilter = $request->filled('folder') ? $request->input('folder') : null;
        $dateFrom     = $request->filled('date_from') ? $request->input('date_from') : null;
        $dateTo       = $request->filled('date_to')   ? $request->input('date_to')   : null;
        $keyword      = $request->filled('keyword')   ? $request->input('keyword')   : null;

        $query = Exercise::with(['folders.category', 'folders.documents.versions'])
            ->where('active', true);

        if ($year) {
            $query->where('year', $year);
        }

        if ($folderFilter) {
            $query->whereHas('folders', function ($q) use ($folderFilter) {
                $q->whereHas('category', function ($q2) use ($folderFilter) {
                    $q2->where('name', 'like', '%' . $folderFilter . '%');
                });
            });
        }

        if ($dateFrom) {
            $query->whereHas('folders.documents', function ($q) use ($dateFrom) {
                $q->whereDate('created_at', '>=', $dateFrom);
            });
        }

        if ($dateTo) {
            $query->whereHas('folders.documents', function ($q) use ($dateTo) {
                $q->whereDate('created_at', '<=', $dateTo);
            });
        }

        if ($keyword) {
            $query->whereHas('folders.documents', function ($q) use ($keyword) {
                $q->where('keywords', 'like', '%' . $keyword . '%');
            });
        }

        $exercises = $query->get();

        $report = $exercises->map(function ($exercise) use ($folderFilter, $dateFrom, $dateTo) {
            $mappedFolders = $exercise->folders->map(function ($folder) use ($folderFilter, $dateFrom, $dateTo) {
                if ($folderFilter) {
                    if (!$folder->category || stripos($folder->category->name, $folderFilter) === false) {
                        return null;
                    }
                }
                $filteredDocuments = $folder->documents->filter(function ($document) use ($dateFrom, $dateTo) {
                    $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                    if ($dateFrom && $docDate && $docDate < $dateFrom) {
                        return false;
                    }
                    if ($dateTo && $docDate && $docDate > $dateTo) {
                        return false;
                    }
                    return true;
                });
                if ($filteredDocuments->isEmpty()) {
                    return null;
                }
                return [
                    'id'       => $folder->folder_id,
                    'name'     => $folder->category ? $folder->category->name : $folder->name,
                    'expanded' => false,
                    'documents'=> $filteredDocuments->map(function ($document) {
                        return [
                            'id'        => $document->document_id,
                            'name'      => $document->subject,
                            'versions'  => $document->versions->count(),
                            'createdAt' => $document->created_at ? $document->created_at->format('Y-m-d') : null,
                        ];
                    })->toArray(),
                ];
            })->filter()->values()->toArray();

            if (empty($mappedFolders)) {
                return null;
            }
            return [
                'year'     => $exercise->year,
                'expanded' => false,
                'folders'  => $mappedFolders,
            ];
        })->filter()->values()->toArray();

        return response()->json($report);
    }

    public function generatePdfDocumentReport(Request $request)
    {
        $year         = $request->filled('year')       ? $request->input('year')       : null;
        $folderFilter = $request->filled('folder')     ? $request->input('folder')     : null;
        $dateFrom     = $request->filled('date_from')  ? $request->input('date_from')  : null;
        $dateTo       = $request->filled('date_to')    ? $request->input('date_to')    : null;
        $keyword      = $request->filled('keyword')   ? $request->input('keyword')   : null;

        $query = Exercise::with(['folders.category', 'folders.documents.versions'])
            ->where('active', true);

        if ($year) {
            $query->where('year', $year);
        }
        if ($folderFilter) {
            $query->whereHas('folders', function ($q) use ($folderFilter) {
                $q->whereHas('category', function ($q2) use ($folderFilter) {
                    $q2->where('name', 'like', '%' . $folderFilter . '%');
                });
            });
        }
        if ($dateFrom) {
            $query->whereHas('folders.documents', function ($q) use ($dateFrom) {
                $q->whereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $query->whereHas('folders.documents', function ($q) use ($dateTo) {
                $q->whereDate('created_at', '<=', $dateTo);
            });
        }
        if ($keyword) {
            $query->whereHas('folders.documents', function ($q) use ($keyword) {
                $q->where('keywords', 'like', '%' . $keyword . '%');
            });
        }

        $exercises = $query->get();

        $hasYear   = !empty($year);
        $hasFolder = !empty($folderFilter);
        $hasDate   = !empty($dateFrom) || !empty($dateTo);
        $title = "Rapport des Documents";

        if (!$hasYear && !$hasFolder && !$hasDate) {
            $reportData = $exercises->map(function ($exercise) {
                return [
                    'year'    => $exercise->year,
                    'folders' => $exercise->folders->filter(function ($folder) {
                        return $folder->documents->isNotEmpty();
                    })->map(function ($folder) {
                        return [
                            'name'      => $folder->category ? $folder->category->name : $folder->name,
                            'color'     => $folder->color,
                            'documents' => $folder->documents->map(function ($document) {
                                return [
                                    'case_number' => $document->case_number,
                                    'subject'     => $document->subject ?? '',
                                    'box_number'  => $document->box_number,
                                    'location'    => $document->location,
                                    'versions'    => $document->versions->count(),
                                    'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                                    'active'    => $document->active ? 'Oui' : 'Non',
                                    'lost'    => $document->lost ? 'Oui' : 'Non',
                                ];
                            })->toArray(),
                        ];
                    })->filter(function ($folder) {
                        return !empty($folder['documents']);
                    })->values()->toArray()
                ];
            })->filter(function ($exercise) {
                return !empty($exercise['folders']);
            })->values()->toArray();
            $title .= " par Année et Dossier";
        }
        elseif ($hasYear && !$hasFolder && !$hasDate) {
            $reportData = $exercises->flatMap(function ($exercise) {
                return $exercise->folders->filter(function ($folder) {
                    return $folder->documents->isNotEmpty();
                })->map(function ($folder) {
                    return [
                        'folder'    => $folder->category ? $folder->category->name : $folder->name,
                        'color'     => $folder->color,
                        'documents' => $folder->documents->map(function ($document) {
                            return [
                                'case_number' => $document->case_number,
                                'subject'     => $document->subject ?? '',
                                'box_number'  => $document->box_number,
                                'location'    => $document->location,
                                'versions'    => $document->versions->count(),
                                'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                                'active'    => $document->active ? 'Oui' : 'Non',
                                'lost'    => $document->lost ? 'Oui' : 'Non',
                            ];
                        })->toArray()
                    ];
                });
            })->values()->toArray();
            $title .= " pour l'année " . $year . " regroupé par Dossier";
        }
        elseif ($hasFolder && !$hasYear && !$hasDate) {
            $reportData = $exercises->map(function ($exercise) use ($folderFilter, $dateFrom, $dateTo) {
                $matchingFolders = $exercise->folders->filter(function ($folder) use ($folderFilter) {
                    return $folder->category && stripos($folder->category->name, $folderFilter) !== false;
                });
                $documents = $matchingFolders->flatMap(function ($folder) use ($dateFrom, $dateTo) {
                    $docs = $folder->documents;
                    if ($dateFrom || $dateTo) {
                        $docs = $docs->filter(function ($document) use ($dateFrom, $dateTo) {
                            $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                            if ($dateFrom && $docDate && $docDate < $dateFrom) {
                                return false;
                            }
                            if ($dateTo && $docDate && $docDate > $dateTo) {
                                return false;
                            }
                            return true;
                        });
                    }
                    return $docs;
                })->map(function ($document) {
                    return [
                        'case_number' => $document->case_number,
                        'subject'     => $document->subject ?? '',
                        'box_number'  => $document->box_number,
                        'location'    => $document->location,
                        'versions'    => $document->versions->count(),
                        'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                        'active'    => $document->active ? 'Oui' : 'Non',
                        'lost'    => $document->lost ? 'Oui' : 'Non',
                    ];
                })->toArray();
                return [
                    'year'      => $exercise->year,
                    'documents' => $documents,
                ];
            })->filter(function ($group) {
                return !empty($group['documents']);
            })->values()->toArray();
            $title .= " pour le Dossier " . $folderFilter . " regroupé par Année";
        }
        else {
            if ($hasYear && $hasFolder) {
                $filteredExercises = $exercises->filter(function ($exercise) use ($year) {
                    return $exercise->year == $year;
                });
                $reportData = $filteredExercises->flatMap(function ($exercise) use ($folderFilter, $dateFrom, $dateTo) {
                    return $exercise->folders->filter(function ($folder) use ($folderFilter) {
                        return $folder->category && stripos($folder->category->name, $folderFilter) !== false;
                    })->flatMap(function ($folder) use ($dateFrom, $dateTo) {
                        $docs = $folder->documents;
                        if ($dateFrom || $dateTo) {
                            $docs = $docs->filter(function ($document) use ($dateFrom, $dateTo) {
                                $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                                if ($dateFrom && $docDate && $docDate < $dateFrom) {
                                    return false;
                                }
                                if ($dateTo && $docDate && $docDate > $dateTo) {
                                    return false;
                                }
                                return true;
                            });
                        }
                        return $docs;
                    });
                })->map(function ($document) {
                    return [
                        'case_number' => $document->case_number,
                        'subject'     => $document->subject ?? '',
                        'box_number'  => $document->box_number,
                        'location'    => $document->location,
                        'versions'    => $document->versions->count(),
                        'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                        'active'    => $document->active ? 'Oui' : 'Non',
                        'lost'    => $document->lost ? 'Oui' : 'Non',
                    ];
                })->values()->toArray();

                $title .= " pour l'année " . $year . " et le Dossier " . $folderFilter;
                if ($dateFrom && $dateTo) {
                    $title .= " du " . Carbon::parse($dateFrom)->format('d/m/Y')
                        . " au " . Carbon::parse($dateTo)->format('d/m/Y');
                } elseif ($dateFrom) {
                    $title .= " à partir du " . Carbon::parse($dateFrom)->format('d/m/Y');
                } elseif ($dateTo) {
                    $title .= " jusqu'au " . Carbon::parse($dateTo)->format('d/m/Y');
                }
            } else {
                $reportData = $exercises->map(function ($exercise) use ($dateFrom, $dateTo) {
                    return [
                        'year'    => $exercise->year,
                        'folders' => $exercise->folders->map(function ($folder) use ($dateFrom, $dateTo) {
                            $filteredDocuments = $folder->documents->filter(function ($document) use ($dateFrom, $dateTo) {
                                $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                                if ($dateFrom && $docDate && $docDate < $dateFrom) {
                                    return false;
                                }
                                if ($dateTo && $docDate && $docDate > $dateTo) {
                                    return false;
                                }
                                return true;
                            });
                            if ($filteredDocuments->isEmpty()) {
                                return null;
                            }
                            return [
                                'name'      => $folder->category ? $folder->category->name : $folder->name,
                                'color'     => $folder->color,
                                'documents' => $filteredDocuments->map(function ($document) {
                                    return [
                                        'case_number' => $document->case_number,
                                        'subject'     => $document->subject ?? '',
                                        'box_number'  => $document->box_number,
                                        'location'    => $document->location,
                                        'versions'    => $document->versions->count(),
                                        'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                                        'active'    => $document->active ? 'Oui' : 'Non',
                                        'lost'    => $document->lost ? 'Oui' : 'Non',
                                    ];
                                })->toArray()
                            ];
                        })->filter()->values()->toArray(),
                    ];
                })->filter(function ($exercise) {
                    return !empty($exercise['folders']);
                })->values()->toArray();

                $title = "Rapport des Documents filtré par Date";
                if ($dateFrom && $dateTo) {
                    $title .= " du " . Carbon::parse($dateFrom)->format('d/m/Y')
                        . " au " . Carbon::parse($dateTo)->format('d/m/Y');
                } elseif ($dateFrom) {
                    $title .= " à partir du " . Carbon::parse($dateFrom)->format('d/m/Y');
                } elseif ($dateTo) {
                    $title .= " jusqu'au " . Carbon::parse($dateTo)->format('d/m/Y');
                }
                if ($year) {
                    $title .= " pour l'année " . $year;
                }
                if ($folderFilter) {
                    $title .= " pour le dossier " . $folderFilter;
                }
            }
            if ($keyword) {
                $title .= " pour le mot-clé " . $keyword;
            }
        }

        $settings = Setting::first();

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['filters' => $request->all(), 'title' => $title])
            ->log('Rapport PDF des documents généré : ' . $title);

        $pdf = Pdf::loadView('reports.document_report', [
            'reportData' => $reportData,
            'title'      => $title,
            'filters'    => $request->all(),
            'settings'   => $settings,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('document_report.pdf');
    }

    public function generateDocumentReportExcel(Request $request)
    {
        $year         = $request->filled('year')       ? $request->input('year')       : null;
        $folderFilter = $request->filled('folder')     ? $request->input('folder')     : null;
        $dateFrom     = $request->filled('date_from')  ? $request->input('date_from')  : null;
        $dateTo       = $request->filled('date_to')    ? $request->input('date_to')    : null;
        $keyword      = $request->filled('keyword')   ? $request->input('keyword')   : null;

        $query = Exercise::with(['folders.category', 'folders.documents.versions'])
            ->where('active', true);

        if ($year) {
            $query->where('year', $year);
        }
        if ($folderFilter) {
            $query->whereHas('folders', function ($q) use ($folderFilter) {
                $q->whereHas('category', function ($q2) use ($folderFilter) {
                    $q2->where('name', 'like', '%' . $folderFilter . '%');
                });
            });
        }
        if ($dateFrom) {
            $query->whereHas('folders.documents', function ($q) use ($dateFrom) {
                $q->whereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $query->whereHas('folders.documents', function ($q) use ($dateTo) {
                $q->whereDate('created_at', '<=', $dateTo);
            });
        }
        if ($keyword) {
            $query->whereHas('folders.documents', function ($q) use ($keyword) {
                $q->where('keywords', 'like', '%' . $keyword . '%');
            });
        }

        $exercises = $query->get();

        $hasYear   = !empty($year);
        $hasFolder = !empty($folderFilter);
        $hasDate   = !empty($dateFrom) || !empty($dateTo);
        $title = "Rapport des Documents";

        if (!$hasYear && !$hasFolder && !$hasDate) {
            $reportData = [];
            foreach ($exercises as $exercise) {
                foreach ($exercise->folders as $folder) {
                    if ($folder->documents->isEmpty()) continue;
                    foreach ($folder->documents as $document) {
                        $reportData[] = [
                            'case_number' => $document->case_number,
                            'subject'     => $document->subject ?? '',
                            'box_number'  => $document->box_number,
                            'location'    => $document->location,
                            'description' => $document->description ?? '',
                            'keywords'    => is_array($document->keywords)
                                ? implode(', ', $document->keywords)
                                : $document->keywords ?? '',
                            'lost'        => $document->lost ? 'Oui' : 'Non',
                            'active'      => $document->active ? 'Oui' : 'Non',
                            'versions'    => $document->versions->count(),
                            'category'    => $folder->category ? $folder->category->name : ($folder->name ?? ''),
                            'year'        => $exercise->year,
                            'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                        ];
                    }
                }
            }
            $title .= " par Année et Dossier";
        } elseif ($hasYear && !$hasFolder && !$hasDate) {
            $reportData = [];
            foreach ($exercises as $exercise) {
                foreach ($exercise->folders as $folder) {
                    if ($folder->documents->isEmpty()) continue;
                    foreach ($folder->documents as $document) {
                        $reportData[] = [
                            'case_number' => $document->case_number,
                            'subject'     => $document->subject ?? '',
                            'box_number'  => $document->box_number,
                            'location'    => $document->location,
                            'description' => $document->description ?? '',
                            'keywords'    => is_array($document->keywords)
                                ? implode(', ', $document->keywords)
                                : $document->keywords ?? '',
                            'lost'        => $document->lost ? 'Oui' : 'Non',
                            'active'      => $document->active ? 'Oui' : 'Non',
                            'versions'    => $document->versions->count(),
                            'category'    => $folder->category ? $folder->category->name : ($folder->name ?? ''),
                            'year'        => $exercise->year,
                            'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                        ];
                    }
                }
            }
            $title .= " pour l'année " . $year . " regroupé par Dossier";
        } elseif ($hasFolder && !$hasYear && !$hasDate) {
            $reportData = [];
            foreach ($exercises as $exercise) {
                foreach ($exercise->folders as $folder) {
                    if (!$folder->category || stripos($folder->category->name, $folderFilter) === false) continue;
                    if ($folder->documents->isEmpty()) continue;
                    foreach ($folder->documents as $document) {
                        $reportData[] = [
                            'case_number' => $document->case_number,
                            'subject'     => $document->subject ?? '',
                            'box_number'  => $document->box_number,
                            'location'    => $document->location,
                            'description' => $document->description ?? '',
                            'keywords'    => is_array($document->keywords)
                                ? implode(', ', $document->keywords)
                                : $document->keywords ?? '',
                            'lost'        => $document->lost ? 'Oui' : 'Non',
                            'active'      => $document->active ? 'Oui' : 'Non',
                            'versions'    => $document->versions->count(),
                            'category'    => $folder->category ? $folder->category->name : ($folder->name ?? ''),
                            'year'        => $exercise->year,
                            'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                        ];
                    }
                }
            }
            $title .= " pour le Dossier " . $folderFilter . " regroupé par Année";
        } else {
            if ($hasYear && $hasFolder) {
                $reportData = [];
                foreach ($exercises as $exercise) {
                    if ($exercise->year != $year) continue;
                    foreach ($exercise->folders as $folder) {
                        if (!$folder->category || stripos($folder->category->name, $folderFilter) === false) continue;
                        foreach ($folder->documents as $document) {
                            $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                            if ($dateFrom && $docDate && $docDate < $dateFrom) continue;
                            if ($dateTo && $docDate && $docDate > $dateTo) continue;
                            $reportData[] = [
                                'case_number' => $document->case_number,
                                'subject'     => $document->subject ?? '',
                                'box_number'  => $document->box_number,
                                'location'    => $document->location,
                                'description' => $document->description ?? '',
                                'keywords'    => is_array($document->keywords)
                                    ? implode(', ', $document->keywords)
                                    : $document->keywords ?? '',
                                'lost'        => $document->lost ? 'Oui' : 'Non',
                                'active'      => $document->active ? 'Oui' : 'Non',
                                'versions'    => $document->versions->count(),
                                'category'    => $folder->category ? $folder->category->name : ($folder->name ?? ''),
                                'year'        => $exercise->year,
                                'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                            ];
                        }
                    }
                }
                $title .= " pour l'année " . $year . " et le Dossier " . $folderFilter;
                if ($dateFrom && $dateTo) {
                    $title .= " du " . Carbon::parse($dateFrom)->format('d/m/Y')
                        . " au " . Carbon::parse($dateTo)->format('d/m/Y');
                } elseif ($dateFrom) {
                    $title .= " à partir du " . Carbon::parse($dateFrom)->format('d/m/Y');
                } elseif ($dateTo) {
                    $title .= " jusqu'au " . Carbon::parse($dateTo)->format('d/m/Y');
                }
            } else {
                $reportData = [];
                foreach ($exercises as $exercise) {
                    foreach ($exercise->folders as $folder) {
                        foreach ($folder->documents as $document) {
                            $docDate = $document->created_at ? $document->created_at->format('Y-m-d') : null;
                            if ($dateFrom && $docDate && $docDate < $dateFrom) continue;
                            if ($dateTo && $docDate && $docDate > $dateTo) continue;
                            $reportData[] = [
                                'case_number' => $document->case_number,
                                'subject'     => $document->subject ?? '',
                                'box_number'  => $document->box_number,
                                'location'    => $document->location,
                                'description' => $document->description ?? '',
                                'keywords'    => is_array($document->keywords)
                                    ? implode(', ', $document->keywords)
                                    : $document->keywords ?? '',
                                'lost'        => $document->lost ? 'Oui' : 'Non',
                                'active'      => $document->active ? 'Oui' : 'Non',
                                'versions'    => $document->versions->count(),
                                'category'    => $folder->category ? $folder->category->name : ($folder->name ?? ''),
                                'year'        => $exercise->year,
                                'created_at'  => $document->created_at ? $document->created_at->format('d/m/Y') : null,
                            ];
                        }
                    }
                }
                $title = "Rapport des Documents filtré par Date";
                if ($dateFrom && $dateTo) {
                    $title .= " du " . Carbon::parse($dateFrom)->format('d/m/Y')
                        . " au " . Carbon::parse($dateTo)->format('d/m/Y');
                } elseif ($dateFrom) {
                    $title .= " à partir du " . Carbon::parse($dateFrom)->format('d/m/Y');
                } elseif ($dateTo) {
                    $title .= " jusqu'au " . Carbon::parse($dateTo)->format('d/m/Y');
                }
                if ($year) {
                    $title .= " pour l'année " . $year;
                }
                if ($folderFilter) {
                    $title .= " pour le dossier " . $folderFilter;
                }
            }
        }

        $settings = Setting::first();
        activity()
            ->causedBy(auth()->user())
            ->withProperties(['filters' => $request->all(), 'title' => $title])
            ->log('Rapport Excel des documents généré : ' . $title);

        return Excel::download(new DocumentsExport($reportData, $title, $settings), 'document_report.xlsx');
    }
}
