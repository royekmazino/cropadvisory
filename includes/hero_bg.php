<?php /* Shared fixed background video + pause button (landing, login, register). */ ?>
<div class="landing-bg" aria-hidden="true">
  <video id="hero-video" class="hero-video" src="assets/video/hero-1.mp4" poster="assets/video/hero-1.jpg" muted playsinline preload="metadata" tabindex="-1"
    data-clips='["assets/video/hero-1.mp4","assets/video/hero-2.mp4","assets/video/hero-3.mp4","assets/video/hero-4.mp4","assets/video/hero-5.mp4"]'></video>
</div>
<button type="button" class="hero-pause" id="hero-pause" aria-label="Pause background video" hidden><i data-lucide="pause" aria-hidden="true"></i></button>
