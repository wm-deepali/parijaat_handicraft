<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PartnerApplicationsExport;
use App\Http\Controllers\Controller;
use App\Models\PartnerApplication;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PartnerApplicationController extends Controller
{
    public function index()
    {
        $applications = PartnerApplication::paginate(10);
        $unreadCount = PartnerApplication::where('is_read', false)->count();

        return view('admin.partner-applications.index', compact('applications', 'unreadCount'));
    }

    public function show(PartnerApplication $partnerApplication)
    {
        if (! $partnerApplication->is_read) {
            $partnerApplication->update(['is_read' => true]);
        }

        return view('admin.partner-applications.show', ['application' => $partnerApplication]);
    }

    public function export()
    {
        $filename = 'partner_applications_' . now()->format('Y_m_d_His') . '.xlsx';

        return Excel::download(new PartnerApplicationsExport(), $filename);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:partner_applications,id',
        ]);

        $count = PartnerApplication::whereIn('id', $request->ids)->delete();

        return response()->json(['message' => $count . ' applications deleted successfully.']);
    }

    public function destroy(PartnerApplication $partnerApplication)
    {
        $partnerApplication->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Application deleted successfully.',
        ]);
    }
}