<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use RuntimeException;

class AttachmentController extends Controller
{
    public function store(Request $request, Asset $asset)
    {
        $diskName = config('attachments.disk');
        $diskConfig = $diskName ? config("filesystems.disks.{$diskName}") : null;

        if (!$diskName || !is_array($diskConfig)) {
            return back()->with('error', 'لم يتم تحديد مخزن خاص للمرفقات بعد. حدّد ASSET_ATTACHMENTS_DISK في إعدادات البيئة وفق قرار المؤسسة قبل الرفع.');
        }

        if (($diskConfig['visibility'] ?? 'private') === 'public' || $diskName === 'public') {
            return back()->with('error', 'المرفقات تتضمن وثائق داخلية. اختر مخزناً خاصاً غير متاح للعامة.');
        }

        $maxKilobytes = max(1, (int) config('attachments.max_kilobytes', 10240));
        $allowedMimes = config('attachments.allowed_mimes', []);

        $data = $request->validate([
            'file' => ['required', File::types($allowedMimes)->max($maxKilobytes)],
        ]);

        $file = $data['file'];
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $safeName = Str::uuid()->toString().'.'.$extension;
        $directory = 'assets/'.$asset->id.'/attachments';
        $path = $file->storeAs($directory, $safeName, [
            'disk' => $diskName,
            'visibility' => 'private',
        ]);

        if (!$path) {
            throw new RuntimeException('تعذر حفظ الملف في مخزن المرفقات المحدد.');
        }

        $attachment = DB::transaction(function () use ($request, $asset, $file, $diskName, $path): Attachment {
            $attachment = $asset->attachments()->create([
                'original_name' => basename($file->getClientOriginalName()),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'storage_disk' => $diskName,
                'storage_path' => $path,
                'uploaded_by' => $request->user()->id,
                'status' => 'active',
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'attachment.uploaded',
                'entity_type' => Attachment::class,
                'entity_id' => $attachment->id,
                'description' => 'رفع مرفق إلى ملف أصل',
                'new_values' => [
                    'asset_id' => $asset->id,
                    'original_name' => $attachment->original_name,
                    'mime_type' => $attachment->mime_type,
                    'size_bytes' => $attachment->size_bytes,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $attachment;
        });

        return redirect()->route('assets.show', $asset)->with('success', 'تم رفع المرفق وحفظ بياناته.');
    }

    public function download(Request $request, Attachment $attachment)
    {
        abort_unless($attachment->status === 'active', 404);

        $asset = $attachment->attachable;
        abort_unless($asset instanceof Asset && !$asset->trashed(), 404);

        $disk = Storage::disk($attachment->storage_disk);
        abort_unless($disk->exists($attachment->storage_path), 404, 'الملف غير موجود في مخزن المرفقات.');

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'attachment.downloaded',
            'entity_type' => Attachment::class,
            'entity_id' => $attachment->id,
            'description' => 'تنزيل مرفق من ملف أصل',
            'new_values' => ['asset_id' => $asset->id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return $disk->download($attachment->storage_path, $attachment->original_name);
    }

    public function destroy(Request $request, Attachment $attachment)
    {
        abort_unless($attachment->status === 'active', 404);

        $asset = $attachment->attachable;
        abort_unless($asset instanceof Asset && !$asset->trashed(), 404);

        $disk = Storage::disk($attachment->storage_disk);
        $disk->delete($attachment->storage_path);

        DB::transaction(function () use ($request, $attachment, $asset): void {
            $attachment->update(['status' => 'deleted']);
            $attachment->delete();

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'attachment.deleted',
                'entity_type' => Attachment::class,
                'entity_id' => $attachment->id,
                'description' => 'حذف مرفق من ملف أصل',
                'old_values' => [
                    'asset_id' => $asset->id,
                    'original_name' => $attachment->original_name,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assets.show', $asset)->with('success', 'تم حذف المرفق.');
    }
}
