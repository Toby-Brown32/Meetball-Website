@extends('layout')

@section('title', 'Privacy Policy')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6">
    <x-page-heading title="Privacy Policy" />

    <div class="max-w-[65ch] space-y-10 text-lg leading-relaxed text-white/80">
        <p class="text-white">Last updated 28 November 2026.</p>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Who we are</h2>
            <p>Meetball is a friendly football community for people working in and around the creative agency world across Bournemouth, Christchurch and Poole. This website keeps the score for our Thursday games. It is run by volunteers, and for data protection purposes we are the people responsible for it.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">What we keep</h2>
            <ul class="list-disc space-y-2 pl-6">
                <li><span class="font-semibold text-white">Players:</span> your name, and a nickname if you have one, plus your match records: which games you played, your team, goals, assists, Player of the Match, and the games you missed.</li>
                <li><span class="font-semibold text-white">Organisers:</span> the email address and an encrypted password of the few people who run the site and log in to it.</li>
                <li><span class="font-semibold text-white">Visitors:</span> nothing that identifies you. Our hosting provider records ordinary technical details such as your IP address and browser in its server logs, as every website host does.</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">What is public</h2>
            <p>Player names and match statistics are shown on this site to anyone, including the leaderboards, league tables, match pages and player pages. We do not publish email addresses, phone numbers or anything else about players. The contact details on the home page are those of the organiser, shown so newcomers can get in touch.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Why we keep it</h2>
            <p>To run the group and keep the scores and stats we all enjoy looking at. Our legitimate interest in doing that is the basis we rely on. We do not sell your information, use it for advertising, or make decisions about you with it.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Cookies and other services</h2>
            <p>We only use the cookies the site needs to work and stay secure, such as a session cookie. We do not use analytics or advertising cookies. The site loads one script, which makes the menus and filters work, from a public content delivery network (unpkg.com), so that service can see your IP address when a page loads. The website is hosted with DigitalOcean.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">How long we keep it</h2>
            <p>Match records are the history of the group, so we keep them while the site runs. If you stop playing and would like your name taken off, just ask and we will remove or anonymise it.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Your rights</h2>
            <p>You can ask us to show you what we hold about you, correct it, delete it, or stop using it. We will reply within a month. If you are unhappy with how we have handled your information, you can complain to the Information Commissioner's Office at ico.org.uk.</p>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Contact</h2>
            <p>For any of the above, email Andy Brown:</p>
            <a
                href="#"
                x-data="{
                    rev: 'moc.dfd3@ydna',
                    get email() { return this.rev.split('').reverse().join(''); },
                    get href() { return 'mailto:' + this.email; },
                }"
                :href="href"
                :aria-label="'Email Andy Brown: ' + email"
                class="inline-block rounded-full bg-brand px-6 py-3 font-semibold text-[#50482D] transition hover:bg-[#50482D] hover:text-brand"
                x-text="email"
            ></a>
            <noscript>
                <p class="text-sm text-white/70">Enable JavaScript to view the email address.</p>
            </noscript>
        </section>

        <section class="space-y-3 pb-8">
            <h2 class="font-display text-xl font-bold tracking-tight text-white">Changes</h2>
            <p>If we change this policy we will update the date at the top of this page.</p>
        </section>
    </div>
</div>
@endsection
