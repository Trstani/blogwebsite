{{-- Banner subscribe weekly digest. Form inline terbuka lewat tombol "Learn more". --}}
<div class="mx-auto max-w-7xl px-6" id="subscribeBanner">
    <div class="rounded-xl border border-cyan-100 bg-cyan-50/60 px-4 py-3">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-zinc-600">
                <span class="font-semibold text-zinc-900">New:</span>
                Subscribe to our weekly digest and never miss a story.
            </p>
            <button type="button" id="subscribeToggle" aria-expanded="false" aria-controls="subscribeForm"
                    class="inline-flex items-center gap-2 text-sm font-medium text-cyan-700 hover:text-cyan-900">
                Learn more <span>→</span>
            </button>
        </div>

        <form id="subscribeForm" class="mt-3 hidden flex-col gap-2 sm:flex-row" novalidate>
            @csrf
            <input type="email" name="email" required placeholder="you@example.com" aria-label="Email address"
                   class="min-w-0 flex-1 rounded-full border border-cyan-200 bg-white px-4 py-2 text-sm outline-none focus:border-cyan-400">
            <button type="submit"
                    class="rounded-full bg-zinc-900 px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-cyan-400 hover:text-black disabled:opacity-60">
                Subscribe
            </button>
        </form>
        <p id="subscribeMsg" class="mt-2 hidden text-sm" role="status"></p>
    </div>
</div>

<script>
    (function () {
        const toggle = document.getElementById('subscribeToggle');
        const form = document.getElementById('subscribeForm');
        const msg = document.getElementById('subscribeMsg');

        toggle.addEventListener('click', () => {
            const open = form.classList.toggle('hidden') === false;
            form.classList.toggle('flex', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) form.email.focus();
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const show = (text, ok) => {
                msg.textContent = text;
                msg.className = 'mt-2 text-sm ' + (ok ? 'text-emerald-600' : 'text-red-600');
            };

            btn.disabled = true;
            try {
                const res = await fetch(@json(route('subscribe')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                    },
                    body: JSON.stringify({ email: form.email.value }),
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    show(data.message || 'Check your inbox to confirm your subscription.', true);
                    form.reset();
                } else if (res.status === 429) {
                    show('Too many attempts. Please try again in a minute.', false);
                } else {
                    show(data.errors?.email?.[0] || 'Something went wrong. Please try again.', false);
                }
            } catch (err) {
                show('Network error. Please try again.', false);
            } finally {
                btn.disabled = false;
            }
        });
    })();
</script>
