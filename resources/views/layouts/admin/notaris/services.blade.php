@extends('layouts.admin')

@section('title', 'Tarif Layanan Legalitas - Finance Panel')

@section('content')
<div class="space-y-5 pb-12">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-sm">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-800 font-bold px-1 text-base leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div x-data="{ show: true }" x-show="show" class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between text-xs font-medium shadow-sm">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            <button type="button" @click="show = false" class="text-rose-600 hover:text-rose-800 font-bold px-1 text-base leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Shared Header & Route Subnav --}}
    @include('layouts.admin.notaris.header')

    {{-- Shared Katalog Layanan Legalitas CRUD --}}
    @include('layouts.partials.notaris-services-crud', ['serviceRoutePrefix' => 'admin.notaris.services'])

</div>
@endsection
