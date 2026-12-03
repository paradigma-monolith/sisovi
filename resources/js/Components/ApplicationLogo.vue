<template>
    <div :class="['inline-flex items-center justify-center shrink-0 select-none', $attrs.class || 'h-10 w-10']">
        <svg
            viewBox="0 0 48 48"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            class="w-full h-full"
        >
            <defs>
                <!-- Gradien Warna Utama SISOVI Teal -->
                <linearGradient id="sisoviGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#00D2C4" />
                    <stop offset="50%" stop-color="#00B9AD" />
                    <stop offset="100%" stop-color="#008A82" />
                </linearGradient>

                <!-- Gradien Accent Lime Kemenkes -->
                <linearGradient id="limeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#E4F042" />
                    <stop offset="100%" stop-color="#CDDC29" />
                </linearGradient>

                <!-- Soft Drop Shadow -->
                <filter id="sisoviShadow" x="-10%" y="-10%" width="120%" height="120%">
                    <feDropShadow dx="0" dy="2" stdDeviation="2.5" flood-color="#008A82" flood-opacity="0.25" />
                </filter>
            </defs>

            <!-- Background Squircle Modern Container -->
            <rect
                x="3"
                y="3"
                width="42"
                height="42"
                rx="12"
                fill="url(#sisoviGrad)"
                filter="url(#sisoviShadow)"
            />

            <!-- Shield Siluet Transparan -->
            <path
                d="M24 9L13 13.5V21.5C13 29.5 17.8 35.8 24 37.8C30.2 35.8 35 29.5 35 21.5V13.5L24 9Z"
                fill="white"
                fill-opacity="0.12"
            />

            <!-- Simbol Vaksinasi Internasional & Imunisasi -->
            <!-- Tabung Syringe / Jarum Suntik 45 Derajat -->
            <path
                d="M31 13L35 17M28 16L32 20M19 25L23 29M18 26L14 30M13 31L10 34M16 28L18 30M20.5 17.5L30.5 27.5L27.5 30.5L17.5 20.5L20.5 17.5Z"
                stroke="white"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
            />

            <!-- Tetesan Vaksin Lime Kemenkes (Proteksi & Imunitas) -->
            <circle cx="24" cy="20" r="2.2" fill="url(#limeGrad)" />
            <path
                d="M10 34L8 36"
                stroke="url(#limeGrad)"
                stroke-width="2.2"
                stroke-linecap="round"
            />

            <!-- Plus Medis / Health Cross di Sudut Kanan Atas -->
            <path
                d="M34 10H38M36 8V12"
                stroke="#CDDC29"
                stroke-width="2"
                stroke-linecap="round"
            />
        </svg>
    </div>
</template>

