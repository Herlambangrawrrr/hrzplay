<svg class="art" viewBox="-230 0 820 146" preserveAspectRatio="xMidYMid slice" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <pattern id="mesh" patternUnits="userSpaceOnUse" width="48" height="24">
            <path d="M0 0 48 24M48 0 0 24" fill="none" stroke="#31515e" stroke-width=".65"/>
        </pattern>
        <linearGradient id="face" x2=".86" y2=".95">
            <stop stop-color="#cbf6ff"/><stop offset=".53" stop-color="#56d7f3"/><stop offset="1" stop-color="#16a3cd"/>
        </linearGradient>
        <linearGradient id="side">
            <stop stop-color="#167998"/><stop offset="1" stop-color="#0a516d"/>
        </linearGradient>
        <path id="plate" d="M180 9 255 46.5 180 84 105 46.5Z"/>
        <g id="pins" fill="#1a303d" stroke="#60cde7">
            <circle cx="36" cy="37" r="2.6"/><circle cx="316" cy="89" r="2.6"/>
            <circle cx="84" cy="109" r="2.6"/><circle cx="274" cy="26" r="2.6"/>
        </g>
    </defs>
    <path fill="#132530" d="M-230 0h820v146H-230z"/>
    <path fill="url(#mesh)" d="M-230 0h820v146H-230z" transform="translate(0 1)"/>
    <g fill="none" stroke="#54b4d0" stroke-width="1">
        <path d="M36 37 84 61 84 73 145 103.5M316 89 276 69 276 57 250 44M84 109 116 93 116 81 145 66.5M274 26 245 40.5"/>
        <path d="M180 46.5v90m-75-90v46m150-46v46" stroke-dasharray="2 3"/>
        <use href="#pins"/>
    </g>
    <g stroke="#3da2bd" stroke-linejoin="round">
        <use href="#plate" y="46" fill="#142735" stroke-dasharray="4 3"/>
        <use href="#plate" y="35" fill="#1a4559"/>
        <use href="#plate" y="30" fill="#153344"/>
        <use href="#plate" y="18" fill="#175672"/>
        <use href="#plate" y="13" fill="#204359"/>
    </g>
    <g stroke-linejoin="round" stroke-width=".9">
        <path d="M105 46.5 180 84v12l-75-37.5z" fill="#1384a8" stroke="#4cc8e4"/>
        <path d="M180 84 255 46.5v12L180 96z" fill="url(#side)" stroke="#52c0dd"/>
        <path fill="url(#face)" stroke="#a5f2ff" fill-rule="evenodd" d="M180 9 255 46.5 180 84 105 46.5Z M180 35 157 46.5 180 58 203 46.5Z"/>
        <path d="M157 46.5 180 35 203 46.5 180 58Z" fill="#0f465e"/>
        <path d="M180 35v12l11 5.5 12-6Z" fill="#1b83a2"/>
        <path d="M169 52.5 180 47l11 5.5-11 5.5Z" fill="#132c3a"/>
        <path d="m124 62 15 7.5m4 2 4 2" stroke="#cbf7ff" stroke-width="2"/>
    </g>
</svg>
