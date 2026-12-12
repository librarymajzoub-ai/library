@extends('layouts.app')
@section('content')
<div class="partner-shell"><div class="partner-wrap">@include('partners.partials.styles')
<header class="partner-head"><div><div class="partner-kicker">Partner #{{ $partner->id }}</div><h1 class="partner-title">Edit {{ $partner->name }}</h1><p class="partner-subtitle">Role switches deactivate selection access only. Historical records and balances are never removed.</p></div><a class="partner-btn" href="{{ route('partners.show',$partner) }}">Back to Profile</a></header>
@if($errors->any())<div class="partner-alert partner-alert-danger">{{ $errors->first() }}</div>@endif
<form class="partner-panel" method="POST" action="{{ route('partners.update',$partner) }}">@csrf @method('PUT')
    @include('partners.partials.form-fields',['partner'=>$partner])
    <div class="partner-detail-grid mt-4">
        <div class="preview-card"><h2 class="partner-section-title">Account status</h2><label class="check-row"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$partner->is_active))> Partner is active</label></div>
        <div class="preview-card"><h2 class="partner-section-title">Role availability</h2>
            @if($partner->link?->customer_id)<label class="check-row mb-2"><input type="hidden" name="customer_role_active" value="0"><input type="checkbox" name="customer_role_active" value="1" @checked(old('customer_role_active',$partner->customer_role_active))> Customer role active</label>@else<label class="check-row mb-2"><input type="checkbox" name="add_customer_role" value="1"> Add customer role and create compatible customer record</label>@endif
            @if($partner->link?->supplier_id)<label class="check-row"><input type="hidden" name="supplier_role_active" value="0"><input type="checkbox" name="supplier_role_active" value="1" @checked(old('supplier_role_active',$partner->supplier_role_active))> Supplier role active</label>@else<label class="check-row"><input type="checkbox" name="add_supplier_role" value="1"> Add supplier role and create compatible supplier record</label>@endif
        </div>
    </div>
    <div class="partner-actions mt-4"><button class="partner-btn partner-btn-primary" type="submit">Save Changes</button><a class="partner-btn" href="{{ route('partners.show',$partner) }}">Cancel</a></div>
</form></div></div>
@endsection
