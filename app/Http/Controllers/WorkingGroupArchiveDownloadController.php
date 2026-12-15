<?php

namespace App\Http\Controllers;

use App\Models\WorkingGroup;
use App\Services\WorkingGroupArchiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkingGroupArchiveDownloadController extends Controller
{
    public function __invoke(WorkingGroup $workingGroup, WorkingGroupArchiveService $archives, Request $request): BinaryFileResponse|JsonResponse|View
    {
        $user = auth()->user();

        abort_unless(
            $workingGroup->is_active && $user?->is_active && in_array($user->role, ['admin', 'surveyor'], true),
            403,
        );

        $archivePath = $archives->create($workingGroup);
        $fileName = $workingGroup->code.'.zip';

        if ($request->boolean('manifest')) {
            return response()->json([
                'name' => $fileName,
                'size' => filesize($archivePath),
            ])->header('Cache-Control', 'private, no-store');
        }

        if (! $request->headers->has('Range') && filesize($archivePath) > 64 * 1024 * 1024) {
            return view('working-group-archive-download', compact('workingGroup', 'fileName'));
        }

        return response()->download($archivePath, $fileName, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
