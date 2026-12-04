@extends('layouts.app')

@section('title', 'المستخدمون | عُدّة')
@section('page-label', 'إدارة المستخدمين')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة الحسابات والأدوار</div><h1 class="page-title">المستخدمون</h1><p class="page-subtitle">إدارة حسابات النظام وحالاتها والأدوار الممنوحة لكل مستخدم.</p></div>
    @if(auth()->user()->hasPermission('ACCOUNT_CREATE'))
        <a class="btn btn-primary" href="{{ route('users.create') }}">＋ إنشاء مستخدم</a>
    @endif
</div>

@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif

<section class="card">
    <form method="GET" action="{{ route('users.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="الاسم أو البريد الإلكتروني أو الهاتف">
            <select class="form-control" name="status">
                <option value="">كل حالات الحساب</option>
                @foreach(['active'=>'نشط','inactive'=>'غير نشط','suspended'=>'موقوف مؤقتاً','locked'=>'مقفل','pending'=>'بانتظار التفعيل'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:7px">
            <button class="btn" type="submit">بحث</button>
            <a class="btn btn-outline" href="{{ route('users.index') }}">إعادة ضبط</a>
        </div>
    </form>

    <div class="panel-head"><div><h2 class="panel-title">سجل الحسابات</h2><div class="panel-note">{{ number_format($users->total()) }} مستخدم</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>المستخدم</th><th>البريد الإلكتروني</th><th>الهاتف</th><th>الأدوار</th><th>حالة الحساب</th><th>آخر دخول</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($users as $user)
                @php($statuses = ['active'=>['نشط','success'],'inactive'=>['غير نشط','muted'],'suspended'=>['موقوف مؤقتاً','warning'],'locked'=>['مقفل','danger'],'pending'=>['بانتظار التفعيل','info']])
                @php($status = $statuses[$user->account_status] ?? [$user->account_status,'muted'])
                <tr>
                    <td><div class="table-primary">{{ $user->name }}</div><div class="table-secondary">USR-{{ str_pad((string)$user->id, 5, '0', STR_PAD_LEFT) }}</div></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->phone ?: '—' }}</td>
                    <td>{{ $user->roles->pluck('name')->join('، ') ?: ($user->role?->name ?? 'بدون دور') }}</td>
                    <td><span class="badge badge-{{ $status[1] }}">{{ $status[0] }}</span></td>
                    <td>{{ $user->last_login_at?->format('Y-m-d H:i') ?? 'لم يسجل الدخول' }}</td>
                    <td>
                        @if(auth()->user()->hasPermission('ACCOUNT_UPDATE'))
                            <a class="btn btn-outline" style="padding:6px 9px" href="{{ route('users.edit', $user) }}">تعديل</a>
                        @else
                            <span class="table-secondary">عرض فقط</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">♙</div><div class="empty-title">لا توجد حسابات مطابقة</div><p class="empty-copy">أنشئ حسابات المستخدمين من خلال الصلاحيات المعتمدة، ثم أسند الأدوار المطلوبة.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $users->links() }}</div>
</section>
@endsection
