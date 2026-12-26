<script setup lang="ts">
import { categoryIcon } from '@/lib/categoryIcons';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, Check, HandCoins, Handshake, MapPin, MessageSquareQuote, ShieldCheck, Star, UserRound } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    categories: { id: number; name: string; icon: string | null }[];
    stats: { professionals: number; verified: number };
}>();

// Paleta por categoría (rota en orden fijo para que cada tarjeta tenga su color).
const tones = [
    'from-amber-400 to-orange-500',
    'from-sky-400 to-blue-600',
    'from-emerald-400 to-teal-600',
    'from-fuchsia-500 to-purple-600',
    'from-rose-400 to-pink-600',
    'from-indigo-400 to-violet-600',
];

// Palabra que cambia en el titular.
const words = ['electricista', 'plomero', 'pintor', 'carpintero', 'técnico', 'cerrajero'];
const wordIndex = ref(0);
let timer: ReturnType<typeof setInterval> | undefined;
let observer: IntersectionObserver | undefined;

onMounted(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduced) timer = setInterval(() => (wordIndex.value = (wordIndex.value + 1) % words.length), 2200);

    // Aparición suave de las secciones al hacer scroll.
    observer = new IntersectionObserver(
        (entries) => entries.forEach((e) => e.isIntersecting && (e.target.classList.add('is-visible'), observer?.unobserve(e.target))),
        { threshold: 0.15 },
    );
    document.querySelectorAll('.reveal').forEach((el) => observer!.observe(el));
});
onBeforeUnmount(() => {
    clearInterval(timer);
    observer?.disconnect();
});

const steps = [
    { icon: MapPin, title: 'Publica lo que necesitas', text: 'Elige la categoría, tu ubicación y cuánto quieres pagar. Es gratis.', tone: 'from-sky-500 to-indigo-600' },
    { icon: MessageSquareQuote, title: 'Recibe ofertas', text: 'Profesionales cercanos aceptan tu precio o te proponen otro.', tone: 'from-fuchsia-500 to-purple-600' },
    { icon: Handshake, title: 'Elige y coordina', text: 'Compara perfiles y calificaciones. Pagas directo al profesional.', tone: 'from-amber-400 to-orange-500' },
];

const trust = [
    { icon: BadgeCheck, title: 'Perfiles verificados', text: 'La insignia se otorga solo después de revisar identidad y certificaciones.' },
    { icon: Star, title: 'Calificaciones reales', text: 'Solo quien contrató puede calificar, y las opiniones son públicas.' },
    { icon: ShieldCheck, title: 'Tus datos protegidos', text: 'Tu dirección exacta y tu teléfono se comparten solo con quien elegiste.' },
    { icon: HandCoins, title: 'Pago directo', text: 'Acuerdas el precio y pagas al profesional. Sin intermediarios en tu dinero.' },
];

const proBenefits = [
    'Registro y perfil profesional gratis',
    'Recibe solicitudes de clientes cercanos',
    'Ofertar no cuesta nada',
    'Solo pagas créditos cuando confirmas un trabajo',
];

const showcase = computed(() => props.categories.slice(0, 12));
</script>

<template>
    <Head title="Servicios cerca de ti" />
    <div class="min-h-screen overflow-x-hidden bg-white text-slate-900 antialiased">
        <!-- Navegación -->
        <header class="sticky top-0 z-30 border-b border-white/40 bg-white/70 backdrop-blur-lg">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-3">
                <Link :href="route('home')" class="flex items-center gap-2 font-semibold">
                    <span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-white shadow-md shadow-fuchsia-500/30">M</span>
                    Metaline <span class="text-indigo-600">Servicios</span>
                </Link>
                <nav class="flex items-center gap-2 text-sm">
                    <a href="#categorias" class="hidden rounded-lg px-3 py-2 text-slate-600 hover:text-slate-900 sm:block">Categorías</a>
                    <a href="#como-funciona" class="hidden rounded-lg px-3 py-2 text-slate-600 hover:text-slate-900 sm:block">Cómo funciona</a>
                    <a href="#profesionales" class="hidden rounded-lg px-3 py-2 text-slate-600 hover:text-slate-900 md:block">Para profesionales</a>
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn-primary">Ir a mi panel</Link>
                    <template v-else>
                        <Link :href="route('login')" class="rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Iniciar sesión</Link>
                        <Link :href="route('register')" class="btn-primary">Crear cuenta</Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <section class="relative isolate">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                <div class="blob left-[-10%] top-[-20%] h-[28rem] w-[28rem] bg-indigo-400/40"></div>
                <div class="blob blob-2 right-[-8%] top-[5%] h-[24rem] w-[24rem] bg-fuchsia-400/40"></div>
                <div class="blob blob-3 bottom-[-25%] left-[30%] h-[26rem] w-[26rem] bg-amber-300/40"></div>
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgb(15_23_42/0.06)_1px,transparent_0)] [background-size:24px_24px]"></div>
            </div>

            <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-20 pt-14 lg:grid-cols-2 lg:pt-24">
                <div class="fade-up">
                    <span class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-white/80 px-3 py-1 text-xs font-medium text-indigo-700 shadow-sm">
                        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span></span>
                        Profesionales disponibles en Bolivia
                    </span>
                    <h1 class="mt-5 text-4xl font-bold leading-[1.08] tracking-tight sm:text-6xl">
                        Encuentra tu
                        <span class="relative inline-block min-w-[6ch] align-bottom">
                            <Transition name="word" mode="out-in">
                                <span :key="wordIndex" class="inline-block bg-gradient-to-r from-indigo-600 via-fuchsia-600 to-orange-500 bg-clip-text text-transparent">{{ words[wordIndex] }}</span>
                            </Transition>
                        </span>
                        <br />al precio que propones.
                    </h1>
                    <p class="mt-5 max-w-xl text-lg text-slate-600">
                        Publica lo que necesitas, recibe ofertas de profesionales cercanos y elige al mejor. Sin comisiones para el cliente.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="route('register')" class="btn-primary btn-lg group">
                            Necesito un servicio <ArrowRight class="size-4 transition group-hover:translate-x-1" />
                        </Link>
                        <Link :href="route('register', { rol: 'profesional' })" class="btn-ghost btn-lg">Ofrezco servicios</Link>
                    </div>
                    <dl class="mt-10 flex flex-wrap gap-8 text-sm">
                        <div><dt class="text-slate-500">Categorías</dt><dd class="text-2xl font-bold text-slate-900">{{ categories.length }}</dd></div>
                        <div v-if="stats.professionals"><dt class="text-slate-500">Profesionales</dt><dd class="text-2xl font-bold text-slate-900">{{ stats.professionals }}</dd></div>
                        <div v-if="stats.verified"><dt class="text-slate-500">Verificados</dt><dd class="text-2xl font-bold text-slate-900">{{ stats.verified }}</dd></div>
                        <div><dt class="text-slate-500">Publicar</dt><dd class="text-2xl font-bold text-emerald-600">Gratis</dd></div>
                    </dl>
                </div>

                <!-- Ilustración: así se ven las ofertas -->
                <div class="relative mx-auto w-full max-w-md fade-up [animation-delay:150ms]" aria-hidden="true">
                    <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-gradient-to-br from-indigo-500 via-fuchsia-500 to-orange-400 opacity-20 blur-2xl"></div>
                    <div class="rounded-3xl border border-white/60 bg-white/90 p-5 shadow-2xl shadow-indigo-500/10 backdrop-blur">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Tu solicitud</p>
                                <p class="mt-1 font-semibold">Cambiar tres enchufes de la cocina</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Bs 80</span>
                        </div>
                        <p class="mt-1 flex items-center gap-1 text-xs text-slate-500"><MapPin class="size-3" /> Sopocachi, La Paz</p>
                        <div class="mt-5 space-y-3">
                            <div v-for="(o, i) in [
                                { n: 'Pedro P.', r: '4,9', p: 'Bs 80', note: 'Acepta tu precio', c: 'from-sky-400 to-indigo-500', v: true },
                                { n: 'Lucía Q.', r: '4,8', p: 'Bs 95', note: 'Incluye materiales', c: 'from-fuchsia-400 to-purple-500', v: false },
                                { n: 'Jorge M.', r: '4,7', p: 'Bs 85', note: 'Puedo ir hoy', c: 'from-amber-400 to-orange-500', v: false },
                            ]" :key="o.n" class="offer flex items-center gap-3 rounded-2xl border border-slate-100 bg-white p-3 shadow-sm" :style="{ animationDelay: `${400 + i * 350}ms` }">
                                <span :class="['grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br text-white', o.c]"><UserRound class="size-5" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1 text-sm font-semibold">{{ o.n }} <BadgeCheck v-if="o.v" class="size-4 text-sky-500" /></p>
                                    <p class="flex items-center gap-1 text-xs text-slate-500"><Star class="size-3 fill-amber-400 text-amber-400" /> {{ o.r }} · {{ o.note }}</p>
                                </div>
                                <span class="text-sm font-bold">{{ o.p }}</span>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-gradient-to-r from-indigo-600 to-fuchsia-600 py-2.5 text-center text-sm font-semibold text-white">Elegir oferta</div>
                    </div>
                    <div class="float absolute -left-6 -top-5 rounded-2xl bg-white px-3 py-2 text-xs font-semibold shadow-lg"><span class="text-emerald-600">●</span> 3 ofertas nuevas</div>
                    <div class="float float-2 absolute -bottom-5 -right-4 flex items-center gap-1 rounded-2xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white shadow-lg"><ShieldCheck class="size-4 text-emerald-400" /> Pago directo</div>
                </div>
            </div>
        </section>

        <!-- Categorías -->
        <section id="categorias" class="reveal scroll-mt-20 bg-slate-50 py-20">
            <div class="mx-auto max-w-6xl px-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Categorías</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">¿Qué necesitas hoy?</h2>
                    </div>
                    <Link :href="route('register')" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Ver todas al registrarte →</Link>
                </div>
                <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <Link
                        v-for="(c, i) in showcase"
                        :key="c.id"
                        :href="route('register')"
                        class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 transition duration-300 hover:-translate-y-1 hover:border-transparent hover:shadow-xl hover:shadow-indigo-500/10"
                    >
                        <span :class="['grid size-12 place-items-center rounded-xl bg-gradient-to-br text-white shadow-md transition duration-300 group-hover:scale-110 group-hover:rotate-3', tones[i % tones.length]]">
                            <component :is="categoryIcon(c.icon)" class="size-6" />
                        </span>
                        <p class="mt-4 font-semibold">{{ c.name }}</p>
                        <ArrowRight class="absolute right-4 top-5 size-4 -translate-x-2 text-slate-300 opacity-0 transition group-hover:translate-x-0 group-hover:opacity-100" />
                    </Link>
                </div>
            </div>
        </section>

        <!-- Cómo funciona -->
        <section id="como-funciona" class="reveal scroll-mt-20 py-20">
            <div class="mx-auto max-w-6xl px-5">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold uppercase tracking-wider text-fuchsia-600">Cómo funciona</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Tres pasos y listo</h2>
                </div>
                <div class="relative mt-14 grid gap-8 md:grid-cols-3">
                    <div aria-hidden="true" class="absolute left-[16%] right-[16%] top-8 hidden h-0.5 bg-gradient-to-r from-sky-300 via-fuchsia-300 to-amber-300 md:block"></div>
                    <div v-for="(s, i) in steps" :key="s.title" class="relative text-center">
                        <span :class="['relative mx-auto grid size-16 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg', s.tone]">
                            <component :is="s.icon" class="size-7" />
                            <span class="absolute -right-2 -top-2 grid size-6 place-items-center rounded-full bg-white text-xs font-bold text-slate-900 shadow">{{ i + 1 }}</span>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold">{{ s.title }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-slate-600">{{ s.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Confianza -->
        <section class="reveal bg-slate-50 py-20">
            <div class="mx-auto grid max-w-6xl gap-5 px-5 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="t in trust" :key="t.title" class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:shadow-lg">
                    <component :is="t.icon" class="size-7 text-indigo-600" />
                    <h3 class="mt-4 font-semibold">{{ t.title }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ t.text }}</p>
                </div>
            </div>
        </section>

        <!-- Para profesionales -->
        <section id="profesionales" class="reveal scroll-mt-20 px-5 py-20">
            <div class="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-gradient-to-br from-indigo-700 via-violet-700 to-fuchsia-700 px-6 py-14 text-white sm:px-12">
                <div aria-hidden="true" class="blob blob-2 -right-20 -top-20 h-72 w-72 bg-orange-400/40"></div>
                <div aria-hidden="true" class="blob -bottom-24 left-1/3 h-72 w-72 bg-sky-400/30"></div>
                <div class="relative grid items-center gap-10 lg:grid-cols-2">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-fuchsia-200">Para profesionales</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Más clientes, sin mensualidades obligatorias</h2>
                        <p class="mt-4 max-w-lg text-indigo-100">Crea tu perfil, muestra tus trabajos y recibe solicitudes de personas cerca de ti.</p>
                        <Link :href="route('register', { rol: 'profesional' })" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 font-semibold text-indigo-700 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">
                            Quiero ofrecer mis servicios <ArrowRight class="size-4" />
                        </Link>
                    </div>
                    <ul class="space-y-3">
                        <li v-for="b in proBenefits" :key="b" class="flex items-center gap-3 rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-emerald-400 text-emerald-950"><Check class="size-4" /></span>
                            {{ b }}
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Llamado final -->
        <section class="reveal pb-20 text-center">
            <div class="mx-auto max-w-2xl px-5">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">¿Listo para empezar?</h2>
                <p class="mt-3 text-slate-600">Crear tu cuenta toma menos de un minuto.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <Link :href="route('register')" class="btn-primary btn-lg">Crear cuenta gratis</Link>
                    <Link :href="route('login')" class="btn-ghost btn-lg">Ya tengo cuenta</Link>
                </div>
            </div>
        </section>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                <p><span class="font-semibold text-slate-700">Metaline.dev</span> conecta clientes y profesionales.</p>
                <p>El servicio y su pago se acuerdan directamente entre las partes.</p>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.btn-primary {
    @apply inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-fuchsia-600 px-4 py-2 font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-fuchsia-500/30;
}
.btn-ghost {
    @apply inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white/80 px-4 py-2 font-semibold text-slate-800 transition hover:-translate-y-0.5 hover:border-indigo-300 hover:text-indigo-700;
}
.btn-lg {
    @apply px-6 py-3 text-base;
}

.blob {
    position: absolute;
    border-radius: 9999px;
    filter: blur(64px);
    animation: drift 14s ease-in-out infinite alternate;
}
.blob-2 { animation-duration: 18s; animation-delay: -4s; }
.blob-3 { animation-duration: 22s; animation-delay: -8s; }
@keyframes drift {
    0% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(40px, -30px) scale(1.1); }
    100% { transform: translate(-30px, 20px) scale(0.95); }
}

.float { animation: bob 5s ease-in-out infinite; }
.float-2 { animation-delay: -2.5s; }
@keyframes bob {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-8px); }
}

.fade-up { animation: fade-up 0.8s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
.offer { animation: fade-up 0.6s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
@keyframes fade-up {
    from { opacity: 0; transform: translateY(16px); }
    to { opacity: 1; transform: none; }
}

.reveal { opacity: 0; transform: translateY(24px); transition: opacity 0.7s ease, transform 0.7s ease; }
.reveal.is-visible { opacity: 1; transform: none; }

.word-enter-active, .word-leave-active { transition: opacity 0.3s ease, transform 0.3s ease; }
.word-enter-from { opacity: 0; transform: translateY(0.4em); }
.word-leave-to { opacity: 0; transform: translateY(-0.4em); }

@media (prefers-reduced-motion: reduce) {
    .blob, .float, .fade-up, .offer { animation: none; }
    .reveal { opacity: 1; transform: none; transition: none; }
}
</style>
