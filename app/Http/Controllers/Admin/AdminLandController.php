<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Land;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AdminLandController extends Controller
{
    /**
     * Remove the specified land from storage.
     */
    public function destroy(Land $land): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $landName = $land->name;
        $land->delete();

        return redirect()->route('admin.lands.index')
            ->with('success', "Data petak lahan {$landName} berhasil dihapus.");
    }
}
