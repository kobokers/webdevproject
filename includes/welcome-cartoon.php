<!-- WELCOME CARTOON: a happy coffee cup that walks across the screen as you scroll -->
<style>
.cartoon {
    position: fixed;       /* stays on the screen while the page scrolls */
    left: 0;               /* JavaScript changes this number */
    bottom: 6px;
    width: 130px;
    text-align: center;
    z-index: 50;           /* show in front of the page */
    pointer-events: none;  /* visitors can still click things behind it */
    transition: left 0.3s ease-out;
    animation: enter-page 1.5s ease-out;
}

.cartoon-speech {
    display: inline-block;
    background: white;
    color: #4f2b1d;
    border: 1px solid #4f2b1d;
    border-radius: 20px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: bold;
}

.cartoon svg {
    display: block;
    width: 78px;
    margin: 0 auto;
    /* white edge, like a sticker, so the cup shows on dark and light colours */
    filter: drop-shadow(1px 1px 0 white) drop-shadow(-1px -1px 0 white);
}

/* JavaScript adds this class when the visitor scrolls up */
.cartoon.facing-left svg {
    transform: scaleX(-1);
}

/* These parts turn or stretch around their own shape */
.cartoon-body, .cartoon-leg, .cartoon-arm, .cartoon-shadow {
    transform-box: fill-box;
}

.cartoon-body   { transform-origin: bottom;       animation: jump 3s infinite; }
.cartoon-shadow { transform-origin: center;       animation: shadow 3s infinite; }
.cartoon-eyes   {                                 animation: look-sides 3s infinite; }
.cartoon-arm    { transform-origin: bottom left;  animation: wave 0.4s infinite alternate; }
.cartoon-leg    { transform-origin: top left; }

/* ----- While the visitor is scrolling: walk instead of jump ----- */
.cartoon.walking .cartoon-body    { animation: bounce 0.2s infinite alternate; }
.cartoon.walking .cartoon-shadow  { animation: none; }
.cartoon.walking .cartoon-eyes    { animation: none; transform: translateX(3px); }
.cartoon.walking .cartoon-leg     { animation: swing-leg 0.2s infinite alternate; }
.cartoon.walking .cartoon-leg-two { animation-direction: alternate-reverse; }

/* ----- While the mouse is moving: JavaScript points the eyes at the arrow ----- */
.cartoon.watching .cartoon-eyes { animation: none; transition: transform 0.1s; }

/* Walk in from outside the left edge */
@keyframes enter-page {
    from { transform: translateX(-140px); }
    to   { transform: translateX(0); }
}

/* Squash down, jump up, land, then a second smaller jump */
@keyframes jump {
    0%, 50%, 100% { transform: translateY(0)     scale(1, 1); }
    56%           { transform: translateY(0)     scale(1.1, 0.88); }
    66%           { transform: translateY(-32px) scale(0.95, 1.06); }
    76%           { transform: translateY(0)     scale(1.1, 0.88); }
    85%           { transform: translateY(-16px) scale(1, 1); }
    94%           { transform: translateY(0)     scale(1.05, 0.95); }
}

/* The shadow gets smaller when the cup is in the air */
@keyframes shadow {
    0%, 56%, 76%, 94%, 100% { transform: scale(1); }
    66%                     { transform: scale(0.6); }
    85%                     { transform: scale(0.8); }
}

/* Look left, then right, then forward */
@keyframes look-sides {
    0%, 5%, 50%, 100% { transform: translateX(0); }
    10%, 22%          { transform: translateX(-4px); }
    28%, 42%          { transform: translateX(4px); }
}

@keyframes wave {
    from { transform: rotate(-12deg); }
    to   { transform: rotate(18deg); }
}

@keyframes bounce {
    from { transform: translateY(0); }
    to   { transform: translateY(-5px); }
}

@keyframes swing-leg {
    from { transform: rotate(30deg); }
    to   { transform: rotate(-30deg); }
}

/* Smaller cup on phones */
@media (max-width: 600px) {
    .cartoon svg { width: 62px; }
}

/* If the visitor turned animations off, the cup stands still */
@media (prefers-reduced-motion: reduce) {
    .cartoon { left: 0 !important; transition: none; }
    .cartoon, .cartoon * { animation: none !important; }
}
</style>

<div class="cartoon walking" id="cartoon" aria-hidden="true">
    <span class="cartoon-speech" id="cartoonSpeech">Welcome!</span>

    <svg viewBox="0 -32 130 178">
        <ellipse class="cartoon-shadow" cx="60" cy="138" rx="32" ry="5" fill="#2a1a13" opacity="0.3"/>

        <!-- Everything inside this group jumps together -->
        <g class="cartoon-body">
            <!-- Steam -->
            <path d="M46 20 q-6 -8 0 -16 M66 20 q-6 -8 0 -16" fill="none" stroke="#b39f8c" stroke-width="4" stroke-linecap="round"/>

            <!-- Legs with shoes -->
            <path class="cartoon-leg" d="M44 100 v32 h10" fill="none" stroke="#4f2b1d" stroke-width="6" stroke-linecap="round"/>
            <path class="cartoon-leg cartoon-leg-two" d="M66 100 v32 h10" fill="none" stroke="#4f2b1d" stroke-width="6" stroke-linecap="round"/>

            <!-- Cup handle, cup and coffee -->
            <circle cx="22" cy="64" r="13" fill="none" stroke="#c8763c" stroke-width="7"/>
            <path d="M22 32 H94 L87 92 Q86 104 75 104 H41 Q30 104 29 92 Z" fill="#e08e4f"/>
            <ellipse cx="58" cy="32" rx="36" ry="8" fill="#4f2b1d"/>

            <!-- Waving arm -->
            <path class="cartoon-arm" d="M90 68 Q108 62 112 42" fill="none" stroke="#4f2b1d" stroke-width="6" stroke-linecap="round"/>

            <!-- White of the eyes -->
            <circle cx="47" cy="58" r="10" fill="white"/>
            <circle cx="73" cy="58" r="10" fill="white"/>

            <!-- Black of the eyes: looks from side to side, or follows the mouse -->
            <g class="cartoon-eyes" id="cartoonEyes">
                <circle cx="47" cy="58" r="5" fill="#2b211b"/>
                <circle cx="73" cy="58" r="5" fill="#2b211b"/>
            </g>

            <!-- Pink cheeks -->
            <circle cx="37" cy="74" r="5" fill="#f7b7a3"/>
            <circle cx="83" cy="74" r="5" fill="#f7b7a3"/>

            <!-- Big open smile with a tongue -->
            <path d="M46 74 H74 Q72 94 60 94 Q48 94 46 74 Z" fill="#4f2b1d"/>
            <ellipse cx="60" cy="89" rx="7" ry="4" fill="#e8705f"/>
        </g>
    </svg>
</div>

<script>
const cartoon = document.getElementById('cartoon');
const cartoonSpeech = document.getElementById('cartoonSpeech');
const cartoonEyes = document.getElementById('cartoonEyes');

let lastScroll = window.scrollY;
let stopTimer;
let watchTimer;

// Stop walking after a short wait. The cup then jumps and looks around.
function stopWalkingAfter(milliseconds) {
    clearTimeout(stopTimer);
    stopTimer = setTimeout(function () {
        cartoon.classList.remove('walking');
    }, milliseconds);
}

function moveCartoon() {
    // How far down the page are we? 0 = top, 1 = bottom
    const pageLength = document.documentElement.scrollHeight - window.innerHeight;
    let progress = 0;
    if (pageLength > 0) {
        progress = window.scrollY / pageLength;
    }

    // Move the cup the same distance across the screen
    const walkSpace = document.documentElement.clientWidth - cartoon.offsetWidth;
    cartoon.style.left = (progress * walkSpace) + 'px';

    // Face left when scrolling up, and right when scrolling down
    if (window.scrollY < lastScroll) {
        cartoon.classList.add('facing-left');
    } else {
        cartoon.classList.remove('facing-left');
    }
    lastScroll = window.scrollY;

    // Talk at the top and bottom of the page only
    if (progress < 0.1) {
        cartoonSpeech.textContent = 'Welcome!';
        cartoonSpeech.style.visibility = 'visible';
    } else if (progress > 0.9) {
        cartoonSpeech.textContent = 'See you soon!';
        cartoonSpeech.style.visibility = 'visible';
    } else {
        cartoonSpeech.style.visibility = 'hidden';
    }

    cartoon.classList.add('walking');
    stopWalkingAfter(250);
}

// Point the eyes at the mouse arrow
function watchMouse(event) {
    // Find the middle of the cup, which is where the eyes are
    const cup = cartoon.querySelector('svg').getBoundingClientRect();
    const eyesX = cup.left + cup.width / 2;
    const eyesY = cup.top + cup.height / 2;

    // How far away is the mouse, sideways and up or down?
    let distanceX = event.clientX - eyesX;
    const distanceY = event.clientY - eyesY;

    // The picture is flipped when the cup faces left, so flip sideways too
    if (cartoon.classList.contains('facing-left')) {
        distanceX = -distanceX;
    }

    // Keep the direction, but move the eyes only 4.5 so they stay in the white part
    const distance = Math.hypot(distanceX, distanceY) || 1;
    const moveX = distanceX / distance * 4.5;
    const moveY = distanceY / distance * 4.5;

    cartoonEyes.style.transform = 'translate(' + moveX + 'px, ' + moveY + 'px)';
    cartoon.classList.add('watching');

    // 2 seconds after the mouse stops, look from side to side again
    clearTimeout(watchTimer);
    watchTimer = setTimeout(function () {
        cartoon.classList.remove('watching');
        cartoonEyes.style.transform = '';
    }, 2000);
}

window.addEventListener('scroll', moveCartoon);
window.addEventListener('mousemove', watchMouse);

// The cup walks in when the page opens, then stops
stopWalkingAfter(1500);
</script>
