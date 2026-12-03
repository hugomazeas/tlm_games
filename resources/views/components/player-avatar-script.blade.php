@once
{{-- Last season's 1v1 podium wears a medal border, on the ping pong pages only. Inside the
     circle (negative offset) so a tight row never clips it; sized in em to follow the avatar. --}}
<style>
    [data-podium] { --podium-width: max(2px, .2em); outline: var(--podium-width) solid var(--podium-colour); outline-offset: calc(-1 * var(--podium-width)); }
    [data-podium="1"] { --podium-colour: #ffd166; filter: drop-shadow(0 0 max(5px, .45em) rgb(255 209 102 / .75)); }
    [data-podium="2"] { --podium-colour: #d7dde5; }
    [data-podium="3"] { --podium-colour: #d08a4f; }
</style>
<script>
    window.seasonPodium = @json((object) (request()->is('games/ping-pong*') ? \App\Games\PingPong\Models\PingPongSeason::podium() : []));
    /* 1, 2 or 3 for last season's 1v1 podium, else null (Alpine then drops the attribute). */
    window.playerPodium = function (name) {
        return name && Object.hasOwn(window.seasonPodium, name) ? window.seasonPodium[name] : null;
    };
    /* Shared by the player-avatar-js component and plain-DOM pages. Mirrors
       Player::initialsFor() and the hue hash in the player-avatar component. */
    window.playerInitials = function (name) {
        const words = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!words.length) return '?';
        const first = Array.from(words[0])[0];
        const last = words.length > 1 ? Array.from(words[words.length - 1])[0] : '';
        return (first + last).toUpperCase();
    };
    window.playerAvatarHue = function (name) {
        let hue = 0;
        for (const character of String(name || '')) hue = (hue * 31 + character.codePointAt(0)) % 360;
        return hue;
    };
    /* For pages that build DOM by hand rather than with Alpine. */
    window.playerAvatarElement = function (name, url, className) {
        const avatar = document.createElement('span');
        avatar.className = 'player-avatar inline-flex shrink-0 items-center justify-center rounded-full overflow-hidden font-bold text-white/90 select-none ' + (className || '');
        avatar.setAttribute('aria-hidden', 'true');
        if (playerPodium(name)) avatar.dataset.podium = playerPodium(name);
        if (url) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = '';
            img.style.cssText = 'width:100%;height:100%;object-fit:cover';
            avatar.appendChild(img);
        } else {
            avatar.style.background = 'hsl(' + playerAvatarHue(name) + ' 45% 32%)';
            avatar.textContent = playerInitials(name);
        }
        return avatar;
    };
</script>
@endonce
