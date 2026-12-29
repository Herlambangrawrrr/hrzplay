<svg class="pixel" viewBox="0 0 40 22" shape-rendering="crispEdges" aria-hidden="true">
    <path fill="#ffca72" d="M4 4h1v2h2v1H5v2H4V7H2V6h2zM35 13h1v1h1v1h-1v1h-1v-1h-1v-1h1z"/>
    <path fill="#7bdff4" d="M32 2h1v1h1v1h-1v1h-1V4h-1V3h1zM5 15h1v1H5zM37 8h1v1h-1z"/>
    @if (trim($__env->yieldContent('page')) === 'recover')
        <path fill="#147b9e" d="M10 5h20v15H10z"/>
        <path fill="#52cdeb" d="M10 4h20v14H10z"/>
        <path fill="#d0f7ff" d="M10 4h20v2h-2v1h-2v1h-2v1h-2v1h-4V9h-2V8h-2V7h-2V6h-2z"/>
        <path fill="#13324a" d="M10 6h2v1h2v1h2v1h2v1h4V9h2V8h2V7h2V6h2v2h-2v1h-2v1h-2v1h-2v1h-4v-1h-2v-1h-2V9h-2V8h-2z"/>
    @elseif (trim($__env->yieldContent('page')) === 'renew')
        <path fill="#ffcf76" d="M13 5h7v2h2v3h10v4h-2v2h-2v-2h-2v2h-2v-2h-2v2h-2v2h-7v-2h-2v-2H9V9h2V7h2z"/>
        <path fill="#fff0c9" d="M13 5h7v2h-7zM22 10h10v1H22z"/>
        <path fill="#182637" d="M13 10h4v4h-4z"/>
    @else
        <path fill="#16668c" d="M11 7h18v2h2v4h1v6h-1v1h-5v-2h-2v-2h-8v2h-2v2H9v-1H8v-6h1V9h2z"/>
        <path fill="#41c9e6" d="M12 4h5v1h6V4h5v1h2v3h1v4h1v5h-1v1h-5v-2h-2v-2h-8v2h-2v2H9v-1H8v-5h1V8h1V5h2z"/>
        <path fill="#c0f6ff" d="M12 4h5v1h-5v1h-2V5h2zM23 4h5v1h2v1h-2V5h-5zM17 5h6v1h-6zM9 8h1v4H9zM8 12h1v4H8z"/>
        <path fill="#0d344d" d="M13 8h2v2h2v2h-2v2h-2v-2h-2v-2h2zM19 8h2v1h-2zM23 11h2v2h-2zM26 8h2v2h-2z"/>
        <path fill="#ffca72" d="M26 8h2v2h-2z"/>
        <path fill="#fff" d="M23 11h2v2h-2z"/>
    @endif
</svg>
