@extends('admin_layout')

@section('title', 'Admin New Season')

@section('content')
    <x-flash />

    <x-page-heading title="Create New Season" />

    <form method="POST" action="{{ route('admin.new_season.create') }}" class="max-w-xl space-y-5">
        @csrf

        <x-form-field name="name" label="Season Name" required />

        <div class="grid grid-cols-2 gap-5">
            <x-form-field name="start_date" label="Start Date" type="date" required />
            <x-form-field name="end_date" label="End Date" type="date" required />
        </div>

        <x-button>Create Season</x-button>
    </form>
@endsection

@section('footer')
@endsection
