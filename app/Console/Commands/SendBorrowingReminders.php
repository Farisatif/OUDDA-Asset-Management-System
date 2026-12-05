<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\BorrowingRecord;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendBorrowingReminders extends Command
{
    protected $signature = 'oudda:send-borrowing-reminders';
    protected $description = 'Mark overdue borrowing records and send due-date reminders';

    public function handle(NotificationService $notifications): int
    {
        $now = now();
        $records = BorrowingRecord::query()
            ->with('borrower')
            ->whereIn('status', ['active', 'overdue'])
            ->whereNotNull('due_at')
            ->get();

        $sent = 0;
        $markedOverdue = 0;

        foreach ($records as $record) {
            $borrower = $record->borrower;

            if (!$borrower || $borrower->account_status !== 'active') {
                continue;
            }

            $isOverdue = $record->due_at->lt($now);

            if ($isOverdue && $record->status === 'active') {
                $record->update(['status' => 'overdue']);
                $markedOverdue++;

                ActivityLog::create([
                    'user_id' => null,
                    'action' => 'borrowing.marked_overdue',
                    'entity_type' => BorrowingRecord::class,
                    'entity_id' => $record->id,
                    'description' => 'تحويل سجل استعارة إلى متأخر بعد تجاوز تاريخ الإرجاع',
                    'old_values' => ['status' => 'active'],
                    'new_values' => ['status' => 'overdue', 'due_at' => $record->due_at],
                    'created_at' => now(),
                ]);
            }

            $type = $isOverdue ? 'borrowing_overdue' : 'borrowing_due_soon';
            $title = $isOverdue ? 'تنبيه: تأخر إرجاع أصل' : 'تذكير بموعد إرجاع أصل';
            $message = $isOverdue
                ? 'تجاوزت عملية الاستعارة رقم '.$record->id.' موعد الإرجاع. يرجى التنسيق لإرجاع الأصل.'
                : 'اقترب موعد إرجاع الأصل في عملية الاستعارة رقم '.$record->id.'.';

            $alreadySentToday = \App\Models\SystemNotification::query()
                ->where('user_id', $borrower->id)
                ->where('type', $type)
                ->whereDate('created_at', $now->toDateString())
                ->where('data->borrowing_record_id', $record->id)
                ->exists();

            if (!$alreadySentToday) {
                $notifications->send(
                    $borrower,
                    $title,
                    $message,
                    $type,
                    ['borrowing_record_id' => $record->id, 'due_at' => $record->due_at->toIso8601String()]
                );
                $sent++;
            }

            if ($isOverdue) {
                $reviewers = User::query()
                    ->where('account_status', 'active')
                    ->get()
                    ->filter(fn (User $user) => $user->hasPermission('BORROWINGOVERDUEVIEW'));

                foreach ($reviewers as $reviewer) {
                    $reviewerAlreadySent = \App\Models\SystemNotification::query()
                        ->where('user_id', $reviewer->id)
                        ->where('type', 'borrowing_overdue_review')
                        ->whereDate('created_at', $now->toDateString())
                        ->where('data->borrowing_record_id', $record->id)
                        ->exists();

                    if (!$reviewerAlreadySent) {
                        $notifications->send(
                            $reviewer,
                            'إعارة متأخرة تحتاج متابعة',
                            'عملية الاستعارة رقم '.$record->id.' تجاوزت تاريخ الإرجاع.',
                            'borrowing_overdue_review',
                            ['borrowing_record_id' => $record->id]
                        );
                        $sent++;
                    }
                }
            }
        }

        $this->info("Sent {$sent} reminder(s); marked {$markedOverdue} record(s) overdue.");

        return self::SUCCESS;
    }
}
