import Sortable from 'sortablejs';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('draftBoard', (config) => ({
        output: config.output,
        status: 'Saved',
        copied: false,
        totals: { salmons: [0, 0], lemons: [0, 0], reserves: [0, 0], out: [0, 0] },

        init() {
            this.$root.querySelectorAll('[data-zone]').forEach((list) => {
                Sortable.create(list, {
                    group: 'draft',
                    animation: 150,
                    delay: 150,
                    delayOnTouchOnly: true,
                    ghostClass: 'opacity-40',
                    onEnd: () => this.changed(),
                });
            });
            this.recount();
        },

        zoneIds(zone) {
            return [...this.$root.querySelectorAll(`[data-zone="${zone}"] > li`)].map((item) => Number(item.dataset.playerId));
        },

        recount() {
            for (const zone of Object.keys(this.totals)) {
                const items = [...this.$root.querySelectorAll(`[data-zone="${zone}"] > li`)];
                this.totals[zone] = [items.length, items.reduce((sum, item) => sum + Number(item.dataset.level || 0), 0)];
            }
        },

        summary(zone) {
            const [count, level] = this.totals[zone];
            const players = `${count} ${count === 1 ? 'player' : 'players'}`;

            return zone === 'salmons' || zone === 'lemons' ? `${players} · level ${level}` : players;
        },

        filterOut(query) {
            const needle = query.trim().toLowerCase();
            this.$root.querySelectorAll('[data-zone="out"] > li').forEach((item) => {
                item.classList.toggle('hidden', needle !== '' && !item.dataset.search.includes(needle));
            });
        },

        async changed() {
            this.recount();
            this.status = 'Saving…';

            try {
                const response = await fetch(config.url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? config.csrf,
                    },
                    body: JSON.stringify({
                        salmons: this.zoneIds('salmons'),
                        lemons: this.zoneIds('lemons'),
                        reserves: this.zoneIds('reserves'),
                    }),
                });

                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                this.output = (await response.json()).output;
                this.status = 'Saved';
            } catch (error) {
                this.status = 'Not saved — reload the page and try again';
            }
        },

        async copy() {
            await navigator.clipboard.writeText(this.output);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
    }));
});
