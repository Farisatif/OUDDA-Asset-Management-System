<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssetQrController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query()->with(['category', 'location']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('qr_status') && $request->qr_status === 'generated') {
            $query->whereNotNull('qr_code');
        } elseif ($request->filled('qr_status') && $request->qr_status === 'missing') {
            $query->whereNull('qr_code');
        }

        $assets = $query->orderBy('asset_tag')->paginate(15)->withQueryString();

        return view('qr.index', compact('assets'));
    }

    public function generate(Request $request, Asset $asset)
    {
        if ($asset->qr_code) {
            return back()->with('error', 'يوجد رمز QR لهذا الأصل بالفعل. استخدم إعادة الإصدار عند الحاجة.');
        }

        $token = Str::random(64);
        $asset->update(['qr_code' => $token]);

        $this->record($request, $asset, 'qr.generated', 'إنشاء رمز QR للأصل', [
            'qr_token_created' => true,
        ]);

        return back()->with('success', 'تم إنشاء رمز QR فريد للأصل.');
    }

    public function regenerate(Request $request, Asset $asset)
    {
        $asset->update(['qr_code' => Str::random(64)]);

        $this->record($request, $asset, 'qr.regenerated', 'إعادة إصدار رمز QR للأصل وإبطال الرمز السابق', [
            'previous_token_revoked' => true,
            'new_token_issued' => true,
        ]);

        return back()->with('success', 'تم إصدار رمز QR جديد وإبطال الرمز السابق.');
    }

    public function revoke(Request $request, Asset $asset)
    {
        if (!$asset->qr_code) {
            return back()->with('error', 'لا يوجد رمز QR نشط لهذا الأصل.');
        }

        $asset->update(['qr_code' => null]);

        $this->record($request, $asset, 'qr.revoked', 'إلغاء رمز QR للأصل', [
            'qr_token_revoked' => true,
        ]);

        return back()->with('success', 'تم إلغاء رمز QR. لن يعمل الرمز القديم بعد الآن.');
    }

    public function scan(Request $request, string $token)
    {
        $asset = Asset::query()
            ->with(['category', 'location'])
            ->where('qr_code', $token)
            ->firstOrFail();

        return view('qr.scan', compact('asset'));
    }

    private function record(Request $request, Asset $asset, string $action, string $description, array $values): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => Asset::class,
            'entity_id' => $asset->id,
            'description' => $description,
            'new_values' => $values,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
