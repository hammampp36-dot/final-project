<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Land;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminLandController extends Controller
{
    /**
     * Remove the specified land from storage with policy authorization and audit logging.
     */
    public function destroy(Request $request, Land $land): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $this->authorize('delete', $land);

        $landName = $land->name;
        $oldValues = $land->only(['user_id', 'name', 'area_size', 'location', 'qr_code_text']);
        $reason = is_string($request->input('reason')) && trim($request->input('reason')) !== ''
            ? trim($request->input('reason'))
            : 'Penghapusan data petak lahan oleh administrator.';

        DB::transaction(function () use ($land, $oldValues, $reason): void {
            $land->delete();

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'deleted',
                'auditable_type' => Land::class,
                'auditable_id' => $land->id,
                'reason' => $reason,
                'old_values' => $oldValues,
                'new_values' => null,
            ]);
        });

        return redirect()->route('admin.lands.index')
            ->with('success', "Data petak lahan {$landName} berhasil dihapus.");
    }
}
