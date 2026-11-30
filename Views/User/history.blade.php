@extends('cmspro.dailydivine::Home.layouts.app')

@section('content')
    <div class="dd-quota-line">用户中心 · 每日一签</div>
    @include('cmspro.dailydivine::Home.partials.history-body')
@endsection

@section('scripts')
    @include('cmspro.dailydivine::Home.partials.history-script')
@endsection
