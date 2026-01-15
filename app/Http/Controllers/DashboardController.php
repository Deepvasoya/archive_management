<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Folder;
use App\Models\User;
use App\Models\Version;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $totalDocuments = Document::count();
        $newDocuments = Document::whereDate('created_at', Carbon::today()->endOfDay())->count();
        $totalVersions = Version::count();
        $totalFolders = Folder::count();
        $emptyFolders = Folder::whereDoesntHave('documents')->count();
        $totalUsers = User::count();
        $newUsers = User::whereDate('created_at', Carbon::today()->endOfDay())->count();
        $avgVersions = $totalDocuments > 0 ? ($totalVersions / $totalDocuments) * 100 : 0;

        return response()->json([
            'totalDocuments' => $totalDocuments,
            'newDocuments'   => $newDocuments,
            'totalVersions'  => $totalVersions,
            'avgVersions'    => $avgVersions,
            'totalFolders'   => $totalFolders,
            'emptyFolders'   => $emptyFolders,
            'totalUsers'     => $totalUsers,
            'newUsers'       => $newUsers,
        ]);
    }

    public function documentsTrend(Request $request)
    {
        $lang = $request->get('lang', 'fr');
        $documentsLabel = ($lang === 'fr') ? 'Documents' : 'Documents';
        $versionsLabel = ($lang === 'fr') ? 'Versions' : 'Versions';
        $foldersLabel = ($lang === 'fr') ? 'Dossiers' : 'Folders';

        $startDate = Carbon::today()->subDays(6)->startOfDay();
        $endDate = Carbon::today()->endOfDay();

        $labels = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isToday()) {
                $labels[] = ($lang === 'fr') ? 'Aujourd\'hui' : 'Today';
            } else {
                if ($lang === 'fr') {
                    $map = [
                        'Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mer',
                        'Thu' => 'Jeu', 'Fri' => 'Ven', 'Sat' => 'Sam', 'Sun' => 'Dim'
                    ];
                    $labels[] = $map[$date->format('D')] ?? $date->format('D');
                } else {
                    $labels[] = $date->format('D');
                }
            }
        }

        $documentsCounts = Document::selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->whereBetween('created_at', [$startDate->toDateTimeString(), $endDate->toDateTimeString()])
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $versionsCounts = Version::selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->whereBetween('created_at', [$startDate->toDateTimeString(), $endDate->toDateTimeString()])
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $foldersCounts = Folder::selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->whereBetween('created_at', [$startDate->toDateTimeString(), $endDate->toDateTimeString()])
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $documentsData = [];
        $versionsData = [];
        $foldersData = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateKey = $date->toDateString();
            $documentsData[] = isset($documentsCounts[$dateKey]) ? (int)$documentsCounts[$dateKey] : 0;
            $versionsData[]  = isset($versionsCounts[$dateKey]) ? (int)$versionsCounts[$dateKey] : 0;
            $foldersData[]   = isset($foldersCounts[$dateKey]) ? (int)$foldersCounts[$dateKey] : 0;
        }

        $data = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => $documentsLabel,
                    'data' => $documentsData,
                    'backgroundColor' => '#4CAF50',
                    'barThickness' => 32
                ],
                [
                    'label' => $versionsLabel,
                    'data' => $versionsData,
                    'backgroundColor' => '#FFC107',
                    'barThickness' => 32
                ],
                [
                    'label' => $foldersLabel,
                    'data' => $foldersData,
                    'backgroundColor' => '#03A9F4',
                    'borderRadius' => ['topLeft' => 8, 'topRight' => 8, 'bottomLeft' => 0, 'bottomRight' => 0],
                    'borderSkipped' => false,
                    'barThickness' => 32
                ]
            ]
        ];

        return response()->json($data);
    }

    public function recentDocuments(Request $request)
    {
        $documents = Document::with('folder.category', 'versions')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $data = $documents->map(function ($doc) {
            return [
                'subject'   => $doc->subject,
                'createdAt' => $doc->created_at,
                'case_number'    => $doc->case_number,
                'versions'  => $doc->versions->count(),
            ];
        });

        return response()->json($data);
    }

    public function topCategories(Request $request)
    {
        $totalDocuments = Document::count();

        $categories = DB::table('documents')
            ->join('folders', 'documents.folder_id', '=', 'folders.folder_id')
            ->join('categories', 'folders.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('COUNT(documents.document_id) as doc_count'))
            ->groupBy('categories.name')
            ->orderByDesc('doc_count')
            ->limit(3)
            ->get();

        $data = $categories->map(function ($category) use ($totalDocuments) {
            $percentage = $totalDocuments > 0 ? round(($category->doc_count / $totalDocuments) * 100) : 0;
            return [
                'name' => $category->name,
                'percentage' => $percentage,
            ];
        });

        return response()->json($data);
    }

    public function criticalActions(Request $request)
    {
        $startDate = Carbon::today()->subDays(6);
        $activities = Activity::with('causer')
            ->where('created_at', '>=', $startDate)
            ->orderBy('created_at', 'desc')
            ->get();

        $mapActivity = function($activity) {
            return [
                'id'         => $activity->id,
                'created_at' => $activity->created_at,
                'description'=> $activity->description,
                'causer'     => [
                    'name' => $activity->causer ? $activity->causer->name : 'System',
                ],
            ];
        };

        $todayActivities = $activities->filter(function($activity) {
            return $activity->created_at->isToday();
        })->take(2);

        $yesterdayActivities = $activities->filter(function($activity) {
            return $activity->created_at->isYesterday();
        })->take(2);

        $lastWeekActivities = $activities->filter(function($activity) {
            return !$activity->created_at->isToday() && !$activity->created_at->isYesterday();
        })->take(2);

        return response()->json([
            'today'      => $todayActivities->map($mapActivity)->values(),
            'yesterday'  => $yesterdayActivities->map($mapActivity)->values(),
            'last_week'  => $lastWeekActivities->map($mapActivity)->values(),
        ]);
    }

}
