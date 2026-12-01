<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLandRequest;
use App\Models\Land;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LandController extends Controller
{
    /**
     * Display a listing of user's lands.
     */
    public function index(): View
    {
        $lands = Auth::user()->lands()
            ->withCount('schedules')
            ->latest()
            ->paginate(9);

        return view('lands.index', compact('lands'));
    }

    /**
     * Show the form for creating a new land.
     */
    public function create(): View
    {
        return view('lands.create');
    }

    /**
     * Store a newly created land in storage.
     */
    public function store(StoreLandRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $land = DB::transaction(function () use ($validated): Land {
            $land = Auth::user()->lands()->create([
                'name' => $validated['name'],
                'area_size' => $validated['area_size'],
                'location' => $validated['location'],
                'qr_code_text' => 'pending',
            ]);

            $land->update([
                'qr_code_text' => Land::qrDeepLink($land),
            ]);

            return $land;
        });

        return redirect()->route('lands.show', $land)->with('success', 'Data lahan berhasil didaftarkan beserta QR Code!');
    }

    /**
     * Display the specified land with its QR Code.
     */
    public function show(Land $land): View
    {
        abort_if(! Auth::user()?->isAdmin() && $land->user_id !== Auth::id(), 403, 'Akses tidak diizinkan.');

        $land->load(['schedules.crop']);

        // Generate SVG QR Code
        $qrCodeSvg = QrCode::size(250)->generate($land->qr_code_text);

        return view('lands.show', compact('land', 'qrCodeSvg'));
    }

    /**
     * Download the QR Code as an SVG file.
     */
    public function downloadQr(Land $land)
    {
        abort_if(! Auth::user()?->isAdmin() && $land->user_id !== Auth::id(), 403, 'Akses tidak diizinkan.');

        $svg = QrCode::format('svg')->size(400)->generate($land->qr_code_text);
        $fileName = 'qrcode-lahan-'.Str::slug($land->name).'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    /**
     * Show scanner page to scan QR via camera or search lands by QR URL/code, name, or ID.
     */
    public function scan(Request $request): View
    {
        $landsFound = collect();
        $searchCode = $request->query('code');

        if (is_string($searchCode) && trim($searchCode) !== '') {
            $trimmed = trim($searchCode);
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed);
            $like = '%'.$escaped.'%';

            $query = Auth::user()->isAdmin() ? Land::with('user') : Auth::user()->lands();
            $landsFound = $query
                ->where(function ($q) use ($trimmed, $like) {
                    $q->whereRaw("qr_code_text LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("name LIKE ? ESCAPE '!'", [$like]);

                    if (ctype_digit($trimmed)) {
                        $q->orWhere('id', (int) $trimmed);
                    } elseif (preg_match('#/lands/(\d+)/?$#', $trimmed, $matches)) {
                        $q->orWhere('id', (int) $matches[1]);
                    }
                })
                ->orderBy('name')
                ->get();
        }

        $landFound = $landsFound->first();

        return view('lands.scan', compact('landsFound', 'landFound', 'searchCode'));
    }

    /**
     * Remove the specified land from storage.
     */
    public function destroy(Land $land): RedirectResponse
    {
        abort_if($land->user_id !== Auth::id(), 403, 'Akses tidak diizinkan.');

        $land->delete();

        return redirect()->route('lands.index')->with('success', 'Data lahan berhasil dihapus.');
    }
}
