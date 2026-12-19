<?php
?>
<link rel="stylesheet" href="/ScholarSync/assets/css/syncy-chatbot.css?v=1">

<div class="syncy-widget" id="syncyWidget">
    <button class="syncy-launcher" id="syncyLauncher" type="button" aria-label="Open Syncy chatbot" aria-expanded="false">
        <span class="syncy-bubble">Need a hand?</span>
        <img src="/ScholarSync/assets/images/syncy-mascot.gif" alt="Syncy, your ScholarSync helper">
    </button>

    <section class="syncy-panel" id="syncyPanel" aria-label="Syncy chatbot" hidden>
        <header class="syncy-head">
            <div class="syncy-head-avatar">
                <img src="/ScholarSync/assets/images/syncy-mascot.gif" alt="">
            </div>
            <div>
                <strong>Syncy</strong>
                <small>Your ScholarSync study buddy</small>
            </div>
            <button class="syncy-close" id="syncyClose" type="button" aria-label="Close chat">×</button>
        </header>

        <div class="syncy-messages" id="syncyMessages" aria-live="polite">
            <div class="syncy-message syncy-bot-message">Hii! 👋 I'm Syncy. Need help with notes, assignments, study plans or opportunities?</div>
        </div>

        <div class="syncy-quick-actions">
            <button type="button" data-syncy="How do I manage assignments?">Assignments</button>
            <button type="button" data-syncy="Help me find study materials.">Study materials</button>
            <button type="button" data-syncy="How do I prepare for NSCT?">NSCT prep</button>
        </div>

        <form class="syncy-form" id="syncyForm">
            <input id="syncyInput" type="text" placeholder="Ask Syncy something..." autocomplete="off" aria-label="Message Syncy">
            <button type="submit" aria-label="Send message">➤</button>
        </form>
    </section>
</div>

<script src="/ScholarSync/assets/js/syncy-chatbot.js?v=1" defer></script>
