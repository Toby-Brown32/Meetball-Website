const TEAM_STYLES = {
    Salmons: { dot: 'bg-rose-400', text: 'text-rose-300', chip: 'bg-rose-400 text-rose-950' },
    Lemons: { dot: 'bg-yellow-300', text: 'text-yellow-200', chip: 'bg-yellow-300 text-yellow-950' },
    'Les Bleus': { dot: 'bg-sky-400', text: 'text-sky-300', chip: 'bg-sky-400 text-sky-950' },
    Greens: { dot: 'bg-green-400', text: 'text-green-300', chip: 'bg-green-400 text-green-950' },
};

const FALLBACK_STYLE = { dot: 'bg-gray-400', text: 'text-gray-300', chip: 'bg-gray-300 text-gray-900' };

const SIDE_KEYS = { home: 'homeTeam', away: 'awayTeam' };

const sum = (players, key) => players.reduce((total, player) => total + (Number(player[key]) || 0), 0);

document.addEventListener('alpine:init', () => {
    window.Alpine.data('matchSheet', (config) => ({
        players: config.players,
        score: config.score,
        potmId: config.potmId,
        teams: config.teams,
        search: '',
        dirty: false,
        submitting: false,

        init() {
            this.players.forEach((player) => (player.wasReserve = player.status === 'reserve'));

            this.$watch('players', () => (this.dirty = true), { deep: true });
            this.$watch('score', () => (this.dirty = true), { deep: true });
            this.$watch('potmId', () => (this.dirty = true));

            window.addEventListener('beforeunload', (event) => {
                if (this.dirty && !this.submitting) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
        },

        get home() {
            return this.players.filter((p) => p.status === 'played' && p.team === this.score.homeTeam);
        },

        get away() {
            return this.players.filter((p) => p.status === 'played' && p.team === this.score.awayTeam);
        },

        get otherTeams() {
            return this.players.filter((p) => p.status === 'played' && p.team !== this.score.homeTeam && p.team !== this.score.awayTeam);
        },

        get reserves() {
            return this.players.filter((p) => p.status === 'reserve');
        },

        get bench() {
            const needle = this.search.trim().toLowerCase();

            return this.players.filter((p) => p.status === 'out' && (needle === '' || `${p.name} ${p.nickname ?? ''}`.toLowerCase().includes(needle)));
        },

        get benchCount() {
            return this.players.filter((p) => p.status === 'out').length;
        },

        get playing() {
            return this.players.filter((p) => p.status === 'played');
        },

        get homeGoalsLogged() {
            return sum(this.home, 'goals');
        },

        get awayGoalsLogged() {
            return sum(this.away, 'goals');
        },

        get assistsLogged() {
            return sum(this.playing, 'assists');
        },

        get scoreMatchesPlayers() {
            return this.homeGoalsLogged === this.score.homeGoals && this.awayGoalsLogged === this.score.awayGoals;
        },

        get potmName() {
            return this.players.find((p) => p.id === this.potmId && p.status === 'played')?.name ?? null;
        },

        get potmValue() {
            return this.potmName === null ? '' : this.potmId;
        },

        playerNumber(value) {
            return Math.max(0, Math.floor(Number(value)) || 0);
        },

        style(team) {
            return TEAM_STYLES[team] ?? FALLBACK_STYLE;
        },

        slotOf(player) {
            if (player.status === 'reserve') return 'reserve';
            if (player.status === 'out') return 'out';
            if (player.team === this.score.homeTeam) return 'home';
            if (player.team === this.score.awayTeam) return 'away';

            return 'other';
        },

        moveOptions(player) {
            const current = this.slotOf(player);

            return [
                { slot: 'home', label: `Move to ${this.score.homeTeam}` },
                { slot: 'away', label: `Move to ${this.score.awayTeam}` },
                { slot: 'reserve', label: 'Make a reserve' },
                { slot: 'out', label: 'Not playing' },
            ].filter((option) => option.slot !== current);
        },

        place(player, slot) {
            if (slot === 'home' || slot === 'away') {
                player.status = 'played';
                player.team = this.score[SIDE_KEYS[slot]];

                return;
            }

            player.status = slot === 'reserve' ? 'reserve' : 'out';
            player.team = null;
            player.goals = 0;
            player.assists = 0;

            if (this.potmId === player.id) this.potmId = null;
        },

        step(player, key, amount) {
            player[key] = Math.max(0, this.playerNumber(player[key]) + amount);
        },

        stepScore(key, amount) {
            this.score[key] = Math.max(0, this.playerNumber(this.score[key]) + amount);
        },

        togglePotm(player) {
            if (player.status !== 'played') return;

            this.potmId = this.potmId === player.id ? null : player.id;
        },

        setTeam(side, name) {
            const key = SIDE_KEYS[side];
            const otherKey = side === 'home' ? SIDE_KEYS.away : SIDE_KEYS.home;
            const previous = this.score[key];

            if (name === previous) return;

            if (name === this.score[otherKey]) {
                this.score[otherKey] = previous;
                [this.score.homeGoals, this.score.awayGoals] = [this.score.awayGoals, this.score.homeGoals];
            } else {
                this.players.forEach((player) => {
                    if (player.status === 'played' && player.team === previous) player.team = name;
                });
            }

            this.score[key] = name;
        },

        useLoggedGoals() {
            this.score.homeGoals = this.homeGoalsLogged;
            this.score.awayGoals = this.awayGoalsLogged;
        },

        onSubmit() {
            this.submitting = true;
        },
    }));
});
