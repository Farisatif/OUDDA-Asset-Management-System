@extends('layouts.app')

@section('title', $label.' | OUDDA')
@section('page-label', $label)

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">وحدة من وحدات عُدّة</div>
        <h1 class="page-title">{{ $label }}</h1>
        <p class="page-subtitle">واجهة الوحدة ضمن نظام إدارة دورة حياة الأصول.</p>
    </div>
    <a href="{{ url('/dashboard') }}" class="btn btn-outline">العودة إلى لوحة التحكم</a>
</div>
<section class="card">
    <div class="empty-state">
        <div class="empty-icon">◈</div>
        <div class="empty-title">هذه الوحدة لم تُربط بسير العمل بعد</div>
        <p class="empty-copy">لن نعرض سجلات تجريبية أو أزراراً توحي بتنفيذ عمليات غير متصلة بالخادم. سيتم تفعيل هذه الشاشة عند استكمال قواعد العمل والصلاحيات الخاصة بها وفق وثيقة SRS.</p>
    </div>
</section>
@endsection
