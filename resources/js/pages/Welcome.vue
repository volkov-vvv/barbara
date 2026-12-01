<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Volume2 } from '@lucide/vue';
import { computed, onUnmounted, ref } from 'vue';
import { dashboard, login, register } from '@/routes';

type DemoCard = {
    word: string;
    transcription: string;
    example: string;
    translation: string;
};

const demoCards: DemoCard[] = [
    {
        word: 'friend',
        transcription: '/frend/',
        example: 'My friend plays football with me.',
        translation: 'друг',
    },
    {
        word: 'school',
        transcription: '/skuːl/',
        example: 'We go to school every morning.',
        translation: 'школа',
    },
    {
        word: 'happy',
        transcription: '/ˈhæpi/',
        example: 'I am happy when I learn new words.',
        translation: 'счастливый',
    },
];

const qualityEmojis: Record<number, string> = {
    0: '😭',
    1: '😢',
    2: '😕',
    3: '🙂',
    4: '😊',
    5: '🤩',
};

const qualityLabels: Record<number, string> = {
    0: 'Забыто',
    1: 'Не помню',
    2: 'Сложно',
    3: 'Норм',
    4: 'Легко',
    5: 'Я гений',
};

const qualityHints: Record<number, string> = {
    0: 'через 1 мин',
    1: 'через 1 мин',
    2: 'через 1 мин',
    3: 'через 1 день',
    4: 'через 4 дня',
    5: 'через 6 дней',
};

const qualityOptions = ([0, 1, 2, 3, 4, 5] as const).map((value) => ({
    value,
    emoji: qualityEmojis[value],
    label: qualityLabels[value],
    hint: qualityHints[value],
}));

const cardIndex = ref(0);
const isFlipped = ref(false);
const lastRating = ref<number | null>(null);
const dailyProgress = ref(15);

let resetTimer: ReturnType<typeof setTimeout> | null = null;

const currentCard = computed(() => demoCards[cardIndex.value] ?? demoCards[0]);

function flipCard(): void {
    if (lastRating.value !== null) {
        return;
    }

    isFlipped.value = !isFlipped.value;
}

function speakWord(): void {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) {
        return;
    }

    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(currentCard.value.word);
    utterance.lang = 'en-US';
    utterance.rate = 0.92;
    window.speechSynthesis.speak(utterance);
}

function rateCard(quality: number): void {
    lastRating.value = quality;
    dailyProgress.value = Math.min(100, dailyProgress.value + 28);

    if (resetTimer) {
        clearTimeout(resetTimer);
    }

    resetTimer = setTimeout(() => {
        lastRating.value = null;
        isFlipped.value = false;
        cardIndex.value = (cardIndex.value + 1) % demoCards.length;
    }, 1200);
}

onUnmounted(() => {
    if (resetTimer) {
        clearTimeout(resetTimer);
    }

    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.cancel();
    }
});
</script>

<template>
    <Head title="Учи английские слова вместе с Sally" />

    <div class="w-full bg-paper font-landing text-ink">
        <header class="absolute inset-x-0 top-0 z-20 px-4 pt-4 sm:px-6 sm:pt-5 lg:px-10">
            <div
                class="mx-auto flex max-w-360 items-center justify-between gap-4 rounded-3xl border border-white/80 bg-white/20 px-5 py-5 shadow-lg backdrop-blur-xl backdrop-saturate-150 sm:px-7 sm:py-6 lg:px-8 lg:py-7"
            >
                <Link
                    href="/"
                    class="font-display text-xl font-semibold tracking-tight text-ink transition-colors hover:text-ink/80 sm:text-2xl lg:text-3xl"
                >
                    Barbara&amp;Valery
                </Link>
                <div class="flex items-center gap-3 sm:gap-5">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="text-base font-semibold text-ink/70 transition-colors hover:text-ink sm:text-lg"
                    >
                        Кабинет
                    </Link>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="text-base font-semibold text-ink/70 transition-colors hover:text-ink sm:text-lg"
                        >
                            Войти
                        </Link>
                        <Link
                            :href="register()"
                            class="hidden rounded-xl bg-leaf px-4 py-2.5 text-base font-semibold text-white transition-colors hover:bg-leaf-hover sm:inline-flex"
                        >
                            Регистрация
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- 1. Hero -->
        <section
            class="relative flex min-h-svh flex-col justify-center overflow-hidden bg-linear-to-br from-sky/55 via-sky-soft to-paper pt-32 pb-10 sm:pt-36 sm:pb-12 lg:pt-40"
        >
            <div
                class="pointer-events-none absolute -top-16 right-[-10%] size-72 rounded-full bg-white/30 blur-3xl sm:size-112"
                aria-hidden="true"
            />

            <div
                class="relative mx-auto grid w-full max-w-360 flex-1 items-center gap-8 px-5 sm:px-8 lg:grid-cols-12 lg:gap-12 lg:px-12"
            >
                <div class="lg:col-span-6">
                    <p
                        class="text-sm font-semibold tracking-wide text-leaf uppercase"
                    >
                        Для школьников
                    </p>
                    <h1
                        class="mt-5 max-w-xl font-display text-3xl leading-tight font-semibold tracking-tight sm:text-4xl lg:text-5xl"
                    >
                        Учи английские слова и запоминай их навсегда — всего 5
                        минут в день.
                    </h1>
                    <p
                        class="mt-5 max-w-lg text-base leading-relaxed text-ink/60 sm:text-lg"
                    >
                        Sally подскажет, когда повторить слово, чтобы ты его не
                        забыл.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <Link
                            :href="register()"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-leaf px-6 py-3.5 text-base font-semibold text-white transition-colors hover:bg-leaf-hover"
                        >
                            Начать учить
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div
                        class="mx-auto flex w-full max-w-2xl flex-col items-center gap-4"
                    >
                        <div
                            class="flex w-full flex-col items-center gap-4 sm:flex-row sm:items-end sm:justify-center sm:gap-2 lg:gap-4"
                        >
                            <img
                                src="/images/sally.png"
                                alt="Sally машет рукой — персонаж Barbara&Valery"
                                class="h-48 w-auto shrink-0 object-contain object-bottom starting:translate-y-3 starting:opacity-0 translate-y-0 opacity-100 transition-all duration-700 sm:h-64 lg:h-80 xl:h-96"
                                width="720"
                                height="1152"
                                loading="eager"
                                decoding="async"
                            />

                            <div class="w-full max-w-md shrink-0">
                                <div
                                    class="mb-3 flex items-center justify-between gap-3"
                                >
                                    <p class="text-sm font-semibold text-ink/55">
                                        Sally: попробуй прямо сейчас
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="text-xs font-medium text-ink/45"
                                        >
                                            День
                                        </span>
                                        <div
                                            class="h-2 w-28 overflow-hidden rounded-full bg-ink/10"
                                        >
                                            <div
                                                class="h-full rounded-full bg-leaf transition-all duration-500"
                                                :style="{
                                                    width: `${dailyProgress}%`,
                                                }"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div class="overflow-hidden [perspective:1200px]">
                                    <div
                                        class="relative w-full transition-transform duration-500 [transform-style:preserve-3d]"
                                        :class="
                                            isFlipped
                                                ? '[transform:rotateY(180deg)]'
                                                : ''
                                        "
                                    >
                                        <!-- Front -->
                                        <div
                                            class="flex min-h-72 cursor-pointer flex-col rounded-2xl border border-ink/10 bg-white p-5 shadow-xs [backface-visibility:hidden] sm:min-h-80 sm:p-6"
                                            role="button"
                                            tabindex="0"
                                            @click="flipCard"
                                            @keydown.enter.prevent="flipCard"
                                            @keydown.space.prevent="flipCard"
                                        >
                                            <p
                                                class="text-xs font-semibold tracking-[0.14em] text-ink/40 uppercase"
                                            >
                                                Карточка
                                            </p>
                                            <p
                                                class="mt-4 font-display text-3xl font-semibold tracking-tight sm:text-4xl"
                                            >
                                                {{ currentCard.word }}
                                            </p>
                                            <p class="mt-1 text-sm text-ink/50">
                                                {{ currentCard.transcription }}
                                            </p>
                                            <button
                                                type="button"
                                                class="mt-4 inline-flex w-fit items-center gap-2 rounded-lg border border-ink/10 bg-paper/80 px-3 py-2 text-sm font-semibold text-ink transition-colors hover:bg-mist"
                                                @click.stop="speakWord"
                                            >
                                                <Volume2 class="size-4" />
                                                Озвучить
                                            </button>
                                            <p
                                                class="mt-4 text-sm leading-relaxed text-ink/55"
                                            >
                                                {{ currentCard.example }}
                                            </p>
                                            <p
                                                class="mt-auto pt-4 text-sm text-ink/40"
                                            >
                                                Нажми, чтобы перевернуть
                                            </p>
                                        </div>

                                        <!-- Back -->
                                        <div
                                            class="absolute inset-0 flex cursor-pointer flex-col items-center justify-center rounded-2xl border border-ink/10 bg-white p-5 text-center shadow-xs [backface-visibility:hidden] [transform:rotateY(180deg)] sm:p-6"
                                            role="button"
                                            tabindex="0"
                                            @click="flipCard"
                                            @keydown.enter.prevent="flipCard"
                                            @keydown.space.prevent="flipCard"
                                        >
                                            <p
                                                class="text-xs font-semibold tracking-[0.14em] text-ink/40 uppercase"
                                            >
                                                Перевод
                                            </p>
                                            <p
                                                class="mt-4 font-display text-3xl leading-tight font-semibold tracking-tight sm:text-4xl"
                                            >
                                                {{ currentCard.translation }}
                                            </p>
                                            <p class="mt-2 text-sm text-ink/50">
                                                {{ currentCard.word }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="isFlipped"
                            class="relative z-10 w-full max-w-xl starting:translate-y-2 starting:opacity-0 translate-y-0 opacity-100 transition-all duration-300"
                        >
                            <div
                                v-if="lastRating !== null"
                                class="rounded-xl bg-leaf/10 px-4 py-3 text-center text-sm font-semibold text-leaf"
                            >
                                {{ qualityEmojis[lastRating] }}
                                Покажем снова
                                {{ qualityHints[lastRating] }}.
                            </div>
                            <div v-else class="space-y-2">
                                <p class="text-center text-sm text-ink/45">
                                    Как хорошо вспомнил?
                                </p>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <button
                                        v-for="option in qualityOptions"
                                        :key="option.value"
                                        type="button"
                                        class="flex h-12 items-center gap-3 overflow-hidden rounded-xl border border-ink/10 bg-white px-3 shadow-xs transition-colors hover:bg-mist"
                                        @click="rateCard(option.value)"
                                    >
                                        <span
                                            class="flex size-8 shrink-0 items-center justify-center text-xl leading-none"
                                            aria-hidden="true"
                                            >{{ option.emoji }}</span
                                        >
                                        <span
                                            class="truncate text-sm font-medium text-ink"
                                            >{{ option.label }}</span
                                        >
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
