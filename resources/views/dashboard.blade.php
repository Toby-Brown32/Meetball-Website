@extends('layout')

@section('title', 'Dashboard')

@section('content')
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <section class="pb-10 pt-6 md:pb-14 md:pt-12" aria-labelledby="headline">
            <h1 id="headline" class="animate-rise font-display text-[clamp(2.75rem,8vw,5rem)] font-extrabold leading-none tracking-[-0.04em]">Meetball</h1>

            <x-team-bar class="mt-6 w-72" />

            <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4">
                <a href="{{ route('leaderboard.index') }}" class="rounded-full bg-brand px-6 py-3 font-bold text-[#50482D] transition hover:bg-[#50482D] hover:text-brand">View Leaderboards</a>
                <a href="{{ route('matches.index') }}" class="font-semibold text-white/90 underline decoration-white/30 underline-offset-8 hover:decoration-white">Every match so far</a>
            </div>
        </section>

        <section class="flex flex-col gap-2 border-y border-white/10 py-5 text-lg text-white/80 sm:flex-row sm:flex-wrap sm:items-baseline sm:justify-between sm:gap-x-10" aria-label="Season so far">
            <p>
                <span class="font-display font-semibold text-white">{{ $currentSeason }}</span>:
                <span class="font-display font-semibold tabular-nums text-brand">{{ $matchesPlayed }}</span> {{ Str::plural('match', $matchesPlayed) }} played,
                <span class="font-display font-semibold tabular-nums text-brand">{{ $goalsScored }}</span> {{ Str::plural('goal', $goalsScored) }} scored.
            </p>

            @if($lastResult)
                <p>
                    Last result:
                    <a href="{{ route('matches.show', $lastResult['match']) }}" class="font-display font-semibold hover:underline hover:underline-offset-4">
                        <span class="{{ $lastResult['sides'][0]['team']->textClasses() }}">{{ $lastResult['sides'][0]['team']->value }}</span>
                        <span class="tabular-nums text-white">{{ $lastResult['sides'][0]['goals'] }} &ndash; {{ $lastResult['sides'][1]['goals'] }}</span>
                        <span class="{{ $lastResult['sides'][1]['team']->textClasses() }}">{{ $lastResult['sides'][1]['team']->value }}</span>
                    </a>
                </p>
            @endif
        </section>

        <section class="grid grid-cols-1 gap-x-16 gap-y-10 py-12 md:grid-cols-12 md:py-16" aria-label="About Meetball">
            <div class="max-w-[60ch] space-y-5 text-lg leading-relaxed text-white/80 md:col-span-7">
                <p class="text-balance text-2xl font-bold leading-snug text-white">Meetball is a community for people working in and around the creative agency world across BCP (Bournemouth, Christchurch and Poole).</p>
                <p>Founded in October 2013, it’s a place for digital animals to switch off, meet like-minded people, and play football.</p>
                <p>Every Thursday evening, all year round, we meet at Littledown astroturf for a friendly one-hour, 8-a-side game. Designers, copywriters, strategists, account teams, client-side marketers, software engineers and plenty more are welcome.</p>
                <p>We play for enjoyment, not results (but we do track some stats for fun). There are no referees, teams are randomly drawn each week, and games are built on trust, respect and kindness. The result is football that’s social, inclusive, and genuinely good fun.</p>
                <p class="font-semibold text-white">If that sounds like your kind of football, and your kind of people, you’ll fit right in.</p>
            </div>

            <div class="flex flex-col justify-start gap-3 md:col-span-5 md:pt-2">
                <a
                    href="#"
                    x-data="{
                        rev: '70244766870',
                        get raw() { return this.rev.split('').reverse().join(''); },
                        get pretty() {
                            const n = this.raw;
                            return n.length === 11 ? (n.slice(0, 5) + ' ' + n.slice(5)) : n;
                        },
                        get href() { return 'tel:' + this.raw; },
                    }"
                    :href="href"
                    :aria-label="'Call Andy Brown: ' + pretty"
                    class="rounded-full bg-brand px-5 py-3.5 text-center font-semibold text-[#50482D] transition hover:bg-[#50482D] hover:text-brand"
                    x-text="'Contact Andy Brown: ' + pretty"
                ></a>

                <a
                    href="#"
                    x-data="{
                        rev: 'moc.dfd3@ydna',
                        get email() { return this.rev.split('').reverse().join(''); },
                        get href() { return 'mailto:' + this.email; },
                    }"
                    :href="href"
                    :aria-label="'Email Andy Brown: ' + email"
                    class="rounded-full bg-brand px-5 py-3.5 text-center font-semibold text-[#50482D] transition hover:bg-[#50482D] hover:text-brand"
                    x-text="'Email: ' + email"
                ></a>

                <noscript>
                    <div class="text-sm text-white/70">
                        Enable JavaScript to view contact details.
                    </div>
                </noscript>
            </div>
        </section>
    </div>
@endsection

@section('footer')
@endsection
