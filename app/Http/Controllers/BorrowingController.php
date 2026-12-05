<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\AssetInspection;
use App\Models\BorrowingRecord;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BorrowingController extends Controller
{
    public function index(Request $request)
    {
        $query = BorrowingRequest::query()
            ->with(['asset', 'requester', 'approver', 'borrowingRecord']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->whereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")
                    ->orWhere('asset_tag', 'like', "%{$search}%"))
                    ->orWhereHas('requester', fn ($user) => $user->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $canReviewAll = $request->user()->hasPermission('BORROWING_APPROVE')
            || $request->user()->hasPermission('BORROWING_ISSUE')
            || $request->user()->hasPermission('BORROWING_RETURN');

        if (!$canReviewAll) {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $requests = $query->latest('request_date')->paginate(15)->withQueryString();

        $statsRequests = BorrowingRequest::query();
        $statsRecords = BorrowingRecord::query();

        if (!$canReviewAll) {
            $statsRequests->where('user_id', $request->user()->id);
            $statsRecords->where('borrower_id', $request->user()->id);
        }

        $stats = [
            'pending' => (clone $statsRequests)->where('status', 'pending')->count(),
            'approved' => (clone $statsRequests)->where('status', 'approved')->count(),
            'active' => (clone $statsRecords)->whereIn('status', ['active', 'overdue'])->count(),
            'overdue' => (clone $statsRecords)->where('due_at', '<', now())
                ->whereIn('status', ['active', 'overdue'])->count(),
            'returned' => (clone $statsRecords)->where('status', 'returned')->count(),
        ];

        return view('borrowings.index', compact('requests', 'stats'));
    }

    public function create()
    {
        $assets = Asset::query()
            ->where('status', 'available')
            ->whereHas('category', fn ($query) => $query->where('status', 'active'))
            ->orderBy('asset_tag')
            ->get(['id', 'asset_tag', 'name', 'category_id', 'location_id']);

        return view('borrowings.create', compact('assets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => [
                'required',
                Rule::exists('assets', 'id')->whereNull('deleted_at')->where('status', 'available'),
            ],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after:start_date'],
            'purpose' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $borrowingRequest = DB::transaction(function () use ($data, $request): BorrowingRequest {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if ($asset->status !== 'available') {
                throw ValidationException::withMessages([
                    'asset_id' => 'الأصل لم يعد متاحاً للاستعارة.',
                ]);
            }

            $created = BorrowingRequest::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'request_date' => now(),
                'start_date' => $data['start_date'],
                'due_date' => $data['due_date'],
                'purpose' => $data['purpose'] ?? null,
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'borrowing.requested',
                'entity_type' => BorrowingRequest::class,
                'entity_id' => $created->id,
                'description' => 'تقديم طلب استعارة أصل',
                'new_values' => $created->only(['asset_id', 'user_id', 'start_date', 'due_date', 'status']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $created;
        });

        $this->notifyPermissionUsers(
            'BORROWING_APPROVE',
            'طلب استعارة جديد',
            'تم تقديم طلب استعارة جديد ويحتاج إلى المراجعة والاعتماد.',
            ['borrowing_request_id' => $borrowingRequest->id]
        );

        return redirect()->route('borrowings.index')->with('success', 'تم إرسال طلب الاستعارة إلى جهة الاعتماد.');
    }

    public function approve(Request $request, BorrowingRequest $borrowingRequest)
    {
        if ($borrowingRequest->user_id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك اعتماد طلب الاستعارة الذي قدمته بنفسك.');
        }

        DB::transaction(function () use ($request, $borrowingRequest): void {
            $locked = BorrowingRequest::query()->lockForUpdate()->findOrFail($borrowingRequest->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'لا يمكن اعتماد هذا الطلب في حالته الحالية.']);
            }

            // Lock the asset row to serialize simultaneous approvals for the same asset.
            $asset = Asset::query()->lockForUpdate()->findOrFail($locked->asset_id);

            if ($asset->status !== 'available') {
                throw ValidationException::withMessages(['asset_id' => 'الأصل لم يعد متاحاً للاعتماد.']);
            }

            $hasOverlappingApproval = BorrowingRequest::query()
                ->where('asset_id', $locked->asset_id)
                ->where('id', '!=', $locked->id)
                ->where('status', 'approved')
                ->where('start_date', '<', $locked->due_date)
                ->where('due_date', '>', $locked->start_date)
                ->exists();

            $hasOverlappingIssue = BorrowingRecord::query()
                ->where('asset_id', $locked->asset_id)
                ->whereIn('status', ['active', 'overdue'])
                ->where('borrowed_at', '<', $locked->due_date)
                ->where('due_at', '>', $locked->start_date)
                ->exists();

            if ($hasOverlappingApproval || $hasOverlappingIssue) {
                throw ValidationException::withMessages([
                    'status' => 'يوجد طلب معتمد أو إعارة نشطة تتداخل مدتها مع هذا الطلب على الأصل نفسه.',
                ]);
            }

            $oldStatus = $locked->status;
            $locked->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'decision_at' => now(),
                'rejection_reason' => null,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'borrowing.approved',
                'entity_type' => BorrowingRequest::class,
                'entity_id' => $locked->id,
                'description' => 'اعتماد طلب استعارة',
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => 'approved', 'approved_by' => $request->user()->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $borrowingRequest->loadMissing('requester');
        if ($borrowingRequest->requester) {
            app(NotificationService::class)->send(
                $borrowingRequest->requester,
                'تم اعتماد طلب الاستعارة',
                'تم اعتماد طلب الاستعارة رقم '.$borrowingRequest->id.'.',
                'borrowing_approved',
                ['borrowing_request_id' => $borrowingRequest->id]
            );
        }

        return back()->with('success', 'تم اعتماد طلب الاستعارة.');
    }

    public function reject(Request $request, BorrowingRequest $borrowingRequest)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
        ]);

        if ($borrowingRequest->user_id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك رفض طلب الاستعارة الذي قدمته بنفسك.');
        }

        DB::transaction(function () use ($request, $borrowingRequest, $data): void {
            $locked = BorrowingRequest::query()->lockForUpdate()->findOrFail($borrowingRequest->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'لا يمكن رفض هذا الطلب في حالته الحالية.']);
            }

            $locked->update([
                'status' => 'rejected',
                'approved_by' => $request->user()->id,
                'decision_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'borrowing.rejected',
                'entity_type' => BorrowingRequest::class,
                'entity_id' => $locked->id,
                'description' => 'رفض طلب استعارة',
                'new_values' => [
                    'status' => 'rejected',
                    'rejection_reason' => $data['rejection_reason'],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $borrowingRequest->loadMissing('requester');
        if ($borrowingRequest->requester) {
            app(NotificationService::class)->send(
                $borrowingRequest->requester,
                'تم رفض طلب الاستعارة',
                'تم رفض طلب الاستعارة رقم '.$borrowingRequest->id.'؛ راجع سبب الرفض المسجل في النظام.',
                'borrowing_rejected',
                ['borrowing_request_id' => $borrowingRequest->id]
            );
        }

        return back()->with('success', 'تم رفض طلب الاستعارة وتسجيل السبب.');
    }

    public function issue(Request $request, BorrowingRequest $borrowingRequest)
    {
        $data = $request->validate([
            'checkout_condition' => ['nullable', 'string', 'max:5000'],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        DB::transaction(function () use ($request, $borrowingRequest, $data): void {
            $lockedRequest = BorrowingRequest::query()->lockForUpdate()->findOrFail($borrowingRequest->id);

            if ($lockedRequest->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'لا يمكن تسليم الأصل قبل اعتماد طلب الاستعارة.']);
            }

            if ($lockedRequest->borrowingRecord()->exists()) {
                throw ValidationException::withMessages(['status' => 'يوجد سجل تسليم بالفعل لهذا الطلب.']);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($lockedRequest->asset_id);

            if ($asset->status !== 'available') {
                throw ValidationException::withMessages(['asset_id' => 'الأصل غير متاح للتسليم حالياً.']);
            }

            $record = BorrowingRecord::create([
                'request_id' => $lockedRequest->id,
                'asset_id' => $asset->id,
                'borrower_id' => $lockedRequest->user_id,
                'issued_by' => $request->user()->id,
                'borrowed_at' => now(),
                'due_at' => $lockedRequest->due_date,
                'checkout_condition' => $data['checkout_condition'] ?? null,
                'status' => 'active',
                'notes' => $lockedRequest->notes,
            ]);

            AssetInspection::create([
                'asset_id' => $asset->id,
                'inspected_by' => $request->user()->id,
                'borrowing_record_id' => $record->id,
                'inspection_type' => 'checkout',
                'condition_status' => $data['condition_status'],
                'notes' => $data['checkout_condition'] ?? null,
                'inspected_at' => now(),
            ]);

            $asset->update([
                'status' => 'borrowed',
                'condition_status' => $data['condition_status'],
            ]);

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'borrowed',
                'description' => 'تسليم الأصل للمستعير بموجب طلب معتمد رقم '.$lockedRequest->id,
                'old_values' => ['status' => 'available'],
                'new_values' => ['status' => 'borrowed', 'borrowing_record_id' => $record->id],
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'borrowing.issued',
                'entity_type' => BorrowingRecord::class,
                'entity_id' => $record->id,
                'description' => 'تسليم أصل بعد اعتماد طلب الاستعارة',
                'new_values' => $record->only(['asset_id', 'borrower_id', 'issued_by', 'borrowed_at', 'due_at', 'status']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $borrowingRequest->loadMissing('requester');
        if ($borrowingRequest->requester) {
            app(NotificationService::class)->send(
                $borrowingRequest->requester,
                'تم تسليم الأصل',
                'تم تسجيل تسليم الأصل ضمن طلب الاستعارة رقم '.$borrowingRequest->id.'.',
                'borrowing_issued',
                ['borrowing_request_id' => $borrowingRequest->id]
            );
        }

        return back()->with('success', 'تم تسجيل التسليم وتحديث حالة الأصل.');
    }

    public function returnAsset(Request $request, BorrowingRecord $borrowingRecord)
    {
        $data = $request->validate([
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
            'return_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $borrowingRecord, $data): void {
            $record = BorrowingRecord::query()->lockForUpdate()->findOrFail($borrowingRecord->id);

            if (!in_array($record->status, ['active', 'overdue'], true)) {
                throw ValidationException::withMessages(['status' => 'هذا السجل ليس في حالة تسمح بالإرجاع.']);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($record->asset_id);

            $record->update([
                'received_by' => $request->user()->id,
                'returned_at' => now(),
                'return_condition' => $data['return_notes'] ?? $data['condition_status'],
                'status' => 'returned',
            ]);

            AssetInspection::create([
                'asset_id' => $asset->id,
                'inspected_by' => $request->user()->id,
                'borrowing_record_id' => $record->id,
                'inspection_type' => 'return',
                'condition_status' => $data['condition_status'],
                'notes' => $data['return_notes'] ?? null,
                'inspected_at' => now(),
            ]);

            $asset->update([
                'status' => $data['condition_status'] === 'damaged' ? 'damaged' : 'available',
                'condition_status' => $data['condition_status'],
            ]);

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'returned',
                'description' => 'إرجاع الأصل من عملية الاستعارة رقم '.$record->id,
                'old_values' => ['status' => 'borrowed'],
                'new_values' => [
                    'status' => $asset->status,
                    'condition_status' => $asset->condition_status,
                    'borrowing_record_id' => $record->id,
                ],
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'borrowing.returned',
                'entity_type' => BorrowingRecord::class,
                'entity_id' => $record->id,
                'description' => 'تسجيل إرجاع أصل وفحص حالته',
                'new_values' => [
                    'returned_at' => $record->returned_at,
                    'condition_status' => $data['condition_status'],
                    'return_notes' => $data['return_notes'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        $borrower = User::query()->find($borrowingRecord->borrower_id);
        if ($borrower) {
            app(NotificationService::class)->send(
                $borrower,
                'تم تسجيل إرجاع الأصل',
                'تم تسجيل إرجاع الأصل في عملية الاستعارة رقم '.$borrowingRecord->id.'.',
                'borrowing_returned',
                ['borrowing_record_id' => $borrowingRecord->id]
            );
        }

        return back()->with('success', 'تم تسجيل الإرجاع والفحص وتحديث حالة الأصل.');
    }
    private function notifyPermissionUsers(string $permission, string $title, string $message, array $data = []): void
    {
        $recipients = User::query()
            ->where('account_status', 'active')
            ->get()
            ->filter(fn (User $user) => $user->hasPermission($permission));

        app(NotificationService::class)->sendToUsers($recipients, $title, $message, 'borrowing_request', $data);
    }
}
