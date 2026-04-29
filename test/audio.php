<?php
//<audio id="player" autoplay controls><source src="/wms/assets/sounds/psycho.wav" type="audio/wav"></audio>
// <iframe id="player" src="/wms/assets/sounds/psycho.wav" allow="autoplay">
$htm=<<<HTML
<head>
</head>
<body>
<h2>Hello</h2>

<embed src="/wms/assets/sounds/psycho.wav" type="audio/wav" autostart="true" hidden="true">
        <audio id="player" autoplay controls><source src="/wms/assets/sounds/psycho.wav" type="audio/mp3"></audio>

<script>
document.getElementById('player').play();
</script>

</body>
HTML;

echo $htm;
