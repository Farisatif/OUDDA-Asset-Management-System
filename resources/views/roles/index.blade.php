@extends('layouts.app')

@section('title', 'الأدوار والصلاحيات | عُدّة')
@section('page-label', 'الأدوار والصلاحيات')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">التحكم في الوصول</div><h1 class="page-title">الأدوار والصلاحيات</h1><p class="page-subtitle">راجع الأدوار الوظيفية والصلاحيات الممنوحة لكل دور. تُفحص الصلاحيات على الخادم قبل تنفيذ العمليات.</p></div>
    @if(auth()->user()->hasPermission('ROLE_CREATE') && auth()->user()->hasPermission('PERMISSION_ASSIGN'))
        <a class="btn btn-primary" href="{{ route('roles.create') }}">＋ إنشاء دور</a>
    @endif
</div>

@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif

<section class="card">
    <div class="panel-head"><div><h2 class="panel-title">الأدوار المعرفة</h2><div class="panel-note">{{ number_format($roles->total()) }} دور</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الدور</th><th>الوصف</th><th>عدد المستخدمين</th><th>الصلاحيات الممنوحة</th><th>الإجراء</th></tr></thead>
            <tbody>
            @forelse($roles as $role)
                <tr>
                    <td><div class="table-primary">{{ $role->name }}</div><div class="table-secondary">ROLE-{{ str_pad((string)$role->id, 4, '0', STR_PAD_LEFT) }}</div></td>
                    <td>{{ $role->description ?: '—' }}</td>
                    <td>{{ number_format($role->users_count) }}</td>
                    <td>{{ number_format($role->permissions_count) }}</td>
                    <td>
                        @if(auth()->user()->hasPermission('ROLE_UPDATE'))
                            <a class="btn btn-outline" style="padding:6px 9px" href="{{ route('roles.edit', $role) }}">عرض / تعديل</a>
                        @else
                            <span class="table-secondary">عرض</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><div class="empty-title">لا توجد أدوار</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $roles->links() }}</div>
</section>
@endsection
