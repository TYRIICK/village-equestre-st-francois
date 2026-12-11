<section class="carnet-prologue" aria-label="Le Haras">
  <div class="carnet-prologue-stage">
    <div class="carnet-prologue-landscape">
      <div class="carnet-prologue-image">
        <picture>
          <source media="(max-aspect-ratio: 1/1)" width="840" height="1260"
                  srcset="<?= escape(clientAsset('/assets/haras-trois-balades-portrait-480.webp')) ?> 480w, <?= escape(clientAsset('/assets/haras-trois-balades-portrait.webp')) ?> 840w"
                  sizes="max(100vw, 67svh)">
          <img src="<?= escape(clientAsset('/assets/haras-trois-balades.webp')) ?>"
               srcset="<?= escape(clientAsset('/assets/haras-trois-balades-960.webp')) ?> 960w, <?= escape(clientAsset('/assets/haras-trois-balades.webp')) ?> 1536w"
               sizes="max(100vw, 150svh)" width="1536" height="1024" fetchpriority="high"
               alt="Au soleil couchant, balade à cheval en campagne, tour en main au Haras et balade au bord de la mer.">
        </picture>
      </div>
    </div>
    <div class="carnet-prologue-signature">
      <div class="carnet-prologue-monogram">
        <img src="<?= escape(clientAsset('/assets/logo-haras-h-grand.webp')) ?>"
             srcset="<?= escape(clientAsset('/assets/logo-haras-h.webp')) ?> 280w, <?= escape(clientAsset('/assets/logo-haras-h-grand.webp')) ?> 640w"
             sizes="(max-width: 720px) 65vw, min(43svh, 480px)" width="640" height="640" alt="Le Haras" draggable="false">
      </div>
      <p class="carnet-prologue-lieu">Saint-François · Guadeloupe</p>
    </div>
    <a class="carnet-prologue-enter" href="#decouvrir">Entrer au haras</a>
    <small class="carnet-prologue-credit">Illustration d’ambiance générée</small>
  </div>
</section>
