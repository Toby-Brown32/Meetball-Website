@if($success)
    <div class="mb-6 rounded-2xl bg-team-greens/15 px-5 py-3 text-white ring-1 ring-team-greens/50" role="status">{{ $success }}</div>
@endif

@if($error)
    <div class="mb-6 rounded-2xl bg-team-salmons/15 px-5 py-3 text-white ring-1 ring-team-salmons/50" role="alert">{{ $error }}</div>
@endif
