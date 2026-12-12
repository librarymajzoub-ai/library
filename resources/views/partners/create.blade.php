@extends('layouts.app')
@section('content')
<div class="partner-shell"><div class="partner-wrap">@include('partners.partials.styles')
<header class="partner-head"><div><div class="partner-kicker">New unified identity</div><h1 class="partner-title">Add Business Partner</h1><p class="partner-subtitle">The required legacy customer and/or supplier record will be created transactionally for full invoice compatibility.</p></div><a class="partner-btn" href="{{ route('partners.index') }}">Back to Partners</a></header>
@if($errors->any())<div class="partner-alert partner-alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="partner-panel" method="POST" action="{{ route('partners.store') }}">@csrf<input type="hidden" name="creation_token" value="{{ old('creation_token',$creationToken) }}">
    <div class="partner-field partner-field-full mb-4"><label>Account type</label><div class="role-cards">
        @foreach(['customer'=>['Customer Only','Sales and receivables'],'supplier'=>['Supplier Only','Purchases and payables'],'both'=>['Customer & Supplier','Independent sales and purchase roles']] as $value=>$copy)
        <label class="role-card"><input type="radio" name="account_type" value="{{ $value }}" @checked(old('account_type','customer')===$value)><span class="role-card-body"><strong>{{ $copy[0] }}</strong><small>{{ $copy[1] }}</small></span></label>
        @endforeach
    </div></div>
    @include('partners.partials.form-fields',['partner'=>$partner])
    <div class="partner-actions mt-4"><button class="partner-btn partner-btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Create Partner</button><a class="partner-btn" href="{{ route('partners.index') }}">Cancel</a></div>
</form></div></div>
@endsection
