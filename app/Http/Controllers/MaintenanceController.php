<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceRequest::query()
            ->with(['asset', 'reporter', 'assignee', 'records']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('problem_type', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_tag', 'like', "%{$search}%"));
            });
        }

        $canReviewAll = $request->user()->hasPermission('MAINTENANCE_ASSIGN')
            || $request->user()->hasPermission('MAINTENANCE_REVIEW');

        if (!$canReviewAll) {
            $query->where(function ($builder) use ($request) {
                $builder->where('reported_by', $request->user()->id)
                    ->orWhere('assigned_to', $request->user()->id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $requests = $query->latest('reported_at')->paginate(15)->withQueryString();

        $statsQuery = MaintenanceRequest::query();

        if (!$canReviewAll) {
            $statsQuery->where(function ($builder) use ($request) {
                $builder->where('reported_by', $request->user()->id)
                    ->orWhere('assigned_to', $request->user()->id);
            });
        }

        $stats = [
            'open' => (clone $statsQuery)->where('status', 'open')->count(),
            'assigned' => (clone $statsQuery)->where('status', 'assigned')->count(),
            'in_progress' => (clone $statsQuery)->where('status', 'in_progress')->count(),
            'completed' => (clone $statsQuery)->where('status', 'completed')->count(),
        ];

        $technicians = User::query()
            ->where('account_status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('roles.name', 'فني الصيانة'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('maintenance.index', compact('requests', 'stats', 'technicians'));
    }

    public function create()
    {
        $assets = Asset::query()
            ->whereNotIn('status', ['retired', 'borrowed'])
            ->orderBy('asset_tag')
            ->get(['id', 'asset_tag', 'name', 'status']);

        return view('maintenance.create', compact('assets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => ['required', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:255'],
            'problem_type' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $maintenanceRequest = DB::transaction(function () use ($data, $request): MaintenanceRequest {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if (in_array($asset->status, ['retired', 'borrowed'], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'لا يمكن فتح طلب صيانة لأصل خارج الخدمة أو ما زال مستعاراً.',
                ]);
            }

            $created = MaintenanceRequest::create([
                'asset_id' => $asset->id,
                'reported_by' => $request->user()->id,
                'title' => $data['title'],
                'problem_type' => $data['problem_type'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => 'open',
                'reported_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.reported',
                'entity_type' => MaintenanceRequest::class,
                'entity_id' => $created->id,
                'description' => 'تسجيل بلاغ عطل أو طلب صيانة',
                'new_values' => $created->only(['asset_id', 'title', 'problem_type', 'priority', 'status']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $created;
        });

        $this->notifyPermissionUsers(
            'MAINTENANCE_ASSIGN',
            'بلاغ صيانة جديد',
            'تم تسجيل بلاغ صيانة جديد ويحتاج إلى الإسناد إلى فني.',
            ['maintenance_request_id' => $maintenanceRequest->id]
        );

        return redirect()->route('maintenance.index')->with('success', 'تم تسجيل بلاغ الصيانة.');
    }

    public function assign(Request $request, MaintenanceRequest $maintenanceRequest)
    {
        $data = $request->validate([
            'assigned_to' => ['required', Rule::exists('users', 'id')->whereNull('deleted_at')->where('account_status', 'active')],
        ]);

        $technician = User::query()->findOrFail($data['assigned_to']);

        if (!$technician->roles()->where('roles.name', 'فني الصيانة')->exists()) {
            return back()->with('error', 'المستخدم المحدد لا يحمل دور فني الصيانة.');
        }

        DB::transaction(function () use ($request, $maintenanceRequest, $technician): void {
            $locked = MaintenanceRequest::query()->lockForUpdate()->findOrFail($maintenanceRequest->id);

            if (!in_array($locked->status, ['open', 'assigned'], true)) {
                throw ValidationException::withMessages(['status' => 'لا يمكن إسناد هذا الطلب في حالته الحالية.']);
            }

            $oldAssignee = $locked->assigned_to;
            $locked->update([
                'assigned_to' => $technician->id,
                'status' => 'assigned',
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.assigned',
                'entity_type' => MaintenanceRequest::class,
                'entity_id' => $locked->id,
                'description' => 'إسناد طلب صيانة إلى فني',
                'old_values' => ['assigned_to' => $oldAssignee],
                'new_values' => ['assigned_to' => $technician->id, 'status' => 'assigned'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        app(NotificationService::class)->send(
            $technician,
            'تم إسناد طلب صيانة إليك',
            'تم إسناد طلب الصيانة رقم '.$maintenanceRequest->id.' إليك.',
            'maintenance_assigned',
            ['maintenance_request_id' => $maintenanceRequest->id]
        );

        return back()->with('success', 'تم إسناد طلب الصيانة إلى الفني.');
    }

    public function start(Request $request, MaintenanceRequest $maintenanceRequest)
    {
        if ($maintenanceRequest->assigned_to !== $request->user()->id) {
            abort(403, 'يمكن للفني المسند إليه الطلب فقط بدء العمل.');
        }

        DB::transaction(function () use ($request, $maintenanceRequest): void {
            $locked = MaintenanceRequest::query()->lockForUpdate()->findOrFail($maintenanceRequest->id);

            if ($locked->status !== 'assigned' || $locked->started_at) {
                throw ValidationException::withMessages(['status' => 'هذا الطلب ليس في حالة تسمح ببدء العمل.']);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($locked->asset_id);

            if (in_array($asset->status, ['borrowed', 'retired'], true)) {
                throw ValidationException::withMessages(['asset_id' => 'الأصل مستعار أو خارج الخدمة ولا يمكن بدء صيانته الآن.']);
            }

            $oldAssetStatus = $asset->status;

            $locked->update([
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            if ($asset->status !== 'maintenance') {
                $asset->update(['status' => 'maintenance']);
            }

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'maintenance_started',
                'description' => 'بدء أعمال الصيانة لطلب رقم '.$locked->id,
                'old_values' => ['status' => $oldAssetStatus],
                'new_values' => ['status' => 'maintenance'],
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.started',
                'entity_type' => MaintenanceRequest::class,
                'entity_id' => $locked->id,
                'description' => 'بدء العمل على طلب الصيانة',
                'new_values' => ['status' => 'in_progress', 'started_at' => $locked->started_at],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'تم تسجيل بدء أعمال الصيانة.');
    }

    public function complete(Request $request, MaintenanceRequest $maintenanceRequest)
    {
        if ($maintenanceRequest->assigned_to !== $request->user()->id) {
            abort(403, 'الفني المسند إليه الطلب فقط يستطيع إكمال العمل.');
        }

        $data = $request->validate([
            'action_taken' => ['required', 'string', 'max:10000'],
            'parts_used' => ['nullable', 'string', 'max:5000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'cost_currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'result' => ['required', 'string', 'max:5000'],
            'asset_final_status' => ['required', Rule::in(['available', 'damaged'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $maintenanceRequest, $data): void {
            $locked = MaintenanceRequest::query()->lockForUpdate()->findOrFail($maintenanceRequest->id);

            if ($locked->status !== 'in_progress' || !$locked->started_at) {
                throw ValidationException::withMessages(['status' => 'لا يمكن إكمال الطلب قبل تسجيل بدء العمل.']);
            }

            if ($locked->records()->exists()) {
                throw ValidationException::withMessages(['status' => 'تم تسجيل نتيجة فنية لهذا الطلب مسبقاً.']);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($locked->asset_id);

            $record = MaintenanceRecord::create([
                'maintenance_request_id' => $locked->id,
                'asset_id' => $asset->id,
                'technician_id' => $request->user()->id,
                'action_taken' => $data['action_taken'],
                'parts_used' => $data['parts_used'] ?? null,
                'cost' => $data['cost'] ?? null,
                'cost_currency' => $data['cost_currency'] ?? null,
                'started_at' => $locked->started_at,
                'completed_at' => now(),
                'result' => $data['result'],
                'asset_final_status' => $data['asset_final_status'],
                'notes' => $data['notes'] ?? null,
            ]);

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $oldStatus = $asset->status;
            $asset->update(['status' => $data['asset_final_status']]);

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'maintenance_completed',
                'description' => 'إكمال أعمال الصيانة لطلب رقم '.$locked->id.' — '.$data['result'],
                'old_values' => ['status' => $oldStatus],
                'new_values' => [
                    'status' => $asset->status,
                    'maintenance_record_id' => $record->id,
                ],
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.completed',
                'entity_type' => MaintenanceRequest::class,
                'entity_id' => $locked->id,
                'description' => 'إكمال طلب الصيانة مع توثيق النتيجة الفنية',
                'new_values' => [
                    'status' => 'completed',
                    'maintenance_record_id' => $record->id,
                    'asset_final_status' => $data['asset_final_status'],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $maintenanceRequest->loadMissing('reporter');
        if ($maintenanceRequest->reporter) {
            app(NotificationService::class)->send(
                $maintenanceRequest->reporter,
                'اكتملت أعمال الصيانة',
                'تم إكمال طلب الصيانة رقم '.$maintenanceRequest->id.' وتسجيل النتيجة الفنية.',
                'maintenance_completed',
                ['maintenance_request_id' => $maintenanceRequest->id]
            );
        }

        return back()->with('success', 'تم حفظ سجل الإصلاح والنتيجة الفنية وتحديث حالة الأصل.');
    }
    private function notifyPermissionUsers(string $permission, string $title, string $message, array $data = []): void
    {
        $recipients = User::query()
            ->where('account_status', 'active')
            ->get()
            ->filter(fn (User $user) => $user->hasPermission($permission));

        app(NotificationService::class)->sendToUsers($recipients, $title, $message, 'maintenance_report', $data);
    }
}
